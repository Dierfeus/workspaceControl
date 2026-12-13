@extends('layouts.app')

@section('title', $room->exists ? 'Изменить аудиторию' : 'Новая аудитория')

@section('content')
<div class="head"><h1>{{ $room->exists ? 'Изменить аудиторию' : 'Новая аудитория' }}</h1></div>

<form class="card form" method="POST" action="{{ $room->exists ? route('rooms.update', $room) : route('rooms.store') }}">
    @csrf
    @if ($room->exists) @method('PUT') @endif

    <div class="field">
        <label for="name">Номер или название</label>
        <input id="name" name="name" value="{{ old('name', $room->name) }}" required>
        @error('name')<div class="error">{{ $message }}</div>@enderror
    </div>

    <div class="buttons">
        <button class="btn primary">Сохранить</button>
        <a href="{{ route('rooms.index') }}" class="btn">Отмена</a>
    </div>
</form>
@endsection
