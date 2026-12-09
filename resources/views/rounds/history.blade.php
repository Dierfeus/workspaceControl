@extends('layouts.app')

@section('title', 'История обходов')

@section('content')
@php $engineer = \App\Support\Access::is('engineer'); @endphp
<h1 class="h3 mb-3">История обходов</h1>

<form method="GET" class="d-flex flex-wrap gap-2 mb-3">
    @if ($engineer)
        <select name="technician_id" class="form-select form-select-sm w-auto" aria-label="Техник">
            <option value="">Все техники</option>
            @foreach ($technicians as $technician)
                <option value="{{ $technician->id }}" @selected($technicianId === $technician->id)>{{ $technician->name }}</option>
            @endforeach
        </select>
    @endif
    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm w-auto" aria-label="С даты">
    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm w-auto" aria-label="По дату">
    <button class="btn btn-sm btn-outline-secondary">Показать</button>
</form>

<div class="table-responsive mb-4">
    <table class="table align-middle bg-white">
        <thead>
            <tr>
                <th>Дата</th>
                @if ($engineer)<th>Техник</th>@endif
                <th>Аудитории</th>
                <th>Проверено</th>
                <th>Начат — завершён</th>
                <th>Статус</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rounds as $round)
                <tr>
                    <td class="text-nowrap">{{ $round->date->format('d.m.Y') }}</td>
                    @if ($engineer)<td>{{ $round->technician?->name ?? '—' }}</td>@endif
                    <td>{{ $round->rooms->pluck('name')->sortBy(fn ($n) => $n, SORT_NATURAL)->implode(', ') }}</td>
                    <td class="text-nowrap">{{ $round->checked_total }} из {{ $round->workplaces_total }}</td>
                    <td class="text-nowrap small">{{ $round->started_at?->format('H:i') ?? '—' }} — {{ $round->finished_at?->format('H:i') ?? '—' }}</td>
                    <td>@include('rounds._status', ['status' => $round->status])</td>
                    <td><a href="{{ route('rounds.show', $round) }}">Открыть</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">Обходов пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $rounds->links('pagination::bootstrap-5') }}

<h2 class="h5 mt-4">Выполненные заявки</h2>
<div class="table-responsive">
    <table class="table bg-white">
        <thead>
            <tr><th>№</th><th>Решена</th><th>Аудитория / место</th><th>Проблема</th>@if ($engineer)<th>Техник</th>@endif<th>Статус</th></tr>
        </thead>
        <tbody>
            @forelse ($solved as $problem)
                <tr>
                    <td><a href="{{ route('problems.show', $problem) }}">#{{ $problem->id }}</a></td>
                    <td class="text-nowrap">{{ $problem->resolved_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>{{ $problem->workplace->room->name }} — {{ $problem->workplace->name }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($problem->description, 80) }}</td>
                    @if ($engineer)<td>{{ $problem->technician?->name ?? '—' }}</td>@endif
                    <td>@include('problems._status', ['status' => $problem->status])</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">Выполненных заявок пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
