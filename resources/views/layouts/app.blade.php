<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Test Case Generator') · Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Bitter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="site-header">
    <div class="bar">
        <div>
            <a class="wordmark" href="{{ url('/') }}">Abdallah Elhasany</a><span class="product">Test Case Generator</span>
        </div>
        <nav class="nav">
            @auth
                <a href="{{ route('schemas.index') }}">Schemas</a>
                <a href="{{ route('schemas.create') }}">New schema</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
            @else
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}">Register</a>
            @endauth
        </nav>
    </div>
</header>
<main class="container">
    @if (session('status'))<div class="flash flash-ok" role="status">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="flash flash-error" role="alert">{{ session('error') }}</div>@endif
    @yield('content')
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
