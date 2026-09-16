@props(['count' => 0])

<span class="owner-count" title="{{ $count }} {{ \Illuminate\Support\Str::plural('user', $count) }} have this book" aria-label="{{ $count }} {{ \Illuminate\Support\Str::plural('user', $count) }} have this book">
    <span>{{ $count }}</span>
    <svg viewBox="0 0 28 18" aria-hidden="true">
        <defs>
            <radialGradient id="ownerIrisGradient" cx="35%" cy="30%" r="70%">
                <stop offset="0%" stop-color="#fff3cf" />
                <stop offset="55%" stop-color="#f2bd3f" />
                <stop offset="100%" stop-color="#c9891b" />
            </radialGradient>
        </defs>
        <path class="owner-eye" d="M1.5 9S6 1.8 14 1.8 26.5 9 26.5 9 22 16.2 14 16.2 1.5 9 1.5 9Z" />
        <circle class="owner-iris" cx="14" cy="9" r="4.2" />
        <circle class="owner-pupil" cx="14" cy="9" r="2" />
        <circle class="owner-glint" cx="12.6" cy="7.5" r="0.9" />
    </svg>
</span>
