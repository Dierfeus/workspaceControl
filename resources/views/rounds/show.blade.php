@extends('layouts.app')

@section('title', 'Обход ' . $round->date->format('d.m.Y'))

@section('content')
@php $engineer = \App\Support\Access::is('engineer'); @endphp

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0">
            Обход {{ $round->date->format('d.m.Y') }}
            @include('rounds._status', ['status' => $round->status])
        </h1>
        <div class="text-muted">Техник: {{ $round->technician?->name ?? '—' }}</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('rounds.index', ['date' => $round->date->toDateString()]) }}" class="btn btn-outline-secondary">К графику</a>
        @if ($round->status === 'planned')
            <form method="POST" action="{{ route('rounds.start', $round) }}">@csrf<button class="btn btn-outline-primary">Начать обход</button></form>
        @endif
        @if ($editable)
            <form method="POST" action="{{ route('rounds.finish', $round) }}" data-confirm="Завершить обход? Проверено {{ $round->checked_total }} из {{ $round->workplaces_total }} рабочих мест.">
                @csrf<button class="btn btn-success">Завершить обход</button>
            </form>
        @elseif ($round->status === 'completed')
            <form method="POST" action="{{ route('rounds.reopen', $round) }}">@csrf<button class="btn btn-outline-secondary">Возобновить</button></form>
        @endif
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        @include('rounds._progress', ['checked' => $round->checked_total, 'total' => $round->workplaces_total])
        <div class="small text-muted mt-2">
            @if ($round->started_at) Начат: {{ $round->started_at->format('d.m.Y H:i') }}. @endif
            @if ($round->finished_at) Завершён: {{ $round->finished_at->format('d.m.Y H:i') }}. @endif
            Не обязательно проверять все места — обход можно оставить незавершённым.
        </div>
        @if ($round->comment)
            <div class="mt-2" style="white-space: pre-line"><strong>Задача:</strong> {{ $round->comment }}</div>
        @endif
    </div>
</div>

@foreach ($rooms as $room)
    <div class="card shadow-sm mb-3">
        <div class="card-header d-flex justify-content-between">
            <strong>Аудитория {{ $room->name }}</strong>
            <span class="text-muted small">мест: {{ $room->workplaces->count() }}</span>
        </div>
        <ul class="list-group list-group-flush">
            @forelse ($room->workplaces->sortBy('name', SORT_NATURAL) as $workplace)
                @php
                    $check = $checks[$workplace->id] ?? null;
                    $items = $problems[$workplace->id] ?? collect();
                    $computer = $workplace->computer;
                @endphp
                <li class="list-group-item">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <a href="{{ route('workplaces.show', $workplace) }}" class="fw-semibold text-decoration-none">{{ $workplace->name }}</a>
                            <span class="text-muted">· {{ $computer?->name ?? 'ПК не указан' }}</span>
                            @if ($computer?->inventory_number)<span class="text-muted">· инв. {{ $computer->inventory_number }}</span>@endif
                            <div class="small text-muted">
                                {{ collect([$computer?->cpu, $computer?->ram_gb ? $computer->ram_gb . ' ГБ' : null, $computer?->os])->filter()->implode(' · ') ?: 'Характеристики не указаны' }}
                            </div>
                        </div>
                        <div class="text-end">
                            @if ($check)
                                <span class="badge bg-{{ $check->result === 'ok' ? 'success' : 'danger' }}">
                                    {{ $check->result === 'ok' ? 'Проверено' : 'Неисправность' }}
                                </span>
                                <div class="small text-muted">{{ $check->checked_at->format('H:i') }}</div>
                            @else
                                <span class="badge text-bg-light border">Не проверено</span>
                            @endif
                        </div>
                    </div>

                    @if ($check?->comment)
                        <div class="small mt-1" style="white-space: pre-line">💬 {{ $check->comment }}</div>
                    @endif

                    @foreach ($items as $problem)
                        <div class="border-start border-3 border-{{ \App\Models\Problem::STATUSES[$problem->status][1] === 'purple' ? 'secondary' : \App\Models\Problem::STATUSES[$problem->status][1] }} ps-2 mt-2">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <a href="{{ route('problems.show', $problem) }}" class="text-decoration-none">#{{ $problem->id }}</a>
                                    @include('problems._status', ['status' => $problem->status])
                                    <span class="small text-muted">
                                        {{ $problem->device ? $problem->device->category->name . ' · ' : '' }}{{ $problem->author?->name }}, {{ $problem->created_at->format('d.m H:i') }}
                                        @if ($problem->technician) · техник {{ $problem->technician->name }} @endif
                                    </span>
                                </div>
                                @include('problems._quick', ['problem' => $problem])
                            </div>
                            <div style="white-space: pre-line">{{ $problem->description }}</div>
                        </div>
                    @endforeach

                    @if ($editable)
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <form method="POST" action="{{ route('rounds.check', [$round, $workplace]) }}" class="d-flex gap-1">
                                @csrf
                                <input type="hidden" name="result" value="ok">
                                <button class="btn btn-sm {{ $check?->result === 'ok' ? 'btn-success' : 'btn-outline-success' }}">✓ Проверено</button>
                            </form>
                            <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#fault{{ $workplace->id }}">⚠ Неисправность</button>
                            @if ($check)
                                <form method="POST" action="{{ route('rounds.check', [$round, $workplace]) }}">
                                    @csrf
                                    <input type="hidden" name="result" value="reset">
                                    <button class="btn btn-sm btn-link text-muted">Снять отметку</button>
                                </form>
                            @endif
                        </div>
                        <div class="collapse mt-2" id="fault{{ $workplace->id }}">
                            <form method="POST" action="{{ route('rounds.check', [$round, $workplace]) }}" class="border rounded p-2 bg-light">
                                @csrf
                                <input type="hidden" name="result" value="fault">
                                @if ($workplace->devices->isNotEmpty())
                                    <select name="device_id" class="form-select form-select-sm mb-2" aria-label="Оборудование">
                                        <option value="">Компьютер целиком / не выбрано</option>
                                        @foreach ($workplace->devices as $device)
                                            <option value="{{ $device->id }}">{{ $device->category->name }} «{{ $device->name }}»</option>
                                        @endforeach
                                    </select>
                                @endif
                                <textarea name="description" rows="2" class="form-control form-control-sm mb-2" placeholder="Что неисправно" required maxlength="5000"></textarea>
                                <textarea name="comment" rows="1" class="form-control form-control-sm mb-2" placeholder="Комментарий (необязательно)" maxlength="5000"></textarea>
                                <button class="btn btn-sm btn-danger">Создать проблему</button>
                            </form>
                        </div>
                    @endif
                </li>
            @empty
                <li class="list-group-item text-muted">В аудитории нет рабочих мест.</li>
            @endforelse
        </ul>
    </div>
@endforeach

@if ($engineer)
    <div class="card shadow-sm">
        <div class="card-header">История обхода</div>
        <ul class="list-group list-group-flush">
            @forelse ($events as $event)
                <li class="list-group-item">
                    <div class="small text-muted">{{ $event->created_at->format('d.m.Y H:i') }} · {{ $event->user?->name ?? '—' }}</div>
                    <div style="white-space: pre-line">{{ $event->event }}</div>
                </li>
            @empty
                <li class="list-group-item text-muted">Записей нет.</li>
            @endforelse
        </ul>
    </div>
@endif
@endsection
