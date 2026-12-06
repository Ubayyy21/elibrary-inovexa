<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inovexa Technologies')</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/member-import.css') }}?v={{ filemtime(public_path('css/member-import.css')) }}">
    {{--
        app.js dimuat di <head> dengan defer, BUKAN di akhir <body>.
        Alasan: @yield('content') dirender sebelum skrip di akhir body, sehingga
        skrip inline di dalam panel yang memanggil toast()/openModal() langsung
        (mis. deep link kiosk di panels/circ_return) akan kena ReferenceError dan
        diam-diam tidak jalan. defer membuatnya dieksekusi setelah DOM siap tapi
        tetap sebelum DOMContentLoaded, jadi aman untuk keduanya.
    --}}
    <script defer src="{{ asset('js/app.js') }}"></script>
</head>
<body>
    @yield('content')

    <div id="toast"></div>
    <script>window.TOAST = @json(session('toast'));</script>
    {{-- Pemindai barcode opsional; defer agar tidak memblokir render.
         Tanpa crossorigin: kalau CDN tidak mengirim header CORS, script akan
         diblokir total, padahal kita tidak membaca detail error-nya. --}}
    <script defer src="https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js" referrerpolicy="no-referrer"></script>
    <script defer src="{{ asset('js/barcode-scanner.js') }}?v={{ filemtime(public_path('js/barcode-scanner.js')) }}"></script>
</body>
</html>
