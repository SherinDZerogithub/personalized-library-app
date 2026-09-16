<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use App\Services\BookMetadataService;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(Request $request, RecommendationService $recommendations): View
    {
        $reader = $this->reader();
        $query = $reader->books()->with('genres')->withCount('owners')->orderByPivot('created_at', 'desc');
                                                                   // array keys -extract only these values from the request and check if they are in the array keys of Book::STATUSES               
        if ($request->filled('status') && in_array($request->status, array_keys(\App\Models\Book::STATUSES)))  {
            $query->wherePivot('status', $request->status);
        }
        $activeGenre = null;
        if ($request->filled('genre')) {
            $activeGenre = Genre::query()->where('slug', (string) $request->string('genre'))->first();
            if ($activeGenre) {
                $query->whereHas('genres', fn($genreQuery) => $genreQuery->whereKey($activeGenre->id));
            }
        }

        $counts = $reader->books()->selectRaw('book_user.status, count(*) as total')
            ->groupBy('book_user.status')->pluck('total', 'status');

        $readerBookIds = $reader->books()->pluck('books.id');
        $readerGenreIds = $reader->books()
            ->join('book_genre', 'books.id', '=', 'book_genre.book_id')
            ->distinct()
            ->pluck('book_genre.genre_id');

        $relatedReaders = User::query()
            ->whereKeyNot($reader->id)
            ->where(function ($users) use ($readerBookIds, $readerGenreIds): void {
                $users->when($readerBookIds->isNotEmpty(), fn($query) => $query
                    ->whereHas('books', fn($books) => $books->whereKey($readerBookIds)));

                if ($readerGenreIds->isNotEmpty()) {
                    $method = $readerBookIds->isNotEmpty() ? 'orWhereHas' : 'whereHas';
                    $users->{$method}('books.genres', fn($genres) => $genres->whereKey($readerGenreIds));
                }
            })
            ->with(['books' => fn($books) => $books->with('genres')->latest('book_user.updated_at')->limit(3)])
            ->withCount([
                'books',
                'books as shared_books_count' => fn($books) => $books->whereKey($readerBookIds),
            ])
            ->orderByDesc('shared_books_count')
            ->orderByDesc('books_count')
            ->limit(4)
            ->get();

        $followingIds = $reader->following()->pluck('users.id');

        return view('library', [
            'reader' => $reader,
            'books' => $query->get(),
            'wishlistBooks' => $reader->books()
            // pivot means the intermediate table that connects users and books, which is typically named book_user in this case. The wherePivot method allows filtering based on columns in that pivot table.
            // The wherePivot('status', 'want_to_read') condition filters the books to only those that the user has marked as "want to read" in their library.
            // The get(['books.id']) part specifies that only the id column from the books table should be retrieved, which is more efficient than fetching all columns.
            // The map function transforms the collection of Book models into an array of associative arrays, each containing the book's id and a URL to view the book's details. The route('books.show', $book) generates a URL for the book's detail page based on its id.
                ->wherePivot('status', 'want_to_read')
                ->get(['books.id'])
                ->map(fn(Book $book): array => [
                    'id' => $book->id,
                    'url' => route('books.show', $book),
                ])
                ->values(),
            'recommendations' => $recommendations->forUser($reader),
            'discoverRecommendations' => $recommendations->discoverForUser($reader),
            'trending' => $recommendations->getTrending(4),
            'relatedReaders' => $relatedReaders,
            'followingIds' => $followingIds,
            'counts' => $counts,
            'activeGenre' => $activeGenre,
            'genres' => Genre::query()
                ->whereNotIn('name', [
                    'Dating & Sex',
                    'Erotica',
                    'Erotic Literature',
                    'Pornography',
                    'Sex Instruction',
                ])
                ->withCount('books')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request, BookMetadataService $metadata): RedirectResponse
    {
        // Validate the incoming request data. The validation rules ensure that the provided data meets certain criteria before proceeding with further processing.
        // pivoted data is the data that is stored in the pivot table (book_user) that connects users and books. The status field is validated to ensure it is one of the allowed values defined in the Book::STATUSES constant. This prevents invalid statuses from being stored in the database.
        // The title field is required if the isbn field is not provided, ensuring that at least one of these identifiers is present for the book.
        // is this where they store the books that newly entered? answer: yes, this is where the books are stored in the database after validation and processing. The store method handles the creation or updating of book records based on the provided data, including fetching metadata from external sources if necessary.
        $data = $request->validate([
            'title' => ['required_without:isbn', 'nullable', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'genre' => ['nullable', 'string', 'max:1000'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'published_year' => ['nullable', 'integer', 'between:1000,' . (date('Y') + 1)],
            'google_books_id' => ['nullable', 'string', 'max:255'],
            'cover_url' => ['nullable', 'url', 'max:2000'],
            'page_count' => ['nullable', 'integer', 'min:1'],
            // The status field is validated to ensure it is one of the allowed values defined in the Book::STATUSES constant. This prevents invalid statuses from being stored in the database.
            'status' => ['required', 'in:want_to_read,reading,finished,paused,dnf'],
        ]);

        $status = $data['status'];
        unset($data['status']);
        $reader = $this->reader();

        if (!empty($data['google_books_id'])) {
            $found = $metadata->findByGoogleId($data['google_books_id']);
            if ($found === null) {
                return back()->withInput()->withErrors([
                    'google_books_id' => 'The selected book details could not be refreshed. Please try again.',
                ]);
            }
            // Merge the found metadata with the provided data, giving priority to non-null and non-empty values from the request. This ensures that any additional information provided by the user is preserved while still enriching the book record with metadata from Google Books.
            $data = array_merge($found, array_filter($data, fn($value) => $value !== null && $value !== ''));
        } elseif (!empty($data['isbn'])) {
            // If the Google Books ID is not provided but an ISBN is, attempt to fetch metadata based on the ISBN. This allows users to add books using either identifier, enhancing flexibility in how books can be added to the library.
            $found = $metadata->findByIsbn($data['isbn']);
            if ($found === null) {
                // If no book is found for the provided ISBN, return the user back to the form with an error message. This informs the user that the ISBN they entered did not yield any results, prompting them to check the ISBN or provide additional information.
                return back()->withInput()->withErrors(['isbn' => 'No book was found for that ISBN.']);
            }
            $data = array_merge($found, array_filter($data, fn($value) => $value !== null && $value !== ''));
        }
        // The following block of code handles the creation or updating of the book record in the database. It first checks if a book with the provided Google Books ID or ISBN already exists. If it does, it updates that record; if not, it attempts to find a matching book based on the title and author. If no match is found, a new book record is created. This ensures that duplicate entries are avoided and that existing records are enriched with any new information provided by the user.
        $book = !empty($data['google_books_id'])
            ? Book::updateOrCreate(['google_books_id' => $data['google_books_id']], $data)
            : (!empty($data['isbn'])
                ? Book::updateOrCreate(['isbn' => $data['isbn']], $data)
                : $this->findMatchingBook($data) ?? Book::create($data));

        $book->fill(array_filter($data, fn($value) => $value !== null && $value !== ''));
        $book->save();
        $this->syncGenres($book, $data['genres'] ?? $data['genre'] ?? null);

        // Check if the book is already in the user's library. If it is, we update its status; if not, we add it to the library with the specified status. The syncWithoutDetaching method is used to add or update the pivot table entry without removing any existing entries for other books. This ensures that the user's library remains intact while allowing for updates to individual book statuses.
        $existingEntry = $reader->books()->whereKey($book->id)->first();
        $alreadyOwned = $existingEntry !== null;
        $reader->books()->syncWithoutDetaching([
            $book->id => $this->initialStatusPivotData($status, $existingEntry?->pivot->started_at),
        ]);
        Cache::flush();

        $message = $alreadyOwned
            ? "“{$book->title}” was already in your library. We updated its status to {$this->statusLabel($status)}."
            : "“{$book->title}” was added to your library.";

        return back()->with('success', $message);
    }

    public function metadata(Request $request, BookMetadataService $metadata): JsonResponse
    {
        // Validate the incoming request data. The validation rules ensure that the provided data meets certain criteria before proceeding with further processing.
        // Qestion: what wa in the update validaition field if this is validation again: answer: The validation rules in the update method are similar to those in the metadata method, but they are tailored to the specific requirements of updating an existing book record. In the update method, the status field is required and must be one of the allowed values defined in the Book::STATUSES constant. The rating field is optional but must be an integer between 1 and 5 if provided. The notes field is optional and can be a string with a maximum length of 2000 characters. The current_page field is optional but must be an integer between 0 and the book's page count if provided. These rules ensure that any updates to a book's details are valid and consistent with the application's data model.
        // Q: so what is in this method Answer: The metadata method is responsible for fetching book metadata based on user input, such as title, author, genre, publisher, or published year. It validates the incoming request data to ensure that at least one of these fields is provided and meets the specified criteria. After validation, it constructs a search query using the provided field and value, along with appropriate qualifiers for the Google Books API. The method then attempts to fetch matching book metadata from the external service. If successful, it returns a JSON response containing the found books; if not, it logs a warning and returns an error message in the JSON response. This method allows users to search for books and retrieve relevant metadata to add to their library.
        $data = $request->validate([
            'field' => ['nullable', 'in:title,author,genre,publisher,published_year'],
            'value' => ['required_without:title', 'nullable', 'string', 'min:2', 'max:255'],
            'title' => ['required_without:value', 'nullable', 'string', 'min:2', 'max:255'],
        ]);

        $field = $data['field'] ?? 'title';
        $value = $data['value'] ?? $data['title'];
        $qualifiers = [
            'title' => 'intitle:',
            'author' => 'inauthor:',
            'genre' => 'subject:',
            'publisher' => 'inpublisher:',
            'published_year' => '',
        ];

        try {
            return response()->json([
                'books' => $metadata->searchBooks($qualifiers[$field] . $value, 8),
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Book metadata lookup failed', [
                'field' => $field,
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => 'Book details could not be fetched right now.',
                'books' => [],
            ], 503);
        }
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:want_to_read,reading,finished,paused,dnf'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'current_page' => ['nullable', 'integer', 'min:0', 'max:' . ($book->page_count ?? PHP_INT_MAX)],
        ]);

        $reader = $this->reader();
        $this->authorize('update', $book);
        $libraryBook = $reader->books()->whereKey($book->id)->firstOrFail();

        $hasReachedLastPage = $book->page_count !== null
            && array_key_exists('current_page', $data)
            && $data['current_page'] !== null
            && $data['current_page'] >= $book->page_count;

        if ($hasReachedLastPage) {
            $data['status'] = 'finished';
        }

        // Paused means the reader has started this book and intends to resume.
        // Preserve the current page for both Reading and Paused states.
        if (in_array($data['status'], ['reading', 'paused'], true) && !$libraryBook->pivot->started_at) {
            $data['started_at'] = now();
        }
        if ($data['status'] === 'finished' && !$libraryBook->pivot->finished_at) {
            $data['finished_at'] = now();
        }

        if (array_key_exists('rating', $data) && !$libraryBook->pivot->finished_at && !isset($data['finished_at'])) {
            unset($data['rating']);
        }

        $reader->books()->updateExistingPivot($book->id, $data);
        Cache::flush();

        return back()->with('success', 'Your reading details were saved.');
    }

    /**
     * Rate a book.
     */
    public function rate(Request $request, Book $book): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
        ]);

        $reader = $this->reader();
        $this->authorize('update', $book);

        $libraryBook = $reader->books()->whereKey($book->id)->firstOrFail();

        if ($libraryBook->pivot->finished_at) {
            $reader->books()->updateExistingPivot($book->id, ['rating' => $data['rating']]);
            Cache::flush();
            return back()->with('success', 'Your rating for "' . $book->title . '" has been saved.');
        }

        return back()->with('error', 'You can only rate books you have finished.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        $reader = $this->reader();
        $this->authorize('delete', $book);
        $reader->books()->detach($book->id);
        Cache::flush();

        return redirect()->route('library.index')->with('success', 'Book removed from your library.');
    }

    public function addRecommendation(Book $book): RedirectResponse
    {
        $reader = $this->reader();
        $alreadyOwned = $reader->books()->whereKey($book->id)->exists();
        $reader->books()->syncWithoutDetaching([$book->id => ['status' => 'want_to_read']]);
        Cache::flush();

        $message = $alreadyOwned
            ? "“{$book->title}” is already in your library. We kept it on your want-to-read list."
            : "“{$book->title}” was added to your want-to-read list.";
        return back()->with('success', $message);
    }

    public function search(Request $request, BookMetadataService $metadata): View|RedirectResponse
    {
        $query = trim((string) $request->input('q'));
        if (mb_strlen($query) < 2) {
            return redirect()->route('library.index')->with('error', 'Please enter at least 2 characters to search.');
        }

        try {
            $reader = $this->reader();

            return view('search-results', [
                'query' => $query,
                'results' => $metadata->searchBooks($query, 8),
                'ownedGoogleIds' => $reader->books()->pluck('google_books_id')->filter()->all(),
                'reader' => $reader,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Book search failed', ['exception' => $exception]);

            return back()->with('error', 'Unable to search books. Please try again.');
        }
    }

    public function importFromSearch(Request $request, BookMetadataService $metadata): RedirectResponse
    {
        $data = $request->validate([
            'google_books_id' => ['required', 'string'],
            'status' => ['required', 'in:want_to_read,reading,finished,paused,dnf'],
        ]);

        $reader = $this->reader();
        $book = Book::where('google_books_id', $data['google_books_id'])->first();
        if (!$book) {
            $bookData = $metadata->findByGoogleId($data['google_books_id']);
            if ($bookData === null) {
                return back()->with('error', 'Could not fetch book details.');
            }
            $book = Book::create($bookData + ['metadata_fetched_at' => now()]);
            $this->syncGenres($book, $bookData['genres'] ?? $bookData['genre'] ?? null);
        } elseif (!$book->description || !$book->page_count) {
            $bookData = $metadata->findByGoogleId($data['google_books_id']);
            if ($bookData !== null) {
                $missingMetadata = collect($bookData)
                    ->except('genres')
                    ->filter(fn($value, $field) => ($book->{$field} === null || $book->{$field} === '') && $value !== null)
                    ->all();
                $book->fill($missingMetadata + ['metadata_fetched_at' => now()])->save();
                $this->syncGenres($book, $bookData['genres'] ?? $bookData['genre'] ?? null);
            }
        }

        $existingEntry = $reader->books()->whereKey($book->id)->first();
        $alreadyOwned = $existingEntry !== null;
        $reader->books()->syncWithoutDetaching([
            $book->id => $this->initialStatusPivotData($data['status'], $existingEntry?->pivot->started_at),
        ]);
        Cache::flush();

        $message = $alreadyOwned
            ? "“{$book->title}” was already in your library. We updated its status to {$this->statusLabel($data['status'])}."
            : "“{$book->title}” was added to your library.";

        return redirect()->route('library.index')->with('success', $message);
    }

    public function discoveryDetails(string $googleBooksId, BookMetadataService $metadata): View
    {
        $book = $metadata->findByGoogleId($googleBooksId);
        abort_if($book === null, 404);

        return view('discovery-details', [
            'book' => $book,
            'reader' => $this->reader(),
        ]);
    }

    public function getBookDetails(Book $book, RecommendationService $recommendations): View
    {
        $reader = $this->reader();
        $book->loadMissing([
            'genres',
            'owners' => fn($owners) => $owners
                ->whereKeyNot($reader->id)
                ->withCount('books')
                ->orderBy('name'),
        ])->loadCount('owners');
        $libraryBook = $reader->books()->whereKey($book->id)->first();

        return view('book-details', [
            'book' => $book,
            'isOwned' => $libraryBook !== null,
            'similarBooks' => $recommendations->similarToBook($book),
            'userStatus' => $libraryBook?->pivot->status,
            'userRating' => $libraryBook?->pivot->rating,
            'isFinished' => $libraryBook?->pivot->finished_at !== null,
            'currentPage' => $libraryBook?->pivot->current_page,
            'readingProgress' => $libraryBook?->reading_progress,
            'reader' => $reader,
            'followingIds' => $reader->following()->pluck('users.id'),
        ]);
    }

    private function reader(): User
    {
        $reader = Auth::user();
        abort_unless($reader instanceof User, 401);

        return $reader;
    }

    private function syncGenres(Book $book, array|string|null $genres): void
    {
        if (is_string($genres)) {
            $genres = preg_split('/\s*,\s*/', $genres, -1, PREG_SPLIT_NO_EMPTY);
        }

        $genres = collect($genres ?? [])
            ->filter(fn($genre) => is_string($genre) && trim($genre) !== '')
            ->map(fn(string $genre) => trim($genre))
            ->filter(fn(string $genre) => Genre::isAllowedName($genre))
            ->unique(fn(string $genre) => mb_strtolower($genre))
            ->values();

        if ($genres->isEmpty()) {
            return;
        }

        $genreIds = $genres->map(fn(string $name) => Genre::findOrCreateByName($name)->id);
        $book->genres()->sync(
            $genreIds->mapWithKeys(fn(int $id, int $index) => [$id => ['primary' => $index === 0]])->all()
        );
    }

    private function findMatchingBook(array $data): ?Book
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return null;
        }

        $query = Book::query()->whereRaw('LOWER(title) = ?', [mb_strtolower($title)]);

        if (!empty($data['author'])) {
            $query->whereRaw('LOWER(author) = ?', [mb_strtolower(trim((string) $data['author']))]);
        }

        return $query->first();
    }

    /**
     * New Reading and Paused entries have both been started. A paused entry can
     * therefore resume naturally, even when it was first added in that state.
     */
    private function initialStatusPivotData(string $status, mixed $startedAt = null): array
    {
        $data = ['status' => $status];

        if (in_array($status, ['reading', 'paused'], true) && !$startedAt) {
            $data['started_at'] = now();
        }

        return $data;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'want_to_read' => 'Want to Read',
            'reading' => 'Currently Reading',
            'finished' => 'Finished',
            'paused' => 'Paused',
            'dnf' => 'DNF',
            default => ucfirst($status),
        };
    }
}
