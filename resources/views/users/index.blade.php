@extends('layouts.app')

@section('title', 'Пользователи')

@section('content')
<div class="head">
    <h1>Пользователи</h1>
    <a href="{{ route('users.create') }}" class="btn primary">Добавить пользователя</a>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>Имя</th><th>Логин</th><th>Роль</th><th></th></tr></thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->login }}</td>
                    <td>{{ $user->role->name }}</td>
                    <td class="right"><a href="{{ route('users.edit', $user) }}">Изменить</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
