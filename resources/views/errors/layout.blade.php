<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · Test Case Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Bitter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body>
<header class="site-header"><div class="bar"><div><a class="wordmark" href="{{ url('/') }}">Abdallah Elhasany</a><span class="product">Test Case Generator</span></div></div></header>
<main class="container">
    <div class="card error-page">
        <div class="code">@yield('code')</div>
        <h1 class="title" style="margin:8px 0">@yield('heading')</h1>
        <p class="meta" style="margin-bottom:20px">@yield('message')</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Back to your schemas</a>
    </div>
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
