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
        <div class="book-details-cover">
            <div class="cover detail-cover tone-{{ ($book->id % 5) + 1 }}">
                @if($book->cover_url)<img src="{{ $book->cover_url }}" alt="">@else<span>{{ strtoupper(substr($book->title, 0, 1)) }}</span><small>{{ $book->genre ?: 'Book' }}</small>@endif
            </div>
        </div>
        <div class="detail-copy">
            <h1>{{ $book->title }}</h1>
            <p class="detail-author">{{ $book->author ?: 'Unknown author' }}</p>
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
            @if($book->page_count)<span class="pill" style="margin-left:8px;">{{ $book->page_count }} pages</span>@endif
            @if($book->isbn)<span class="pill" style="margin-left:8px;">ISBN: {{ $book->isbn }}</span>@endif
            
            @if($isOwned)
                <div class="detail-meta">
                    <span class="pill">Status: {{ \App\Models\Book::STATUSES[$userStatus] ?? ucfirst($userStatus) }}</span>
                    @if($userRating)<span class="pill" style="margin-left:8px;">Rating: {{ str_repeat('★', $userRating) }}</span>@endif
                </div>
                <form method="post" action="{{ route('books.update', $book) }}" class="reading-update-form">
                    @csrf @method('PATCH')
                    <div class="reading-controls">
                        <label class="reading-control">
                            <span>Reading status</span>
                            <select name="status">
                            @foreach(\App\Models\Book::STATUSES as $s => $label)
                            <option value="{{ $s }}" @selected($userStatus === $s)>{{ $label }}</option>
                            @endforeach
                            </select>
                        </label>
                        @if($isFinished)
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
                        @endif
                        @if($book->page_count)
                        <label class="reading-control page-control" data-reading-fields @if(!in_array($userStatus, ['reading', 'paused'], true)) hidden @endif>
                            <span>Current page <em>of {{ $book->page_count }}</em></span>
                            <input type="number" name="current_page" value="{{ $currentPage }}" min="0" max="{{ $book->page_count }}" placeholder="Page">
                            <small>Entering {{ $book->page_count }} marks this book as Finished.</small>
                        </label>
                        @endif
                        <button class="primary reading-update-button">Save progress</button>
                    </div>
                    @if(in_array($userStatus, ['reading', 'paused'], true) && $book->page_count)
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
                    <button class="primary">Add to Want to Read</button>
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
<script>
    document.querySelectorAll('.reading-update-form').forEach((form) => {
        const status = form.querySelector('select[name="status"]');
        const readingFields = form.querySelector('[data-reading-fields]');

        if (!status || !readingFields) return;

        const toggleReadingFields = () => {
            readingFields.hidden = !['reading', 'paused'].includes(status.value);
        };

        status.addEventListener('change', toggleReadingFields);
        toggleReadingFields();
    });
</script>
</body>
</html>
