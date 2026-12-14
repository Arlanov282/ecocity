<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EcoCity') — EcoCity</title>
    <meta name="description" content="@yield('description', 'EcoCity — экологические мероприятия по уборке парков, скверов, улиц и берегов водоёмов Астаны.')">
    @hasSection('public')
        <link rel="canonical" href="{{ canonical_url() }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="EcoCity">
        <meta property="og:locale" content="ru_RU">
        <meta property="og:title" content="@yield('title', 'EcoCity')">
        <meta property="og:description" content="@yield('description', 'EcoCity — экологические мероприятия по уборке города.')">
        <meta property="og:image" content="@yield('og_image', asset('images/hero.jpg'))">
        <meta property="og:url" content="{{ canonical_url() }}">
    @else
        <meta name="robots" content="noindex, nofollow">
    @endif
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/montserrat-cyrillic.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#content">Перейти к содержимому</a>
    @include('layouts.header')

    <main id="content" tabindex="-1">
        @include('partials.flash')
        @yield('content')
    </main>

    @include('layouts.footer')
</body>
</html>
