@extends('layouts.app')

@section('title', 'Сканирование')

@section('content')
<div class="head"><h1>Сканирование: отчёт AIDA64</h1></div>

<form class="card form" method="POST" action="{{ route('scan.preview') }}" enctype="multipart/form-data">
    @csrf

    <div class="field">
        <label for="workplace_id">Рабочее место</label>
        <select id="workplace_id" name="workplace_id" required>
            <option value="">Выберите рабочее место</option>
            @foreach ($workplaces as $workplace)
                <option value="{{ $workplace->id }}" @selected(old('workplace_id', $selected) == $workplace->id)>
                    {{ $workplace->room->name }} — {{ $workplace->name }}{{ $workplace->computer?->name ? ' · ' . $workplace->computer->name : '' }}
                </option>
            @endforeach
        </select>
        @error('workplace_id')<div class="error">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="report">Отчёт AIDA64 (текстовый файл)</label>
        <input id="report" type="file" name="report" accept=".txt,.csv" required>
        <div class="hint">В AIDA64: Отчёт → Мастер отчётов → «Сводная информация» → формат «Простой текст».</div>
        @error('report')<div class="error">{{ $message }}</div>@enderror
    </div>

    <div class="buttons"><button class="btn primary">Разобрать отчёт</button></div>
</form>
@endsection
