@extends('layouts.app')

@section('title', 'Изменить обход')

@section('content')
<div class="head"><h1>Изменить обход</h1></div>

<form class="card form" method="POST" action="{{ route('rounds.update', $round) }}">
    @csrf
    @method('PUT')

    <p class="muted">
        {{ $round->date->format('d.m.Y') }}, обход ведёт {{ $round->technician?->name ?? '—' }}.
        Дата и техник назначаются автоматически, здесь можно изменить только аудитории и задачу.
    </p>

    <div class="field">
        <label>Аудитории</label>
        <div class="checks">
            @foreach ($rooms as $room)
                <label>
                    <input type="checkbox" name="rooms[]" value="{{ $room->id }}" @checked($selectedRooms->contains($room->id))>
                    {{ $room->name }} <span class="muted small">({{ $room->workplaces_count }} мест)</span>
                </label>
            @endforeach
        </div>
        @error('rooms')<div class="error">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="comment">Задача <span class="muted">(необязательно)</span></label>
        <textarea id="comment" name="comment" rows="3">{{ old('comment', $round->comment) }}</textarea>
    </div>

    <div class="buttons">
        <button class="btn primary">Сохранить</button>
        <a href="{{ route('rounds.index', ['date' => $round->date->toDateString()]) }}" class="btn">Отмена</a>
    </div>
</form>
@endsection
