<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GenreSeeder extends Seeder
{
    public function run(): void
    {
        $genres = [
            // Fiction Genres
            ['name' => 'Literary Fiction', 'slug' => 'literary-fiction', 'icon' => '📖', 'color' => '#6b7280', 'description' => 'Serious fiction with literary merit'],
            ['name' => 'Mystery & Thriller', 'slug' => 'mystery-thriller', 'icon' => '🔍', 'color' => '#dc2626', 'description' => 'Suspense and crime stories'],
            ['name' => 'Science Fiction', 'slug' => 'science-fiction', 'icon' => '🚀', 'color' => '#7c3aed', 'description' => 'Futuristic and speculative stories'],
            ['name' => 'Fantasy', 'slug' => 'fantasy', 'icon' => '🧙', 'color' => '#9333ea', 'description' => 'Magic and supernatural worlds'],
            ['name' => 'Romance', 'slug' => 'romance', 'icon' => '💕', 'color' => '#ec4899', 'description' => 'Love and relationship stories'],
            ['name' => 'Horror', 'slug' => 'horror', 'icon' => '👻', 'color' => '#1f2937', 'description' => 'Scary and supernatural tales'],
            ['name' => 'Historical Fiction', 'slug' => 'historical-fiction', 'icon' => '🏛️', 'color' => '#92400e', 'description' => 'Stories set in historical periods'],
            ['name' => 'Action & Adventure', 'slug' => 'action-adventure', 'icon' => '⚔️', 'color' => '#ea580c', 'description' => 'Exciting adventures and action'],
            
            // Non-Fiction Genres
            ['name' => 'Biography & Memoir', 'slug' => 'biography-memoir', 'icon' => '👤', 'color' => '#059669', 'description' => 'Life stories and real accounts'],
            ['name' => 'Self-Help & Personal Growth', 'slug' => 'self-help', 'icon' => '🌱', 'color' => '#10b981', 'description' => 'Personal development and improvement'],
            ['name' => 'Psychology', 'slug' => 'psychology', 'icon' => '🧠', 'color' => '#8b5cf6', 'description' => 'Mind and behavior studies'],
            ['name' => 'Philosophy', 'slug' => 'philosophy', 'icon' => '💭', 'color' => '#6366f1', 'description' => 'Fundamental questions about existence'],
            ['name' => 'History', 'slug' => 'history', 'icon' => '📜', 'color' => '#78716c', 'description' => 'Historical accounts and analysis'],
            ['name' => 'Science & Nature', 'slug' => 'science-nature', 'icon' => '🔬', 'color' => '#0891b2', 'description' => 'Scientific discoveries and natural world'],
            ['name' => 'Business & Finance', 'slug' => 'business-finance', 'icon' => '💼', 'color' => '#2563eb', 'description' => 'Business and financial literature'],
            ['name' => 'Health & Wellness', 'slug' => 'health-wellness', 'icon' => '💪', 'color' => '#16a34a', 'description' => 'Physical and mental health'],
            
            // Specialized Genres
            ['name' => 'Young Adult', 'slug' => 'young-adult', 'icon' => '🌟', 'color' => '#f59e0b', 'description' => 'Fiction for young adults'],
            ['name' => 'Children\'s Books', 'slug' => 'childrens-books', 'icon' => '🎈', 'color' => '#fbbf24', 'description' => 'Books for children'],
            ['name' => 'Graphic Novels & Comics', 'slug' => 'graphic-novels', 'icon' => '📚', 'color' => '#64748b', 'description' => 'Visual storytelling'],
            ['name' => 'Poetry', 'slug' => 'poetry', 'icon' => '🎭', 'color' => '#be185d', 'description' => 'Poetic works and verse'],
            ['name' => 'Drama', 'slug' => 'drama', 'icon' => '🎪', 'color' => '#dc2626', 'description' => 'Dramatic works and plays'],
            ['name' => 'Humor & Comedy', 'slug' => 'humor-comedy', 'icon' => '😄', 'color' => '#eab308', 'description' => 'Funny and entertaining stories'],
            ['name' => 'Religion & Spirituality', 'slug' => 'religion-spirituality', 'icon' => '🕊️', 'color' => '#7c3aed', 'description' => 'Religious and spiritual texts'],
            ['name' => 'Travel & Adventure', 'slug' => 'travel-adventure', 'icon' => '✈️', 'color' => '#0284c7', 'description' => 'Travel accounts and guides'],
            ['name' => 'Cooking & Food', 'slug' => 'cooking-food', 'icon' => '🍳', 'color' => '#dc2626', 'description' => 'Recipes and food culture'],
            ['name' => 'True Crime', 'slug' => 'true-crime', 'icon' => '🚨', 'color' => '#7f1d1d', 'description' => 'Real crime stories and investigations'],
            ['name' => 'Art & Design', 'slug' => 'art-design', 'icon' => '🎨', 'color' => '#c026d3', 'description' => 'Art, design, and creativity'],
            ['name' => 'Music & Entertainment', 'slug' => 'music-entertainment', 'icon' => '🎵', 'color' => '#9333ea', 'description' => 'Music and entertainment industry'],
            ['name' => 'Sports & Recreation', 'slug' => 'sports-recreation', 'icon' => '⚽', 'color' => '#16a34a', 'description' => 'Sports and recreational activities'],
            ['name' => 'Technology & Computing', 'slug' => 'technology-computing', 'icon' => '💻', 'color' => '#2563eb', 'description' => 'Technology and programming'],
            ['name' => 'Education & Reference', 'slug' => 'education-reference', 'icon' => '📖', 'color' => '#4b5563', 'description' => 'Educational and reference materials'],
            ['name' => 'Parenting & Family', 'slug' => 'parenting-family', 'icon' => '👨‍👩‍👧', 'color' => '#ec4899', 'description' => 'Parenting and family guidance'],
            ['name' => 'Crafts & Hobbies', 'slug' => 'crafts-hobbies', 'icon' => '✂️', 'color' => '#d97706', 'description' => 'Crafts, DIY, and hobbies'],
            ['name' => 'Short Stories', 'slug' => 'short-stories', 'icon' => '📝', 'color' => '#64748b', 'description' => 'Collections of short fiction'],
        ];

        $now = now();
        $genres = array_map(
            fn (array $genre): array => $genre + ['created_at' => $now, 'updated_at' => $now],
            $genres
        );

        // Keep the seeder safe to run more than once.
        DB::table('genres')->upsert(
            $genres,
            ['slug'],
            ['name', 'icon', 'color', 'description', 'updated_at']
        );
    }
}
