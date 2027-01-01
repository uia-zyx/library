<?php

namespace App\Services;

use RuntimeException;

/** Low-volume bibliographic discovery only. No user-supplied URLs or file downloads. */
class BookMetadata
{
    const PROVIDERS = ['openlibrary', 'gutenberg'];
    const MAX_RESULTS = 12;
    const MAX_RESPONSE = 524288;

    private $transport;

    public function __construct(?callable $transport = null)
    {
        $this->transport = $transport ?: [$this, 'fetch'];
    }

    public static function sourceUrl(string $provider, string $id): ?string
    {
        if ($provider === 'openlibrary' && preg_match('/^OL[1-9][0-9]{0,14}W$/D', $id)) {
            return 'https://openlibrary.org/works/'.$id;
        }
        if ($provider === 'gutenberg' && preg_match('/^[1-9][0-9]{0,14}$/D', $id)) {
            return 'https://www.gutenberg.org/ebooks/'.$id;
        }
        return null;
    }

    public static function normalizeQuery(string $query): string
    {
        // Do not expose Solr query syntax, wildcards, or URL fetches. Retain
        // Unicode title/author/ISBN terms and allow at most twelve words.
        $query = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $query) ?? '');
        $words = explode(' ', $query);
        return mb_substr(implode(' ', array_slice($words, 0, 12)), 0, 120);
    }

    public function search(string $provider, string $query, string $contact = ''): array
    {
        $query = self::normalizeQuery($query);
        if (mb_strlen($query) < 2) {
            throw new RuntimeException('Invalid metadata search');
        }
        if ($provider === 'openlibrary') {
            $url = 'https://openlibrary.org/search.json';
            // Quote individual terms so AND/OR and punctuation never become
            // expensive arbitrary query syntax. Ask only for necessary fields.
            $terms = array_map(function ($term) { return '"'.$term.'"'; }, explode(' ', $query));
            $params = ['q' => implode(' ', $terms), 'fields' => 'key,title,author_name,first_publish_year', 'limit' => self::MAX_RESULTS];
            $key = 'docs';
        } elseif ($provider === 'gutenberg') {
            $url = 'https://gutendex.com/books/';
            $params = ['search' => $query];
            $key = 'results';
        } else {
            throw new RuntimeException('Unknown metadata provider');
        }

        $contact = trim($contact);
        $agent = 'Library-Metadata/1.0';
        if (strlen($contact) <= 120 && filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            $agent .= ' ('.$contact.')';
        }
        $raw = call_user_func($this->transport, $url, $params, $agent);
        if (!is_string($raw) || strlen($raw) > self::MAX_RESPONSE) {
            throw new RuntimeException('Invalid metadata response');
        }
        $body = json_decode($raw, true, 32);
        if (!is_array($body) || !isset($body[$key]) || !is_array($body[$key])) {
            throw new RuntimeException('Invalid metadata response');
        }
        $results = [];
        foreach (array_slice($body[$key], 0, self::MAX_RESULTS * 2) as $record) {
            if (!is_array($record)) {
                continue;
            }
            $item = $provider === 'openlibrary' ? $this->openLibrary($record) : $this->gutenberg($record);
            if ($item !== null) {
                $results[$item['source_id']] = $item;
                if (count($results) >= self::MAX_RESULTS) {
                    break;
                }
            }
        }
        return array_values($results);
    }

    private static function clean($value, int $max = 255): string
    {
        if (!is_string($value)) {
            return '';
        }
        $text = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', strip_tags($value)) ?? '');
        return mb_substr($text, 0, $max);
    }

    private static function authorNames($values): string
    {
        if (!is_array($values)) {
            return '';
        }
        $names = [];
        foreach (array_slice($values, 0, 12) as $value) {
            $name = self::clean(is_array($value) ? ($value['name'] ?? '') : $value);
            if ($name !== '') {
                $names[] = $name;
            }
        }
        return self::clean(implode(', ', array_unique($names)));
    }

    private function openLibrary(array $record): ?array
    {
        $id = $record['key'] ?? '';
        if (!is_string($id) || !preg_match('~^(?:/works/)?(OL[1-9][0-9]{0,14}W)$~D', $id, $match)) {
            return null;
        }
        $title = self::clean($record['title'] ?? '');
        if ($title === '') {
            return null;
        }
        $year = $record['first_publish_year'] ?? null;
        $year = is_int($year) && $year >= 1 && $year <= 2200 ? (string) $year : '';
        return [
            'source' => 'openlibrary', 'source_id' => $match[1], 'source_url' => self::sourceUrl('openlibrary', $match[1]),
            'title' => $title, 'author' => self::authorNames($record['author_name'] ?? []), 'release' => $year,
        ];
    }

    private function gutenberg(array $record): ?array
    {
        $id = $record['id'] ?? null;
        if (!is_int($id) || self::sourceUrl('gutenberg', (string) $id) === null) {
            return null;
        }
        $title = self::clean($record['title'] ?? '');
        if ($title === '') {
            return null;
        }
        // Gutenberg catalog IDs identify editions. The API does not provide a
        // reliable original publication year; leave that field empty.
        return [
            'source' => 'gutenberg', 'source_id' => (string) $id, 'source_url' => self::sourceUrl('gutenberg', (string) $id),
            'title' => $title, 'author' => self::authorNames($record['authors'] ?? []), 'release' => '',
        ];
    }

    private function fetch(string $url, array $params, string $agent): string
    {
        $handle = curl_init($url.'?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986));
        if ($handle === false) {
            throw new RuntimeException('Metadata provider unavailable');
        }
        $body = '';
        curl_setopt_array($handle, [
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => $agent,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_ENCODING => '',
            CURLOPT_WRITEFUNCTION => function ($handle, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > self::MAX_RESPONSE) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        try {
            $ok = curl_exec($handle);
            $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
            if ($ok === false || $status !== 200) {
                throw new RuntimeException('Metadata provider unavailable');
            }
            return $body;
        } finally {
            curl_close($handle);
        }
    }
}
