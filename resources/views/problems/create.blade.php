@extends('layouts.app')

@section('title', 'Новая заявка')

@section('content')
@php
    // Какое рабочее место выбрано (из ссылки или после ошибки формы)
    $workplaceId = old('workplace_id', $selected);
    $roomId = $rooms->first(fn ($room) => $room->workplaces->contains('id', $workplaceId))?->id;
@endphp
<div class="head"><h1>Новая заявка</h1></div>

<form class="card form" method="POST" action="{{ route('problems.store') }}">
    @csrf

    <div class="field">
        <label for="room">Аудитория</label>
        <select id="room" required>
            <option value="">Выберите аудиторию</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected($roomId == $room->id)>{{ $room->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="workplace">Рабочее место</label>
        <select id="workplace" name="workplace_id" required>
            <option value="">Выберите рабочее место</option>
            @foreach ($rooms as $room)
                @foreach ($room->workplaces->sortBy('name', SORT_NATURAL) as $workplace)
                    <option value="{{ $workplace->id }}" data-room="{{ $room->id }}" @selected($workplaceId == $workplace->id)>
                        {{ $workplace->name }}{{ $workplace->computer?->name ? ' · ' . $workplace->computer->name : '' }}
                    </option>
                @endforeach
            @endforeach
        </select>
        @error('workplace_id')<div class="error">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="device">Оборудование <span class="muted">(необязательно)</span></label>
        <select id="device" name="device_id">
            <option value="">Компьютер целиком / не выбрано</option>
            @foreach ($rooms as $room)
                @foreach ($room->workplaces as $workplace)
                    @foreach ($workplace->devices as $device)
                        <option value="{{ $device->id }}" data-workplace="{{ $workplace->id }}" @selected(old('device_id') == $device->id)>
                            {{ $device->category->name }} «{{ $device->name }}»
                        </option>
                    @endforeach
                @endforeach
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="description">Описание неисправности</label>
        <textarea id="description" name="description" rows="4" required>{{ old('description') }}</textarea>
        @error('description')<div class="error">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="comment">Комментарий <span class="muted">(необязательно)</span></label>
        <textarea id="comment" name="comment" rows="2">{{ old('comment') }}</textarea>
    </div>

    <div class="buttons">
        <button class="btn primary">Создать заявку</button>
        <a href="{{ route('problems.index') }}" class="btn">Отмена</a>
    </div>
</form>

<script>
    // Списки зависят друг от друга: аудитория → рабочее место → устройство
    const room = document.getElementById('room');
    const workplace = document.getElementById('workplace');
    const device = document.getElementById('device');

    function narrow(select, key, value) {
        for (const option of select.options) {
            if (option.value === '') continue;
            const show = option.dataset[key] === value;
            option.hidden = !show;
            option.disabled = !show;
        }
        if (select.selectedOptions[0].disabled) select.value = '';
    }

    room.onchange = () => { narrow(workplace, 'room', room.value); narrow(device, 'workplace', workplace.value); };
    workplace.onchange = () => narrow(device, 'workplace', workplace.value);
    room.onchange();
</script>
@endsection
