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
        if ($request->filled('status') && in_array($request->status, ['owned', 'reading', 'wishlist'])) {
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
                ->wherePivot('status', 'wishlist')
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
            'status' => ['required', 'in:owned,reading,wishlist'],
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
            $data = array_merge($found, array_filter($data, fn($value) => $value !== null && $value !== ''));
        } elseif (!empty($data['isbn'])) {
            $found = $metadata->findByIsbn($data['isbn']);
            if ($found === null) {
                return back()->withInput()->withErrors(['isbn' => 'No book was found for that ISBN.']);
            }
            $data = array_merge($found, array_filter($data, fn($value) => $value !== null && $value !== ''));
        }

        $book = !empty($data['google_books_id'])
            ? Book::updateOrCreate(['google_books_id' => $data['google_books_id']], $data)
            : (!empty($data['isbn'])
                ? Book::updateOrCreate(['isbn' => $data['isbn']], $data)
                : $this->findMatchingBook($data) ?? Book::create($data));

        $book->fill(array_filter($data, fn($value) => $value !== null && $value !== ''));
        $book->save();
        $this->syncGenres($book, $data['genres'] ?? $data['genre'] ?? null);

        $alreadyOwned = $reader->books()->whereKey($book->id)->exists();
        $reader->books()->syncWithoutDetaching([$book->id => ['status' => $status]]);
        Cache::flush();

        $message = $alreadyOwned
            ? "“{$book->title}” was already in your library. We updated its status to {$this->statusLabel($status)}."
            : "“{$book->title}” was added to your library.";

        return back()->with('success', $message);
    }

    public function metadata(Request $request, BookMetadataService $metadata): JsonResponse
    {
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
            'status' => ['required', 'in:owned,reading,wishlist'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'current_page' => ['nullable', 'integer', 'min:0', 'max:' . ($book->page_count ?? PHP_INT_MAX)],
        ]);

        $reader = $this->reader();
        $this->authorize('update', $book);
        $libraryBook = $reader->books()->whereKey($book->id)->firstOrFail();
        if ($data['status'] === 'reading' && !$libraryBook->pivot->started_at) {
            $data['started_at'] = now();
        }
        if ($data['status'] === 'owned' && $libraryBook->pivot->status === 'reading' && !$libraryBook->pivot->finished_at) {
            $data['finished_at'] = now();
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

        if ($libraryBook->pivot->status === 'owned') {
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
        $reader->books()->syncWithoutDetaching([$book->id => ['status' => 'wishlist']]);
        Cache::flush();

        $message = $alreadyOwned
            ? "“{$book->title}” is already in your library. We kept it in your wishlist."
            : "“{$book->title}” was added to your wishlist.";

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
            'status' => ['required', 'in:owned,reading,wishlist'],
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

        $alreadyOwned = $reader->books()->whereKey($book->id)->exists();
        $reader->books()->syncWithoutDetaching([$book->id => ['status' => $data['status']]]);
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

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'reading' => 'Reading',
            'owned' => 'Owned',
            'wishlist' => 'Wishlist',
            default => ucfirst($status),
        };
    }
}
