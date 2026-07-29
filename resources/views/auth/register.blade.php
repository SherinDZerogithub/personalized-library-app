<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account — Leaf</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
<main class="auth-shell">
    <a class="brand" href="{{ route('register') }}"><span>ℒ</span> Leaf</a>
    <section class="auth-card">
        <p class="eyebrow">START YOUR SHELF</p>
        <h1>Create your account</h1>
        <p>Build a personal library that belongs only to you.</p>

        @if($errors->any()) <div class="notice error">{{ $errors->first() }}</div> @endif

        <form method="post" action="{{ route('register') }}">
            @csrf
            <label>Name<input name="name" value="{{ old('name') }}" required autofocus autocomplete="name"></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
            <label>Password<input type="password" name="password" required autocomplete="new-password"></label>
            <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <button class="primary wide">Create account</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </section>
</main>
</body>
</html>
