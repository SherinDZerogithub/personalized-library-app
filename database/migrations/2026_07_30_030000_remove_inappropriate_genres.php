<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $names = [
            'dating & sex',
            'erotica',
            'erotic literature',
            'pornography',
            'sex instruction',
        ];

        $genreIds = DB::table('genres')
            ->whereIn(DB::raw('LOWER(name)'), $names)
            ->pluck('id');

        DB::table('book_genre')->whereIn('genre_id', $genreIds)->delete();
        DB::table('genres')->whereIn('id', $genreIds)->delete();
    }

    public function down(): void
    {
        // Removed API-generated genres cannot be restored reliably.
    }
};
