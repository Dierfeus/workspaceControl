@extends('layouts.app')

@section('title', 'Новая заявка')

@section('content')
<h1 class="h3 mb-3">Сообщить о проблеме</h1>

@if ($rooms->isEmpty())
    <div class="alert alert-warning">Вам пока не доступна ни одна аудитория. Обратитесь к инженеру.</div>
@else
<form method="POST" action="{{ route('problems.store') }}" class="card shadow-sm card-body" style="max-width: 720px">
    @csrf
    <div class="mb-3">
        <label class="form-label" for="room">Аудитория</label>
        <select id="room" class="form-select" required>
            <option value="">Выберите аудиторию</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected($selected?->room_id === $room->id)>{{ $room->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="workplace">Рабочее место</label>
        <select id="workplace" name="workplace_id" class="form-select" required>
            <option value="">Выберите рабочее место</option>
            @foreach ($rooms as $room)
                @foreach ($room->workplaces->sortBy('name', SORT_NATURAL) as $workplace)
                    <option value="{{ $workplace->id }}" data-room="{{ $room->id }}" @selected((int) old('workplace_id', $selected?->id) === $workplace->id)>
                        {{ $workplace->name }}{{ $workplace->computer?->name ? ' · ' . $workplace->computer->name : '' }}
                    </option>
                @endforeach
            @endforeach
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="device">Оборудование <span class="text-muted">(необязательно)</span></label>
        <select id="device" name="device_id" class="form-select">
            <option value="">Компьютер целиком / не выбрано</option>
            @foreach ($rooms as $room)
                @foreach ($room->workplaces as $workplace)
                    @foreach ($workplace->devices as $device)
                        <option value="{{ $device->id }}" data-workplace="{{ $workplace->id }}" @selected((int) old('device_id') === $device->id)>
                            {{ $device->category->name }} «{{ $device->name }}»
                        </option>
                    @endforeach
                @endforeach
            @endforeach
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="description">Описание неисправности</label>
        <textarea id="description" name="description" rows="4" class="form-control" required maxlength="5000">{{ old('description') }}</textarea>
    </div>
    <div class="mb-3">
        <label class="form-label" for="comment">Комментарий <span class="text-muted">(необязательно)</span></label>
        <textarea id="comment" name="comment" rows="2" class="form-control" maxlength="5000">{{ old('comment') }}</textarea>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary">Отправить</button>
        <a href="{{ route('problems.index') }}" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

<script>
    // Списки зависят друг от друга: аудитория → рабочее место → устройство.
    const room = document.getElementById('room');
    const workplace = document.getElementById('workplace');
    const device = document.getElementById('device');

    function narrow(select, key, value) {
        for (const option of select.options) {
            if (!option.value) continue;
            const visible = value !== '' && option.dataset[key] === value;
            option.hidden = !visible;
            option.disabled = !visible;
        }
        if (select.selectedOptions[0] && select.selectedOptions[0].disabled) select.value = '';
    }

    function refresh() {
        narrow(workplace, 'room', room.value);
        narrow(device, 'workplace', workplace.value);
    }

    room.addEventListener('change', refresh);
    workplace.addEventListener('change', () => narrow(device, 'workplace', workplace.value));
    refresh();
</script>
@endif
@endsection
