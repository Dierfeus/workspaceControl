@extends('layouts.app')

@section('title', 'График обходов')

@section('content')
@php $engineer = auth()->user()->isEngineer(); @endphp

<div class="head">
    <div class="actions">
        <a class="btn sm" href="{{ route('rounds.index', ['date' => $date->copy()->subDay()->toDateString()]) }}">←</a>
        <h1>{{ $date->isToday() ? 'Сегодня' : 'График' }}, {{ $date->format('d.m.Y') }}</h1>
        <a class="btn sm" href="{{ route('rounds.index', ['date' => $date->copy()->addDay()->toDateString()]) }}">→</a>
        @unless ($date->isToday())
            <a class="btn sm link" href="{{ route('rounds.index') }}">Сегодня</a>
        @endunless
    </div>
    @if ($engineer)
        <a href="{{ route('rounds.create', ['date' => $date->toDateString()]) }}" class="btn primary">Назначить обход</a>
    @endif
</div>

@if ($engineer)
    <div class="grid stats" style="margin-bottom: 16px">
        <div class="stat">
            <div class="label">Обходов завершено</div>
            <div class="value">{{ $rounds->where('status', 'completed')->count() }} <small>из {{ $rounds->count() }}</small></div>
        </div>
        <div class="stat">
            <div class="label">Рабочих мест проверено</div>
            <div class="value">{{ $checked }} <small>из {{ $total }}</small></div>
        </div>
        <div class="stat">
            <div class="label">Новых заявок</div>
            <div class="value {{ $newCount ? 'bad' : '' }}">{{ $newCount }}</div>
        </div>
        <div class="stat">
            <div class="label">Нерешённых заявок</div>
            <div class="value">{{ $openCount }}</div>
        </div>
    </div>

    <div class="split">
        <div>
            @forelse ($technicians as $technician)
                <div class="card">
                    <div class="card-head">
                        <h2>{{ $technician->name }}</h2>
                        <a href="{{ route('rounds.create', ['date' => $date->toDateString(), 'technician_id' => $technician->id]) }}" class="btn sm">+ Назначить</a>
                    </div>
                    @forelse ($rounds->where('technician_id', $technician->id) as $round)
                        @include('rounds._round')
                    @empty
                        <p class="muted" style="margin: 0">На этот день обходов нет.</p>
                    @endforelse
                </div>
            @empty
                <div class="alert info">
                    Нет пользователей с ролью «Техник». Добавьте их на странице <a href="{{ route('users.index') }}">«Пользователи»</a>.
                </div>
            @endforelse
        </div>

        <div class="card flush">
            <h2>Новые заявки без техника</h2>
            <ul class="list">
                @forelse ($unassigned as $problem)
                    <li>
                        <a href="{{ route('problems.show', $problem) }}"><strong>{{ $problem->workplace->room->name }} — {{ $problem->workplace->name }}</strong></a>
                        <div class="small muted">{{ \Illuminate\Support\Str::limit($problem->description, 70) }}</div>
                        <div style="margin-top: 6px">@include('problems._assign')</div>
                    </li>
                @empty
                    <li class="muted">Все заявки распределены.</li>
                @endforelse
            </ul>
        </div>
    </div>
@else
    <div class="split">
        <div class="card">
            <h2>Мои обходы</h2>
            @forelse ($rounds as $round)
                @include('rounds._round')
            @empty
                <p class="muted" style="margin: 0">На этот день обходов нет.</p>
            @endforelse
        </div>

        <div class="card flush">
            <h2>Заявки <span class="badge s-new">{{ $tasks->where('technician_id', auth()->id())->count() }}</span> <span class="small muted">у вас в работе</span></h2>
            <ul class="list">
                @forelse ($tasks as $problem)
                    <li>
                        <div class="row">
                            <a href="{{ route('problems.show', $problem) }}"><strong>{{ $problem->workplace->room->name }} — {{ $problem->workplace->name }}</strong></a>
                            <span class="badge s-{{ $problem->status }}">{{ $problem->statusName() }}</span>
                        </div>
                        <div class="small muted">{{ \Illuminate\Support\Str::limit($problem->description, 80) }}</div>
                        <div style="margin-top: 6px">
                            @include('problems._quick')
                            @unless ($problem->technician_id)<span class="small muted">свободна</span>@endunless
                        </div>
                    </li>
                @empty
                    <li class="muted">Нерешённых заявок нет.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endif
@endsection
