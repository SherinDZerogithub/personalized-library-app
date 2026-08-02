<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $pathGenres = DB::table('genres')
            ->where('name', 'like', '%/%')
            ->get();

        foreach ($pathGenres as $pathGenre) {
            $parts = collect(preg_split('/\s*\/\s*/', $pathGenre->name, -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn (string $name) => trim($name))
                ->reject(fn (string $name) => mb_strtolower($name) === 'general')
                ->unique(fn (string $name) => mb_strtolower($name))
                ->values();

            if ($parts->isEmpty()) {
                continue;
            }

            $links = DB::table('book_genre')
                ->where('genre_id', $pathGenre->id)
                ->get();

            foreach ($links as $link) {
                foreach ($parts as $index => $name) {
                    $genreId = $this->genreId($name);
                    DB::table('book_genre')->insertOrIgnore([
                        'book_id' => $link->book_id,
                        'genre_id' => $genreId,
                        'primary' => (bool) $link->primary && $index === 0,
                        'created_at' => $link->created_at,
                        'updated_at' => now(),
                    ]);

                    if ($link->primary && $index === 0) {
                        DB::table('book_genre')
                            ->where('book_id', $link->book_id)
                            ->where('genre_id', $genreId)
                            ->update(['primary' => true, 'updated_at' => now()]);
                    }
                }
            }

            $bookIds = $links->pluck('book_id')->unique();
            DB::table('book_genre')->where('genre_id', $pathGenre->id)->delete();
            DB::table('genres')->where('id', $pathGenre->id)->delete();

            foreach ($bookIds as $bookId) {
                $genreLabel = DB::table('book_genre')
                    ->join('genres', 'genres.id', '=', 'book_genre.genre_id')
                    ->where('book_genre.book_id', $bookId)
                    ->orderByDesc('book_genre.primary')
                    ->orderBy('book_genre.id')
                    ->pluck('genres.name')
                    ->unique()
                    ->implode(', ');

                DB::table('books')->where('id', $bookId)->update([
                    'genre' => $genreLabel !== '' ? $genreLabel : null,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Normalized genre paths cannot be reconstructed without losing information.
    }

    private function genreId(string $name): int
    {
        $existing = DB::table('genres')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->value('id');

        if ($existing) {
            return (int) $existing;
        }

        $baseSlug = Str::slug($name) ?: 'genre';
        $slug = $baseSlug;
        $suffix = 2;
        while (DB::table('genres')->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return (int) DB::table('genres')->insertGetId([
            'name' => $name,
            'slug' => $slug,
            'color' => $this->colorForName($name),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function colorForName(string $name): string
    {
        $palette = [
            '#b45309', '#be123c', '#a21caf', '#6d28d9',
            '#4338ca', '#0369a1', '#0f766e', '#15803d',
        ];

        return $palette[abs(crc32(mb_strtolower($name))) % count($palette)];
    }
};
