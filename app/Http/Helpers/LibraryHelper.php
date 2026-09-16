<?php

namespace App\Http\Helpers;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class LibraryHelper
{
    /**
     * Get reading statistics for a user
     */
    public static function getUserReadingStats(User $user): array
    {
        return [
            // Each call starts with a new relation query. Reusing one relation here
            // accumulates the previous wherePivot constraints (e.g. owned AND reading).
            'total' => $user->books()->count(),
            'finished' => $user->books()->wherePivotNotNull('finished_at')->count(),
            'reading' => $user->books()->wherePivot('status', 'reading')->count(),
            'want_to_read' => $user->books()->wherePivot('status', 'want_to_read')->count(),
            'paused' => $user->books()->wherePivot('status', 'paused')->count(),
            'dnf' => $user->books()->wherePivot('status', 'dnf')->count(),
            'pages_read' => $user->books()->wherePivotNotNull('current_page')->sum('book_user.current_page'),
            'avg_rating' => $user->books()->wherePivotNotNull('rating')->avg('book_user.rating') ?? 0,
        ];
    }

    /**
     * Get user's favorite genres with counts
     */
    public static function getUserFavoriteGenres(User $user): array
    {
        return $user->books()
            ->wherePivotNotNull('rating')
            ->wherePivot('rating', '>=', 4)
            ->whereHas('genres')
            ->with('genres')
            ->get()
            ->pluck('genres')
            ->flatten()
            ->map(fn ($genre) => [
                'id' => $genre->id,
                'name' => $genre->name,
                'slug' => $genre->slug,
                'icon' => $genre->icon,
                'color' => $genre->color,
                'count' => 1,
            ])
            ->groupBy('name')
            ->map(fn ($group) => [
                'id' => $group->first()['id'],
                'name' => $group->first()['name'],
                'slug' => $group->first()['slug'],
                'icon' => $group->first()['icon'],
                'color' => $group->first()['color'],
                'count' => $group->sum('count'),
            ])
            ->sortByDesc('count')
            ->take(8)
            ->values()
            ->toArray();
    }

    /**
     * Get genre by slug
     */
    public static function getGenreBySlug(string $slug): ?Genre
    {
        return Genre::where('slug', $slug)->first();
    }

    /**
     * Get all genres formatted for UI
     */
    public static function getAllGenres(): array
    {
        return Genre::orderBy('name')->get()->map(fn ($genre) => [
            'id' => $genre->id,
            'name' => $genre->name,
            'slug' => $genre->slug,
            'icon' => $genre->icon,
            'color' => $genre->color,
        ])->toArray();
    }

    /**
     * Assign genres to a book
     */
    public static function assignGenresToBook(Book $book, array $genreIds): void
    {
        $book->genres()->detach();
        
        foreach ($genreIds as $index => $genreId) {
            $book->genres()->attach($genreId, ['primary' => $index === 0]);
        }
    }

