<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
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
     * Get user's reading progress stats
     */
    public function getReadingStatsAttribute(): array
    {
        $totalBooks = $this->books()->count();
        $finishedBooks = $this->books()->wherePivot('status', 'owned')->count();
        $readingNow = $this->books()->wherePivot('status', 'reading')->count();
        $wishlist = $this->books()->wherePivot('status', 'wishlist')->count();

        // Average rating for books user has rated
        $ratedBooks = $this->books()->wherePivotNotNull('rating')->get();
        $avgRating = $ratedBooks->isNotEmpty()
            ? round($ratedBooks->avg('pivot.rating'), 1)
            : 0;

        // Pages read
        $pagesRead = $this->books()
            ->wherePivotNotNull('current_page')
            ->get()
            ->sum('pivot.current_page');

        return [
            'total' => $totalBooks,
            'finished' => $finishedBooks,
            'reading' => $readingNow,
            'wishlist' => $wishlist,
            'avg_rating' => $avgRating,
            'pages_read' => $pagesRead,
        ];
    }

    /**
     * Get user's favorite genres based on ratings
     */
    public function getFavoriteGenresAttribute(): Collection
    {
        return $this->books()
            ->wherePivotNotNull('rating')
            ->wherePivot('rating', '>=', 4)
            ->whereHas('genres')
            ->with('genres')
            ->get()
            ->pluck('genres')
            ->flatten()
            ->map(fn($genre) => [
                'name' => $genre->name,
                'icon' => $genre->icon,
                'color' => $genre->color,
                'count' => 1,
            ])
            ->groupBy('name')
            ->map(fn($group) => [
                'name' => $group->first()['name'],
                'icon' => $group->first()['icon'],
                'color' => $group->first()['color'],
                'count' => $group->sum('count'),
            ])
            ->sortByDesc('count')
            ->take(5)
            ->values();
    }

    /**
     * Get user's reading moods
     */
    public function getReadingMoodsAttribute(): Collection
    {
        return collect([
            'thoughtful' => $this->books()->whereNotNull('mood')->where('mood', 'thoughtful')->count(),
            'exciting' => $this->books()->whereNotNull('mood')->where('mood', 'exciting')->count(),
            'cozy' => $this->books()->whereNotNull('mood')->where('mood', 'cozy')->count(),
            'emotional' => $this->books()->whereNotNull('mood')->where('mood', 'emotional')->count(),
            'inspiring' => $this->books()->whereNotNull('mood')->where('mood', 'inspiring')->count(),
        ])->filter(fn($count) => $count > 0);
    }
}
