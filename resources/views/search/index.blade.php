@extends('layouts.app')

@section('title', 'Поиск')

@section('content')
<h1 class="h3 mb-3">Поиск: {{ $search }}</h1>

<div class="table-responsive">
    <table class="table table-hover bg-white">
        <thead>
            <tr>
                <th>Оборудование</th>
                <th>Название / имя ПК</th>
                <th>Инв. номер</th>
                <th>Аудитория</th>
                <th>Рабочее место</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($results as $result)
                <tr>
                    <td>{{ $result['category'] }}</td>
                    <td>{{ $result['name'] ?? '—' }}</td>
                    <td>{{ $result['inventory_number'] ?? '—' }}</td>
                    <td><a href="{{ route('rooms.show', $result['workplace']->room) }}">{{ $result['workplace']->room->name }}</a></td>
                    <td><a href="{{ route('workplaces.show', $result['workplace']) }}">{{ $result['workplace']->name }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">Ничего не найдено.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
