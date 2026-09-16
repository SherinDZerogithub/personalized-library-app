@props(['book'])

<article class="book-card-v2" style="--genre-color: {{ $book->color_tone }}">
    <div class="cover">
        @if($book->cover_url)
            <img src="{{ $book->cover_url }}" alt="Cover of {{ $book->title }}">
        @else
            <div class="cover-placeholder">
                <span class="icon">{{ $book->icon }}</span>
            </div>
        @endif
        <div class="status-pill">{{ \App\Models\Book::STATUSES[$book->pivot->status] ?? ucfirst($book->pivot->status) }}</div>
    </div>
    <div class="card-body">
        <h3 class="title">{{ $book->title }}</h3>
        <p class="author">{{ $book->author ?: 'Unknown Author' }}</p>
        <x-owner-count :count="$book->owners_count" />

        @if(in_array($book->pivot->status, ['reading', 'paused'], true) && $book->page_count > 0)
            <div class="progress-bar">
                <div class="progress-fill" style="width: {{ $book->reading_progress ?? 0 }}%;"></div>
            </div>
            <p class="progress-label">{{ $book->pivot->current_page ?? 0 }} of {{ $book->page_count }} pages</p>
        @elseif($book->pivot->rating)
            <div class="rating">
                {{ str_repeat('★', $book->pivot->rating) }}{{ str_repeat('☆', 5 - $book->pivot->rating) }}
            </div>
        @else
            <div class="rating-placeholder"></div>
        @endif

        <div class="actions">
            <a href="{{ route('books.show', $book) }}" class="action-link">View Details</a>
            <form action="{{ route('books.destroy', $book) }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this book?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="action-button">✕</button>
            </form>
        </div>
    </div>
</article>
