<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Учёт рабочих мест')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@auth
    @php
        $me = auth()->user();
        // Число на вкладке «Заявки»: у инженера новые, у дежурного техника все нерешённые
        $badge = $me->isEngineer()
            ? \App\Models\Problem::where('status', 'new')->count()
            : ($me->isOnDutyToday() ? \App\Models\Problem::whereIn('status', \App\Models\Problem::OPEN)->count() : 0);
    @endphp

    <header class="top">
        <div class="wrap">
            <a class="brand" href="/">Учёт рабочих мест</a>

            @if ($me->isEngineer())
                <form class="search" method="GET" action="{{ route('search') }}">
                    <input class="sm" type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Инв. номер или имя ПК" required>
                    <button class="btn sm">Найти</button>
                </form>
            @endif

            <div class="user">
                <span>{{ $me->name }} · <span class="muted">{{ $me->role->name }}</span></span>
                @if ($me->isEngineer())
                    <a href="{{ route('users.index') }}">Пользователи</a>
                @endif
                <a href="{{ route('rounds.history') }}">История обходов</a>
                <form class="inline" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn sm">Выйти</button>
                </form>
            </div>
        </div>
    </header>

    <nav class="tabs">
        <a href="{{ route('rounds.index') }}" class="{{ request()->routeIs('rounds.*') ? 'active' : '' }}">График обходов</a>
        <a href="{{ route('problems.index') }}" class="{{ request()->routeIs('problems.*') ? 'active' : '' }}">
            Заявки @if ($badge > 0)<span class="count">{{ $badge }}</span>@endif
        </a>
        <a href="{{ route('rooms.index') }}" class="{{ request()->routeIs('rooms.*') ? 'active' : '' }}">Аудитории</a>
        @if ($me->isEngineer())
            <a href="{{ route('workplaces.index') }}" class="{{ request()->routeIs('workplaces.*', 'devices.*', 'search') ? 'active' : '' }}">Рабочие места</a>
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">Отчёты</a>
            <a href="{{ route('scan.index') }}" class="{{ request()->routeIs('scan.*') ? 'active' : '' }}">Сканирование</a>
        @endif
    </nav>
@endauth

<main class="wrap">
    @if (session('success'))
        <div class="alert success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert error-box">{{ session('error') }}</div>
    @endif
    @error('status')
        <div class="alert error-box">{{ $message }}</div>
    @enderror

    @yield('content')
</main>
</body>
</html>
