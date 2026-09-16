<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed genres before creating the demo catalogue.
        $this->call(GenreSeeder::class);

        $user = User::firstOrCreate(['email' => 'reader@leaf.local'], [
            'name' => 'Alex Reader', 'password' => 'local-library',
        ]);
        $catalog = [
            ['The Midnight Library', 'Matt Haig', 'Fiction', 2020],
            ['Atomic Habits', 'James Clear', 'Self Development', 2018],
            ['The Alchemist', 'Paulo Coelho', 'Fiction', 1988],
            ['Braiding Sweetgrass', 'Robin Wall Kimmerer', 'Nature', 2013],
            ['Project Hail Mary', 'Andy Weir', 'Science Fiction', 2021],
            ['The Creative Act', 'Rick Rubin', 'Creativity', 2023],
            ['Tomorrow, and Tomorrow, and Tomorrow', 'Gabrielle Zevin', 'Fiction', 2022],
        ];
        foreach ($catalog as [$title, $author, $genre, $year]) {
            Book::firstOrCreate(['title' => $title], compact('author', 'genre') + ['published_year' => $year]);
        }
        $books = Book::take(3)->get();
        foreach ($books as $i => $book) {
            $user->books()->syncWithoutDetaching([$book->id => [
                'status' => ['reading', 'finished', 'want_to_read'][$i],
                'rating' => $i === 1 ? 5 : null,
            ]]);
        }
    }
}
