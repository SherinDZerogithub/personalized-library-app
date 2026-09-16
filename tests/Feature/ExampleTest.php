<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use App\Http\Helpers\LibraryHelper;
use App\Services\RecommendationService;
use Database\Seeders\GenreSeeder;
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

    public function test_first_time_users_see_a_guided_onboarding_state(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Start your first book')
            ->assertSee('Add a book in seconds')
            ->assertSee('Welcome to Leaf');
    }

    public function test_genres_can_be_seeded_repeatedly_and_render_as_an_interactive_cloud(): void
    {
        $this->seed(GenreSeeder::class);
        $this->seed(GenreSeeder::class);

        $this->assertSame(34, Genre::count());
        $this->get('/')
            ->assertOk()
            ->assertSee('Find your next world')
            ->assertSee('Show Art &amp; Design books in your collection', false)
            ->assertSee(route('library.index', ['genre' => 'art-design']), false);
    }

    public function test_a_book_can_be_added_and_updated(): void
    {
        $this->post('/books', [
            'title' => 'A Test Book',
            'author' => 'A. Writer',
            'genre' => 'Fiction',
            'page_count' => 100,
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
            'current_page' => 100,
            'rating' => 5,
            'notes' => 'Loved it.',
        ])->assertRedirect();
        $this->assertDatabaseHas('book_user', [
            'book_id' => $book->id,
            'status' => 'owned',
            'rating' => 5,
        ]);
    }

    public function test_moving_an_incomplete_book_to_owned_does_not_mark_it_finished(): void
    {
        $book = Book::create(['title' => 'Still Reading', 'page_count' => 500]);
        $this->reader->books()->attach($book, [
            'status' => 'reading',
            'current_page' => 120,
        ]);

        $this->patch("/books/{$book->id}", [
            'status' => 'owned',
            'current_page' => 120,
        ])->assertRedirect();

        $libraryBook = $this->reader->books()->findOrFail($book->id);
        $this->assertSame('owned', $libraryBook->pivot->status);
        $this->assertNull($libraryBook->pivot->finished_at);
        $this->assertNull($libraryBook->pivot->rating);
        $this->assertSame(0, $this->reader->readBooks()->count());

        $this->patch("/books/{$book->id}/rate", ['rating' => 5])
            ->assertSessionHas('error');
    }

    public function test_finishing_the_last_page_marks_a_book_finished(): void
    {
        $book = Book::create(['title' => 'Finished Book', 'page_count' => 500]);
        $this->reader->books()->attach($book, [
            'status' => 'reading',
            'current_page' => 499,
        ]);

        $this->patch("/books/{$book->id}", [
            'status' => 'owned',
            'current_page' => 500,
        ])->assertRedirect();

        $libraryBook = $this->reader->books()->findOrFail($book->id);
        $this->assertNotNull($libraryBook->pivot->finished_at);
        $this->assertSame(1, $this->reader->readBooks()->count());
    }

    public function test_moving_a_finished_book_back_to_reading_clears_its_completion_date(): void
    {
        $book = Book::create(['title' => 'Read Again', 'page_count' => 500]);
        $this->reader->books()->attach($book, [
            'status' => 'owned',
            'current_page' => 500,
            'finished_at' => now(),
        ]);

        $this->patch("/books/{$book->id}", [
            'status' => 'reading',
            'current_page' => 500,
        ])->assertRedirect();

        $libraryBook = $this->reader->books()->findOrFail($book->id);
        $this->assertSame('reading', $libraryBook->pivot->status);
        $this->assertNull($libraryBook->pivot->finished_at);
        $this->assertSame(0, $this->reader->readBooks()->count());
    }

    public function test_reading_stats_use_independent_relation_queries(): void
    {
        $finished = Book::create(['title' => 'Finished']);
        $reading = Book::create(['title' => 'Reading', 'page_count' => 100]);
        $wishlist = Book::create(['title' => 'Wishlist']);
        $this->reader->books()->attach($finished, ['status' => 'owned', 'finished_at' => now()]);
        $this->reader->books()->attach($reading, ['status' => 'reading', 'current_page' => 25]);
        $this->reader->books()->attach($wishlist, ['status' => 'wishlist']);

        $stats = LibraryHelper::getUserReadingStats($this->reader);

        $this->assertSame(3, $stats['total']);
        $this->assertSame(1, $stats['finished']);
        $this->assertSame(1, $stats['reading']);
        $this->assertSame(1, $stats['wishlist']);
        $this->assertSame(25, $stats['pages_read']);
    }

    public function test_re_adding_the_same_title_and_author_reuses_the_existing_book(): void
    {
        $this->post('/books', [
            'title' => 'Duplicate Book',
            'author' => 'Same Author',
            'genre' => 'Fiction',
            'status' => 'wishlist',
        ])->assertRedirect();

        $this->post('/books', [
            'title' => 'Duplicate Book',
            'author' => 'Same Author',
            'genre' => 'Fiction',
            'status' => 'reading',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(1, Book::where('title', 'Duplicate Book')->count());
        $this->assertDatabaseHas('book_user', [
            'book_id' => Book::where('title', 'Duplicate Book')->value('id'),
            'user_id' => $this->reader->id,
            'status' => 'reading',
        ]);
    }

    public function test_a_user_cannot_update_or_delete_a_book_they_do_not_own(): void
    {
        $otherUser = User::factory()->create();
        $book = Book::create(['title' => 'Someone Else Book']);
        $otherUser->books()->attach($book, ['status' => 'owned']);

        $this->patch("/books/{$book->id}", [
            'status' => 'wishlist',
        ])->assertForbidden();

        $this->delete("/books/{$book->id}")->assertForbidden();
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
            ->assertDontSee('detail-rating-5');
    }

    public function test_page_fields_are_limited_to_books_being_read(): void
    {
        $reading = Book::create(['title' => 'Reading Book', 'page_count' => 200]);
        $owned = Book::create(['title' => 'Owned Book', 'page_count' => 300]);
        $this->reader->books()->attach($reading, ['status' => 'reading', 'current_page' => 25]);
        $this->reader->books()->attach($owned, ['status' => 'owned']);

        $library = $this->get('/')->assertOk();
        $library->assertDontSee('name="page_count"', false);
        $library->assertSee('data-reading-fields', false);
        $library->assertSee('hidden >Current page', false);

        $this->get("/books/{$owned->id}")
            ->assertOk()
            ->assertSee('hidden >', false)
            ->assertDontSee('300 pages');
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
        $this->get("/books/{$book->id}")
            ->assertOk()
            ->assertSee($book->title)
            ->assertSee('About this book')
            ->assertSee('No description is available for this edition.');
    }

    public function test_homepage_surfaces_related_readers_and_their_books(): void
    {
        $sharedBook = Book::create(['title' => 'A Shared Favorite']);
        $otherBook = Book::create(['title' => 'A Reader Recommendation']);
        $otherReader = User::factory()->create(['name' => 'Maya Reader']);

        $this->reader->books()->attach($sharedBook, ['status' => 'owned']);
        $otherReader->books()->attach($sharedBook, ['status' => 'owned']);
        $otherReader->books()->attach($otherBook, ['status' => 'reading']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Readers with tastes like yours')
            ->assertSee('Maya Reader')
            ->assertSee('1 shared book')
            ->assertSee('A Reader Recommendation')
            ->assertSee(route('profile.show', $otherReader), false)
            ->assertSee(route('profile.follow', $otherReader), false);
    }

    public function test_book_details_show_other_readers_with_profile_and_follow_actions(): void
    {
        $book = Book::create(['title' => 'The Community Book']);
        $otherReader = User::factory()->create(['name' => 'Noah Books']);
        $this->reader->books()->attach($book, ['status' => 'reading']);
        $otherReader->books()->attach($book, ['status' => 'owned']);

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Readers who have this book')
            ->assertSee('Noah Books')
            ->assertSee(route('profile.show', $otherReader), false)
            ->assertSee(route('profile.follow', $otherReader), false);

        $this->post(route('profile.follow', $otherReader))->assertRedirect();
        $this->assertDatabaseHas('user_follower', [
            'user_id' => $otherReader->id,
            'follower_id' => $this->reader->id,
        ]);

        $this->get(route('books.show', $book))->assertSee('Following');
    }

    public function test_a_reader_cannot_follow_themselves(): void
    {
        $this->post(route('profile.follow', $this->reader))->assertUnprocessable();
        $this->assertDatabaseCount('user_follower', 0);
    }

    public function test_book_details_render_api_description_html_as_clean_text(): void
    {
        $book = Book::create([
            'title' => 'Formatted Description',
            'description' => '<b>A bold opening.</b><br><br>An <i>interesting</i> ending &amp; more.',
        ]);
        $this->reader->books()->attach($book, ['status' => 'wishlist']);

        $this->get("/books/{$book->id}")
            ->assertOk()
            ->assertSee('A bold opening. An interesting ending &amp; more.', false)
            ->assertDontSee('&lt;b&gt;', false)
            ->assertDontSee('&lt;br&gt;', false);
    }

    public function test_book_details_show_genres_as_separate_pills(): void
    {
        $book = Book::create([
            'title' => 'Multi Genre Details',
            'genre' => 'Fantasy, Adventure',
        ]);
        $fantasy = Genre::findOrCreateByName('Fantasy');
        $adventure = Genre::findOrCreateByName('Adventure');
        $book->genres()->attach([
            $fantasy->id => ['primary' => true],
            $adventure->id => ['primary' => false],
        ]);
        $this->reader->books()->attach($book, ['status' => 'wishlist']);

        $this->get("/books/{$book->id}")
            ->assertOk()
            ->assertSee('<span class="pill"', false)
            ->assertSee('Fantasy')
            ->assertSee('Adventure')
            ->assertDontSee('>Fantasy, Adventure</span>', false);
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

    public function test_selected_google_book_saves_complete_metadata_and_survives_refresh(): void
    {
        Http::fake([
            'www.googleapis.com/books/v1/volumes/complete-123*' => Http::response([
                'id' => 'complete-123',
                'volumeInfo' => [
                    'title' => 'Complete Remote Book',
                    'authors' => ['API Author'],
                    'description' => '<b>A complete description.</b>',
                    'pageCount' => 412,
                    'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => '9781234567890']],
                ],
            ]),
        ]);

        $this->post('/books', [
            'title' => 'Complete Remote Book',
            'google_books_id' => 'complete-123',
            'status' => 'wishlist',
        ])->assertRedirect();

        $book = Book::where('google_books_id', 'complete-123')->firstOrFail();
        $this->assertSame('A complete description.', $book->description);
        $this->assertSame(412, $book->page_count);

        $this->get("/books/{$book->id}")
            ->assertOk()
            ->assertSee('A complete description.');
    }

    public function test_reimport_repairs_missing_metadata_without_duplicate_books(): void
    {
        $book = Book::create([
            'title' => 'Partial Book',
            'google_books_id' => 'partial-123',
        ]);

        Http::fake([
            'www.googleapis.com/books/v1/volumes/partial-123*' => Http::response([
                'id' => 'partial-123',
                'volumeInfo' => [
                    'title' => 'Partial Book',
                    'description' => 'Now complete.',
                    'pageCount' => 225,
                ],
            ]),
        ]);

        $this->post('/books/import', [
            'google_books_id' => 'partial-123',
            'status' => 'reading',
        ])->assertRedirect('/');

        $this->assertSame(1, Book::where('google_books_id', 'partial-123')->count());
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'description' => 'Now complete.',
            'page_count' => 225,
        ]);
        $this->assertDatabaseHas('book_user', [
            'user_id' => $this->reader->id,
            'book_id' => $book->id,
            'status' => 'reading',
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
                        'categories' => ['Fantasy', 'Young Adult'],
                    ],
                ]],
            ]),
        ]);

        $this->getJson('/books/metadata?title=Suggested')
            ->assertOk()
            ->assertJsonPath('books.0.author', 'Right Author')
            ->assertJsonPath('books.0.isbn', '9781234567890')
            ->assertJsonPath('books.0.genre', 'Fantasy, Young Adult')
            ->assertJsonPath('books.0.genres.0', 'Fantasy')
            ->assertJsonPath('books.0.genres.1', 'Young Adult');

        Http::assertSent(fn($request) => $request['q'] === 'intitle:Suggested');
    }

    public function test_google_taxonomy_paths_are_split_into_useful_genres(): void
    {
        Http::fake([
            'www.googleapis.com/books/v1/volumes*' => Http::response([
                'items' => [[
                    'id' => 'taxonomy-123',
                    'volumeInfo' => [
                        'title' => 'Halloween Family Story',
                        'categories' => [
                            'Juvenile Fiction / Family / General',
                            'Juvenile Fiction / Holidays & Celebrations / Halloween',
                        ],
                    ],
                ]],
            ]),
        ]);

        $this->getJson('/books/metadata?title=Halloween')
            ->assertOk()
            ->assertJsonPath('books.0.genres', [
                'Juvenile Fiction',
                'Family',
                'Holidays & Celebrations',
                'Halloween',
            ])
            ->assertJsonPath(
                'books.0.genre',
                'Juvenile Fiction, Family, Holidays & Celebrations, Halloween'
            );
    }

    public function test_google_books_search_excludes_mature_and_adult_only_results(): void
    {
        Http::fake([
            'www.googleapis.com/books/v1/volumes*' => Http::response([
                'items' => [
                    [
                        'id' => 'mature-123',
                        'volumeInfo' => [
                            'title' => 'Mature Result',
                            'maturityRating' => 'MATURE',
                            'categories' => ['Fiction'],
                        ],
                    ],
                    [
                        'id' => 'adult-subject-123',
                        'volumeInfo' => [
                            'title' => 'Adult Subject Result',
                            'maturityRating' => 'NOT_MATURE',
                            'categories' => ['Fiction / Erotica'],
                        ],
                    ],
                    [
                        'id' => 'safe-123',
                        'volumeInfo' => [
                            'title' => 'Safe Result',
                            'maturityRating' => 'NOT_MATURE',
                            'categories' => ['Juvenile Fiction'],
                        ],
                    ],
                ],
            ]),
        ]);

        $this->getJson('/books/metadata?title=Result')
            ->assertOk()
            ->assertJsonCount(1, 'books')
            ->assertJsonPath('books.0.title', 'Safe Result');

        Http::assertSent(
            fn($request) =>
            $request['maxAllowedMaturityRating'] === 'not-mature'
                && $request['printType'] === 'books'
        );
    }

    public function test_a_mature_google_volume_cannot_be_opened_or_imported(): void
    {
        Http::fake([
            'www.googleapis.com/books/v1/volumes/mature-volume*' => Http::response([
                'id' => 'mature-volume',
                'volumeInfo' => [
                    'title' => 'Blocked Mature Book',
                    'maturityRating' => 'MATURE',
                ],
            ]),
        ]);

        $this->get('/discover/mature-volume')->assertNotFound();
        $this->post('/books/import', [
            'google_books_id' => 'mature-volume',
            'status' => 'wishlist',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseMissing('books', ['google_books_id' => 'mature-volume']);
    }

    public function test_all_extracted_genres_are_linked_to_an_imported_book(): void
    {
        Http::fake([
            'www.googleapis.com/books/v1/volumes/multi-genre*' => Http::response([
                'id' => 'multi-genre',
                'volumeInfo' => [
                    'title' => 'Many Worlds',
                    'authors' => ['Genre Author'],
                    'categories' => ['Fantasy', 'Young Adult', 'Adventure'],
                ],
            ]),
        ]);

        $this->post('/books/import', [
            'google_books_id' => 'multi-genre',
            'status' => 'wishlist',
        ])->assertRedirect('/');

        $book = Book::where('google_books_id', 'multi-genre')->firstOrFail();
        $this->assertSame(
            ['Fantasy', 'Young Adult', 'Adventure'],
            $book->genres()->orderBy('book_genre.id')->pluck('name')->all()
        );
        $this->assertSame('Fantasy, Young Adult, Adventure', $book->genre);
        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $book->genres()->where('name', 'Fantasy')->firstOrFail()->id,
            'primary' => true,
        ]);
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

        Http::assertSent(fn($request) => $request['q'] === 'subject:Fantasy');
    }

    public function test_discovery_rejects_google_results_from_unrelated_genres(): void
    {
        Cache::flush();
        Http::fake([
            'www.googleapis.com/books/v1/volumes*' => Http::response([
                'items' => [
                    [
                        'id' => 'unrelated-criticism',
                        'volumeInfo' => [
                            'title' => 'Unrelated Criticism',
                            'categories' => ['Literary Criticism'],
                        ],
                    ],
                    [
                        'id' => 'matching-halloween',
                        'volumeInfo' => [
                            'title' => 'A Matching Halloween Story',
                            'categories' => ['Juvenile Fiction / Holidays & Celebrations / Halloween'],
                        ],
                    ],
                ],
            ]),
        ]);

        $book = Book::create([
            'title' => 'My Halloween Book',
            'genre' => 'Juvenile Fiction / Holidays & Celebrations / Halloween',
        ]);
        $this->reader->books()->attach($book, ['status' => 'reading']);

        $response = $this->get('/')->assertOk();
        $response->assertSee('A Matching Halloween Story');
        $response->assertDontSee('Unrelated Criticism');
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
        ])->assertForbidden();

        $this->assertDatabaseHas('book_user', [
            'user_id' => $other->id,
            'book_id' => $privateBook->id,
            'status' => 'reading',
            'notes' => 'Private notes',
        ]);
    }

    public function test_logging_in_as_different_users_keeps_their_libraries_isolated(): void
    {
        $first = User::factory()->create(['password' => 'password123']);
        $second = User::factory()->create(['password' => 'password123']);
        $firstBook = Book::create(['title' => 'First User Only']);
        $secondBook = Book::create(['title' => 'Second User Only']);
        $first->books()->attach($firstBook, ['status' => 'owned']);
        $second->books()->attach($secondBook, ['status' => 'reading']);

        auth()->logout();
        $this->post('/login', [
            'email' => $first->email,
            'password' => 'password123',
        ])->assertRedirect('/');
        $this->get('/')
            ->assertSee('id="book-' . $firstBook->id . '"', false)
            ->assertDontSee('id="book-' . $secondBook->id . '"', false);

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'email' => $second->email,
            'password' => 'password123',
        ])->assertRedirect('/');
        $this->get('/')
            ->assertSee('id="book-' . $secondBook->id . '"', false)
            ->assertDontSee('id="book-' . $firstBook->id . '"', false);
    }

    public function test_cached_genre_recommendations_are_isolated_by_user(): void
    {
        $genre = Genre::create([
            'name' => 'Cache Test',
            'slug' => 'cache-test',
            'icon' => 'C',
            'color' => '#123456',
        ]);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $firstBook = Book::create(['title' => 'Owned By First']);
        $secondBook = Book::create(['title' => 'Owned By Second']);
        $firstBook->genres()->attach($genre, ['primary' => true]);
        $secondBook->genres()->attach($genre, ['primary' => true]);
        $first->books()->attach($firstBook);
        $second->books()->attach($secondBook);

        $service = app(RecommendationService::class);
        $this->actingAs($first);
        $this->assertSame([$secondBook->id], $service->forGenre($genre)->pluck('id')->all());

        $this->actingAs($second);
        $this->assertSame([$firstBook->id], $service->forGenre($genre)->pluck('id')->all());
    }
}
