@extends('layouts.app')

@section('title', 'Рабочее место ' . $workplace->name)

@section('content')
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Рабочее место {{ $workplace->name }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('rooms.view', $workplace->room) }}" class="btn btn-outline-secondary">Аудитория {{ $workplace->room->name }}</a>
        <a href="{{ route('problems.create', ['workplace' => $workplace->id]) }}" class="btn btn-danger">Сообщить о проблеме</a>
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
        </dl>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header">Оборудование</div>
    <ul class="list-group list-group-flush">
        @forelse ($workplace->devices->sortBy('device_category_id') as $device)
            <li class="list-group-item">
                <strong>{{ $device->category->name }}</strong> «{{ $device->name }}»
                <span class="text-muted">{{ collect([$device->model, $device->inventory_number ? 'инв. ' . $device->inventory_number : null])->filter()->implode(' · ') }}</span>
            </li>
        @empty
            <li class="list-group-item text-muted">Оборудование не указано.</li>
        @endforelse
    </ul>
</div>

<div class="card shadow-sm">
    <div class="card-header">Заявки по этому месту</div>
    <ul class="list-group list-group-flush">
        @forelse ($problems as $problem)
            <li class="list-group-item d-flex justify-content-between gap-2">
                <a href="{{ route('problems.show', $problem) }}" class="text-decoration-none">
                    #{{ $problem->id }} · {{ \Illuminate\Support\Str::limit($problem->description, 90) }}
                </a>
                @include('problems._status', ['status' => $problem->status])
            </li>
        @empty
            <li class="list-group-item text-muted">Заявок нет.</li>
        @endforelse
    </ul>
</div>
@endsection
