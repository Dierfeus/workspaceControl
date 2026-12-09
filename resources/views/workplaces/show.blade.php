@extends('layouts.app')

@section('title', 'Рабочее место ' . $workplace->name)

@section('content')
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Рабочее место {{ $workplace->name }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('problems.create', ['workplace' => $workplace->id]) }}" class="btn btn-outline-danger">Создать заявку</a>
        <a href="{{ route('workplaces.edit', $workplace) }}" class="btn btn-primary">Изменить</a>
        <form method="POST" action="{{ route('workplaces.destroy', $workplace) }}" data-confirm="Удалить рабочее место вместе с компьютером и устройствами?">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger">Удалить</button>
        </form>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#info" type="button">Карточка</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#problems" type="button">Заявки ({{ $problems->count() }})</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#history" type="button">История ({{ $histories->count() }})</button>
    </li>
</ul>

<div class="tab-content">
<div class="tab-pane fade show active" id="info">

<div class="card shadow-sm mb-3">
    <div class="card-header">Основная информация</div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4">Аудитория</dt>
            <dd class="col-sm-8"><a href="{{ route('rooms.show', $workplace->room) }}">{{ $workplace->room->name }}</a></dd>
            <dt class="col-sm-4">Название или номер</dt>
            <dd class="col-sm-8">{{ $workplace->name }}</dd>
            <dt class="col-sm-4">Имя компьютера</dt>
            <dd class="col-sm-8">{{ $workplace->computer?->name ?? '—' }}</dd>
            <dt class="col-sm-4">Инвентарный номер компьютера</dt>
            <dd class="col-sm-8">{{ $workplace->computer?->inventory_number ?? '—' }}</dd>
            <dt class="col-sm-4">Дата последней инвентаризации</dt>
            <dd class="col-sm-8">{{ $workplace->inventoried_at?->format('d.m.Y') ?? '—' }}</dd>
            <dt class="col-sm-4">Примечание</dt>
            <dd class="col-sm-8" style="white-space: pre-line">{{ $workplace->note ?? '—' }}</dd>
        </dl>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header">Компьютер</div>
    <div class="card-body">
        <dl class="row mb-0">
            @foreach (\App\Models\Computer::FIELDS as $field => $label)
                <dt class="col-sm-4">{{ $label }}</dt>
                <dd class="col-sm-8" style="white-space: pre-line">{{ $workplace->computer?->$field ?? '—' }}</dd>
            @endforeach
            @foreach ($workplace->computer?->extra ?? [] as $label => $value)
                <dt class="col-sm-4">{{ $label }}</dt>
                <dd class="col-sm-8">{{ $value }}</dd>
            @endforeach
        </dl>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header">Периферия</div>
    <div class="card-body">
        @if ($missing->isNotEmpty())
            <div class="alert alert-warning">
                Не указано:
                @foreach ($missing as $category)
                    <a href="{{ route('workplaces.devices.create', [$workplace, 'category' => $category->id]) }}" class="btn btn-sm btn-outline-dark ms-1">+ {{ $category->name }}</a>
                @endforeach
            </div>
        @endif
        @include('devices._table', ['devices' => $peripherals])
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Дополнительное оборудование</span>
        <a href="{{ route('workplaces.devices.create', $workplace) }}" class="btn btn-sm btn-primary">Добавить устройство</a>
    </div>
    <div class="card-body">
        @include('devices._table', ['devices' => $extraDevices])
    </div>
</div>

</div>

<div class="tab-pane fade" id="problems">
    <div class="card shadow-sm">
        <ul class="list-group list-group-flush">
            @forelse ($problems as $problem)
                <li class="list-group-item">
                    <div class="d-flex justify-content-between gap-2">
                        <a href="{{ route('problems.show', $problem) }}" class="text-decoration-none">#{{ $problem->id }} · {{ $problem->created_at->format('d.m.Y H:i') }}</a>
                        @include('problems._status', ['status' => $problem->status])
                    </div>
                    <div>{{ \Illuminate\Support\Str::limit($problem->description, 120) }}</div>
                    <div class="small text-muted">{{ $problem->author?->name }}@if ($problem->technician) · техник {{ $problem->technician->name }}@endif</div>
                </li>
            @empty
                <li class="list-group-item text-muted">Заявок нет.</li>
            @endforelse
        </ul>
    </div>
</div>

<div class="tab-pane fade" id="history">
    <div class="table-responsive">
        <table class="table bg-white">
            <thead>
                <tr>
                    <th>Дата и время</th>
                    <th>Пользователь</th>
                    <th>Тип изменения</th>
                    <th>Описание</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($histories as $history)
                    <tr>
                        <td class="text-nowrap">{{ $history->created_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $history->user?->name ?? '—' }}</td>
                        <td>{{ $history->type }}</td>
                        <td style="white-space: pre-line">{{ $history->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Изменений пока нет.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>
@endsection
