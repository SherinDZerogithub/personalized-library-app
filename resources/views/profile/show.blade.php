<x-app-layout>
    <div class="social-profile">
        @if(session('success'))<div class="notice">{{ session('success') }}</div>@endif
        <section class="profile-hero-card">
            <div class="profile-avatar-large" aria-hidden="true">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
            <div class="profile-summary">
                <div class="profile-title-row">
                    <div><p class="eyebrow">READER PROFILE</p><h1>{{ $user->name }}</h1></div>
                    @if(auth()->id() === $user->id)
                        <a class="secondary profile-action" href="{{ route('profile.edit') }}">Edit profile</a>
                    @else
                        <form method="post" action="{{ route($viewerFollowingIds->contains($user->id) ? 'profile.unfollow' : 'profile.follow', $user) }}">@csrf
                            <button class="{{ $viewerFollowingIds->contains($user->id) ? 'secondary' : 'primary' }}">{{ $viewerFollowingIds->contains($user->id) ? 'Following' : 'Follow' }}</button>
                        </form>
                    @endif
                </div>
                <p class="profile-bio">{{ $user->bio ?: 'Building a personal library, one good story at a time.' }}</p>
                <div class="profile-stats">
                    <span><strong>{{ $user->books()->count() }}</strong> books</span>
                    <button type="button" data-people-open="followers"><strong>{{ $user->followers_count }}</strong> followers</button>
                    <button type="button" data-people-open="following"><strong>{{ $user->following_count }}</strong> following</button>
                </div>
            </div>
        </section>

        <section class="profile-books">
            <div class="section-head"><div><p class="eyebrow">THEIR SHELF</p><h2>Finished books</h2></div><span>{{ $readBooks->total() }} finished</span></div>
            @if($readBooks->count())
                <div class="book-grid">
                    @foreach($readBooks as $book)
                        <article class="book-card"><a href="{{ route('books.show', $book) }}"><div class="cover tone-{{ ($book->id % 5) + 1 }}">@if($book->cover_url)<img src="{{ $book->cover_url }}" alt="Cover of {{ $book->title }}">@else<span>{{ strtoupper(substr($book->title,0,1)) }}</span>@endif</div></a><div class="book-body"><h3>{{ $book->title }}</h3><p>{{ $book->author ?: 'Unknown author' }}</p>@if($book->pivot->rating)<div class="stars">{{ str_repeat('★', $book->pivot->rating) }}{{ str_repeat('☆', 5-$book->pivot->rating) }}</div>@endif</div></article>
                    @endforeach
                </div>
                <div class="profile-pagination">{{ $readBooks->links() }}</div>
            @else<div class="empty"><span>♧</span><h3>No finished books yet</h3><p>This shelf is waiting for its first completed story.</p></div>@endif
        </section>
    </div>

    @foreach(['followers' => $followers, 'following' => $following] as $kind => $people)
        <dialog class="people-dialog" data-people-dialog="{{ $kind }}">
            <div class="modal-head"><div><p class="eyebrow">COMMUNITY</p><h2>{{ ucfirst($kind) }}</h2></div><button type="button" data-people-close aria-label="Close">×</button></div>
            <div class="people-list">
                @forelse($people as $person)
                    <div class="person-row"><a href="{{ route('profile.show', $person) }}" class="person-identity"><span>{{ strtoupper(substr($person->name,0,1)) }}</span><div><strong>{{ $person->name }}</strong><small>{{ $person->books_count }} {{ Str::plural('book', $person->books_count) }}</small></div></a>
                    @if(auth()->id() !== $person->id)<form method="post" action="{{ route($viewerFollowingIds->contains($person->id) ? 'profile.unfollow' : 'profile.follow', $person) }}">@csrf<button class="{{ $viewerFollowingIds->contains($person->id) ? 'secondary' : 'primary' }} small">{{ $viewerFollowingIds->contains($person->id) ? 'Following' : 'Follow' }}</button></form>@endif</div>
                @empty<p class="people-empty">No {{ $kind }} yet.</p>@endforelse
            </div>
        </dialog>
    @endforeach
    @push('scripts')<script>document.querySelectorAll('[data-people-open]').forEach(b=>b.addEventListener('click',()=>document.querySelector(`[data-people-dialog="${b.dataset.peopleOpen}"]`).showModal()));document.querySelectorAll('[data-people-close]').forEach(b=>b.addEventListener('click',()=>b.closest('dialog').close()));document.querySelectorAll('.people-dialog').forEach(d=>d.addEventListener('click',e=>{if(e.target===d)d.close()}));</script>@endpush
</x-app-layout>
