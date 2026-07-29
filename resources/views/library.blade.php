<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Leaf — Your personal library</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('library.index') }}"><span>ℒ</span> Leaf</a>
    <form class="search" method="get" action="{{ route('books.search') }}">
        <input name="q" value="{{ request('q') }}" placeholder="Search books by title, author, or genre…">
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

    <section class="hero">
        <div><p class="eyebrow">YOUR READING SPACE</p><h1>Good afternoon, {{ explode(' ', $reader->name)[0] }}.</h1><p>Keep the stories you love close, and discover what to read next.</p></div>
        <div class="hero-actions">
            <button class="ghost" data-surprise-me type="button">🎲 Surprise me</button>
            <button class="primary" data-open-modal>＋ Add a book</button>
        </div>
    </section>

    @if(isset($trending) && $trending->isNotEmpty())
    <section class="trending">
        <div class="section-head"><div><p class="eyebrow">TRENDING</p><h2>Popular in the community</h2></div></div>
        <div class="trending-grid">
            @foreach($trending as $book)
            <article class="book-card">
                <div class="cover tone-{{ ($book->id % 5) + 1 }}">
                    @if($book->cover_url)<img src="{{ $book->cover_url }}" alt="{{ $book->title }}">@else<span>{{ strtoupper(substr($book->title, 0, 1)) }}</span><small>{{ $book->genre ?: 'Book' }}</small>@endif
                    <a class="cover-details" href="{{ route('books.show', $book) }}">View details</a>
                </div>
                <div class="book-body">
                    <h3>{{ $book->title }}</h3>
                    <p>{{ $book->author ?: 'Unknown author' }}</p>
                    <a href="{{ route('books.show', $book) }}" class="link">View details →</a>
                </div>
            </article>
            @endforeach
        </div>
    </section>
    @endif

    <section class="stats">
        <a href="{{ route('library.index') }}"><strong>{{ $counts->sum() }}</strong><span>All books</span></a>
        <a href="?status=reading"><strong>{{ $counts['reading'] ?? 0 }}</strong><span>Reading now</span></a>
        <a href="?status=owned"><strong>{{ $counts['owned'] ?? 0 }}</strong><span>Finished & owned</span></a>
        <a href="?status=wishlist"><strong>{{ $counts['wishlist'] ?? 0 }}</strong><span>Want to read</span></a>
    </section>

    <section>
        <div class="section-head">
            <div><p class="eyebrow">MY COLLECTION</p><h2>{{ request('status') ? ucfirst(request('status')) : 'Your library' }}</h2></div>
            <div class="section-head-right">
                <span>{{ $books->count() }} {{ Str::plural('book', $books->count()) }}</span>
                <div class="view-toggle" role="group" aria-label="Switch collection view">
                    <button type="button" class="active" data-view-btn="grid">▦ Grid</button>
                    <button type="button" data-view-btn="shelf">📚 Shelf</button>
                </div>
            </div>
        </div>
        <div class="book-grid" data-collection-grid>
            @forelse($books as $book)
            <article id="book-{{ $book->id }}" class="book-card tone-{{ ($book->id % 5) + 1 }}" data-status="{{ $book->pivot->status }}">
                <div class="cover tone-{{ ($book->id % 5) + 1 }}">
                    @if($book->cover_url)<img src="{{ $book->cover_url }}" alt="">@else<span>{{ strtoupper(substr($book->title, 0, 1)) }}</span><small>{{ $book->genre ?: 'Book' }}</small>@endif
                    <a class="cover-details" href="{{ route('books.show', $book) }}">View details</a>
                </div>
                <a class="spine-link" href="{{ route('books.show', $book) }}" aria-label="Open {{ $book->title }}">{{ $book->title }}</a>
                <div class="book-body"><span class="pill">{{ $book->pivot->status }}</span><h3>{{ $book->title }}</h3><p>{{ $book->author ?: 'Unknown author' }}</p>
                    @if($book->pivot->status === 'reading' && $book->page_count)
                    <div class="progress-bar"><div class="fill" style="width:{{ $book->reading_progress ?? 0 }}%"></div></div>
                    <p class="progress-label">{{ $book->pivot->current_page ?? 0 }} of {{ $book->page_count }} pages · {{ $book->reading_progress ?? 0 }}%</p>
                    @endif
                    <div class="stars">{{ $book->pivot->rating ? str_repeat('★', $book->pivot->rating).str_repeat('☆', 5-$book->pivot->rating) : 'Not rated yet' }}</div>
                    <a href="{{ route('books.show', $book) }}" class="details-button">View details →</a>
                    <details><summary>Edit details</summary>
                        <form method="post" action="{{ route('books.update', $book) }}">@csrf @method('PATCH')
                            <select name="status">@foreach(['reading','owned','wishlist'] as $s)<option value="{{ $s }}" @selected($book->pivot->status===$s)>{{ ucfirst($s) }}</option>@endforeach</select>
                            <fieldset class="rating-field">
                                <legend>Your rating</legend>
                                <div class="star-picker">
                                @for($n = 5; $n >= 1; $n--)
                                <input type="radio" name="rating" value="{{ $n }}" id="rating-{{ $book->id }}-{{ $n }}" @checked($book->pivot->rating === $n)>
                                <label for="rating-{{ $book->id }}-{{ $n }}"><span class="sr-only">{{ $n }} stars</span>★</label>
                                @endfor
                                </div>
                                <input class="clear-rating-input" type="radio" name="rating" value="" id="rating-{{ $book->id }}-0" @checked(!$book->pivot->rating)>
                                <label class="clear-rating" for="rating-{{ $book->id }}-0">Clear rating</label>
                            </fieldset>
                            @if($book->page_count)<input type="number" name="current_page" value="{{ $book->pivot->current_page }}" min="0" max="{{ $book->page_count }}" placeholder="Current page">@endif
                            <textarea name="notes" placeholder="Your notes…">{{ $book->pivot->notes }}</textarea><button class="primary small">Save</button>
                        </form>
                        <form method="post" action="{{ route('books.destroy', $book) }}">@csrf @method('DELETE')<button class="link danger">Remove from library</button></form>
                    </details>
                </div>
            </article>
            @empty <div class="empty"><span>⌕</span><h3>No books here yet</h3><p>Try another filter or add a book to your collection.</p></div> @endforelse
        </div>
    </section>

    @if($discoverRecommendations->isNotEmpty())
    <section class="discovery">
        <div class="section-head">
            <div><p class="eyebrow">INSPIRED BY YOUR SHELF</p><h2>Books you may enjoy</h2></div>
            <p>Based on the genres and authors in your library</p>
        </div>
        <div class="book-grid">
            @foreach($discoverRecommendations as $suggestion)
            <article class="book-card">
                <div class="cover tone-{{ ($loop->index % 5) + 1 }}">
                    @if($suggestion['cover_url'])<img src="{{ $suggestion['cover_url'] }}" alt="{{ $suggestion['title'] }}">@else<span>{{ strtoupper(substr($suggestion['title'], 0, 1)) }}</span><small>{{ $suggestion['genre'] ?: 'Book' }}</small>@endif
                    <a class="cover-details" href="{{ route('discover.show', $suggestion['google_books_id']) }}">View details</a>
                </div>
                <div class="book-body">
                    @if($suggestion['genre'])<span class="pill">{{ $suggestion['genre'] }}</span>@endif
                    <h3>{{ $suggestion['title'] }}</h3>
                    <p>{{ $suggestion['author'] ?: 'Unknown author' }}</p>
                    <div class="card-actions">
                        <a class="link" href="{{ route('discover.show', $suggestion['google_books_id']) }}">View details →</a>
                        <form method="post" action="{{ route('books.import') }}">
                            @csrf
                            <input type="hidden" name="google_books_id" value="{{ $suggestion['google_books_id'] }}">
                            <input type="hidden" name="status" value="wishlist">
                            <button class="link">＋ Add to wishlist</button>
                        </form>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
    </section>
    @endif

    @if($recommendations->isNotEmpty())
    <section class="recommend">
        <div class="section-head"><div><p class="eyebrow">PICKED FOR YOU</p><h2>Your next good read</h2></div><p>Based on genres you’ve enjoyed</p></div>
        <div class="recommend-grid">@foreach($recommendations as $book)
            <article><div class="mini-cover tone-{{ ($book->id % 5) + 1 }}">{{ strtoupper(substr($book->title,0,1)) }}</div><div><span>{{ $book->genre }}</span><h3>{{ $book->title }}</h3><p>{{ $book->author }}</p>
                <a href="{{ route('books.show', $book) }}" class="link">View details →</a>
                <form method="post" action="{{ route('recommendations.add', $book) }}">@csrf<button class="link">＋ Add to wishlist</button></form></div></article>
        @endforeach</div>
    </section>
    @endif