    /**
     * Get books by genre
     */
    public static function getBooksByGenre(Genre $genre, int $limit = 12): array
    {
        $query = Book::whereHas('genres', function ($q) use ($genre) {
            $q->where('genres.id', $genre->id);
        });

        // If authenticated user is logged in, exclude their books
        if (Auth::check()) {
            $user = Auth::user();
            if ($user instanceof User) {
                $excludedIds = $user->books()->pluck('books.id')->toArray();
                $query->whereNotIn('books.id', $excludedIds);
            }
        }

        return $query
            ->withCount('owners')
            ->orderByDesc('owners_count')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get mood suggestions for books
     */
    public static function getMoodSuggestions(): array
    {
        return [
            'thoughtful' => [
                'name' => 'Thoughtful & Reflective',
                'emoji' => '💭',
                'color' => '#6366f1',
                'description' => 'Books that make you contemplate life',
            ],
            'exciting' => [
                'name' => 'Exciting & Thrilling',
                'emoji' => '⚡',
                'color' => '#dc2626',
                'description' => 'Fast-paced plots that keep you on the edge',
            ],
            'cozy' => [
                'name' => 'Cozy & Comforting',
                'emoji' => '☕',
                'color' => '#d97706',
                'description' => 'Warm, feel-good stories for relaxation',
            ],
            'emotional' => [
                'name' => 'Emotional & Moving',
                'emoji' => '💔',
                'color' => '#db2777',
                'description' => 'Deeply touching stories that stir feelings',
            ],
            'inspiring' => [
                'name' => 'Inspiring & Uplifting',
                'emoji' => '✨',
                'color' => '#16a34a',
                'description' => 'Motivational stories that lift your spirits',
            ],
        ];
    }

    /**
     * Get book recommendations based on mood
     */
    public static function getBooksByMood(string $mood, int $limit = 8): array
    {
        $query = Book::where('mood', $mood);

        if (Auth::check()) {
            $user = Auth::user();
            if ($user instanceof User) {
                $excludedIds = $user->books()->pluck('books.id')->toArray();
                $query->whereNotIn('id', $excludedIds);
            }
        }

        return $query
            ->inRandomOrder()
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get recently active users
     */
    public static function getActiveUsers(int $limit = 6): array
    {
        return User::whereHas('books', function ($query) {
            $query->wherePivot('last_accessed_at', '>=', now()->subDays(7));
        })
        ->withCount('books')
        ->orderByDesc('books_count')
        ->limit($limit)
        ->get()
            ->map(fn ($user) => [
                'name' => $user->name,
                'books_count' => $user->books_count,
                'initial' => strtoupper(substr($user->name, 0, 1)),
            ])
            ->toArray();
    }

    /**
     * Format duration for display
     */
    public static function formatReadingDuration(int $minutesRead, int $totalMinutes): array
    {
        $percentage = min(100, ($minutesRead / $totalMinutes) * 100);
        
        return [
            'percentage' => round($percentage),
            'minutes_read' => $minutesRead,
            'total_minutes' => $totalMinutes,
            'hours_read' => round($minutesRead / 60, 1),
            'remaining_minutes' => max(0, $totalMinutes - $minutesRead),
        ];
    }

    /**
     * Calculate reading streak
     */
    public static function calculateReadingStreak(User $user): int
    {
        $lastRead = $user->books()
            ->wherePivotNotNull('last_accessed_at')
            ->max('pivot.last_accessed_at');
        
        if (!$lastRead) {
            return 0;
        }

        $streak = 1;
        $currentDate = now()->startOfDay();
        $lastReadDate = \Carbon\Carbon::parse($lastRead)->startOfDay();

        while ($currentDate->diffInDays($lastReadDate) === $streak) {
            $streak++;
            $lastReadDate->subDay();
        }

        return max(0, $streak - 1);
    }

    /**
     * Get reading goal progress
     */
    public static function getReadingGoalProgress(User $user, int $goal): array
    {
        $finishedCount = $user->books()->wherePivotNotNull('finished_at')->count();
        $percentage = min(100, ($finishedCount / $goal) * 100);

        return [
            'finished' => $finishedCount,
            'goal' => $goal,
            'percentage' => round($percentage),
            'remaining' => max(0, $goal - $finishedCount),
            'on_track' => $finishedCount >= $goal * 0.84, // 84% of goal (time-based calculation needed)
        ];
    }

    /**
     * Get similar books for a book
     */
    public static function findSimilarBooks(Book $book, int $limit = 6): array
    {
        $similar = collect();
        $excludedIds = [$book->id];
        
        // Try primary genre first
        if ($primaryGenre = $book->primaryGenre()) {
            $genreBooks = Book::whereNotIn('id', $excludedIds)
                ->whereHas('genres', function ($q) use ($primaryGenre) {
                    $q->where('genres.id', $primaryGenre->id);
                })
                ->inRandomOrder()
                ->limit($limit)
                ->get();
            
            $similar = $similar->merge($genreBooks);
            $excludedIds = array_merge($excludedIds, $genreBooks->pluck('id')->toArray());
        }

        // Try same author
        if ($book->author && $similar->count() < $limit) {
            $authorBooks = Book::whereNotIn('id', $excludedIds)
                ->where('author', $book->author)
                ->inRandomOrder()
                ->limit($limit - $similar->count())
                ->get();
            
            $similar = $similar->merge($authorBooks);
            $excludedIds = array_merge($excludedIds, $authorBooks->pluck('id')->toArray());
        }

        // Try same mood
        if ($book->mood && $similar->count() < $limit) {
            $moodBooks = Book::whereNotIn('id', $excludedIds)
                ->where('mood', $book->mood)
                ->inRandomOrder()
                ->limit($limit - $similar->count())
                ->get();
            
            $similar = $similar->merge($moodBooks);
        }

        return $similar->take($limit)->map(fn ($b) => [
            'id' => $b->id,
            'title' => $b->title,
            'author' => $b->author,
            'cover_url' => $b->cover_url,
            'primary_genre' => $b->primaryGenre()?->name ?? null,
            'rating' => $b->owners()->avg('pivot.rating') ?? 0,
        ])->toArray();
    }

    /**
     * Search books with advanced filters
     */
    public static function searchBooks(array $filters = [], int $limit = 20): array
    {
        $query = Book::query();

        // Text search
        if (!empty($filters['q'])) {
            $searchTerm = $filters['q'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                  ->orWhere('author', 'like', "%{$searchTerm}%")
                  ->orWhere('description', 'like', "%{$searchTerm}%");
            });
        }

        // Genre filter
        if (!empty($filters['genre'])) {
            $genre = Genre::where('slug', $filters['genre'])->first();
            if ($genre) {
                $query->whereHas('genres', function ($q) use ($genre) {
                    $q->where('genres.id', $genre->id);
                });
            }
        }

        // Mood filter
        if (!empty($filters['mood'])) {
            $query->where('mood', $filters['mood']);
        }

        // Rating filter
        if (!empty($filters['min_rating'])) {
            $query->withAvg('owners as avg_rating', 'pivot.rating')
                  ->having('avg_rating', '>=', $filters['min_rating']);
        }

        // Year range
        if (!empty($filters['year_from'])) {
            $query->where('published_year', '>=', $filters['year_from']);
        }
        if (!empty($filters['year_to'])) {
            $query->where('published_year', '<=', $filters['year_to']);
        }

        return $query
            ->withCount('owners')
            ->orderByDesc('owners_count')
            ->limit($limit)
            ->get()
            ->map(fn ($book) => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'cover_url' => $book->cover_url,
                'genres' => $book->genres->pluck('name')->toArray(),
                'mood' => $book->mood,
                'published_year' => $book->published_year,
                'owners_count' => $book->owners_count,
            ])
            ->toArray();
    }
}
