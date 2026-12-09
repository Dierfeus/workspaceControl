@extends('layouts.app')

@section('title', 'Аудитории')

@section('content')
<h1 class="h3 mb-3">Аудитории</h1>

<div class="row g-3">
    @forelse ($rooms as $room)
        <div class="col-sm-6 col-lg-4">
            <a href="{{ route('rooms.view', $room) }}" class="card shadow-sm h-100 text-decoration-none text-body">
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
        <div class="col-12"><div class="alert alert-info">Вам пока не назначено ни одной аудитории.</div></div>
    @endforelse
</div>
@endsection
