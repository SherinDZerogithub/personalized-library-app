<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $book['title'] }} — Leaf</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('library.index') }}"><span>ℒ</span> Leaf</a>
    <form class="search" method="get" action="{{ route('books.search') }}">
        <input name="q" placeholder="Search books by title, author, or genre…">
        <button>Search</button>
    </form>
    <div class="profile"><span>{{ strtoupper(substr($reader->name, 0, 1)) }}</span><div>{{ $reader->name }}<small>Personal library</small></div>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Sign out</button></form>
    </div>
</header>
<main>
    <a class="back-link" href="{{ route('library.index') }}">← Back to your library</a>
    <article class="book-details discovery-detail">
        <div class="detail-cover tone-2">
            @if($book['cover_url'])
                <img src="{{ $book['cover_url'] }}" alt="Cover of {{ $book['title'] }}">
            @else
                <span>{{ strtoupper(substr($book['title'], 0, 1)) }}</span>
            @endif
        </div>
        <div class="detail-copy">
            @if($book['genre']) <span class="pill">{{ $book['genre'] }}</span> @endif
            <h1>{{ $book['title'] }}</h1>
            <p class="detail-author">by {{ $book['author'] ?: 'Unknown author' }}</p>
            <div class="detail-meta">
                @if($book['publisher']) <span>{{ $book['publisher'] }}</span> @endif
                @if($book['published_year']) <span>{{ $book['published_year'] }}</span> @endif
                @if($book['page_count']) <span>{{ $book['page_count'] }} pages</span> @endif
            </div>
            @if($book['description'])
                <p class="detail-description">{{ $book['description'] }}</p>
            @else
                <p class="detail-description">No description is available for this edition.</p>
            @endif
            <form method="post" action="{{ route('books.import') }}" class="detail-add">
                @csrf
                <input type="hidden" name="google_books_id" value="{{ $book['google_books_id'] }}">
                <label for="detail-status">Add to</label>
                <select id="detail-status" name="status">
                    <option value="wishlist">Wishlist</option>
                    <option value="reading">Reading now</option>
                    <option value="owned">Owned / finished</option>
                </select>
                <button class="primary">Add to my library</button>
            </form>
        </div>
    </article>
</main>
</body>
</html>
