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
    <div class="profile"><span>{{ strtoupper(substr($reader->name, 0, 1)) }}</span><div>{{ $reader->name }}<small>Personal library</small></div>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Sign out</button></form>
    </div>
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
            <x-owner-count :count="$book->owners_count" />
            @php($detailGenres = $book->genres->pluck('name')->whenEmpty(fn ($genres) => $genres->merge(preg_split('/\s*,\s*/', $book->genre ?? '', -1, PREG_SPLIT_NO_EMPTY))))
            @if($detailGenres->isNotEmpty())
                <div class="genre-pills" aria-label="Book genres">
                    @foreach($detailGenres as $genre)
                        <span class="pill" style="--genre-color:{{ \App\Models\Genre::colorForName($genre) }}">{{ $genre }}</span>
                    @endforeach
                </div>
            @endif
            @if($book->published_year)<span class="pill" style="margin-left:8px;">{{ $book->published_year }}</span>@endif
            @if($book->isbn)<span class="pill" style="margin-left:8px;">ISBN: {{ $book->isbn }}</span>@endif
            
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
                        <fieldset class="rating-field">
                            <legend>Your rating</legend>
                            <div class="star-picker">
                                @for($n = 5; $n >= 1; $n--)
                                <input type="radio" name="rating" value="{{ $n }}" id="detail-rating-{{ $n }}" @checked($userRating === $n)>
                                <label for="detail-rating-{{ $n }}"><span class="sr-only">{{ $n }} stars</span>★</label>
                                @endfor
                            </div>
                            <input class="clear-rating-input" type="radio" name="rating" value="" id="detail-rating-0" @checked(!$userRating)>
                            <label class="clear-rating" for="detail-rating-0">Clear rating</label>
                        </fieldset>
                        @if($book->page_count)
                        <label data-reading-fields @if($userStatus !== 'reading') hidden @endif>
                            Current page
                            <input type="number" name="current_page" value="{{ $currentPage }}" min="0" max="{{ $book->page_count }}" placeholder="Page">
                        </label>
                        @endif
                        <button class="primary small">Update</button>
                    </div>
                    @if($userStatus === 'reading' && $book->page_count)
                    <div class="progress-bar detail-progress"><div class="fill" style="width:{{ $readingProgress ?? 0 }}%"></div></div>
                    <p class="progress-label">{{ $currentPage ?? 0 }} of {{ $book->page_count }} pages · {{ $readingProgress ?? 0 }}%</p>
                    @endif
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

    <section>
        <h2 style="font:700 24px var(--serif);">About this book</h2>
        <p style="line-height:1.8;color:var(--muted);">{{ $book->plain_description ?: 'No description is available for this edition.' }}</p>
    </section>

    @if($book->owners->isNotEmpty())
    <section class="reader-community" aria-labelledby="reader-community-heading">
        <div class="section-head">
            <div>
                <p class="eyebrow">READ WITH OTHERS</p>
                <h2 id="reader-community-heading">Readers who have this book</h2>
            </div>
            <p>Visit a reader's shelf or follow their reading journey.</p>
        </div>
        <div class="reader-grid">
            @foreach($book->owners as $owner)
                <article class="reader-card">
                    <a class="reader-identity" href="{{ route('profile.show', $owner) }}">
                        <span class="reader-avatar" aria-hidden="true">{{ strtoupper(substr($owner->name, 0, 1)) }}</span>
                        <span><strong>{{ $owner->name }}</strong><small>{{ $owner->books_count }} {{ Str::plural('book', $owner->books_count) }} on their shelf</small></span>
                    </a>
                    <form method="post" action="{{ route($followingIds->contains($owner->id) ? 'profile.unfollow' : 'profile.follow', $owner) }}">
                        @csrf
                        <button class="{{ $followingIds->contains($owner->id) ? 'secondary' : 'primary' }} small">
                            {{ $followingIds->contains($owner->id) ? 'Following' : 'Follow' }}
                        </button>
                    </form>
                </article>
            @endforeach
        </div>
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
                    <a class="cover-details" href="{{ route('books.show', $similar) }}">View details</a>
                </div>
                <div class="book-body">
                    <h3>{{ $similar->title }}</h3>
                    <p>{{ $similar->author ?: 'Unknown author' }}</p>
                    <x-owner-count :count="$similar->owners_count" />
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
