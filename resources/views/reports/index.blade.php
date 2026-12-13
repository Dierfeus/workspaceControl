@extends('layouts.app')

@section('title', 'Отчёты')

@section('content')
<div class="head"><h1>Отчёты</h1></div>

<div class="grid stats" style="margin-bottom: 16px">
    @foreach ($totals as $label => $value)
        <div class="stat">
            <div class="label">{{ $label }}</div>
            <div class="value">{{ $value }}</div>
        </div>
    @endforeach
</div>

<div class="grid cols-2">
    <div class="card">
        <h2>Заявки по статусам</h2>
        @foreach (\App\Models\Problem::STATUSES as $key => $name)
            <div class="row" style="padding: 6px 0">
                <span class="badge s-{{ $key }}">{{ $name }}</span>
                <strong>{{ $problemStats[$key] ?? 0 }}</strong>
            </div>
        @endforeach
    </div>

    <div class="card">
        <h2>Обходы за 30 дней</h2>
        @foreach (\App\Models\Round::STATUSES as $key => $name)
            <div class="row" style="padding: 6px 0">
                <span class="badge r-{{ $key }}">{{ $name }}</span>
                <strong>{{ $roundStats[$key] ?? 0 }}</strong>
            </div>
        @endforeach
    </div>
</div>

<div class="card">
    <h2>Выгрузка в Excel (CSV)</h2>
    <form class="filters" method="GET" action="{{ route('reports.export', 'inventory') }}">
        <select name="room_id">
            <option value="">Все аудитории</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}">{{ $room->name }}</option>
            @endforeach
        </select>
        <button class="btn primary">Инвентаризация рабочих мест</button>
    </form>
    <div class="buttons">
        <a href="{{ route('reports.export', 'problems') }}" class="btn">Все заявки</a>
        <a href="{{ route('reports.export', 'rounds') }}" class="btn">Все обходы</a>
    </div>
</div>
@endsection
