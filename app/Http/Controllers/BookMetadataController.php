<?php

namespace App\Http\Controllers;

use App\Services\BookMetadata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class BookMetadataController extends Controller
{
    public function search(Request $request, BookMetadata $service)
    {
        abort_unless(Auth::user() && Auth::user()->user && Auth::user()->user->role === 'admin', 403);
        $data = $request->validate([
            'query' => 'required|string|min:2|max:120',
            'provider' => 'required|in:all,openlibrary,gutenberg',
        ]);
        $query = BookMetadata::normalizeQuery($data['query']);
        if (mb_strlen($query) < 2) {
            return response()->json(['message' => 'Введите название, автора или ISBN (не менее двух символов).'], 422);
        }
        $providers = $data['provider'] === 'all' ? BookMetadata::PROVIDERS : [$data['provider']];
        $results = [];
        $states = [];
        foreach ($providers as $provider) {
            $cacheKey = 'library_metadata_v1:'.$provider.':'.hash('sha256', mb_strtolower($query));
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                $states[$provider] = 'ok';
                $results = array_merge($results, $cached);
                continue;
            }
            // A shared provider key (not merely per-user throttling) keeps
            // simultaneous administrators from flooding the upstream API.
            if (!Cache::add('library_metadata_rate_v1:'.$provider, 1, 5)) {
                $states[$provider] = 'rate_limited';
                continue;
            }
            try {
                $items = $service->search($provider, $query, (string) config('book_metadata.contact'));
                Cache::put($cacheKey, $items, 1800);
                $states[$provider] = 'ok';
                $results = array_merge($results, $items);
            } catch (RuntimeException $error) {
                // Provider failures are isolated. Never return upstream error
                // bodies, headers, or remote file URLs to the browser.
                $states[$provider] = 'unavailable';
            }
        }
        return response()->json(['data' => $results, 'providers' => $states]);
    }
}