</main>

<dialog id="add-book"><div class="modal-head"><div><p class="eyebrow">GROW YOUR SHELF</p><h2>Add a book</h2></div><button data-close-modal>×</button></div>
    <p>Enter a title, or use an ISBN to fetch its details from Google Books.</p>
    <form method="post" action="{{ route('books.store') }}" id="add-book-form">@csrf
        <label>Title
            <input name="title" value="{{ old('title') }}" placeholder="The name of the book" autocomplete="off" data-title-input>
            <small class="lookup-status" data-lookup-status></small>
        </label>
        <label class="book-match" data-match-wrap hidden>Choose the correct book
            <select data-book-match><option value="">Select a matching edition…</option></select>
        </label>
        <div class="metadata-preview" data-metadata-preview hidden>
            <img data-cover-preview alt="">
            <div><strong data-preview-title></strong><span data-preview-details></span></div>
        </div>
        <div class="two">
            <label>Author<input name="author" value="{{ old('author') }}" list="author-suggestions" placeholder="Choose or type an author"></label>
            <label>ISBN<input name="isbn" value="{{ old('isbn') }}" placeholder="Optional"></label>
        </div>
        <datalist id="author-suggestions"></datalist>
        <div class="two"><label>Genre<input name="genre" value="{{ old('genre') }}"></label><label>Publisher<input name="publisher" value="{{ old('publisher') }}"></label></div>
        <div class="two"><label>Published year<input type="number" name="published_year" value="{{ old('published_year') }}"></label><label>Pages<input type="number" name="page_count" value="{{ old('page_count') }}" min="1"></label></div>
        <input type="hidden" name="google_books_id" value="{{ old('google_books_id') }}">
        <input type="hidden" name="cover_url" value="{{ old('cover_url') }}">
        <label>Shelf<select name="status"><option value="reading" @selected(old('status') === 'reading')>Reading now</option><option value="owned" @selected(old('status') === 'owned')>Owned / finished</option><option value="wishlist" @selected(old('status') === 'wishlist')>Wishlist</option></select></label>
        <button class="primary wide">Add to my library</button>
    </form>
