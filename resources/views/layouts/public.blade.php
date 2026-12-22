{{--
    Layout público unificado ES/EN. Cada página define $locale ('es' o 'en')
    antes de extender este layout; ver resources/views/about.blade.php.
    Todo el CSS/JS del sitio vive en resources/sass y resources/js (Vite):
    las vistas no llevan <style> ni style="" en línea.
--}}
@php
    $locale = $locale ?? 'es';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
    <meta name="theme-color" content="#09ccbd">
    <link rel="icon" type="image/png" href="{{ asset('img/logoico.png') }}">

    @yield('metas')
    @include('layouts.partials.seo-jsonld')
    @stack('seo-structured-data')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@400;600;700&family=Dancing+Script:wght@600;700&display=swap">
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@400;600;700&family=Dancing+Script:wght@600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@400;600;700&family=Dancing+Script:wght@600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.min.css">
    </noscript>

    <style>
        html,body{margin:0;padding:0;font-family:'Source Sans Pro',system-ui,-apple-system,sans-serif;background:#fff;color:#182229}
        .site-header{position:fixed;inset-inline:0;top:0;z-index:1000;padding-block:.75rem;background:linear-gradient(180deg,rgba(24,34,41,.5) 0%,rgba(24,34,41,0) 100%)}
        .site-header__inner{max-width:1280px;margin-inline:auto;padding-inline:1.25rem;display:flex;align-items:center;justify-content:space-between;gap:1rem}
        .site-header__logo img{height:48px;width:auto;display:block}
        .site-nav{display:none;align-items:center;gap:1.5rem}
        @media(min-width:992px){.site-nav{display:flex}}
        .nav-link{color:#fff;font-weight:600;text-decoration:none}
        .site-header__actions{display:flex;align-items:center;gap:.75rem}
        .site-header__toggle{background:none;border:0;color:#fff;font-size:1.35rem;cursor:pointer}
        @media(min-width:992px){.site-header__toggle{display:none}}
        .mobile-nav{display:none}
        .hero{position:relative;min-height:100vh;min-height:100dvh;box-sizing:border-box;padding-top:5rem;padding-bottom:1.5rem;display:flex;flex-direction:column;justify-content:center;color:#fff;overflow:hidden;background:#182229}
        .hero__media,.hero__poster{position:absolute;inset:0;width:100%;height:100%;z-index:0}
        .hero__poster img{width:100%;height:100%;object-fit:cover;display:block}
        .hero__video-wrap{display:none}
        .hero__content{position:relative;z-index:4;max-width:960px;margin-inline:auto;padding-inline:1.25rem;text-align:center}
        .hero__title{font-size:clamp(2rem,5vw,3.5rem);font-weight:700;line-height:1.12;margin:0 0 1rem;text-shadow:0 2px 16px rgba(0,0,0,.45)}
    </style>

    @if (file_exists(public_path('hot')))
        @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @else
        @php $appCssUrl = \Illuminate\Support\Facades\Vite::asset('resources/sass/app.scss'); @endphp
        <link rel="preload" as="style" href="{{ $appCssUrl }}" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link rel="stylesheet" href="{{ $appCssUrl }}"></noscript>
        @vite(['resources/js/app.js'])
    @endif

    <link rel="dns-prefetch" href="https://www.googletagmanager.com">
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', 'G-TCY2R1G6QT');
        window.addEventListener('load', function () {
            var s = document.createElement('script');
            s.src = 'https://www.googletagmanager.com/gtag/js?id=G-TCY2R1G6QT';
            s.async = true;
            document.head.appendChild(s);
        }, { once: true });
    </script>
</head>
<body>
    @if(!empty($hasPreloader))
        @include('layouts.partials.preloader', ['locale' => $locale])
    @endif

    @include('layouts.partials.public-header', ['locale' => $locale, 'altRoute' => $altRoute ?? null, 'altUrl' => $altUrl ?? null])

    <main>
        @yield('contenido')
    </main>

    @include('layouts.partials.public-footer', ['locale' => $locale])
    @include('layouts.partials.public-wasa')
    @include('layouts.partials.back-to-top', ['locale' => $locale])
    @include('layouts.partials.contact-modal', ['locale' => $locale])

    @stack('scripts')
</body>
</html>
