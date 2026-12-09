@extends('layouts.app')

@section('title', $round->exists ? 'Изменить обход' : 'Назначить обход')

@section('content')
<h1 class="h3 mb-3">{{ $round->exists ? 'Изменить назначение' : 'Назначить обход' }}</h1>

<form method="POST" action="{{ $round->exists ? route('rounds.update', $round) : route('rounds.store') }}" class="card shadow-sm card-body" style="max-width: 720px">
    @csrf
    @if ($round->exists) @method('PUT') @endif

    <div class="row g-3 mb-3">
        <div class="col-sm-6">
            <label class="form-label" for="date">Дата</label>
            <input type="date" id="date" name="date" class="form-control" required value="{{ old('date', $round->date?->toDateString()) }}">
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="technician_id">Техник</label>
            <select id="technician_id" name="technician_id" class="form-select" required>
                <option value="">Выберите техника</option>
                @foreach ($technicians as $technician)
                    <option value="{{ $technician->id }}" @selected((int) old('technician_id', $round->technician_id) === $technician->id)>{{ $technician->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label d-block">Аудитории</label>
        <div class="row row-cols-2 row-cols-sm-3 g-2">
            @foreach ($rooms as $room)
                <div class="col">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="rooms[]" value="{{ $room->id }}" id="room{{ $room->id }}" @checked($selectedRooms->contains($room->id))>
                        <label class="form-check-label" for="room{{ $room->id }}">{{ $room->name }} <span class="text-muted small">({{ $room->workplaces_count }})</span></label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="comment">Комментарий или задача <span class="text-muted">(необязательно)</span></label>
        <textarea id="comment" name="comment" rows="2" class="form-control" maxlength="2000">{{ old('comment', $round->comment) }}</textarea>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-primary">Сохранить</button>
        <a href="{{ route('rounds.index', ['date' => $round->date?->toDateString()]) }}" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>
@endsection
