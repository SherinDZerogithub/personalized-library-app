<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $book->title }} — Leaf</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('library.index') }}"><span>ℒ</span> Leaf</a>
    <form class="search" method="get" action="{{ route('books.search') }}">
        <input name="q" placeholder="Search your books or authors…">
        <button>Search</button>
    </form>
    <div class="profile"><span>{{ strtoupper(substr($book->owners->first()?->name ?? 'A', 0, 1)) }}</span><div>Book Details<small>Personal library</small></div></div>
</header>
<main>
    @if(session('success')) <div class="notice">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="notice error">{{ session('error') }}</div> @endif
    @if($errors->any()) <div class="notice error">{{ $errors->first() }}</div> @endif
    <div class="book-details">
        <div style="min-width:200px;">
            <div class="cover tone-{{ ($book->id % 5) + 1 }}" style="height:300px;">
                @if($book->cover_url)<img src="{{ $book->cover_url }}" alt="">@else<span>{{ strtoupper(substr($book->title, 0, 1)) }}</span><small>{{ $book->genre ?: 'Book' }}</small>@endif
            </div>
        </div>
        <div style="flex:1;">
            <h1 style="font:700 36px var(--serif);margin:0 0 8px;">{{ $book->title }}</h1>
            <p style="font-size:18px;color:var(--muted);">{{ $book->author ?: 'Unknown author' }}</p>
            @if($book->genre)<span class="pill">{{ $book->genre }}</span>@endif
            @if($book->published_year)<span class="pill" style="margin-left:8px;">{{ $book->published_year }}</span>@endif
            
            @if($isOwned)
                <div style="margin:20px 0;">
                    <span class="pill">Status: {{ ucfirst($userStatus) }}</span>
                    @if($userRating)<span class="pill" style="margin-left:8px;">Rating: {{ str_repeat('★', $userRating) }}</span>@endif
                </div>
                <form method="post" action="{{ route('books.update', $book) }}" style="margin-top:16px;">
                    @csrf @method('PATCH')
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <select name="status">
                            @foreach(['reading','owned','wishlist'] as $s)
                            <option value="{{ $s }}" @selected($userStatus === $s)>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                        <select name="rating">
                            <option value="">No rating</option>
                            @foreach(range(1,5) as $n)
                            <option value="{{ $n }}" @selected($userRating === $n)>{{ $n }} star</option>
                            @endforeach
                        </select>
                        @if($book->page_count)
                        <input type="number" name="current_page" value="{{ $currentPage }}" min="0" max="{{ $book->page_count }}" placeholder="Page">
                        @endif
                        <button class="primary small">Update</button>
                    </div>
                </form>
                <form method="post" action="{{ route('books.destroy', $book) }}" style="margin-top:8px;">
                    @csrf @method('DELETE')
                    <button class="link danger">Remove from library</button>
                </form>
            @else
                <form method="post" action="{{ route('recommendations.add', $book) }}" style="margin-top:16px;">
                    @csrf
                    <button class="primary">Add to wishlist</button>
                </form>
            @endif
        </div>
    </div>

    @if($book->description)
    <section>
        <h2 style="font:700 24px var(--serif);">About this book</h2>
        <p style="line-height:1.8;color:var(--muted);">{{ $book->description }}</p>
    </section>
    @endif

    @if($similarBooks->isNotEmpty())
    <section style="margin-top:48px;">
        <div class="section-head"><div><h2>Similar Books</h2></div></div>
        <div class="book-grid">
            @foreach($similarBooks as $similar)
            <article class="book-card">
                <div class="cover tone-{{ ($similar->id % 5) + 1 }}">
                    @if($similar->cover_url)<img src="{{ $similar->cover_url }}" alt="">@else<span>{{ strtoupper(substr($similar->title, 0, 1)) }}</span><small>{{ $similar->genre ?: 'Book' }}</small>@endif
                </div>
                <div class="book-body">
                    <h3>{{ $similar->title }}</h3>
                    <p>{{ $similar->author ?: 'Unknown author' }}</p>
                    <a href="{{ route('books.show', $similar) }}" class="link">View details →</a>
                </div>
            </article>
            @endforeach
        </div>
    </section>
    @endif
</main>
</body>
</html>
