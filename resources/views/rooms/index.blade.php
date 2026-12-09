@extends('layouts.app')

@section('title', 'Аудитории')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Аудитории</h1>
    <a href="{{ route('rooms.create') }}" class="btn btn-primary">Добавить аудиторию</a>
</div>

<div class="row g-3">
    @forelse ($rooms as $room)
        <div class="col-sm-6 col-lg-4">
            <a href="{{ route('rooms.show', $room) }}" class="card shadow-sm h-100 text-decoration-none text-body">
                <div class="card-body">
                    <div class="h5">{{ $room->name }}</div>
                    <div class="text-muted">Рабочих мест: {{ $room->workplaces_count }}</div>
                    @if (($open[$room->id] ?? 0) > 0)
                        <span class="badge bg-warning text-dark">Нерешённых проблем: {{ $open[$room->id] }}</span>
                    @endif
                </div>
            </a>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-info">Аудиторий пока нет. Добавьте первую.</div></div>
    @endforelse
</div>
@endsection
