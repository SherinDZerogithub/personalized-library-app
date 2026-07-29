<?php

namespace App\Services;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Log;

final readonly class BookMetadataService
{
    public function __construct(private HttpFactory $http) {}

    public function findByIsbn(string $isbn): ?array
    {
        $response = $this->http->timeout(8)->retry(2, 200, throw: false)
            ->get('https://www.googleapis.com/books/v1/volumes', [
                'q' => "isbn:{$isbn}", 
                'key' => config('services.google_books.key'),
            ]);
        
        $volume = $response->successful() ? $response->json('items.0') : null;
        if (!is_array($volume)) {
            Log::warning('Google Books API returned no results for ISBN: ' . $isbn);
            return null;
        }
        
        $info = $volume['volumeInfo'] ?? [];
        $industryIds = $info['industryIdentifiers'] ?? [];

        // Find ISBN-13 or ISBN-10
        $isbn13 = null;
        $isbn10 = null;
        foreach ($industryIds as $id) {
            if ($id['type'] === 'ISBN_13') $isbn13 = $id['identifier'];
            if ($id['type'] === 'ISBN_10') $isbn10 = $id['identifier'];
        }

        return [
            'google_books_id' => $volume['id'] ?? null,
            'title' => $info['title'] ?? null,
            'author' => isset($info['authors']) ? implode(', ', $info['authors']) : null,
            'description' => $info['description'] ?? null,
            'cover_url' => $info['imageLinks']['thumbnail'] ?? 
                           $info['imageLinks']['smallThumbnail'] ?? null,
            'publisher' => $info['publisher'] ?? null,
            'published_year' => isset($info['publishedDate']) 
                ? (int) substr($info['publishedDate'], 0, 4) 
                : null,
            'genre' => $info['categories'][0] ?? null,
            'isbn' => $isbn13 ?? $isbn10 ?? $isbn,
        ];
    }

    // Search books by query
    public function searchBooks(string $query, int $maxResults = 10): array
    {
        $response = $this->http->timeout(8)->retry(2, 200, throw: false)
            ->get('https://www.googleapis.com/books/v1/volumes', [
                'q' => $query,
                'maxResults' => $maxResults,
                'key' => config('services.google_books.key'),
            ]);

        if (!$response->successful()) {
            Log::warning('Google Books API search failed: ' . $query);
            return [];
        }

        $items = $response->json('items') ?? [];
        $results = [];

        foreach ($items as $item) {
            $info = $item['volumeInfo'] ?? [];
            $industryIds = $info['industryIdentifiers'] ?? [];
            
            $isbn = null;
            foreach ($industryIds as $id) {
                if ($id['type'] === 'ISBN_13') {
                    $isbn = $id['identifier'];
                    break;
                }
            }

            $results[] = [
                'google_books_id' => $item['id'] ?? null,
                'title' => $info['title'] ?? 'Unknown Title',
                'author' => isset($info['authors']) ? implode(', ', $info['authors']) : 'Unknown Author',
                'description' => $info['description'] ?? null,
                'cover_url' => $info['imageLinks']['thumbnail'] ?? null,
                'publisher' => $info['publisher'] ?? null,
                'published_year' => isset($info['publishedDate']) 
                    ? (int) substr($info['publishedDate'], 0, 4) 
                    : null,
                'genre' => $info['categories'][0] ?? null,
                'isbn' => $isbn,
                'page_count' => $info['pageCount'] ?? null,
            ];
        }

        return $results;
    }

    public function findByGoogleId(string $id): ?array
    {
        $response = $this->http->timeout(8)->retry(2, 200, throw: false)
            ->get("https://www.googleapis.com/books/v1/volumes/{$id}", [
                'key' => config('services.google_books.key'),
            ]);

        if (!$response->successful()) {
            return null;
        }

        return $this->mapVolume($response->json());
    }

    private function mapVolume(array $item): array
    {
        $info = $item['volumeInfo'] ?? [];
        $identifiers = collect($info['industryIdentifiers'] ?? []);
        $isbn = ($identifiers->firstWhere('type', 'ISBN_13')['identifier'] ?? null)
            ?? ($identifiers->firstWhere('type', 'ISBN_10')['identifier'] ?? null);

        return [
            'google_books_id' => $item['id'] ?? null,
            'title' => $info['title'] ?? 'Unknown Title',
            'author' => isset($info['authors']) ? implode(', ', $info['authors']) : 'Unknown Author',
            'description' => $info['description'] ?? null,
            'cover_url' => $info['imageLinks']['thumbnail'] ?? $info['imageLinks']['smallThumbnail'] ?? null,
            'publisher' => $info['publisher'] ?? null,
            'published_year' => isset($info['publishedDate']) ? (int) substr($info['publishedDate'], 0, 4) : null,
            'genre' => $info['categories'][0] ?? null,
            'isbn' => $isbn,
            'page_count' => $info['pageCount'] ?? null,
        ];
    }
}
