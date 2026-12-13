@extends('layouts.app')

@section('title', 'Поиск')

@section('content')
<div class="head"><h1>Поиск: {{ $search }}</h1></div>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Что</th><th>Название</th><th>Инв. номер</th><th>Где</th></tr>
        </thead>
        <tbody>
            @foreach ($computers as $computer)
                <tr>
                    <td>Компьютер</td>
                    <td>{{ $computer->name ?? '—' }}</td>
                    <td>{{ $computer->inventory_number ?? '—' }}</td>
                    <td><a href="{{ route('workplaces.show', $computer->workplace) }}">{{ $computer->workplace->room->name }} — {{ $computer->workplace->name }}</a></td>
                </tr>
            @endforeach
            @foreach ($devices as $device)
                <tr>
                    <td>{{ $device->category->name }}</td>
                    <td>{{ $device->name }}</td>
                    <td>{{ $device->inventory_number }}</td>
                    <td><a href="{{ route('workplaces.show', $device->workplace) }}">{{ $device->workplace->room->name }} — {{ $device->workplace->name }}</a></td>
                </tr>
            @endforeach
            @if ($computers->isEmpty() && $devices->isEmpty())
                <tr><td colspan="4" class="empty">Ничего не найдено.</td></tr>
            @endif
        </tbody>
    </table>
</div>
@endsection
