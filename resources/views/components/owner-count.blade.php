@props(['count' => 0])

<span class="owner-count" title="{{ $count }} {{ \Illuminate\Support\Str::plural('user', $count) }} have this book" aria-label="{{ $count }} {{ \Illuminate\Support\Str::plural('user', $count) }} have this book">
    <span>{{ $count }}</span>
    <svg viewBox="0 0 28 18" aria-hidden="true">
        <path class="owner-eye" d="M1.5 9S6 1.8 14 1.8 26.5 9 26.5 9 22 16.2 14 16.2 1.5 9 1.5 9Z" />
        <circle class="owner-pupil" cx="14" cy="9" r="3" />
    </svg>
</span>
