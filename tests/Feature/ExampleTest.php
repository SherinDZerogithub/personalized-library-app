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

    private User $reader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reader = User::factory()->create();
        $this->actingAs($this->reader);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        auth()->logout();

        $this->get('/')->assertRedirect('/login');
        $this->post('/books', [])->assertRedirect('/login');
    }

    public function test_a_user_can_register_and_log_out(): void
    {
        auth()->logout();

        $this->post('/register', [
            'name' => 'New Reader',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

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
        $this->get('/')->assertSee(route('books.show', $book));
        $this->assertDatabaseHas('book_user', [
            'book_id' => $book->id,
            'user_id' => $this->reader->id,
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

    public function test_reading_progress_and_new_controls_are_rendered(): void
    {
        $book = Book::create(['title' => 'Progress Book', 'page_count' => 200]);
        $this->reader->books()->attach($book, [
            'status' => 'reading',
            'current_page' => 50,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('50 of 200 pages · 25%')
            ->assertSee('data-view-btn="shelf"', false)
            ->assertSee('data-surprise-me', false)
            ->assertSee('Clear rating');

        $this->get("/books/{$book->id}")
            ->assertOk()
            ->assertSee('50 of 200 pages · 25%')
            ->assertSee('detail-rating-5');
    }

    public function test_reading_progress_is_clamped_and_inverse_pivot_loads_current_page(): void
    {
        $book = Book::create(['title' => 'Inverse Progress Book', 'page_count' => 100]);
        $this->reader->books()->attach($book, [
            'status' => 'reading',
            'current_page' => 150,
        ]);

        $ownedBook = $this->reader->books()->findOrFail($book->id);
        $owner = $book->owners()->findOrFail($this->reader->id);

        $this->assertSame(100.0, $ownedBook->reading_progress);
        $this->assertSame(150, $owner->pivot->current_page);
    }

    public function test_trending_and_book_details_are_available(): void
    {
        $book = Book::create(['title' => 'Community Favorite', 'author' => 'A. Reader']);
        $this->reader->books()->attach($book, ['status' => 'owned']);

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
        $this->reader->books()->attach($book, ['status' => 'owned']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Books you may enjoy')
            ->assertSee('A New Fantasy Read')
            ->assertSee('Add to wishlist');

        Http::assertSent(fn ($request) => $request['q'] === 'subject:Fantasy');
    }

    public function test_a_discovered_book_has_a_details_page(): void
    {
        Http::fake([
            'www.googleapis.com/books/v1/volumes/preview-123*' => Http::response([
                'id' => 'preview-123',
                'volumeInfo' => [
                    'title' => 'Preview This Book',
                    'authors' => ['Preview Author'],
                    'description' => 'A useful description of the recommended book.',
                    'pageCount' => 240,
                ],
            ]),
        ]);

        $this->get('/discover/preview-123')
            ->assertOk()
            ->assertSee('Preview This Book')
            ->assertSee('A useful description of the recommended book.')
            ->assertSee('Add to my library');
    }

    public function test_each_users_library_is_isolated(): void
    {
        $other = User::factory()->create();
        $privateBook = Book::create(['title' => 'Private Shelf Book']);
        $other->books()->attach($privateBook, ['status' => 'reading', 'notes' => 'Private notes']);

        $this->get('/')->assertSee('<strong>0</strong><span>All books</span>', false);
        $this->assertDatabaseMissing('book_user', [
            'user_id' => $this->reader->id,
            'book_id' => $privateBook->id,
        ]);
        $this->patch("/books/{$privateBook->id}", [
            'status' => 'owned',
            'notes' => 'Changed by another user',
        ])->assertNotFound();

        $this->assertDatabaseHas('book_user', [
            'user_id' => $other->id,
            'book_id' => $privateBook->id,
            'status' => 'reading',
            'notes' => 'Private notes',
        ]);
    }
}
