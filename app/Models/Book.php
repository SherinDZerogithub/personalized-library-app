<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Scout\Searchable;

class Book extends Model
{
    use HasFactory, Searchable;

    protected $fillable = [
        'title', 'author', 'isbn', 'genre', 'description', 'cover_url',
        'publisher', 'published_year', 'page_count', 'google_books_id', 'metadata_fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'page_count' => 'integer',
            'metadata_fetched_at' => 'datetime',
        ];
    }

    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['status', 'rating', 'notes', 'current_page', 'started_at', 'finished_at'])
            ->withTimestamps();
    }

    public function toSearchableArray(): array
    {
        return $this->only(['id', 'title', 'author', 'genre', 'description', 'published_year']);
    }

    // Get reading progress (for current user)
    public function getReadingProgressAttribute(): ?float
    {
        $pivot = $this->pivot;
        if (!$pivot || $pivot->status !== 'reading' || !$this->page_count) {
            return null;
        }

        $progress = round((($pivot->current_page ?? 0) / $this->page_count) * 100);

        return (float) min(100, max(0, $progress));
    }
}
