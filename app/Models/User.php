<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Http\Helpers\LibraryHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'latitude',
        'longitude',
        'reading_goal',
        'bio',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * Get all books owned by the user
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class)
            ->withPivot(['status', 'rating', 'notes', 'current_page', 'started_at', 'finished_at', 'last_accessed_at', 'completion_percentage'])
            ->withTimestamps();
    }

    /**
     * Get books the user has finished reading.
     */
    public function readBooks(): BelongsToMany
    {
        return $this->books()->wherePivotNotNull('finished_at');
    }

    /**
     * Get books the user is currently reading.
     */
    public function readingBooks(): BelongsToMany
    {
        return $this->books()->wherePivot('status', 'reading');
    }

    /** Get books on the user's want-to-read list. */
    public function wantToReadBooks(): BelongsToMany
    {
        return $this->books()->wherePivot('status', 'want_to_read');
    }

    /** Get books the user has paused. */
    public function pausedBooks(): BelongsToMany
    {
        return $this->books()->wherePivot('status', 'paused');
    }

    /** Get books the user did not finish. */
    public function dnfBooks(): BelongsToMany
    {
        return $this->books()->wherePivot('status', 'dnf');
    }

    /**
     * The users that this user is following.
     */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follower', 'follower_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * The users that follow this user.
     */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follower', 'user_id', 'follower_id')
            ->withTimestamps();
    }

    /**
     * Get user's reading progress stats
     */
    public function getReadingStatsAttribute(): array
    {
        // Eager load all books with pivot data to reduce N+1 queries
        $userBooks = $this->books()->get();

        $totalBooks = $userBooks->count();
        $finishedBooks = $userBooks->whereNotNull('pivot.finished_at')->count();
        $readingNow = $userBooks->where('pivot.status', 'reading')->count();
        $wantToRead = $userBooks->where('pivot.status', 'want_to_read')->count();
        $paused = $userBooks->where('pivot.status', 'paused')->count();
        $dnf = $userBooks->where('pivot.status', 'dnf')->count();

        // Average rating for books user has rated
        $ratedBooks = $userBooks->whereNotNull('pivot.rating');
        $avgRating = $ratedBooks->isNotEmpty()
            ? round($ratedBooks->avg('pivot.rating'), 1)
            : 0;

        // Total pages read across all books (sum of current_page for all entries)
        $pagesRead = $userBooks->sum('pivot.current_page');

        // Calculate completion rate from books explicitly marked as finished.
        $completionRate = $totalBooks > 0 ? round(($finishedBooks / $totalBooks) * 100, 1) : 0;

        // Calculate average pages per day for finished books
        $avgPagesPerDay = 0;
        $finishedAndDatedBooks = $userBooks->filter(function ($book) {
            return $book->pivot->started_at && $book->pivot->finished_at && $book->page_count;
        });

        if ($finishedAndDatedBooks->isNotEmpty()) {
            $totalDaysReading = 0;
            $totalFinishedPages = 0;

            foreach ($finishedAndDatedBooks as $book) {
                $startedAt = Carbon::parse($book->pivot->started_at);
                $finishedAt = Carbon::parse($book->pivot->finished_at);

                // Ensure finished_at is after started_at to avoid negative days
                if ($finishedAt->greaterThan($startedAt)) {
                    $days = $startedAt->diffInDays($finishedAt);
                    // Add 1 to days to include both start and end day, or adjust based on desired logic
                    $totalDaysReading += ($days > 0 ? $days : 1);
                    $totalFinishedPages += $book->page_count;
                }
            }

            if ($totalDaysReading > 0) {
                $avgPagesPerDay = round($totalFinishedPages / $totalDaysReading, 1);
            }
        }

        return [
            'total' => $totalBooks,
            'finished' => $finishedBooks,
            // New stat: Completion Rate
            'completion_rate' => $completionRate,
            'reading' => $readingNow,
            'want_to_read' => $wantToRead,
            'paused' => $paused,
            'dnf' => $dnf,
            'avg_rating' => $avgRating,
            'avg_pages_per_day' => $avgPagesPerDay,
            'pages_read' => $pagesRead,
        ];
    }

    /**
     * Get user's favorite genres based on ratings
     */
    public function getFavoriteGenresAttribute(): Collection
    {
        // Optimize by performing aggregation in the database for better performance
        return $this->books() // Start from the user's books
            ->wherePivotNotNull('rating')
            ->wherePivot('rating', '>=', 4) // Filter for highly-rated books
            ->join('book_genre', 'books.id', '=', 'book_genre.book_id') // Join with the pivot table
            ->join('genres', 'book_genre.genre_id', '=', 'genres.id') // Join with the genres table
            ->select(
                'genres.name',
                'genres.icon',
                'genres.color',
                \DB::raw('COUNT(genres.id) as count') // Count occurrences of each genre
            )
            // Group by all selected genre attributes to ensure distinct rows for counting
            ->groupBy('genres.id', 'genres.name', 'genres.icon', 'genres.color')
            ->orderByDesc('count')
            ->take(5)
            ->get(); // Execute the query and get the results
    }

    /**
     * Get user's reading moods
     */
    public function getReadingMoodsAttribute(): Collection
    {
        // Optimize by grouping moods in a single database query
        $moodCounts = $this->books()
            ->select('mood', \DB::raw('COUNT(*) as count'))
            ->whereNotNull('mood')
            ->groupBy('mood')
            ->pluck('count', 'mood'); // Get a key-value pair of mood => count

        // Define a default set of moods to ensure consistency, even if not present in user's books
        $allMoods = collect([
            'thoughtful' => $this->books()->whereNotNull('mood')->where('mood', 'thoughtful')->count(),
            'exciting' => $this->books()->whereNotNull('mood')->where('mood', 'exciting')->count(),
            'cozy' => $this->books()->whereNotNull('mood')->where('mood', 'cozy')->count(),
            'emotional' => $this->books()->whereNotNull('mood')->where('mood', 'emotional')->count(),
            'inspiring' => $this->books()->whereNotNull('mood')->where('mood', 'inspiring')->count(),
        ]);

        // Merge with actual counts, keeping only moods with counts > 0
        return $allMoods->merge($moodCounts)->filter(fn($count) => $count > 0);
    }

    /**
     * Get user's reading streak
     */
    public function getReadingStreakAttribute(): int
    {
        $dates = $this->books()
            ->wherePivotNotNull('last_accessed_at')
            ->get()
            ->pluck('pivot.last_accessed_at')
            ->map(fn($date) => Carbon::parse($date)->startOfDay())
            ->unique()
            ->sortDesc();

        if ($dates->isEmpty() || !$dates->first()->isToday() && !$dates->first()->isYesterday()) {
            return 0;
        }

        $streak = 0;
        $currentDate = now()->startOfDay();

        foreach ($dates as $date) {
            if ($date->equalTo($currentDate) || $date->equalTo($currentDate->copy()->subDay())) {
                if ($date->equalTo($currentDate->copy()->subDay())) {
                    $streak++;
                } else if ($streak === 0) {
                    $streak = 1;
                }
                $currentDate = $date;
            } else {
                break;
            }
        }

        return $streak;
    }

    /**
     * Get user's reading goal progress
     */
    public function getReadingGoalProgressAttribute(): array
    {
        return LibraryHelper::getReadingGoalProgress($this, $this->reading_goal ?: 24);
    }

    /**
     * Get data for the yearly reading progress chart.
     */
    public function getYearlyReadingProgressChartAttribute(): array
    {
        $finishedBooks = $this->readBooks()
            ->whereYear('book_user.finished_at', now()->year)
            ->selectRaw('MONTH(book_user.finished_at) as month, COUNT(*) as count')
            ->groupBy('month')
            ->pluck('count', 'month');

        $months = collect(range(1, 12))->mapWithKeys(function ($month) use ($finishedBooks) {
            // Use 'M' for three-letter month abbreviation, e.g., "Jan", "Feb"
            return [date('M', mktime(0, 0, 0, $month, 1)) => $finishedBooks->get($month, 0)];
        });

        return [
            'labels' => $months->keys(),
            'data' => $months->values(),
        ];
    }
}
