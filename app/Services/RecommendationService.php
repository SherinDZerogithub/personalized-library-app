<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final readonly class RecommendationService
{
    public function __construct(private BookMetadataService $metadata) {}

    public function forUser(User $user, int $limit = 6): Collection
    {
        $cacheKey = 'recommendations_' . $user->id;
        
        return Cache::remember($cacheKey, 3600, function () use ($user, $limit) {
            $ownedIds = $user->books()->pluck('books.id')->toArray();
            
            // Get user's favorite genres (from rated books)
            $favoriteGenres = $user->books()
                ->wherePivotNotNull('rating')
                ->wherePivot('rating', '>=', 4)
                ->orderByPivot('rating', 'desc')
                ->limit(10)
                ->pluck('genre')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            // Get user's favorite authors
            $favoriteAuthors = $user->books()
                ->wherePivotNotNull('rating')
                ->wherePivot('rating', '>=', 4)
                ->orderByPivot('rating', 'desc')
                ->limit(10)
                ->pluck('author')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            // Start with books in same genres
            $recommendations = collect();
            
            if (!empty($favoriteGenres)) {
                $genreBooks = Book::query()
                    ->whereNotIn('id', $ownedIds)
                    ->whereIn('genre', $favoriteGenres)
                    ->inRandomOrder()
                    ->limit($limit)
                    ->get();
                $recommendations = $recommendations->merge($genreBooks);
            }

            // If not enough, add books by favorite authors
            if ($recommendations->count() < $limit && !empty($favoriteAuthors)) {
                $authorBooks = Book::query()
                    ->whereNotIn('id', $ownedIds)
                    ->whereIn('author', $favoriteAuthors)
                    ->whereNotIn('id', $recommendations->pluck('id'))
                    ->inRandomOrder()
                    ->limit($limit - $recommendations->count())
                    ->get();
                $recommendations = $recommendations->merge($authorBooks);
            }

            // If still not enough, add popular books
            if ($recommendations->count() < $limit) {
                $popularBooks = Book::query()
                    ->withCount('owners')
                    ->whereNotIn('id', $ownedIds)
                    ->whereNotIn('id', $recommendations->pluck('id'))
                    ->orderByDesc('owners_count')
                    ->limit($limit - $recommendations->count())
                    ->get();
                $recommendations = $recommendations->merge($popularBooks);
            }

            return $recommendations->take($limit);
        });
    }

    public function discoverForUser(User $user, int $limit = 6): Collection
    {
        $cacheKey = 'discovery_recommendations_'.$user->id;

        return Cache::remember($cacheKey, 3600, function () use ($user, $limit) {
            $libraryBooks = $user->books()
                ->orderByPivot('created_at', 'desc')
                ->get(['books.id', 'title', 'author', 'genre', 'isbn', 'google_books_id']);

            $genres = $libraryBooks->pluck('genre')->filter()->unique()->take(2);
            if ($genres->isEmpty()) {
                return collect();
            }

            $ownedGoogleIds = $libraryBooks->pluck('google_books_id')->filter()->all();
            $ownedIsbns = $libraryBooks->pluck('isbn')->filter()->all();
            $ownedTitles = $libraryBooks->pluck('title')->map(fn ($title) => mb_strtolower($title))->all();

            try {
                $suggestions = $genres
                    ->flatMap(fn ($genre) => $this->metadata->searchBooks('subject:'.$genre, 8));
            } catch (\Throwable $exception) {
                Log::warning('Book discovery recommendations failed', [
                    'message' => $exception->getMessage(),
                ]);

                return collect();
            }

            return $suggestions
                ->reject(fn ($book) =>
                    in_array($book['google_books_id'], $ownedGoogleIds, true)
                    || ($book['isbn'] && in_array($book['isbn'], $ownedIsbns, true))
                    || in_array(mb_strtolower($book['title']), $ownedTitles, true)
                )
                ->unique('google_books_id')
                ->take($limit)
                ->values();
        });
    }

    // Get personalized recommendations based on a specific book
    public function similarToBook(Book $book, int $limit = 4): Collection
    {
        $cacheKey = 'similar_books_' . $book->id;
        
        return Cache::remember($cacheKey, 3600, function () use ($book, $limit) {
            $results = collect();

            // Books in same genre
            if ($book->genre) {
                $genreBooks = Book::query()
                    ->where('id', '!=', $book->id)
                    ->where('genre', $book->genre)
                    ->inRandomOrder()
                    ->limit($limit)
                    ->get();
                $results = $results->merge($genreBooks);
            }

            // Books by same author
            if ($results->count() < $limit && $book->author) {
                $authorBooks = Book::query()
                    ->where('id', '!=', $book->id)
                    ->where('author', $book->author)
                    ->whereNotIn('id', $results->pluck('id'))
                    ->inRandomOrder()
                    ->limit($limit - $results->count())
                    ->get();
                $results = $results->merge($authorBooks);
            }

            return $results->take($limit);
        });
    }

    // Get trending/popular books
    public function getTrending(int $limit = 6): Collection
    {
        $cacheKey = 'trending_books';
        
        return Cache::remember($cacheKey, 3600, function () use ($limit) {
            return Book::query()
                ->withCount('owners')
                ->has('owners')
                ->orderBy('owners_count', 'desc')
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();
        });
    }
}
