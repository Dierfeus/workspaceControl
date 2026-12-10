@extends('layouts.app')

@section('title', $user->exists ? 'Изменить пользователя' : 'Новый пользователь')

@section('content')
@php $current = (int) old('role_id', $user->exists ? $user->role_id : \App\Models\Role::idOf('teacher')); @endphp
<h1 class="h3 mb-3">{{ $user->exists ? 'Изменить пользователя' : 'Новый пользователь' }}</h1>

<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card shadow-sm card-body" style="max-width: 720px">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div class="row g-3 mb-3">
        <div class="col-sm-6">
            <label class="form-label" for="name">Имя</label>
            <input id="name" name="name" class="form-control" required value="{{ old('name', $user->name) }}">
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="login">Логин</label>
            <input id="login" name="login" class="form-control" required value="{{ old('login', $user->login) }}">
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="password">Пароль @if ($user->exists)<span class="text-muted">(оставьте пустым, чтобы не менять)</span>@endif</label>
            <input id="password" type="password" name="password" class="form-control" autocomplete="new-password" @required(! $user->exists)>
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="role">Роль</label>
            <select id="role" name="role_id" class="form-select" required>
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}" data-code="{{ $r->code }}" @selected($current === $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mb-3" id="rooms-block">
        <label class="form-label d-block">Доступные аудитории (для преподавателя)</label>
        <div class="row row-cols-2 row-cols-sm-3 g-2">
            @foreach ($rooms as $room)
                <div class="col">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="rooms[]" value="{{ $room->id }}" id="room{{ $room->id }}" @checked($selectedRooms->contains($room->id))>
                        <label class="form-check-label" for="room{{ $room->id }}">{{ $room->name }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-primary">Сохранить</button>
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

<script>
    const role = document.getElementById('role');
    const block = document.getElementById('rooms-block');
    const toggle = () => block.style.display = role.selectedOptions[0].dataset.code === 'teacher' ? '' : 'none';
    role.addEventListener('change', toggle);
    toggle();
</script>
@endsection
