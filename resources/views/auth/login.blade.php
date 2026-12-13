@extends('layouts.app')

@section('title', 'Вход')

@section('content')
<div class="login">
    <h1>Учёт рабочих мест</h1>

    <form class="card" method="POST" action="{{ route('login') }}">
        @csrf
        <div class="field">
            <label for="login">Логин</label>
            <input id="login" name="login" value="{{ old('login') }}" autofocus required>
            @error('login')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password">Пароль</label>
            <input id="password" type="password" name="password" required>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>
        <button class="btn primary" style="width: 100%">Войти</button>
    </form>
</div>
@endsection
