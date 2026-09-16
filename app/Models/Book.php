<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Scout\Searchable;

class Book extends Model
{
    use HasFactory, Searchable;
     /**
     * The status options for a book
     */
    public const STATUSES = [
     // Define the possible statuses for a book
     // left side is the internal value saved in the database, right side is the display value with emoji 

        'want_to_read' => 'Want to Read',
        'reading' => 'Currently Reading',
        'finished' => 'Finished',
        'paused' => 'Paused',
        'dnf' => 'DNF',
    ];

    protected $fillable = [
        'title',
        'author',
        'isbn',
        'genre',
        'description',
        'cover_url',
        'publisher',
        'published_year',
        'page_count',
        'google_books_id',
        'metadata_fetched_at',
        'mood',
        'themes',
    ];

    protected $casts = [
        'published_year' => 'integer',
        'page_count' => 'integer',
        'metadata_fetched_at' => 'datetime',
        'themes' => 'array',
    ];

    /**
     * Get all users who own this book
     */
    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['status', 'rating', 'notes', 'current_page', 'started_at', 'finished_at', 'last_accessed_at', 'completion_percentage'])
            ->withTimestamps();
    }

    /**
     * Get all genres for this book (multi-genre support)
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'book_genre')
            ->withPivot('primary')
            ->withTimestamps();
    }

    /**
     * Get the primary genre for this book
     */
    public function primaryGenre()
    {
        return $this->genres()->wherePivot('primary', true)->first() ?? $this->genres()->first();
    }

    /**
     * Get genre names as array for searching
     */
    public function getGenreNamesAttribute(): array
    {
        return $this->genres->pluck('name')->toArray();
    }

    /**
     * Return API descriptions as safe, readable plain text.
     */
    public function getPlainDescriptionAttribute(): ?string
    {
        if (!$this->description) {
            return null;
        }

        $withSpacing = preg_replace('/<\s*br\s*\/?\s*>|<\/\s*p\s*>/i', ' ', $this->description);
        $plainText = html_entity_decode(strip_tags($withSpacing), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plainText = trim(preg_replace('/\s+/u', ' ', $plainText) ?? '');

        return $plainText !== '' ? $plainText : null;
    }

    /**
     * Update the primary genre
     */
    public function setPrimaryGenre(int $genreId): void
    {
        if (!$this->genres()->whereKey($genreId)->exists()) {
            return;
        }

        // Remove primary from all genres
        $this->genres()->updateExistingPivot($this->genres->pluck('id')->toArray(), ['primary' => false]);

        // Set primary for the specified genre
        $this->genres()->updateExistingPivot($genreId, ['primary' => true]);
    }

    /**
     * Scout search array
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'genres' => $this->genreNames,
            'description' => $this->description,
            'published_year' => $this->published_year,
            'mood' => $this->mood,
            'themes' => $this->themes,
        ];
    }

    /**
     * Get reading progress (for current user)
     */
    public function getReadingProgressAttribute(): ?float
    {
        $pivot = $this->pivot;
        if (!$pivot) {
            return null;
        }

        // A paused book is still an in-progress book: keep its saved place and
        // progress available so the reader can resume where they stopped.
        if (!in_array($pivot->status, ['reading', 'paused'], true) || !$this->page_count) {
            return null;
        }

        $progress = round((($pivot->current_page ?? 0) / $this->page_count) * 100);

        return (float) min(100, max(0, $progress));
    }

    /**
     * Get color tone for UI based on primary genre
     */
    public function getColorToneAttribute(): string
    {
        $genre = $this->primaryGenre();
        return $genre ? $genre->color : '#6b7280';
    }

    /**
     * Get icon for UI based on primary genre
     */
    public function getIconAttribute(): string
    {
        $genre = $this->primaryGenre();
        return $genre ? $genre->icon : '📖';
    }
    
}
