<?php

namespace App\Services;

use App\Models\Genre;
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
                'maxAllowedMaturityRating' => 'not-mature',
                'printType' => 'books',
            ]);
        
        $volume = $response->successful() ? $response->json('items.0') : null;
        if (!is_array($volume) || !$this->isFamilySafe($volume)) {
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
            'description' => $this->cleanDescription($info['description'] ?? null),
            'cover_url' => $info['imageLinks']['thumbnail'] ?? 
                           $info['imageLinks']['smallThumbnail'] ?? null,
            'publisher' => $info['publisher'] ?? null,
            'published_year' => isset($info['publishedDate']) 
                ? (int) substr($info['publishedDate'], 0, 4) 
                : null,
            'genre' => $this->genreLabel($info),
            'genres' => $this->genres($info),
            'isbn' => $isbn13 ?? $isbn10 ?? $isbn,
        ];
    }

    // Search books by query
    public function searchBooks(string $query, int $maxResults = 10): array
    {
        $response = $this->http->timeout(8)->retry(2, 200, throw: false)
            ->get('https://www.googleapis.com/books/v1/volumes', [
                'q' => $query,
                'maxResults' => min(40, max($maxResults, $maxResults * 3)),
                'key' => config('services.google_books.key'),
                'maxAllowedMaturityRating' => 'not-mature',
                'printType' => 'books',
            ]);

        if (!$response->successful()) {
            Log::warning('Google Books API search failed: ' . $query);
            return [];
        }

        $items = $response->json('items') ?? [];
        $results = [];

        foreach ($items as $item) {
            if (!is_array($item) || !$this->isFamilySafe($item)) {
                continue;
            }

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
                'description' => $this->cleanDescription($info['description'] ?? null),
                'cover_url' => $info['imageLinks']['thumbnail'] ?? null,
                'publisher' => $info['publisher'] ?? null,
                'published_year' => isset($info['publishedDate']) 
                    ? (int) substr($info['publishedDate'], 0, 4) 
                    : null,
                'genre' => $this->genreLabel($info),
                'genres' => $this->genres($info),
                'isbn' => $isbn,
                'page_count' => $info['pageCount'] ?? null,
            ];

            if (count($results) >= $maxResults) {
                break;
            }
        }

        return $results;
    }

    public function findByGoogleId(string $id): ?array
    {
        $response = $this->http->timeout(8)->retry(2, 200, throw: false)
            ->get("https://www.googleapis.com/books/v1/volumes/{$id}", [
                'key' => config('services.google_books.key'),
            ]);

        if (!$response->successful() || !$this->isFamilySafe($response->json())) {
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
            'description' => $this->cleanDescription($info['description'] ?? null),
            'cover_url' => $info['imageLinks']['thumbnail'] ?? $info['imageLinks']['smallThumbnail'] ?? null,
            'publisher' => $info['publisher'] ?? null,
            'published_year' => isset($info['publishedDate']) ? (int) substr($info['publishedDate'], 0, 4) : null,
            'genre' => $this->genreLabel($info),
            'genres' => $this->genres($info),
            'isbn' => $isbn,
            'page_count' => $info['pageCount'] ?? null,
        ];
    }

    private function genres(array $info): array
    {
        return collect($info['categories'] ?? [])
            ->filter(fn ($genre) => is_string($genre) && trim($genre) !== '')
            ->flatMap(fn (string $genre) => preg_split('/\s*\/\s*/', trim($genre), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $genre) => trim($genre))
            ->filter(fn (string $genre) => Genre::isAllowedName($genre))
            ->reject(fn (string $genre) => mb_strtolower($genre) === 'general')
            ->unique(fn (string $genre) => mb_strtolower($genre))
            ->values()
            ->all();
    }

    private function genreLabel(array $info): ?string
    {
        $genres = $this->genres($info);

        return $genres === [] ? null : implode(', ', $genres);
    }

    private function cleanDescription(mixed $description): ?string
    {
        if (!is_string($description) || trim($description) === '') {
            return null;
        }

        $withSpacing = preg_replace('/<\s*br\s*\/?\s*>|<\/\s*p\s*>/i', ' ', $description);
        $plainText = html_entity_decode(strip_tags($withSpacing), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plainText = trim(preg_replace('/\s+/u', ' ', $plainText) ?? '');

        return $plainText !== '' ? $plainText : null;
    }

    private function isFamilySafe(array $item): bool
    {
        $info = $item['volumeInfo'] ?? [];
        $maturityRating = mb_strtolower((string) ($info['maturityRating'] ?? ''));
        if ($maturityRating === 'mature') {
            return false;
        }

        $blockedSubjects = [
            'erotica',
            'erotic literature',
            'pornography',
            'sex instruction',
        ];

        return collect($info['categories'] ?? [])
            ->flatMap(fn ($category) => is_string($category)
                ? preg_split('/\s*\/\s*/', $category, -1, PREG_SPLIT_NO_EMPTY)
                : [])
            ->map(fn (string $category) => mb_strtolower(trim($category)))
            ->intersect($blockedSubjects)
            ->isEmpty();
    }
}
