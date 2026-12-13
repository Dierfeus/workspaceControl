@extends('layouts.app')

@section('title', $round->exists ? 'Изменить обход' : 'Назначить обход')

@section('content')
<div class="head"><h1>{{ $round->exists ? 'Изменить обход' : 'Назначить обход' }}</h1></div>

<form class="card form" method="POST" action="{{ $round->exists ? route('rounds.update', $round) : route('rounds.store') }}">
    @csrf
    @if ($round->exists) @method('PUT') @endif

    <div class="form-grid">
        <div class="field">
            <label for="date">Дата</label>
            <input id="date" type="date" name="date" value="{{ old('date', $round->date?->format('Y-m-d')) }}" required>
            @error('date')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="technician_id">Техник</label>
            <select id="technician_id" name="technician_id" required>
                <option value="">Выберите техника</option>
                @foreach ($technicians as $technician)
                    <option value="{{ $technician->id }}" @selected(old('technician_id', $round->technician_id) == $technician->id)>{{ $technician->name }}</option>
                @endforeach
            </select>
            @error('technician_id')<div class="error">{{ $message }}</div>@enderror
        </div>
    </div>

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
        <a href="{{ route('rounds.index', ['date' => $round->date?->toDateString()]) }}" class="btn">Отмена</a>
    </div>
</form>
@endsection
