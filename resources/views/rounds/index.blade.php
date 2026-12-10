@extends('layouts.app')

@section('title', 'График обходов')

@section('content')
@php $engineer = auth()->user()->hasRole('engineer'); @endphp

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <div class="d-flex align-items-center gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('rounds.index', ['date' => $date->copy()->subDay()->toDateString()]) }}" aria-label="Предыдущий день">‹</a>
        <h1 class="h3 mb-0">
            {{ $date->isToday() ? 'Сегодня' : 'График' }}, {{ $date->format('d.m.Y') }}
        </h1>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('rounds.index', ['date' => $date->copy()->addDay()->toDateString()]) }}" aria-label="Следующий день">›</a>
        @unless ($date->isToday())
            <a class="btn btn-link btn-sm" href="{{ route('rounds.index') }}">Сегодня</a>
        @endunless
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('rounds.history') }}" class="btn btn-outline-secondary btn-sm">История</a>
        @if ($engineer)
            <a href="{{ route('rounds.create', ['date' => $date->toDateString()]) }}" class="btn btn-primary">Назначить обход</a>
        @endif
    </div>
</div>

@if ($engineer)
    {{-- ===== Инженер: все техники, прогресс, новые заявки ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Обходов завершено</div>
                <div class="fs-4">{{ $progress['rounds_done'] }} <span class="text-muted fs-6">из {{ $progress['rounds'] }}</span></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Рабочих мест проверено</div>
                <div class="fs-4">{{ $progress['checked'] }} <span class="text-muted fs-6">из {{ $progress['workplaces'] }}</span></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Новых проблем</div>
                <div class="fs-4 {{ $newCount ? 'text-danger' : '' }}">{{ $newCount }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Нерешённых проблем</div>
                <div class="fs-4">{{ $openCount }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            @forelse ($technicians as $technician)
                @php $mine = $rounds[$technician->id] ?? collect(); @endphp
                <div class="card shadow-sm mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>{{ $technician->name }}</strong>
                        <a href="{{ route('rounds.create', ['date' => $date->toDateString(), 'technician_id' => $technician->id]) }}" class="btn btn-sm btn-outline-primary">+ Назначить</a>
                    </div>
                    <div class="card-body pb-1">
                        @forelse ($mine as $round)
                            @include('rounds._round', ['round' => $round])
                        @empty
                            <p class="text-muted">На этот день обходов нет.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="alert alert-info">
                    Нет пользователей с ролью «Техник». Назначьте роль на странице
                    <a href="{{ route('users.index') }}">«Пользователи и роли»</a>.
                </div>
            @endforelse
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Новые заявки без техника @if ($unassignedCount)<span class="badge bg-danger">{{ $unassignedCount }}</span>@endif</span>
                    <a href="{{ route('problems.index', ['status' => 'new']) }}" class="small">Все</a>
                </div>
                <ul class="list-group list-group-flush">
                    @forelse ($unassigned as $problem)
                        <li class="list-group-item">
                            <a href="{{ route('problems.show', $problem) }}" class="text-decoration-none">
                                <strong>{{ $problem->workplace->room->name }} — {{ $problem->workplace->name }}</strong>
                            </a>
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($problem->description, 70) }}</div>
                            <div class="mt-1">@include('problems._assign', ['problem' => $problem])</div>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Все заявки распределены.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@else
    {{-- ===== Техник: свой график и задачи ===== --}}
    <div class="row g-3">
        <div class="col-lg-7">
            <h2 class="h5">Мои обходы</h2>
            @forelse ($rounds as $round)
                @include('rounds._round', ['round' => $round])
            @empty
                <p class="text-muted">На этот день обходов нет.</p>
            @endforelse
        </div>

        <div class="col-lg-5">
            <h2 class="h5">Заявки <span class="badge bg-{{ $myOpen ? 'danger' : 'secondary' }}">{{ $myOpen }}</span>
                <span class="text-muted fs-6 fw-normal">нерешённых у вас</span></h2>
            <div class="card shadow-sm">
                <ul class="list-group list-group-flush">
                    @forelse ($tasks as $problem)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between gap-2">
                                <a href="{{ route('problems.show', $problem) }}" class="text-decoration-none">
                                    <strong>{{ $problem->workplace->room->name }} — {{ $problem->workplace->name }}</strong>
                                </a>
                                @include('problems._status', ['status' => $problem->status])
                            </div>
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($problem->description, 80) }}</div>
                            <div class="mt-1 d-flex align-items-center gap-2">
                                @include('problems._quick', ['problem' => $problem])
                                @unless ($problem->technician_id)<span class="small text-muted">свободна</span>@endunless
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Нерешённых заявок нет.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endif
@endsection
