@extends('layouts.app')

@section('title', 'Пользователи')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Пользователи и роли</h1>
    <a href="{{ route('users.create') }}" class="btn btn-primary">Добавить пользователя</a>
</div>

<div class="table-responsive">
    <table class="table align-middle bg-white">
        <thead><tr><th>Имя</th><th>Логин</th><th>Роль</th><th>Аудиторий</th><th></th></tr></thead>
        <tbody>
            @foreach ($users as $user)
                @php $role = \App\Support\Access::role($user); @endphp
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->login }}</td>
                    <td>{{ \App\Support\Access::ROLES[$role] ?? $role }}</td>
                    <td>{{ $role === 'teacher' ? ($roomCounts[$user->id] ?? 0) : '—' }}</td>
                    <td><a href="{{ route('users.edit', $user) }}">Изменить</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
