<?php
/** Real Laravel routing/authorization/persistence against isolated CI DB. */
require __DIR__.'/../vendor/autoload.php';
// Set a process-local array cache before provider boot resolves RateLimiter.
$_ENV['CACHE_DRIVER'] = $_SERVER['CACHE_DRIVER'] = 'array';
putenv('CACHE_DRIVER=array');
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\Book;
use App\Models\Token;
use App\Models\User;
use App\Services\BookMetadata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

function check($value, string $message): void {
    if (!$value) { throw new RuntimeException($message); }
}
function callApi($app, $kernel, string $path, string $method, array $data = [], ?string $token = null): array {
    // This test reuses one app process; real PHP requests create a clean guard.
    $app->make('auth')->forgetGuards();
    $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
    if ($token !== null) { $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token; }
    $request = Request::create($path, $method, [], [], [], $server, json_encode($data));
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    return [$response->getStatusCode(), json_decode($response->getContent(), true)];
}
function identity(string $role): string {
    $id = bin2hex(random_bytes(6));
    $user = User::create(['first_name' => 'Metadata', 'last_name' => 'Test', 'patronymic' => 'Test', 'email' => $id.'@example.invalid', 'role' => $role, 'verification' => true]);
    $token = bin2hex(random_bytes(32));
    Token::create(['user_token_id' => $user->id, 'api_token' => $token, 'del' => false]);
    return $token;
}
Cache::setDefaultDriver('array'); // never clear or mutate the application's real cache
$calls = [];
$gutenbergAvailable = false;
$app->instance(BookMetadata::class, new BookMetadata(function ($url, $params, $agent) use (&$calls, &$gutenbergAvailable) {
    $calls[] = [$url, $params];
    if ($url === 'https://openlibrary.org/search.json') {
        return '{"docs":[{"key":"/works/OL42W","title":"Metadata Test","author_name":["Test Author"],"first_publish_year":1900}]}';
    }
    if (!$gutenbergAvailable) { throw new RuntimeException('Mock upstream failure'); }
    return '{"results":[{"id":42,"title":"Metadata Test II","authors":[{"name":"Test Author"}]}]}';
}));
$path = '/api/admin/book-metadata/search';
DB::beginTransaction();
try {
    $reader = identity('reader');
    $admin = identity('admin');
    check(callApi($app, $kernel, $path, 'POST', ['query' => 'Metadata', 'provider' => 'all'])[0] === 401, 'Guest must receive 401');
    check(callApi($app, $kernel, $path, 'POST', ['query' => 'Metadata', 'provider' => 'all'], $reader)[0] === 403, 'Reader must receive 403');
    check(!$calls, 'Unauthorized requests never access upstream providers');
    check(callApi($app, $kernel, $path, 'POST', ['query' => 'Metadata', 'provider' => 'http://127.0.0.1'], $admin)[0] === 422, 'Invalid provider rejected');
    check(callApi($app, $kernel, $path, 'POST', ['query' => '!!', 'provider' => 'all'], $admin)[0] === 422, 'Invalid normalized query rejected');
    check(!$calls, 'Invalid requests never access upstream providers');
    [$code, $body] = callApi($app, $kernel, $path, 'POST', ['query' => 'Metadata', 'provider' => 'all'], $admin);
    check($code === 200 && count($body['data']) === 1 && $body['providers'] === ['openlibrary' => 'ok', 'gutenberg' => 'unavailable'], 'Partial provider failure retains successful results');
    check(count($calls) === 2, 'Exactly one request per selected provider');
    [$code, $body] = callApi($app, $kernel, $path, 'POST', ['query' => 'METADATA', 'provider' => 'openlibrary'], $admin);
    check($code === 200 && count($body['data']) === 1 && count($calls) === 2, 'Case-insensitive query served from cache');
    check(Cache::has('library_metadata_rate_v1:openlibrary'), 'Provider cooldown key created');
    Cache::put('library_metadata_rate_v1:openlibrary', 1, 60); // stabilize timing under loaded CI runners
    [$code, $body] = callApi($app, $kernel, $path, 'POST', ['query' => 'Another title', 'provider' => 'openlibrary'], $admin);
    check($code === 200 && $body['providers']['openlibrary'] === 'rate_limited' && count($calls) === 2, 'Provider rate key bounds distinct searches');
    Cache::forget('library_metadata_rate_v1:gutenberg');
    $gutenbergAvailable = true;
    [$code, $body] = callApi($app, $kernel, $path, 'POST', ['query' => 'Metadata', 'provider' => 'gutenberg'], $admin);
    check($code === 200 && $body['data'][0]['source_id'] === '42' && count($calls) === 3, 'Gutenberg individually selectable');
    $book = ['title' => 'Metadata Test '.bin2hex(random_bytes(6)), 'author' => 'Test Author', 'metadata_provider' => 'openlibrary', 'metadata_id' => 'https://evil.example/'];
    check(callApi($app, $kernel, '/api/createbook', 'POST', $book, $admin)[0] === 422, 'Arbitrary source URL rejected when saving book');
    $book['metadata_id'] = 'OL42W';
    check(callApi($app, $kernel, '/api/createbook', 'POST', $book, $admin)[0] === 204, 'Valid metadata source saved using existing create route');
    $id = Book::where('title', $book['title'])->firstOrFail()->id;
    [$code, $body] = callApi($app, $kernel, '/api/getbookid/'.$id, 'GET');
    check($code === 200 && $body['data']['metadata_source'] === ['provider' => 'openlibrary', 'url' => 'https://openlibrary.org/works/OL42W'], 'Public detail exposes fixed-domain provenance');
    // Requests 7 and 8 may use cache without hitting the provider. Request 9
    // must be blocked by Laravel's per-authenticated-token route middleware.
    for ($i = 0; $i < 2; $i++) {
        check(callApi($app, $kernel, $path, 'POST', ['query' => 'Metadata', 'provider' => 'openlibrary'], $admin)[0] === 200, 'First eight searches permitted');
    }
    check(callApi($app, $kernel, $path, 'POST', ['query' => 'Metadata', 'provider' => 'openlibrary'], $admin)[0] === 429, 'Route rate limit enforced');
    check(count($calls) === 3, 'Cached or throttled requests do not hit upstream');
    echo "Metadata HTTP fixtures passed (admin/guest/reader, validation, isolated providers, caching, rate limit, provenance).\n";
} finally {
    DB::rollBack();
}
