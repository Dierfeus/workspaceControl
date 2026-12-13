@extends('layouts.app')

@section('title', 'Заявки')

@section('content')
@php
    $engineer = auth()->user()->isEngineer();
    $filters = ['open' => 'Открытые', 'all' => 'Все'] + \App\Models\Problem::STATUSES;
@endphp

<div class="head">
    <h1>Заявки о неисправностях</h1>
    <a href="{{ route('problems.create') }}" class="btn primary">Создать заявку</a>
</div>

<form class="filters" method="GET">
    <select name="status" onchange="this.form.submit()">
        @foreach ($filters as $key => $label)
            <option value="{{ $key }}" @selected($status == $key)>{{ $label }}</option>
        @endforeach
    </select>
    @if ($engineer)
        <select name="technician_id" onchange="this.form.submit()">
            <option value="">Все техники</option>
            @foreach ($technicians as $technician)
                <option value="{{ $technician->id }}" @selected($technicianId == $technician->id)>{{ $technician->name }}</option>
            @endforeach
        </select>
    @endif
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>№</th><th>Создана</th><th>Аудитория / место</th><th>Проблема</th><th>Автор</th><th>Техник</th><th>Статус</th></tr>
        </thead>
        <tbody>
            @forelse ($problems as $problem)
                <tr>
                    <td><a href="{{ route('problems.show', $problem) }}">{{ $problem->id }}</a></td>
                    <td class="nowrap">{{ $problem->created_at->format('d.m.Y H:i') }}</td>
                    <td>
                        {{ $problem->workplace->room->name }} — {{ $problem->workplace->name }}
                        @if ($problem->device)<div class="small muted">{{ $problem->device->category->name }} «{{ $problem->device->name }}»</div>@endif
                    </td>
                    <td><a href="{{ route('problems.show', $problem) }}" style="color: inherit">{{ \Illuminate\Support\Str::limit($problem->description, 80) }}</a></td>
                    <td>{{ $problem->author?->name ?? '—' }}</td>
                    <td>
                        @if ($engineer && $problem->isOpen())
                            @include('problems._assign')
                        @else
                            {{ $problem->technician?->name ?? '—' }}
                        @endif
                    </td>
                    <td><span class="badge s-{{ $problem->status }}">{{ $problem->statusName() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Заявок нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $problems->links('pagination') }}
@endsection
