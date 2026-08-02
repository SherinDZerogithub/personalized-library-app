<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Genre extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'color',
        'description',
    ];

    /**
     * Google Books sometimes returns audience/subject labels that should not
     * become browsing genres in a personal library.
     */
    public static function isAllowedName(string $name): bool
    {
        return ! in_array(mb_strtolower(trim($name)), [
            'dating & sex',
            'erotica',
            'erotic literature',
            'pornography',
            'sex instruction',
        ], true);
    }

    public static function findOrCreateByName(string $name): self
    {
        $name = trim($name);
        $existing = static::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
        if ($existing) {
            return $existing;
        }

        $baseSlug = Str::slug($name) ?: 'genre';
        $slug = $baseSlug;
        $suffix = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return static::create([
            'name' => $name,
            'slug' => $slug,
            'color' => static::colorForName($name),
        ]);
    }

    public static function colorForName(string $name): string
    {
        $palette = [
            '#b45309', '#be123c', '#a21caf', '#6d28d9',
            '#4338ca', '#0369a1', '#0f766e', '#15803d',
        ];

        return $palette[abs(crc32(mb_strtolower($name))) % count($palette)];
    }

    /**
     * Get all books that belong to this genre
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'book_genre')
            ->withPivot('primary')
            ->withTimestamps();
    }

    /**
     * Get primary books for this genre
     */
    public function primaryBooks()
    {
        return $this->books()->wherePivot('primary', true);
    }

    /**
     * URL-friendly slug
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
