@extends('layouts.app')

@section('title', 'Аудитория ' . $room->name)

@section('content')
@php $engineer = auth()->user()->isEngineer(); @endphp

<div class="head">
    <h1>Аудитория {{ $room->name }}</h1>
    <div class="actions">
        <a href="{{ route('rooms.index') }}" class="btn">К списку</a>
        @if ($engineer)
            <a href="{{ route('workplaces.create', ['room_id' => $room->id]) }}" class="btn primary">Добавить место</a>
            <a href="{{ route('rooms.edit', $room) }}" class="btn">Изменить</a>
            <form class="inline" method="POST" action="{{ route('rooms.destroy', $room) }}" onsubmit="return confirm('Удалить аудиторию вместе со всеми рабочими местами?')">
                @csrf
                @method('DELETE')
                <button class="btn danger">Удалить</button>
            </form>
        @endif
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Место</th><th>Компьютер</th><th>Инв. номер</th><th>Устройств</th><th>Заявки</th></tr>
        </thead>
        <tbody>
            @forelse ($workplaces as $workplace)
                <tr>
                    <td><a href="{{ route('workplaces.show', $workplace) }}">{{ $workplace->name }}</a></td>
                    <td>{{ $workplace->computer?->name ?? '—' }}</td>
                    <td>{{ $workplace->computer?->inventory_number ?? '—' }}</td>
                    <td>{{ $workplace->devices_count }}</td>
                    <td>
                        @if ($workplace->open_problems_count)
                            <span class="badge s-new">{{ $workplace->open_problems_count }}</span>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">В аудитории пока нет рабочих мест.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
