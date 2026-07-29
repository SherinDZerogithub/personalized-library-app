<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/')->assertOk()->assertSee('Your library');
    }

    public function test_a_book_can_be_added_and_updated(): void
    {
        $this->post('/books', [
            'title' => 'A Test Book',
            'author' => 'A. Writer',
            'genre' => 'Fiction',
            'status' => 'reading',
        ])->assertRedirect();

        $book = Book::where('title', 'A Test Book')->firstOrFail();
        $reader = User::where('email', 'reader@leaf.local')->firstOrFail();
        $this->assertDatabaseHas('book_user', [
            'book_id' => $book->id,
            'user_id' => $reader->id,
            'status' => 'reading',
        ]);

        $this->patch("/books/{$book->id}", [
            'status' => 'owned',
            'rating' => 5,
            'notes' => 'Loved it.',
        ])->assertRedirect();
        $this->assertDatabaseHas('book_user', [
            'book_id' => $book->id,
            'status' => 'owned',
            'rating' => 5,
        ]);
    }

    public function test_trending_and_book_details_are_available(): void
    {
        $book = Book::create(['title' => 'Community Favorite', 'author' => 'A. Reader']);
        $reader = User::factory()->create();
        $reader->books()->attach($book, ['status' => 'owned']);

        $this->get('/')->assertOk()->assertSee('Popular in the community')->assertSee($book->title);
        $this->get("/books/{$book->id}")->assertOk()->assertSee($book->title);
    }

    public function test_google_books_can_be_searched_and_imported(): void
    {
        Http::fake([
            'www.googleapis.com/books/v1/volumes/volume-123*' => Http::response([
                'id' => 'volume-123',
                'volumeInfo' => [
                    'title' => 'Remote Book',
                    'authors' => ['API Author'],
                    'pageCount' => 320,
                ],
            ]),
            'www.googleapis.com/books/v1/volumes*' => Http::response([
                'items' => [[
                    'id' => 'volume-123',
                    'volumeInfo' => [
                        'title' => 'Remote Book',
                        'authors' => ['API Author'],
                        'pageCount' => 320,
                    ],
                ]],
            ]),
        ]);

        $this->get('/search?q=remote')->assertOk()->assertSee('Remote Book');
        $this->post('/books/import', [
            'google_books_id' => 'volume-123',
            'status' => 'reading',
        ])->assertRedirect('/');

        $this->assertDatabaseHas('books', [
            'google_books_id' => 'volume-123',
            'page_count' => 320,
        ]);
    }

    public function test_book_metadata_can_be_suggested_from_a_title(): void
    {
        Http::fake([
            'www.googleapis.com/books/v1/volumes*' => Http::response([
                'items' => [[
                    'id' => 'volume-456',
                    'volumeInfo' => [
                        'title' => 'The Suggested Book',
                        'authors' => ['Right Author'],
                        'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => '9781234567890']],
                    ],
                ]],
            ]),
        ]);

        $this->getJson('/books/metadata?title=Suggested')
            ->assertOk()
            ->assertJsonPath('books.0.author', 'Right Author')
            ->assertJsonPath('books.0.isbn', '9781234567890');

        Http::assertSent(fn ($request) => $request['q'] === 'intitle:Suggested');
    }

    public function test_recommendations_are_discovered_from_saved_genres(): void
    {
        Cache::flush();
        Http::fake([
            'www.googleapis.com/books/v1/volumes*' => Http::response([
                'items' => [[
                    'id' => 'recommended-123',
                    'volumeInfo' => [
                        'title' => 'A New Fantasy Read',
                        'authors' => ['New Author'],
                        'categories' => ['Fantasy'],
                    ],
                ]],
            ]),
        ]);

        $book = Book::create(['title' => 'My Fantasy Book', 'author' => 'Known Author', 'genre' => 'Fantasy']);
        $reader = User::factory()->create(['email' => 'reader@leaf.local']);
        $reader->books()->attach($book, ['status' => 'owned']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Books you may enjoy')
            ->assertSee('A New Fantasy Read')
            ->assertSee('Add to wishlist');

        Http::assertSent(fn ($request) => $request['q'] === 'subject:Fantasy');
    }
}
