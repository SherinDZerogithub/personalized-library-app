<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

final readonly class RecommendationService
{
    public function __construct(private BookMetadataService $metadata) {}

    /**
     * Get personalized recommendations for a user
     * Uses multi-factor analysis: genres, authors, moods, themes, ratings, and reading patterns
     */
    public function forUser(User $user, int $limit = 6): Collection
    {
        $cacheKey = "recommendations_v3_{$user->id}_{$limit}";

        return Cache::remember($cacheKey, 3600, function () use ($user, $limit) {
            $ownedIds = $user->books()->pluck('books.id')->toArray();

            // Get user's favorite genres (from highly rated books)
            $favoriteGenres = $user->books()
                ->wherePivotNotNull('rating')
                ->wherePivot('rating', '>=', 4)
                ->whereHas('genres')
                ->with('genres')
                ->get()
                ->pluck('genres')
                ->flatten()
                ->map(fn($genre) => [
                    'id' => $genre->id,
                    'name' => $genre->name,
                    'count' => 1,
                ])
                ->groupBy('id')
                ->map(fn($group) => [
                    'id' => $group->first()['id'],
                    'name' => $group->first()['name'],
                    'count' => $group->sum('count'),
                ])
                ->sortByDesc('count')
                ->pluck('name')
                ->take(3)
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

            // Get user's mood preferences
            $moodPreferences = $user->books()
                ->whereNotNull('mood')
                ->pluck('mood')
                ->countBy()
                ->sortDesc()
                ->take(2)
                ->keys()
                ->toArray();

            $recommendations = collect();

            // Priority 1: Books from favorite genres with high ownership count
            if (!empty($favoriteGenres) && $recommendations->count() < $limit) {
                $genreBooks = Book::query()
                    ->whereNotIn('id', $ownedIds)
                    ->whereHas('genres', function ($query) use ($favoriteGenres) {
                        $query->whereIn('genres.name', $favoriteGenres);
                    })
                    ->withCount('owners')
                    ->with('genres')
                    ->orderByDesc('owners_count')
                    ->inRandomOrder()
                    ->limit(min($limit, $limit - $recommendations->count()))
                    ->get();
                $recommendations = $recommendations->merge($genreBooks);
            }

            // Priority 2: Books from favorite authors
            if ($recommendations->count() < $limit && !empty($favoriteAuthors)) {
                $authorBooks = Book::query()
                    ->withCount('owners')
                    ->whereNotIn('id', $ownedIds)
                    ->whereIn('author', $favoriteAuthors)
                    ->whereNotIn('id', $recommendations->pluck('id'))
                    ->with('genres')
                    ->inRandomOrder()
                    ->limit(min($limit, $limit - $recommendations->count()))
                    ->get();
                $recommendations = $recommendations->merge($authorBooks);
            }

            // Priority 3: Books matching user's mood preferences
            if ($recommendations->count() < $limit && !empty($moodPreferences)) {
                $moodBooks = Book::query()
                    ->whereNotIn('id', $ownedIds)
                    ->whereIn('mood', $moodPreferences)
                    ->whereNotIn('id', $recommendations->pluck('id'))
                    ->with('genres')
                    ->withCount('owners')
                    ->orderByDesc('owners_count')
                    ->inRandomOrder()
                    ->limit(min($limit, $limit - $recommendations->count()))
                    ->get();
                $recommendations = $recommendations->merge($moodBooks);
            }

            // Priority 4: Popular books as fallback
            if ($recommendations->count() < $limit) {
                $popularBooks = Book::query()
                    ->with('genres')
                    ->withCount('owners')
                    ->whereNotIn('id', $ownedIds)
                    ->whereNotIn('id', $recommendations->pluck('id'))
                    ->has('owners')
                    ->orderByDesc('owners_count')
                    ->orderBy('created_at', 'desc')
                    ->limit(min($limit, $limit - $recommendations->count()))
                    ->get();
                $recommendations = $recommendations->merge($popularBooks);
            }

            return $recommendations->take($limit);
        });
    }

    /**
     * Discover new books based on user's current library
     * Uses Google Books API to find similar books
     */
    public function discoverForUser(User $user, int $limit = 6): Collection
    {
        $cacheKey = "discovery_recommendations_v4_{$user->id}_{$limit}";

        return Cache::remember($cacheKey, 3600, function () use ($user, $limit) {
            $libraryBooks = $user->books()
                ->with('genres:id,name')
                ->orderByPivot('created_at', 'desc')
                ->get(['books.id', 'title', 'author', 'genre', 'isbn', 'google_books_id']);

            $genres = $libraryBooks
                ->flatMap(function (Book $book): array {
                    $names = $book->genres->pluck('name')->all();

                    return $this->normalizedGenres($names !== [] ? $names : [$book->genre]);
                })
                ->countBy()
                ->sortDesc()
                ->keys()
                ->take(4)
                ->values();
            if ($genres->isEmpty()) {
                return collect();
            }

            $ownedGoogleIds = $libraryBooks->pluck('google_books_id')->filter()->all();
            $ownedIsbns = $libraryBooks->pluck('isbn')->filter()->all();
            $ownedTitles = $libraryBooks->pluck('title')->map(fn($title) => mb_strtolower($title))->all();

            try {
                $suggestions = $genres
                    ->flatMap(fn($genre) => $this->metadata->searchBooks('subject:' . $genre, 8));
            } catch (\Throwable $exception) {
                Log::warning('Book discovery recommendations failed', [
                    'message' => $exception->getMessage(),
                ]);

                return collect();
            }

            return $suggestions
                ->map(function (array $book) use ($genres): array {
                    $bookGenres = $this->normalizedGenres($book['genres'] ?? [$book['genre'] ?? null]);
                    $preferredGenres = $genres
                        ->map(fn (string $genre) => mb_strtolower($genre))
                        ->all();
                    $book['genre_match_score'] = count(array_intersect(
                        $preferredGenres,
                        array_map('mb_strtolower', $bookGenres),
                    ));

                    return $book;
                })
                ->filter(fn (array $book) => $book['genre_match_score'] > 0)
                ->reject(
                    fn($book) =>
                    in_array($book['google_books_id'], $ownedGoogleIds, true)
                        || ($book['isbn'] && in_array($book['isbn'], $ownedIsbns, true))
                        || in_array(mb_strtolower($book['title']), $ownedTitles, true)
                )
                ->unique('google_books_id')
                ->sortByDesc('genre_match_score')
                ->take($limit)
                ->map(fn (array $book) => collect($book)->except('genre_match_score')->all())
                ->values();
        });
    }

    /**
     * Convert Google category paths and legacy comma lists into useful genres.
     *
     * @param array<int, mixed> $genres
     * @return array<int, string>
     */
    private function normalizedGenres(array $genres): array
    {
        return collect($genres)
            ->filter(fn ($genre) => is_string($genre) && trim($genre) !== '')
            ->flatMap(fn (string $genre) => preg_split('/\s*[,\/]\s*/', $genre, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $genre) => trim($genre))
            ->reject(fn (string $genre) => mb_strtolower($genre) === 'general')
            ->unique(fn (string $genre) => mb_strtolower($genre))
            ->values()
            ->all();
    }

    /**
     * Get personalized recommendations based on a specific book
     * Enhanced with mood and theme matching
     */
    public function similarToBook(Book $book, int $limit = 4): Collection
    {
        $cacheKey = "similar_books_v3_{$book->id}_{$limit}";

        return Cache::remember($cacheKey, 3600, function () use ($book, $limit) {
            $results = collect();
            $ownedIds = [];

            // Books with same primary genre
            if ($primaryGenre = $book->primaryGenre()) {
                $genreBooks = Book::query()
                    ->withCount('owners')
                    ->where('id', '!=', $book->id)
                    ->whereHas('genres', function ($query) use ($primaryGenre) {
                        $query->where('genres.id', $primaryGenre->id);
                    })
                    ->whereNotIn('id', $ownedIds)
                    ->inRandomOrder()
                    ->limit(min(2, $limit))
                    ->get();
                $results = $results->merge($genreBooks);
                $ownedIds = array_merge($ownedIds, $genreBooks->pluck('id')->toArray());
            }

            // Books by same author
            if ($results->count() < $limit && $book->author) {
                $authorBooks = Book::query()
                    ->withCount('owners')
                    ->where('id', '!=', $book->id)
                    ->where('author', $book->author)
                    ->whereNotIn('id', $ownedIds)
                    ->inRandomOrder()
                    ->limit(min(2, $limit - $results->count()))
                    ->get();
                $results = $results->merge($authorBooks);
                $ownedIds = array_merge($ownedIds, $authorBooks->pluck('id')->toArray());
            }

            // Books with same mood
            if ($results->count() < $limit && $book->mood) {
                $moodBooks = Book::query()
                    ->withCount('owners')
                    ->where('id', '!=', $book->id)
                    ->where('mood', $book->mood)
                    ->whereNotIn('id', $ownedIds)
                    ->inRandomOrder()
                    ->limit(min(1, $limit - $results->count()))
                    ->get();
                $results = $results->merge($moodBooks);
                $ownedIds = array_merge($ownedIds, $moodBooks->pluck('id')->toArray());
            }

            // Books with similar themes
            if ($results->count() < $limit && $book->themes && !empty($book->themes)) {
                $themeBooks = Book::query()
                    ->withCount('owners')
                    ->where('id', '!=', $book->id)
                    ->whereJsonContains('themes', $book->themes[0])
                    ->whereNotIn('id', $ownedIds)
                    ->inRandomOrder()
                    ->limit(min(1, $limit - $results->count()))
                    ->get();
                $results = $results->merge($themeBooks);
            }

            return $results->take($limit);
        });
    }

    /**
     * Get trending/popular books
     */
    public function getTrending(int $limit = 6): Collection
    {
        $cacheKey = "trending_books_v2_{$limit}";

        return Cache::remember($cacheKey, 3600, function () use ($limit) {
            return Book::query()
                ->withCount('owners')
                ->has('owners')
                ->orderByDesc('owners_count')
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get recommendations for a specific genre
     */
    public function forGenre(Genre $genre, int $limit = 8): Collection
    {
        $user = Auth::user();
        $userCacheKey = $user instanceof User ? (string) $user->id : 'guest';
        $cacheKey = "genre_recommendations_v2_{$genre->id}_{$userCacheKey}_{$limit}";

        return Cache::remember($cacheKey, 3600, function () use ($genre, $limit, $user) {
            return Book::query()
                ->whereHas('genres', function ($query) use ($genre) {
                    $query->where('genres.id', $genre->id)
                        ->orWhere('book_genre.primary', true);
                })
                ->withCount('owners')
                ->when($user instanceof User, function ($query) use ($user) {
                    $query->whereNotIn('id', $user->books()->pluck('books.id')->toArray());
                })
                ->orderByDesc('owners_count')
                ->inRandomOrder()
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get user-specific recommendations based on their current read
     */
    public function basedOnCurrentlyReading(User $user, int $limit = 4): Collection
    {
        $currentlyReading = $user->books()
            ->wherePivot('status', 'reading')
            ->latest('pivot.updated_at')
            ->first();

        if (!$currentlyReading) {
            return collect();
        }

        return $this->similarToBook($currentlyReading, $limit);
    }

    /**
     * Get "Because you liked X" recommendations
     */
    public function becauseYouLiked(Book $book, int $limit = 4): Collection
    {
        return collect()
            ->merge($this->similarToBook($book, $limit))
            ->take($limit);
    }
}