</dialog>
<script>
const modal=document.querySelector('#add-book');document.querySelector('[data-open-modal]').onclick=()=>modal.showModal();document.querySelector('[data-close-modal]').onclick=()=>modal.close();
@if($errors->any()) modal.showModal(); @endif

const addForm=document.querySelector('#add-book-form');
const titleInput=addForm.querySelector('[data-title-input]');
const matchWrap=addForm.querySelector('[data-match-wrap]');
const matchSelect=addForm.querySelector('[data-book-match]');
const lookupStatus=addForm.querySelector('[data-lookup-status]');
const authorSuggestions=addForm.querySelector('#author-suggestions');
const preview=addForm.querySelector('[data-metadata-preview]');
let matches=[];
let lookupTimer;

function fillBook(book) {
    ['title','author','isbn','genre','publisher','published_year','page_count','google_books_id','cover_url'].forEach(name => {
        const field=addForm.elements[name];
        if (field && book[name] !== null && book[name] !== undefined) field.value=book[name];
    });
    const cover=preview.querySelector('[data-cover-preview]');
    cover.src=book.cover_url || '';
    cover.hidden=!book.cover_url;
    preview.querySelector('[data-preview-title]').textContent=book.title;
    preview.querySelector('[data-preview-details]').textContent=[book.author,book.published_year,book.publisher].filter(Boolean).join(' · ');
    preview.hidden=false;
    lookupStatus.textContent='Details filled in. You can edit anything before adding.';
}

