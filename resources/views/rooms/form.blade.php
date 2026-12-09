@extends('layouts.app')

@section('title', $room->exists ? 'Изменить аудиторию' : 'Новая аудитория')

@section('content')
<h1 class="h3 mb-3">{{ $room->exists ? 'Изменить аудиторию' : 'Новая аудитория' }}</h1>

<form method="POST" action="{{ $room->exists ? route('rooms.update', $room) : route('rooms.store') }}" class="card shadow-sm card-body" style="max-width: 480px">
    @csrf
    @if ($room->exists) @method('PUT') @endif
    <div class="mb-3">
        <label class="form-label" for="name">Название или номер</label>
        <input id="name" name="name" class="form-control" required maxlength="255" value="{{ old('name', $room->name) }}">
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary">Сохранить</button>
        <a href="{{ $room->exists ? route('rooms.show', $room) : route('rooms.index') }}" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>
@endsection
