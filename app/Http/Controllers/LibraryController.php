<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\BookMetadataService;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(Request $request, RecommendationService $recommendations): View
    {
        $reader = auth()->user();
        $query = $reader->books()->orderByPivot('created_at', 'desc');
        if ($request->filled('status') && in_array($request->status, ['owned', 'reading', 'wishlist'])) {
            $query->wherePivot('status', $request->status);
        }

        $counts = $reader->books()->selectRaw('book_user.status, count(*) as total')
            ->groupBy('book_user.status')->pluck('total', 'status');

        return view('library', [
            'reader' => $reader,
            'books' => $query->get(),
            'wishlistBooks' => $reader->books()
                ->wherePivot('status', 'wishlist')
                ->get(['books.id'])
                ->map(fn (Book $book): array => [
                    'id' => $book->id,
                    'url' => route('books.show', $book),
                ])
                ->values(),
            'recommendations' => $recommendations->forUser($reader),
            'discoverRecommendations' => $recommendations->discoverForUser($reader),
            'trending' => $recommendations->getTrending(4),
            'counts' => $counts,
        ]);
    }

    public function store(Request $request, BookMetadataService $metadata): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required_without:isbn', 'nullable', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'genre' => ['nullable', 'string', 'max:100'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'published_year' => ['nullable', 'integer', 'between:1000,'.(date('Y') + 1)],
            'google_books_id' => ['nullable', 'string', 'max:255'],
            'cover_url' => ['nullable', 'url', 'max:2000'],
            'page_count' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'in:owned,reading,wishlist'],
        ]);

        if (!empty($data['isbn'])) {
            $found = $metadata->findByIsbn($data['isbn']);
            if ($found === null) {
                return back()->withInput()->withErrors(['isbn' => 'No book was found for that ISBN.']);
            }
            $data = array_merge($found, array_filter($data, fn ($value) => !empty($value)));
        }

        $book = !empty($data['isbn'])
            ? Book::updateOrCreate(['isbn' => $data['isbn']], $data)
            : Book::create($data);
        auth()->user()->books()->syncWithoutDetaching([$book->id => ['status' => $data['status']]]);
        Cache::flush();

        return back()->with('success', "“{$book->title}” was added to your library.");
    }

    public function metadata(Request $request, BookMetadataService $metadata): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        try {
            return response()->json([
                'books' => $metadata->searchBooks('intitle:'.$data['title'], 8),
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Title metadata lookup failed', ['exception' => $exception]);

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
            'current_page' => ['nullable', 'integer', 'min:0', 'max:'.($book->page_count ?? PHP_INT_MAX)],
        ]);

        $reader = auth()->user();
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

    public function destroy(Book $book): RedirectResponse
    {
        auth()->user()->books()->detach($book->id);
        Cache::flush();

        return redirect()->route('library.index')->with('success', 'Book removed from your library.');
    }

    public function addRecommendation(Book $book): RedirectResponse
    {
        auth()->user()->books()->syncWithoutDetaching([$book->id => ['status' => 'wishlist']]);
        Cache::flush();

        return back()->with('success', "“{$book->title}” was added to your wishlist.");
    }

    public function search(Request $request, BookMetadataService $metadata): View|RedirectResponse
    {
        $query = trim((string) $request->input('q'));
        if (mb_strlen($query) < 2) {
            return redirect()->route('library.index')->with('error', 'Please enter at least 2 characters to search.');
        }

        try {
            $reader = auth()->user();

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

        $book = Book::where('google_books_id', $data['google_books_id'])->first();
        if (!$book) {
            $bookData = $metadata->findByGoogleId($data['google_books_id']);
            if ($bookData === null) {
                return back()->with('error', 'Could not fetch book details.');
            }
            $book = Book::create($bookData + ['metadata_fetched_at' => now()]);
        }

        auth()->user()->books()->syncWithoutDetaching([$book->id => ['status' => $data['status']]]);
        Cache::flush();

        return redirect()->route('library.index')->with('success', "“{$book->title}” was added to your library.");
    }

    public function discoveryDetails(string $googleBooksId, BookMetadataService $metadata): View
    {
        $book = $metadata->findByGoogleId($googleBooksId);
        abort_if($book === null, 404);

        return view('discovery-details', [
            'book' => $book,
            'reader' => auth()->user(),
        ]);
    }

    public function getBookDetails(Book $book, RecommendationService $recommendations): View
    {
        $reader = auth()->user();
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
        ]);
    }
}
