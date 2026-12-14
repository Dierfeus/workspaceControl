@extends('layouts.app')

@section('title', 'Обход ' . $round->date->format('d.m.Y'))

@section('content')
@php
    $engineer = auth()->user()->isEngineer();
    $editable = $round->isEditable();
@endphp

<div class="head">
    <div>
        <h1>Обход {{ $round->date->format('d.m.Y') }} <span class="badge r-{{ $round->status }}">{{ $round->statusName() }}</span></h1>
        <div class="muted">Обход ведёт: {{ $round->technician?->name ?? '—' }}</div>
    </div>
    <div class="actions">
        <a href="{{ route('rounds.index', ['date' => $round->date->toDateString()]) }}" class="btn">К графику</a>
        @if ($round->status == 'planned')
            <form class="inline" method="POST" action="{{ route('rounds.start', $round) }}">@csrf<button class="btn">Начать обход</button></form>
        @endif
        @if ($editable)
            <form class="inline" method="POST" action="{{ route('rounds.finish', $round) }}" onsubmit="return confirm('Завершить обход? Проверено {{ $round->checked() }} из {{ $round->total() }} мест.')">
                @csrf<button class="btn primary">Завершить обход</button>
            </form>
        @elseif ($round->status == 'completed')
            <form class="inline" method="POST" action="{{ route('rounds.reopen', $round) }}">@csrf<button class="btn">Возобновить</button></form>
        @endif
    </div>
</div>

<div class="card">
    @include('rounds._progress', ['checked' => $round->checked(), 'total' => $round->total()])
    <div class="small muted" style="margin-top: 8px">
        @if ($round->started_at) Начат: {{ $round->started_at->format('d.m.Y H:i') }}. @endif
        @if ($round->finished_at) Завершён: {{ $round->finished_at->format('d.m.Y H:i') }}. @endif
        Проверять все места необязательно — обход можно оставить незавершённым.
    </div>
    @if ($round->comment)
        <div class="pre" style="margin-top: 10px"><strong>Задача:</strong> {{ $round->comment }}</div>
    @endif
</div>

@foreach ($rooms as $room)
    <div class="card flush">
        <h2>Аудитория {{ $room->name }}</h2>

        @forelse ($room->workplaces->sortBy('name', SORT_NATURAL) as $workplace)
            @php
                $check = $checks[$workplace->id] ?? null;
                $computer = $workplace->computer;
            @endphp
            <div class="place">
                <div class="row">
                    <div>
                        <a href="{{ route('workplaces.show', $workplace) }}"><strong>{{ $workplace->name }}</strong></a>
                        <span class="muted">· {{ $computer?->name ?? 'ПК не указан' }}@if ($computer?->inventory_number) · инв. {{ $computer->inventory_number }}@endif</span>
                        <div class="small muted">
                            {{ collect([$computer?->cpu, $computer?->ram_gb ? $computer->ram_gb . ' ГБ' : null, $computer?->os])->filter()->implode(' · ') ?: 'Характеристики не указаны' }}
                        </div>
                    </div>
                    <div class="right">
                        @if ($check)
                            <span class="badge {{ $check->result == 'ok' ? 'good' : 'bad' }}">{{ $check->result == 'ok' ? 'Проверено' : 'Неисправность' }}</span>
                            <div class="small muted">{{ $check->checked_at->format('H:i') }}</div>
                        @else
                            <span class="badge">Не проверено</span>
                        @endif
                    </div>
                </div>

                @if ($check?->comment)
                    <div class="small pre" style="margin-top: 6px">{{ $check->comment }}</div>
                @endif

                @foreach ($problems[$workplace->id] ?? [] as $problem)
                    <div class="problem-line">
                        <div class="row">
                            <div>
                                <a href="{{ route('problems.show', $problem) }}">№{{ $problem->id }}</a>
                                <span class="badge s-{{ $problem->status }}">{{ $problem->statusName() }}</span>
                                <span class="small muted">
                                    {{ $problem->device ? $problem->device->category->name . ' · ' : '' }}{{ $problem->author?->name }}, {{ $problem->created_at->format('d.m H:i') }}
                                    @if ($problem->technician) · техник {{ $problem->technician->name }}@endif
                                </span>
                            </div>
                            @include('problems._quick')
                        </div>
                        <div class="pre">{{ $problem->description }}</div>
                    </div>
                @endforeach

                @if ($editable)
                    <div class="buttons" style="margin-top: 12px">
                        <form class="inline" method="POST" action="{{ route('rounds.check', [$round, $workplace]) }}">
                            @csrf
                            <input type="hidden" name="result" value="ok">
                            <button class="btn sm ok">✓ Проверено</button>
                        </form>
                        @if ($check)
                            <form class="inline" method="POST" action="{{ route('rounds.check', [$round, $workplace]) }}">
                                @csrf
                                <input type="hidden" name="result" value="reset">
                                <button class="btn sm link">Снять отметку</button>
                            </form>
                        @endif
                    </div>

                    <details class="fault">
                        <summary class="btn sm danger">Неисправность</summary>
                        <form method="POST" action="{{ route('rounds.check', [$round, $workplace]) }}">
                            @csrf
                            <input type="hidden" name="result" value="fault">
                            @if ($workplace->devices->isNotEmpty())
                                <div class="field">
                                    <select name="device_id">
                                        <option value="">Компьютер целиком / не выбрано</option>
                                        @foreach ($workplace->devices as $device)
                                            <option value="{{ $device->id }}">{{ $device->category->name }} «{{ $device->name }}»</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="field">
                                <textarea name="description" rows="2" placeholder="Что неисправно" required></textarea>
                            </div>
                            <div class="field">
                                <textarea name="comment" rows="1" placeholder="Комментарий (необязательно)"></textarea>
                            </div>
                            <button class="btn sm danger">Создать заявку</button>
                        </form>
                    </details>
                @endif
            </div>
        @empty
            <div class="place muted">В аудитории нет рабочих мест.</div>
        @endforelse
    </div>
@endforeach

@if ($engineer)
    <div class="card flush">
        <h2>Журнал обхода</h2>
        <ul class="list">
            @forelse ($events as $event)
                <li>
                    <div class="small muted">{{ $event->created_at->format('d.m.Y H:i') }} · {{ $event->user?->name ?? '—' }}</div>
                    <div class="pre">{{ $event->event }}</div>
                </li>
            @empty
                <li class="muted">Записей нет.</li>
            @endforelse
        </ul>
    </div>
@endif

@if ($errors->has('description') || $errors->has('result'))
    <div class="alert error-box">{{ $errors->first('description') ?: $errors->first('result') }}</div>
@endif
@endsection
