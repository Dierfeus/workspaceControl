@extends('layouts.app')

@section('title', $device->exists ? 'Изменить устройство' : 'Новое устройство')

@section('content')
<h1 class="h3 mb-1">{{ $device->exists ? 'Изменить устройство' : 'Новое устройство' }}</h1>
<p class="text-muted">Рабочее место {{ $workplace->room->name }} — {{ $workplace->name }}</p>

<form method="POST" action="{{ $device->exists ? route('devices.update', $device) : route('workplaces.devices.store', $workplace) }}" class="card shadow-sm card-body" style="max-width: 720px">
    @csrf
    @if ($device->exists) @method('PUT') @endif

    <div class="row g-3 mb-3">
        <div class="col-sm-6">
            <label class="form-label" for="device_category_id">Тип оборудования</label>
            <select id="device_category_id" name="device_category_id" class="form-select" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) old('device_category_id', $device->device_category_id) === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="name">Название</label>
            <input id="name" name="name" class="form-control" required maxlength="255" value="{{ old('name', $device->name) }}">
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="manufacturer">Производитель</label>
            <input id="manufacturer" name="manufacturer" class="form-control" maxlength="255" value="{{ old('manufacturer', $device->manufacturer) }}">
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="model">Модель</label>
            <input id="model" name="model" class="form-control" maxlength="255" value="{{ old('model', $device->model) }}">
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="inventory_number">Инвентарный номер</label>
            <input id="inventory_number" name="inventory_number" class="form-control" maxlength="255" value="{{ old('inventory_number', $device->inventory_number) }}">
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="serial_number">Серийный номер</label>
            <input id="serial_number" name="serial_number" class="form-control" maxlength="255" value="{{ old('serial_number', $device->serial_number) }}">
        </div>
        @if ($device->exists)
            <div class="col-12">
                <label class="form-label" for="workplace_id">Рабочее место (можно перенести)</label>
                <select id="workplace_id" name="workplace_id" class="form-select">
                    @foreach ($workplaces as $item)
                        <option value="{{ $item->id }}" @selected($item->id === $device->workplace_id)>{{ $item->room->name }} — {{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-12">
            <label class="form-label" for="note">Примечание</label>
            <textarea id="note" name="note" rows="2" class="form-control" maxlength="5000">{{ old('note', $device->note) }}</textarea>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-primary">Сохранить</button>
        <a href="{{ route('workplaces.show', $workplace) }}" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>
@endsection
