<x-app-layout>
    <section class="settings-shell">
        <aside><p class="eyebrow">SETTINGS</p><h1>Profile settings</h1><p>Choose how other readers see you around Leaf.</p><a href="{{ route('profile.show', $user) }}">← Back to profile</a></aside>
        <form class="settings-card" method="post" action="{{ route('profile.update') }}">@csrf @method('PATCH')
            <div class="settings-avatar">{{ strtoupper(substr($user->name,0,1)) }}</div>
            <label>Display name<input name="name" value="{{ old('name',$user->name) }}" required maxlength="255">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label>Email address<input type="email" name="email" value="{{ old('email',$user->email) }}" required>@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label>Reader bio<textarea name="bio" maxlength="300" rows="4" placeholder="Tell people what you love to read…">{{ old('bio',$user->bio) }}</textarea><small>Up to 300 characters</small>@error('bio')<small class="field-error">{{ $message }}</small>@enderror</label>
            <button class="primary wide" type="submit">Save profile</button>
        </form>
    </section>
</x-app-layout>
