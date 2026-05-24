<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $judul ?? $systemName }}</title>

    {{-- Google Fonts — Inter for a clean, modern feel --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body">

    {{-- ── App Shell: sidebar + main area ── --}}
    <div class="app-shell">
        <div id="sidebar-backdrop" class="sidebar-backdrop hidden" aria-hidden="true"></div>

        @include('partials.sidebar')

        <div class="app-main">
            @include('partials.topbar')

            <main class="app-content">
                <div class="app-content__inner">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    @if ($aiChatEnabled && auth()->user()?->hasPermission('ai_chat.use'))
        @include('partials.ai-chat')
    @endif
</body>
</html>
