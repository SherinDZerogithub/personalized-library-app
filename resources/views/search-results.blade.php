<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Search Results — Leaf</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('library.index') }}"><span>ℒ</span> Leaf</a>
    <form class="search" method="get" action="{{ route('books.search') }}">
        <input name="q" value="{{ $query }}" placeholder="Search your books or authors…">
        <button>Search</button>
    </form>
    <div class="profile"><span>{{ strtoupper(substr($reader->name, 0, 1)) }}</span><div>{{ $reader->name }}<small>Personal library</small></div>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Sign out</button></form>
    </div>
</header>
<main>
    @if(session('success')) <div class="notice">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="notice error">{{ session('error') }}</div> @endif
    @if($errors->any()) <div class="notice error">{{ $errors->first() }}</div> @endif

    <section>
        <div class="section-head">
            <div><p class="eyebrow">SEARCH RESULTS</p><h2>“{{ $query }}”</h2></div>
            <span>{{ count($results) }} books found</span>
        </div>

        @if(empty($results))
            <div class="empty"><span>⌕</span><h3>No books found</h3><p>Try a different search term or check the spelling.</p></div>
        @else
            <div class="book-grid">
                @foreach($results as $book)
                <article class="book-card">
                    <div class="cover tone-{{ ($loop->index % 5) + 1 }}">
                        @if($book['cover_url'])<img src="{{ $book['cover_url'] }}" alt="">@else<span>{{ strtoupper(substr($book['title'], 0, 1)) }}</span><small>{{ $book['genre'] ?: 'Book' }}</small>@endif
                        <a class="cover-details" href="{{ route('discover.show', $book['google_books_id']) }}">View details</a>
                    </div>
                    <div class="book-body">
                        <h3>{{ $book['title'] }}</h3>
                        <p>{{ $book['author'] ?: 'Unknown author' }}</p>
                        @if($book['published_year'])<small>{{ $book['published_year'] }}</small>@endif
                        <a href="{{ route('discover.show', $book['google_books_id']) }}" class="details-button">View details →</a>

                        @if(in_array($book['google_books_id'] ?? '', $ownedGoogleIds, true))
                            <div style="margin-top:10px;"><span class="pill">In your library</span></div>
                        @else
                            <form method="post" action="{{ route('books.import') }}" style="margin-top:10px;">
                                @csrf
                                <input type="hidden" name="google_books_id" value="{{ $book['google_books_id'] }}">
                                <select name="status" required>
                                    <option value="wishlist">Add to Wishlist</option>
                                    <option value="reading">Start Reading</option>
                                    <option value="owned">Mark as Owned</option>
                                </select>
                                <button class="primary small" style="margin-top:6px;">Add to Library</button>
                            </form>
                        @endif
                    </div>
                </article>
                @endforeach
            </div>
        @endif
    </section>
</main>
</body>
</html>
