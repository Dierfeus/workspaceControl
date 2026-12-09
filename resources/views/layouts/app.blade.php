<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — Учет рабочих мест</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>.bg-purple{background-color:#6f42c1!important;color:#fff}</style>
</head>
<body class="bg-light">
    @auth
        @php
            $me = auth()->user();
            $role = \App\Support\Access::role($me);
            $badge = \App\Support\Access::problemBadge($me);
            $firstRoute = fn (array $names) => collect($names)->first(fn ($name) => \Illuminate\Support\Facades\Route::has($name));
        @endphp
        <nav class="navbar navbar-dark bg-dark">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/') }}">Учет рабочих мест</a>
                <div class="d-flex align-items-center gap-2">
                    @if ($role === 'engineer')
                        <form method="GET" action="{{ route('search') }}" class="d-flex" role="search">
                            <input type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" class="form-control form-control-sm me-2" placeholder="Инв. номер или имя ПК" aria-label="Поиск" required>
                            <button class="btn btn-light btn-sm">Найти</button>
                        </form>
                    @endif
                    <div class="dropdown">
                        <button class="btn btn-outline-light btn-sm dropdown-toggle" data-bs-toggle="dropdown" type="button">
                            {{ $me->name }} · {{ \App\Support\Access::ROLES[$role] ?? $role }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @if ($role === 'engineer')
                                <li><a class="dropdown-item" href="{{ route('users.index') }}">Пользователи и роли</a></li>
                            @endif
                            @if ($role !== 'teacher')
                                <li><a class="dropdown-item" href="{{ route('rounds.history') }}">История обходов</a></li>
                            @endif
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="dropdown-item">Выйти</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        {{-- Основная навигация: вкладки по ролям --}}
        <div class="bg-white border-bottom mb-4">
            <div class="container">
                <ul class="nav nav-tabs border-bottom-0">
                    @if ($role !== 'teacher')
                        <li class="nav-item">
                            <a class="nav-link text-nowrap {{ request()->routeIs('rounds.*') ? 'active' : '' }}" href="{{ route('rounds.index') }}">График обходов</a>
                        </li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link text-nowrap {{ request()->routeIs('problems.*') ? 'active' : '' }}" href="{{ route('problems.index') }}">
                            {{ $role === 'teacher' ? 'Мои заявки' : 'Заявки' }}
                            @if ($badge > 0)
                                <span class="badge rounded-pill {{ $role === 'teacher' ? 'bg-primary' : 'bg-danger' }} ms-1" title="{{ $role === 'engineer' ? 'Новых заявок' : ($role === 'technician' ? 'Нерешённых заявок у вас' : 'Изменился статус') }}">{{ $badge }}</span>
                            @endif
                        </a>
                    </li>
                    @if ($role === 'engineer')
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-nowrap {{ request()->routeIs('rooms.*', 'workplaces.*', 'search') ? 'active' : '' }}" data-bs-toggle="dropdown" href="#" role="button">Аудитории</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('rooms.index') }}">Аудитории</a></li>
                                <li><a class="dropdown-item" href="{{ route('workplaces.index') }}">Все рабочие места</a></li>
                            </ul>
                        </li>
                        @foreach ([['Отчеты', ['reports.index'], 'reports*'], ['Сканирование', ['scan.index'], 'scan*']] as $optional)
                            @php [$title, $names, $pattern] = $optional; @endphp
                            @if ($routeName = $firstRoute($names))
                                <li class="nav-item">
                                    <a class="nav-link text-nowrap {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($routeName) }}">{{ $title }}</a>
                                </li>
                            @endif
                        @endforeach
                    @else
                        <li class="nav-item">
                            <a class="nav-link text-nowrap {{ request()->routeIs('rooms.*', 'workplaces.*') ? 'active' : '' }}" href="{{ route('rooms.mine') }}">Аудитории</a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    @endauth

    <main class="container pb-5">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @auth
            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
        @endauth

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Подтверждение для форм с атрибутом data-confirm
        document.addEventListener('submit', function (event) {
            const message = event.target.dataset.confirm;
            if (message && !confirm(message)) {
                event.preventDefault();
            }
        });
    </script>
</body>
</html>
