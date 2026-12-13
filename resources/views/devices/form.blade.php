@extends('layouts.app')

@section('title', $device->exists ? 'Изменить устройство' : 'Новое устройство')

@section('content')
<div class="head">
    <div>
        <h1>{{ $device->exists ? 'Изменить устройство' : 'Новое устройство' }}</h1>
        <div class="muted">Аудитория {{ $workplace->room->name }}, место {{ $workplace->name }}</div>
    </div>
</div>

<form class="card form" method="POST" action="{{ $device->exists ? route('devices.update', $device) : route('devices.store', $workplace) }}">
    @csrf
    @if ($device->exists) @method('PUT') @endif

    <div class="form-grid">
        <div class="field">
            <label for="device_category_id">Категория</label>
            <select id="device_category_id" name="device_category_id" required>
                <option value="">Выберите категорию</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('device_category_id', $device->device_category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('device_category_id')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="name">Название</label>
            <input id="name" name="name" value="{{ old('name', $device->name) }}" required>
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="manufacturer">Производитель</label>
            <input id="manufacturer" name="manufacturer" value="{{ old('manufacturer', $device->manufacturer) }}">
        </div>
        <div class="field">
            <label for="model">Модель</label>
            <input id="model" name="model" value="{{ old('model', $device->model) }}">
        </div>
        <div class="field">
            <label for="inventory_number">Инвентарный номер</label>
            <input id="inventory_number" name="inventory_number" value="{{ old('inventory_number', $device->inventory_number) }}">
        </div>
        <div class="field">
            <label for="serial_number">Серийный номер</label>
            <input id="serial_number" name="serial_number" value="{{ old('serial_number', $device->serial_number) }}">
        </div>
        @if ($device->exists)
            <div class="field wide">
                <label for="workplace_id">Рабочее место (можно перенести устройство)</label>
                <select id="workplace_id" name="workplace_id">
                    @foreach ($workplaces as $item)
                        <option value="{{ $item->id }}" @selected(old('workplace_id', $device->workplace_id) == $item->id)>{{ $item->room->name }} — {{ $item->name }}</option>
                    @endforeach
                </select>
                @error('workplace_id')<div class="error">{{ $message }}</div>@enderror
            </div>
        @endif
        <div class="field wide">
            <label for="note">Примечание</label>
            <textarea id="note" name="note" rows="2">{{ old('note', $device->note) }}</textarea>
        </div>
    </div>

    <div class="buttons">
        <button class="btn primary">Сохранить</button>
        <a href="{{ route('workplaces.show', $workplace) }}" class="btn">Отмена</a>
    </div>
</form>
@endsection
