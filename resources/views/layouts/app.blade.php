<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Учёт рабочих мест')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<!-- Yandex.Metrika counter -->
<script type="text/javascript">
    (function(m,e,t,r,i,k,a){
        m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
        m[i].l=1*new Date();
        for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
        k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
    })(window, document,'script','https://mc.yandex.ru/metrika/tag.js?id=115065659', 'ym');

    ym(115065659, 'init', {ssr:true, webvisor:true, clickmap:true, ecommerce:"dataLayer", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
</script>
<noscript><div><img src="https://mc.yandex.ru/watch/115065659" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
<!-- /Yandex.Metrika counter -->
@auth
    @php
        $me = auth()->user();
        // Число на вкладке «Заявки»: у инженера новые, у техника его нерешённые
        $badge = $me->isEngineer()
            ? \App\Models\Problem::where('status', 'new')->count()
            : \App\Models\Problem::where('technician_id', $me->id)->whereIn('status', \App\Models\Problem::OPEN)->count();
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
