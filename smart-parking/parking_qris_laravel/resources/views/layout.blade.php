<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Parkir QRIS Sandbox')</title>
    <link rel="stylesheet" href="/parking.css">
</head>
<body>
<header><a href="/">Parkir praktikum</a><span>Midtrans Sandbox</span></header>
<main>
    @if (session('notice'))<p role="status" class="notice">{{ session('notice') }}</p>@endif
    @yield('content')
</main>
<footer>Transaksi uji tanpa uang sungguhan. Gunakan simulator resmi Midtrans.<br>Draf tampilan, mengikuti modul praktikum sebelumnya.</footer>
</body>
</html>
