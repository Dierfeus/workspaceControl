@extends('layouts.app')

@section('title', 'Заявка #' . $problem->id)

@section('content')
@php $role = \App\Support\Access::role(auth()->user()); @endphp
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Заявка #{{ $problem->id }} @include('problems._status', ['status' => $problem->status])</h1>
    <a href="{{ route('problems.index') }}" class="btn btn-outline-secondary">К списку</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-3">
            <div class="card-header">Заявка</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Создана</dt>
                    <dd class="col-sm-8">{{ $problem->created_at->format('d.m.Y H:i') }}</dd>
                    <dt class="col-sm-4">Автор</dt>
                    <dd class="col-sm-8">{{ $problem->author?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Аудитория</dt>
                    <dd class="col-sm-8">{{ $problem->workplace->room->name }}</dd>
                    <dt class="col-sm-4">Рабочее место</dt>
                    <dd class="col-sm-8"><a href="{{ route('workplaces.show', $problem->workplace) }}">{{ $problem->workplace->name }}</a></dd>
                    <dt class="col-sm-4">Оборудование</dt>
                    <dd class="col-sm-8">{{ $problem->device ? $problem->device->category->name . ' «' . $problem->device->name . '»' : 'Компьютер целиком / не выбрано' }}</dd>
                    <dt class="col-sm-4">Ответственный</dt>
                    <dd class="col-sm-8">{{ $problem->technician?->name ?? 'Не назначен' }}</dd>
                    <dt class="col-sm-4">Описание</dt>
                    <dd class="col-sm-8" style="white-space: pre-line">{{ $problem->description }}</dd>
                </dl>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header">История и комментарии</div>
            <ul class="list-group list-group-flush">
                @foreach ($timeline as $item)
                    <li class="list-group-item">
                        <div class="small text-muted">
                            {{ $item['at']->format('d.m.Y H:i') }} · {{ $item['user']?->name ?? '—' }}
                        </div>
                        @if ($item['history'])
                            @php $h = $item['history']; @endphp
                            @if ($h->from_status !== $h->to_status)
                                @if ($h->from_status)@include('problems._status', ['status' => $h->from_status]) →@endif
                                @include('problems._status', ['status' => $h->to_status])
                            @endif
                            @if ($h->note)<div style="white-space: pre-line">{{ $h->note }}</div>@endif
                        @else
                            <div style="white-space: pre-line">{{ $item['comment'] }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($canComment)
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('problems.comment', $problem) }}">
                        @csrf
                        <label class="form-label" for="body">{{ $role === 'teacher' ? 'Дополнить заявку' : 'Добавить комментарий' }}</label>
                        <textarea id="body" name="body" rows="2" class="form-control mb-2" required maxlength="5000"></textarea>
                        <button class="btn btn-outline-primary btn-sm">Добавить</button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        @if ($role === 'engineer')
            <div class="card shadow-sm mb-3">
                <div class="card-header">Назначение</div>
                <div class="card-body">
                    @include('problems._assign', ['problem' => $problem, 'technicians' => $technicians])
                </div>
            </div>
        @endif

        @if ($canHandle)
            <div class="card shadow-sm">
                <div class="card-header">Изменить статус</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('problems.status', $problem) }}">
                        @csrf
                        <select name="status" class="form-select mb-2" aria-label="Статус">
                            @foreach (\App\Models\Problem::allowedStatuses(auth()->user()) as $key)
                                <option value="{{ $key }}" @selected($key === $problem->status)>{{ \App\Models\Problem::STATUSES[$key][0] }}</option>
                            @endforeach
                        </select>
                        <textarea name="comment" rows="2" class="form-control mb-2" placeholder="Комментарий о проделанной работе" maxlength="5000"></textarea>
                        <button class="btn btn-primary">Сохранить</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
