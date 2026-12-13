@extends('layouts.app')

@section('title', 'Рабочие места')

@section('content')
<div class="head">
    <h1>Рабочие места</h1>
    <a href="{{ route('workplaces.create') }}" class="btn primary">Добавить место</a>
</div>

<form class="filters" method="GET">
    <select name="room_id" onchange="this.form.submit()">
        <option value="">Все аудитории</option>
        @foreach ($rooms as $room)
            <option value="{{ $room->id }}" @selected($roomId == $room->id)>{{ $room->name }}</option>
        @endforeach
    </select>
    <input type="search" name="q" value="{{ $search }}" placeholder="Название, имя ПК, инв. номер">
    <button class="btn">Найти</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Аудитория</th><th>Место</th><th>Компьютер</th><th>Инв. номер</th><th>Инвентаризация</th></tr>
        </thead>
        <tbody>
            @forelse ($workplaces as $workplace)
                <tr>
                    <td>{{ $workplace->room->name }}</td>
                    <td><a href="{{ route('workplaces.show', $workplace) }}">{{ $workplace->name }}</a></td>
                    <td>{{ $workplace->computer?->name ?? '—' }}</td>
                    <td>{{ $workplace->computer?->inventory_number ?? '—' }}</td>
                    <td>{{ $workplace->inventoried_at?->format('d.m.Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Ничего не найдено.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
