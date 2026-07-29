<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in — Leaf</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
<main class="auth-shell">
    <a class="brand" href="{{ route('login') }}"><span>ℒ</span> Leaf</a>
    <section class="auth-card">
        <p class="eyebrow">WELCOME BACK</p>
        <h1>Sign in to your library</h1>
        <p>Your books, notes, and reading progress are waiting.</p>

        @if($errors->any()) <div class="notice error">{{ $errors->first() }}</div> @endif

        <form method="post" action="{{ route('login') }}">
            @csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <label class="remember"><input type="checkbox" name="remember" value="1"> Remember me</label>
            <button class="primary wide">Sign in</button>
        </form>
        <p class="auth-switch">New to Leaf? <a href="{{ route('register') }}">Create an account</a></p>
    </section>
</main>
</body>
</html>
