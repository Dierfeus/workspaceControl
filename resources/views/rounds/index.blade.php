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
</div>

{{-- Дежурные недели: техники назначаются по кругу автоматически --}}
<div class="card">
    <h2>Дежурные на неделе</h2>
    <div class="row" style="gap: 8px">
        @foreach ($week as $day)
            <a href="{{ route('rounds.index', ['date' => $day['date']->toDateString()]) }}" class="tag" @if ($day['date']->isSameDay($date)) style="font-weight: 700" @endif>
                {{ $day['date']->format('d.m') }} · {{ $day['technician']?->name ?? 'нет техников' }}
            </a>
        @endforeach
    </div>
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
            <div class="card">
                <h2>Обходы на этот день</h2>
                @forelse ($rounds as $round)
                    @include('rounds._round')
                @empty
                    <p class="muted" style="margin: 0">На этот день обходов нет (обходы создаются на рабочие дни текущей недели).</p>
                @endforelse
            </div>
        </div>

        <div class="card flush">
            <h2>Новые заявки</h2>
            <ul class="list">
                @forelse ($newProblems as $problem)
                    <li>
                        <a href="{{ route('problems.show', $problem) }}"><strong>{{ $problem->workplace->room->name }} — {{ $problem->workplace->name }}</strong></a>
                        <div class="small muted">{{ \Illuminate\Support\Str::limit($problem->description, 70) }}</div>
                    </li>
                @empty
                    <li class="muted">Новых заявок нет.</li>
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
            <h2>Заявки <span class="badge s-new">{{ $tasks->count() }}</span> <span class="small muted">{{ auth()->user()->isOnDutyToday() ? 'сегодня обход у вас – заявки ваши' : 'выполняет дежурный техник' }}</span></h2>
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
