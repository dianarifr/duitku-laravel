<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f3ec" id="theme-color-meta">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.pwa-head')
    <title>@yield('title', $title ?? 'Duitku')</title>
    <script>
        (function () {
            var theme = localStorage.getItem('duitku.theme')
                || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.dataset.theme = theme;
        })();
    </script>
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper font-sans text-ink">
    <main class="mx-auto h-full max-w-md pb-28">
        @include('partials.flash')
        @yield('content')
        {{ $slot ?? '' }}
    </main>

    @include('partials.bottom-nav')
    @include('partials.action-hub')
    @include('partials.confirm-modal')
    @livewireScripts
</body>
</html>
