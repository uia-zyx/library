<?php
/** Standalone regression test; deliberately no provider network requests. */
require __DIR__.'/../app/Services/BookMetadata.php';
use App\Services\BookMetadata;

function check($value, string $message): void {
    if (!$value) { throw new RuntimeException($message); }
}
$calls = [];
$mock = function ($url, $params, $agent) use (&$calls) {
    $calls[] = [$url, $params, $agent];
    if ($url === 'https://openlibrary.org/search.json') {
        return json_encode(['docs' => [
            ['key' => '/works/OL42W', 'title' => 'Война и мир', 'author_name' => ['Лев Толстой'], 'first_publish_year' => 1869, 'ebook_url' => 'http://127.0.0.1/private'],
            ['key' => '/works/OL42W', 'title' => 'Война и мир', 'author_name' => ['Лев Толстой'], 'first_publish_year' => 1869],
            ['key' => 'https://evil.example/', 'title' => 'Invalid identifier'],
            ['key' => '/works/OL43W', 'title' => '<b>Title only</b>'],
        ]]);
    }
    check($url === 'https://gutendex.com/books/', 'Only fixed HTTPS providers allowed');
    return json_encode(['results' => [
        ['id' => 2600, 'title' => 'War and Peace', 'authors' => [['name' => 'Tolstoy, Leo']], 'formats' => ['text/plain' => 'http://127.0.0.1/forbidden']],
        ['id' => 'https://evil.example', 'title' => 'Bad identifier'],
    ]]);
};
$service = new BookMetadata($mock);
$open = $service->search('openlibrary', 'Лев Толстой * OR [x]', 'test@example.invalid');
check(count($open) === 2, 'Malformed and duplicate Open Library records excluded');
check($open[0]['title'] === 'Война и мир' && $open[0]['release'] === '1869', 'Open Library data normalized');
check($open[0]['source_url'] === 'https://openlibrary.org/works/OL42W', 'Fixed origin source link');
check(!isset($open[0]['ebook_url']) && $open[1]['author'] === '' && $open[1]['title'] === 'Title only', 'Only whitelisted metadata returned');
check($calls[0][1]['q'] === '"Лев" "Толстой" "OR" "x"' && $calls[0][1]['limit'] === 12, 'User input does not become query operators');
check($calls[0][2] === 'Library-Metadata/1.0 (test@example.invalid)', 'Optional contact user agent');
$gut = $service->search('gutenberg', 'War Peace');
check(count($gut) === 1 && $gut[0]['author'] === 'Tolstoy, Leo' && $gut[0]['release'] === '', 'Gutenberg normalized without invented publication year');
check($gut[0]['source_url'] === 'https://www.gutenberg.org/ebooks/2600' && !isset($gut[0]['formats']), 'No external text downloads or format URLs');
check(BookMetadata::sourceUrl('openlibrary', 'https://evil.example') === null, 'Invalid source link rejected');
check(BookMetadata::sourceUrl('gutenberg', '42/../../../') === null, 'Path injection rejected');
foreach (['unknown', 'https://127.0.0.1'] as $provider) {
    try { $service->search($provider, 'Title'); throw new LogicException('Provider was accepted'); }
    catch (RuntimeException $error) { check($error->getMessage() === 'Unknown metadata provider', 'Unknown provider fails before network'); }
}
try { $service->search('openlibrary', '*!'); throw new LogicException('Bad query accepted'); }
catch (RuntimeException $error) { check($error->getMessage() === 'Invalid metadata search', 'Invalid query rejected'); }
foreach (['not json', str_repeat('x', BookMetadata::MAX_RESPONSE + 1), '{"unexpected":[]}'] as $response) {
    try { (new BookMetadata(function () use ($response) { return $response; }))->search('openlibrary', 'Title'); throw new LogicException('Malformed response accepted'); }
    catch (RuntimeException $error) { check($error->getMessage() === 'Invalid metadata response', 'Malformed/oversized response rejected'); }
}
$empty = (new BookMetadata(function () { return '{"docs":[]}'; }))->search('openlibrary', 'Title');
check($empty === [], 'Valid empty result distinguished from provider error');
$limit = new BookMetadata(function () {
    $docs = [];
    for ($i = 1; $i <= 100; $i++) { $docs[] = ['key' => 'OL'.$i.'W', 'title' => 'Book '.$i]; }
    return json_encode(['docs' => $docs]);
});
check(count($limit->search('openlibrary', 'Book')) === 12, 'Output result cap enforced');
check(count($calls) === 2, 'No requests for invalid provider or query');
echo "Metadata provider fixture tests passed (no live requests).\n";
