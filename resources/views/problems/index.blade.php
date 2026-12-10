@extends('layouts.app')

@section('title', 'Заявки')

@section('content')
@php
    $role = auth()->user()->role->code;
    $filters = ['open' => 'Открытые', 'all' => 'Все'] + collect(\App\Models\Problem::STATUSES)->map(fn ($s) => $s[0])->all();
@endphp
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Заявки о неисправностях</h1>
    <a href="{{ route('problems.create') }}" class="btn btn-primary">Сообщить о проблеме</a>
</div>

<form method="GET" class="d-flex flex-wrap gap-2 mb-3">
    <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Статус">
        @foreach ($filters as $key => $label)
            <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
        @endforeach
    </select>
    @if ($role === 'engineer')
        <select name="technician_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Техник">
            <option value="">Все техники</option>
            @foreach ($technicians as $technician)
                <option value="{{ $technician->id }}" @selected($technicianId === $technician->id)>{{ $technician->name }}</option>
            @endforeach
        </select>
    @endif
</form>

<div class="table-responsive">
    <table class="table table-hover align-middle bg-white">
        <thead>
            <tr>
                <th>№</th>
                <th>Создана</th>
                <th>Аудитория / место</th>
                <th>Проблема</th>
                <th>Автор</th>
                <th>Техник</th>
                <th>Статус</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($problems as $problem)
                <tr>
                    <td><a href="{{ route('problems.show', $problem) }}">#{{ $problem->id }}</a></td>
                    <td class="text-nowrap">{{ $problem->created_at->format('d.m.Y H:i') }}</td>
                    <td>
                        {{ $problem->workplace->room->name }} — {{ $problem->workplace->name }}
                        @if ($problem->device)<div class="small text-muted">{{ $problem->device->category->name }} «{{ $problem->device->name }}»</div>@endif
                    </td>
                    <td>
                        <a href="{{ route('problems.show', $problem) }}" class="text-decoration-none text-body">{{ \Illuminate\Support\Str::limit($problem->description, 80) }}</a>
                    </td>
                    <td>{{ $problem->author?->name ?? '—' }}</td>
                    <td>
                        @if ($role === 'engineer' && $problem->isOpen())
                            @include('problems._assign', ['problem' => $problem, 'technicians' => $technicians])
                        @else
                            {{ $problem->technician?->name ?? '—' }}
                        @endif
                    </td>
                    <td>
                        @include('problems._status', ['status' => $problem->status])
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">Заявок нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $problems->links('pagination') }}
@endsection
