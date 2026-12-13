@extends('layouts.app')

@section('title', 'История обходов')

@section('content')
@php $engineer = auth()->user()->isEngineer(); @endphp

<div class="head"><h1>История обходов</h1></div>

<form class="filters" method="GET">
    @if ($engineer)
        <select name="technician_id">
            <option value="">Все техники</option>
            @foreach ($technicians as $technician)
                <option value="{{ $technician->id }}" @selected($technicianId == $technician->id)>{{ $technician->name }}</option>
            @endforeach
        </select>
    @endif
    <input type="date" name="from" value="{{ request('from') }}" title="С даты">
    <input type="date" name="to" value="{{ request('to') }}" title="По дату">
    <button class="btn">Показать</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Дата</th>
                @if ($engineer)<th>Техник</th>@endif
                <th>Аудитории</th><th>Проверено</th><th>Начат — завершён</th><th>Статус</th><th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rounds as $round)
                <tr>
                    <td class="nowrap">{{ $round->date->format('d.m.Y') }}</td>
                    @if ($engineer)<td>{{ $round->technician?->name ?? '—' }}</td>@endif
                    <td>{{ $round->roomNames() }}</td>
                    <td class="nowrap">{{ $round->checked() }} из {{ $round->total() }}</td>
                    <td class="nowrap small">{{ $round->started_at?->format('H:i') ?? '—' }} — {{ $round->finished_at?->format('H:i') ?? '—' }}</td>
                    <td><span class="badge r-{{ $round->status }}">{{ $round->statusName() }}</span></td>
                    <td><a href="{{ route('rounds.show', $round) }}">Открыть</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Обходов пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $rounds->links('pagination') }}

<h2 style="margin-top: 24px">Решённые заявки</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr><th>№</th><th>Решена</th><th>Аудитория / место</th><th>Проблема</th>@if ($engineer)<th>Техник</th>@endif<th>Статус</th></tr>
        </thead>
        <tbody>
            @forelse ($solved as $problem)
                <tr>
                    <td><a href="{{ route('problems.show', $problem) }}">{{ $problem->id }}</a></td>
                    <td class="nowrap">{{ $problem->resolved_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>{{ $problem->workplace->room->name }} — {{ $problem->workplace->name }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($problem->description, 80) }}</td>
                    @if ($engineer)<td>{{ $problem->technician?->name ?? '—' }}</td>@endif
                    <td><span class="badge s-{{ $problem->status }}">{{ $problem->statusName() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Решённых заявок пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
