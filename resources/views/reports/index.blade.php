@extends('layouts.app')

@section('title', 'Отчеты')

@section('content')
<h1 class="h3 mb-3">Отчеты</h1>

<div class="row g-3 mb-4">
    @foreach ($totals as $label => $value)
        <div class="col-6 col-lg-2">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">{{ $label }}</div>
                <div class="fs-4">{{ $value }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Заявки по статусам</div>
            <ul class="list-group list-group-flush">
                @foreach (\App\Models\Problem::STATUSES as $key => $status)
                    <li class="list-group-item d-flex justify-content-between">
                        @include('problems._status', ['status' => $key])
                        <strong>{{ $problemStats[$key] ?? 0 }}</strong>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Обходы за 30 дней</div>
            <ul class="list-group list-group-flush">
                @foreach (\App\Models\Round::STATUSES as $key => $status)
                    <li class="list-group-item d-flex justify-content-between">
                        @include('rounds._status', ['status' => $key])
                        <strong>{{ $roundStats[$key] ?? 0 }}</strong>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">Выгрузка в Excel (CSV)</div>
    <div class="card-body">
        <form method="GET" action="{{ route('reports.export', 'inventory') }}" class="d-flex flex-wrap gap-2 mb-3">
            <select name="room_id" class="form-select w-auto" aria-label="Аудитория">
                <option value="">Все аудитории</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}">{{ $room->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary">Инвентаризация рабочих мест</button>
        </form>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('reports.export', 'problems') }}" class="btn btn-outline-primary">Все заявки</a>
            <a href="{{ route('reports.export', 'rounds') }}" class="btn btn-outline-primary">Все обходы</a>
        </div>
    </div>
</div>
@endsection
