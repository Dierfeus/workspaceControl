@extends('layouts.app')

@section('title', 'Аудитория ' . $room->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Аудитория {{ $room->name }}</h1>
    <a href="{{ route('rooms.mine') }}" class="btn btn-outline-secondary">К списку</a>
</div>

<div class="card shadow-sm">
    <ul class="list-group list-group-flush">
        @forelse ($workplaces as $workplace)
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <a href="{{ route('workplaces.show', $workplace) }}" class="fw-semibold text-decoration-none">{{ $workplace->name }}</a>
                    <span class="text-muted">· {{ $workplace->computer?->name ?? 'ПК не указан' }}</span>
                    @if ($workplace->computer?->inventory_number)<span class="text-muted">· инв. {{ $workplace->computer->inventory_number }}</span>@endif
                    @if ($workplace->open_problems_count)
                        <span class="badge bg-warning text-dark">проблем: {{ $workplace->open_problems_count }}</span>
                    @endif
                </div>
                <a href="{{ route('problems.create', ['workplace' => $workplace->id]) }}" class="btn btn-sm btn-outline-danger">Сообщить о проблеме</a>
            </li>
        @empty
            <li class="list-group-item text-muted">В аудитории нет рабочих мест.</li>
        @endforelse
    </ul>
</div>
@endsection
