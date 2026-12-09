@extends('layouts.app')

@section('title', 'Рабочие места')

@section('content')
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Все рабочие места</h1>
    <a href="{{ route('workplaces.create', ['room_id' => $roomId ?: null]) }}" class="btn btn-primary">Добавить рабочее место</a>
</div>

<form method="GET" class="d-flex flex-wrap gap-2 mb-3">
    <select name="room_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Аудитория">
        <option value="">Все аудитории</option>
        @foreach ($rooms as $room)
            <option value="{{ $room->id }}" @selected($roomId === $room->id)>{{ $room->name }}</option>
        @endforeach
    </select>
    <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm w-auto" placeholder="Место, имя ПК, инв. номер">
    <button class="btn btn-sm btn-outline-secondary">Найти</button>
</form>

<div class="table-responsive">
    <table class="table table-hover align-middle bg-white">
        <thead><tr><th>Аудитория</th><th>Место</th><th>Имя ПК</th><th>Инв. номер</th><th>Инвентаризация</th></tr></thead>
        <tbody>
            @forelse ($workplaces as $workplace)
                <tr>
                    <td><a href="{{ route('rooms.show', $workplace->room) }}">{{ $workplace->room->name }}</a></td>
                    <td><a href="{{ route('workplaces.show', $workplace) }}">{{ $workplace->name }}</a></td>
                    <td>{{ $workplace->computer?->name ?? '—' }}</td>
                    <td>{{ $workplace->computer?->inventory_number ?? '—' }}</td>
                    <td>{{ $workplace->inventoried_at?->format('d.m.Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">Ничего не найдено.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
