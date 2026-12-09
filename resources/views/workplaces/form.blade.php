@extends('layouts.app')

@section('title', $workplace->exists ? 'Изменить рабочее место' : 'Новое рабочее место')

@section('content')
<h1 class="h3 mb-3">{{ $workplace->exists ? 'Изменить рабочее место' : 'Новое рабочее место' }}</h1>

<form method="POST" action="{{ $workplace->exists ? route('workplaces.update', $workplace) : route('workplaces.store') }}">
    @csrf
    @if ($workplace->exists) @method('PUT') @endif

    <div class="card shadow-sm mb-3">
        <div class="card-header">Рабочее место</div>
        <div class="card-body row g-3">
            <div class="col-sm-6">
                <label class="form-label" for="room_id">Аудитория</label>
                <select id="room_id" name="room_id" class="form-select" required>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" @selected((int) old('room_id', $workplace->room_id) === $room->id)>{{ $room->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="name">Название или номер</label>
                <input id="name" name="name" class="form-control" required maxlength="255" value="{{ old('name', $workplace->name) }}">
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="inventoried_at">Дата последней инвентаризации</label>
                <input id="inventoried_at" type="date" name="inventoried_at" class="form-control" max="{{ today()->toDateString() }}" value="{{ old('inventoried_at', $workplace->inventoried_at?->toDateString()) }}">
            </div>
            <div class="col-12">
                <label class="form-label" for="note">Примечание</label>
                <textarea id="note" name="note" rows="2" class="form-control" maxlength="5000">{{ old('note', $workplace->note) }}</textarea>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header">Компьютер</div>
        <div class="card-body row g-3">
            @foreach (\App\Models\Computer::FIELDS as $field => $label)
                <div class="{{ in_array($field, \App\Models\Computer::MULTILINE) ? 'col-12' : 'col-sm-6' }}">
                    <label class="form-label" for="computer_{{ $field }}">{{ $label }}</label>
                    @if (in_array($field, \App\Models\Computer::MULTILINE))
                        <textarea id="computer_{{ $field }}" name="computer[{{ $field }}]" rows="2" class="form-control" maxlength="5000">{{ old("computer.$field", $workplace->computer?->$field) }}</textarea>
                    @else
                        <input id="computer_{{ $field }}" name="computer[{{ $field }}]" class="form-control" maxlength="255"
                               @if ($field === 'ram_gb') type="number" min="1" max="4096" @endif
                               value="{{ old("computer.$field", $workplace->computer?->$field) }}">
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-primary">Сохранить</button>
        <a href="{{ $workplace->exists ? route('workplaces.show', $workplace) : route('rooms.index') }}" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>
@endsection
