@extends('layouts.app')

@section('title', $workplace->exists ? 'Изменить рабочее место' : 'Новое рабочее место')

@section('content')
@php $computer = $workplace->computer; @endphp
<div class="head"><h1>{{ $workplace->exists ? 'Изменить рабочее место' : 'Новое рабочее место' }}</h1></div>

<form class="form" method="POST" action="{{ $workplace->exists ? route('workplaces.update', $workplace) : route('workplaces.store') }}">
    @csrf
    @if ($workplace->exists) @method('PUT') @endif

    <div class="card">
        <h2>Рабочее место</h2>
        <div class="form-grid">
            <div class="field">
                <label for="room_id">Аудитория</label>
                <select id="room_id" name="room_id" required>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" @selected(old('room_id', $workplace->room_id) == $room->id)>{{ $room->name }}</option>
                    @endforeach
                </select>
                @error('room_id')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="name">Название или номер</label>
                <input id="name" name="name" value="{{ old('name', $workplace->name) }}" required>
                @error('name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="inventoried_at">Дата инвентаризации</label>
                <input id="inventoried_at" type="date" name="inventoried_at" value="{{ old('inventoried_at', $workplace->inventoried_at?->format('Y-m-d')) }}">
                @error('inventoried_at')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field wide">
                <label for="note">Примечание</label>
                <textarea id="note" name="note" rows="2">{{ old('note', $workplace->note) }}</textarea>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Компьютер</h2>
        <div class="form-grid">
            @foreach (\App\Models\Computer::FIELDS as $field => $label)
                @php $multiline = in_array($field, \App\Models\Computer::MULTILINE); @endphp
                <div class="field {{ $multiline ? 'wide' : '' }}">
                    <label for="c_{{ $field }}">{{ $label }}</label>
                    @if ($multiline)
                        <textarea id="c_{{ $field }}" name="computer[{{ $field }}]" rows="2">{{ old('computer.' . $field, $computer?->$field) }}</textarea>
                    @else
                        <input id="c_{{ $field }}" name="computer[{{ $field }}]" value="{{ old('computer.' . $field, $computer?->$field) }}" @if ($field == 'ram_gb') type="number" min="1" @endif>
                    @endif
                    @error('computer.' . $field)<div class="error">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>
    </div>

    <div class="buttons">
        <button class="btn primary">Сохранить</button>
        <a href="{{ $workplace->exists ? route('workplaces.show', $workplace) : route('workplaces.index') }}" class="btn">Отмена</a>
    </div>
</form>
@endsection
