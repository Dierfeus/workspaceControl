@extends('layouts.app')

@section('title', 'Заявка №' . $problem->id)

@section('content')
@php $engineer = auth()->user()->isEngineer(); @endphp

<div class="head">
    <h1>Заявка №{{ $problem->id }} <span class="badge s-{{ $problem->status }}">{{ $problem->statusName() }}</span></h1>
    <a href="{{ route('problems.index') }}" class="btn">К списку</a>
</div>

<div class="split">
    <div>
        <div class="card">
            <h2>Заявка</h2>
            <dl class="info">
                <dt>Создана</dt>
                <dd>{{ $problem->created_at->format('d.m.Y H:i') }}</dd>
                <dt>Автор</dt>
                <dd>{{ $problem->author?->name ?? '—' }}</dd>
                <dt>Аудитория</dt>
                <dd>{{ $problem->workplace->room->name }}</dd>
                <dt>Рабочее место</dt>
                <dd><a href="{{ route('workplaces.show', $problem->workplace) }}">{{ $problem->workplace->name }}</a></dd>
                <dt>Оборудование</dt>
                <dd>{{ $problem->device ? $problem->device->category->name . ' «' . $problem->device->name . '»' : 'Компьютер целиком / не выбрано' }}</dd>
                <dt>Ответственный</dt>
                <dd>{{ $problem->technician?->name ?? 'Не назначен' }}</dd>
                <dt>Описание</dt>
                <dd class="pre">{{ $problem->description }}</dd>
            </dl>
        </div>

        <div class="card flush">
            <h2>История и комментарии</h2>
            <ul class="list">
                @foreach ($timeline as $item)
                    <li>
                        <div class="small muted">{{ $item['at']->format('d.m.Y H:i') }} · {{ $item['user']?->name ?? '—' }}</div>
                        @if ($item['history'])
                            @php $h = $item['history']; @endphp
                            @if ($h->from_status != $h->to_status)
                                @if ($h->from_status)
                                    <span class="badge s-{{ $h->from_status }}">{{ \App\Models\Problem::STATUSES[$h->from_status] }}</span> →
                                @endif
                                <span class="badge s-{{ $h->to_status }}">{{ \App\Models\Problem::STATUSES[$h->to_status] }}</span>
                            @endif
                            @if ($h->note)<div class="pre">{{ $h->note }}</div>@endif
                        @else
                            <div class="pre">{{ $item['comment']->body }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
            <form style="padding: 16px 20px; border-top: 1px solid var(--line)" method="POST" action="{{ route('problems.comment', $problem) }}">
                @csrf
                <div class="field">
                    <label for="body">Добавить комментарий</label>
                    <textarea id="body" name="body" rows="2" required></textarea>
                    @error('body')<div class="error">{{ $message }}</div>@enderror
                </div>
                <button class="btn sm">Добавить</button>
            </form>
        </div>
    </div>

    <div>
        @if ($engineer)
            <div class="card">
                <h2>Назначение</h2>
                @include('problems._assign')
            </div>
        @endif

        @if ($canHandle)
            <div class="card">
                <h2>Изменить статус</h2>
                <form method="POST" action="{{ route('problems.status', $problem) }}">
                    @csrf
                    <div class="field">
                        <select name="status">
                            @foreach (\App\Models\Problem::allowedStatuses(auth()->user()) as $key)
                                <option value="{{ $key }}" @selected($key == $problem->status)>{{ \App\Models\Problem::STATUSES[$key] }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <textarea name="comment" rows="3" placeholder="Что сделано"></textarea>
                    </div>
                    <button class="btn primary">Сохранить</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