titleInput.addEventListener('input', () => {
    clearTimeout(lookupTimer);
    const title=titleInput.value.trim();
    matchWrap.hidden=true;
    preview.hidden=true;
    if (title.length < 2) {
        lookupStatus.textContent='';
        return;
    }
    lookupStatus.textContent='Looking for matching books…';
    lookupTimer=setTimeout(async () => {
        try {
            const response=await fetch(`{{ route('books.metadata') }}?title=${encodeURIComponent(title)}`, {headers:{Accept:'application/json'}});
            const data=await response.json();
            matches=response.ok ? data.books : [];
            matchSelect.replaceChildren(new Option(matches.length ? 'Select a matching edition…' : 'No matches found', ''));
            authorSuggestions.replaceChildren();
            const authors=new Set();
            matches.forEach((book,index) => {
                matchSelect.add(new Option([book.title,book.author,book.published_year].filter(Boolean).join(' — '),index));
                if (book.author && !authors.has(book.author)) {
                    authors.add(book.author);
                    authorSuggestions.append(new Option(book.author));
                }
            });
            matchWrap.hidden=matches.length===0;
            lookupStatus.textContent=matches.length ? `${matches.length} possible matches found.` : 'No match found. You can enter the details manually.';
        } catch {
            matches=[];
            lookupStatus.textContent='Could not fetch details. You can still enter them manually.';
        }
    }, 450);
});

matchSelect.addEventListener('change', () => {
    if (matchSelect.value !== '') fillBook(matches[Number(matchSelect.value)]);
});

// Grid / shelf view toggle for the collection.
const collectionGrid = document.querySelector('[data-collection-grid]');
const viewButtons = document.querySelectorAll('[data-view-btn]');
const setCollectionView = (view) => {
    viewButtons.forEach((button) => {
        const selected = button.dataset.viewBtn === view;
        button.classList.toggle('active', selected);
        button.setAttribute('aria-pressed', String(selected));
    });
    collectionGrid.classList.toggle('shelf-view', view === 'shelf');
};
setCollectionView(localStorage.getItem('collection-view') === 'shelf' ? 'shelf' : 'grid');
viewButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
        localStorage.setItem('collection-view', btn.dataset.viewBtn);
        setCollectionView(btn.dataset.viewBtn);
    });
});

// Surprise me: highlight a random wishlist book, then open it.
const surpriseBtn = document.querySelector('[data-surprise-me]');
const wishlistBooks = @json($wishlistBooks);
const revealSurprise = (pick) => {
    const card = document.querySelector(`#book-${pick.id}`);
    if (!card) {
        window.location.href = `{{ route('library.index') }}?surprise=${pick.id}#book-${pick.id}`;
        return;
    }
    card.classList.remove('surprise-pick');
    void card.offsetWidth;
    card.classList.add('surprise-pick');
    card.scrollIntoView({behavior: 'smooth', block: 'center', inline: 'center'});
    setTimeout(() => { window.location.href = pick.url; }, 1500);
};
if (surpriseBtn) {
    surpriseBtn.addEventListener('click', () => {
        if (wishlistBooks.length === 0) {
            surpriseBtn.textContent = '🎲 Nothing on your wishlist yet';
            setTimeout(() => surpriseBtn.textContent = '🎲 Surprise me', 2200);
            return;
        }
        surpriseBtn.disabled = true;
        revealSurprise(wishlistBooks[Math.floor(Math.random() * wishlistBooks.length)]);
    });
}
const requestedSurprise = Number(new URLSearchParams(window.location.search).get('surprise'));
if (requestedSurprise) {
    const pick = wishlistBooks.find((book) => book.id === requestedSurprise);
    if (pick) setTimeout(() => revealSurprise(pick), 250);
}
</script>
</body>
</html>
