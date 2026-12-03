@props(['title', 'description' => 'Kenali dan dukung perawatan pohon di sekitarmu melalui Hijauku.'])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/hijauku-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="beranda" class="hijauku-public min-h-screen flex flex-col antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:bg-white focus:p-3">Lewati ke konten</a>
    <x-hijauku.public-header />
    {{ $slot }}
    <x-hijauku.public-footer />
</body>
</html>
