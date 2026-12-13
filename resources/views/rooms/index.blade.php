@extends('layouts.app')

@section('title', 'Аудитории')

@section('content')
<div class="head">
    <h1>Аудитории</h1>
    @if (auth()->user()->isEngineer())
        <a href="{{ route('rooms.create') }}" class="btn primary">Добавить аудиторию</a>
    @endif
</div>

<div class="grid cols-2">
    @forelse ($rooms as $room)
        <a href="{{ route('rooms.show', $room) }}" class="card" style="color: inherit; text-decoration: none; margin: 0">
            <div class="row">
                <h2 style="margin: 0">Аудитория {{ $room->name }}</h2>
                @if ($room->open_problems_count)
                    <span class="badge s-new">заявок: {{ $room->open_problems_count }}</span>
                @endif
            </div>
            <div class="muted">Рабочих мест: {{ $room->workplaces_count }}</div>
        </a>
    @empty
        <p class="muted">Аудиторий пока нет.</p>
    @endforelse
</div>
@endsection
