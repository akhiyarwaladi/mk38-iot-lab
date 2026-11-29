<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Parkir Praktikum | Sandbox')</title>
    <link rel="stylesheet" href="{{ asset('parking.css') }}">
</head>
<body>
<header class="site-header">
    <div class="shell site-header-inner">
        <a class="site-name" href="/">Parkir Praktikum</a>
        <span class="environment">Midtrans Sandbox</span>
    </div>
</header>
<main class="shell main-content">
    @if (session('notice'))
        <p role="status" class="notice">{{ session('notice') }}</p>
    @endif
    @yield('content')
</main>
<footer class="site-footer">
    <div class="shell">Gunakan simulator Midtrans untuk pembayaran uji.</div>
</footer>
@stack('scripts')
</body>
</html>
