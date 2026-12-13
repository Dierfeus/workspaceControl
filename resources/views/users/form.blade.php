@extends('layouts.app')

@section('title', $user->exists ? 'Изменить пользователя' : 'Новый пользователь')

@section('content')
<div class="head"><h1>{{ $user->exists ? 'Изменить пользователя' : 'Новый пользователь' }}</h1></div>

<form class="card form" method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div class="form-grid">
        <div class="field">
            <label for="name">Имя</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required>
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="login">Логин</label>
            <input id="login" name="login" value="{{ old('login', $user->login) }}" required>
            @error('login')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password">Пароль</label>
            <input id="password" type="password" name="password" autocomplete="new-password" @required(! $user->exists)>
            @if ($user->exists)<div class="hint">Оставьте пустым, чтобы не менять.</div>@endif
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="role_id">Роль</label>
            <select id="role_id" name="role_id" required>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}" @selected(old('role_id', $user->role_id) == $role->id)>{{ $role->name }}</option>
                @endforeach
            </select>
            @error('role_id')<div class="error">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="buttons">
        <button class="btn primary">Сохранить</button>
        <a href="{{ route('users.index') }}" class="btn">Отмена</a>
    </div>
</form>
@endsection
