@extends('layouts.app')

@section('title', 'Аудитория ' . $room->name)

@section('content')
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Аудитория {{ $room->name }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('workplaces.create', ['room_id' => $room->id]) }}" class="btn btn-primary">Добавить рабочее место</a>
        <a href="{{ route('rooms.edit', $room) }}" class="btn btn-outline-secondary">Изменить</a>
        <form method="POST" action="{{ route('rooms.destroy', $room) }}" data-confirm="Удалить аудиторию вместе со всеми рабочими местами?">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger">Удалить</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <ul class="list-group list-group-flush">
        @forelse ($workplaces as $workplace)
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <a href="{{ route('workplaces.show', $workplace) }}" class="fw-semibold text-decoration-none">{{ $workplace->name }}</a>
                    <span class="text-muted">· {{ $workplace->computer?->name ?? 'ПК не указан' }}</span>
                    @if ($workplace->computer?->inventory_number)<span class="text-muted">· инв. {{ $workplace->computer->inventory_number }}</span>@endif
                </div>
                <div>
                    <span class="badge text-bg-light border">устройств: {{ $workplace->devices_count }}</span>
                    @if ($workplace->open_problems_count)
                        <span class="badge bg-warning text-dark">проблем: {{ $workplace->open_problems_count }}</span>
                    @endif
                </div>
            </li>
        @empty
            <li class="list-group-item text-muted">В аудитории пока нет рабочих мест.</li>
        @endforelse
    </ul>
</div>
@endsection
