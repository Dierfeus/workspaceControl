@extends('layouts.app')

@section('title', 'Рабочее место ' . $workplace->name)

@section('content')
@php
    $engineer = auth()->user()->isEngineer();
    $tab = request('tab', 'info');
@endphp

<div class="head">
    <div>
        <h1>Рабочее место {{ $workplace->name }}</h1>
        <div class="muted">Аудитория <a href="{{ route('rooms.show', $workplace->room) }}">{{ $workplace->room->name }}</a></div>
    </div>
    <div class="actions">
        <a href="{{ route('problems.create', ['workplace' => $workplace->id]) }}" class="btn danger">Создать заявку</a>
        @if ($engineer)
            <a href="{{ route('scan.index', ['workplace' => $workplace->id]) }}" class="btn">Сканирование</a>
            <a href="{{ route('workplaces.edit', $workplace) }}" class="btn primary">Изменить</a>
            <form class="inline" method="POST" action="{{ route('workplaces.destroy', $workplace) }}" onsubmit="return confirm('Удалить рабочее место вместе с компьютером и устройствами?')">
                @csrf
                @method('DELETE')
                <button class="btn danger">Удалить</button>
            </form>
        @endif
    </div>
</div>

<div class="subtabs">
    <a href="?tab=info" class="{{ $tab == 'info' ? 'active' : '' }}">Карточка</a>
    <a href="?tab=problems" class="{{ $tab == 'problems' ? 'active' : '' }}">Заявки ({{ $problems->count() }})</a>
    @if ($engineer)
        <a href="?tab=history" class="{{ $tab == 'history' ? 'active' : '' }}">История ({{ $histories->count() }})</a>
    @endif
</div>

@if ($tab == 'problems')
    <div class="card flush">
        <ul class="list">
            @forelse ($problems as $problem)
                <li>
                    <div class="row">
                        <a href="{{ route('problems.show', $problem) }}">№{{ $problem->id }} · {{ $problem->created_at->format('d.m.Y H:i') }}</a>
                        <span class="badge s-{{ $problem->status }}">{{ $problem->statusName() }}</span>
                    </div>
                    <div>{{ \Illuminate\Support\Str::limit($problem->description, 140) }}</div>
                    <div class="small muted">{{ $problem->author?->name }}@if ($problem->technician) · техник {{ $problem->technician->name }}@endif</div>
                </li>
            @empty
                <li class="muted">Заявок нет.</li>
            @endforelse
        </ul>
    </div>
@elseif ($tab == 'history' && $engineer)
    <div class="table-wrap">
        <table>
            <thead><tr><th>Дата и время</th><th>Пользователь</th><th>Тип изменения</th><th>Описание</th></tr></thead>
            <tbody>
                @forelse ($histories as $history)
                    <tr>
                        <td class="nowrap">{{ $history->created_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $history->user?->name ?? '—' }}</td>
                        <td>{{ $history->type }}</td>
                        <td class="pre">{{ $history->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Изменений пока нет.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@else
    <div class="card">
        <h2>Основная информация</h2>
        <dl class="info">
            <dt>Дата инвентаризации</dt>
            <dd>{{ $workplace->inventoried_at?->format('d.m.Y') ?? '—' }}</dd>
            <dt>Примечание</dt>
            <dd class="pre">{{ $workplace->note ?? '—' }}</dd>
        </dl>
    </div>

    <div class="card">
        <h2>Компьютер</h2>
        <dl class="info">
            @foreach (\App\Models\Computer::FIELDS as $field => $label)
                <dt>{{ $label }}</dt>
                <dd class="pre">{{ $workplace->computer?->$field ?? '—' }}</dd>
            @endforeach
        </dl>
    </div>

    <div class="card">
        <h2>Периферия</h2>
        @if ($engineer && $missing->isNotEmpty())
            <div class="alert warn">
                Не указано:
                @foreach ($missing as $category)
                    <a class="btn sm" href="{{ route('devices.create', [$workplace, 'category' => $category->id]) }}">+ {{ $category->name }}</a>
                @endforeach
            </div>
        @endif
        @include('devices._table', ['devices' => $peripherals])
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Дополнительное оборудование</h2>
            @if ($engineer)
                <a href="{{ route('devices.create', $workplace) }}" class="btn sm primary">Добавить устройство</a>
            @endif
        </div>
        @include('devices._table', ['devices' => $extraDevices])
    </div>
@endif
@endsection
