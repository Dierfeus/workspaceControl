@extends('layouts.app')

@section('title', 'Сканирование')

@section('content')
<h1 class="h3 mb-3">Сканирование: импорт отчета AIDA64</h1>

<form method="POST" action="{{ route('scan.preview') }}" enctype="multipart/form-data" class="card shadow-sm card-body" style="max-width: 720px">
    @csrf
    <div class="mb-3">
        <label class="form-label" for="workplace_id">Рабочее место</label>
        <select id="workplace_id" name="workplace_id" class="form-select" required>
            <option value="">Выберите рабочее место</option>
            @foreach ($workplaces as $workplace)
                <option value="{{ $workplace->id }}" @selected((int) old('workplace_id', $selected) === $workplace->id)>
                    {{ $workplace->room->name }} — {{ $workplace->name }}{{ $workplace->computer?->name ? ' · ' . $workplace->computer->name : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="report">Отчет AIDA64 (текст или CSV)</label>
        <input id="report" type="file" name="report" class="form-control" accept=".txt,.csv" required>
        <div class="form-text">В AIDA64: Отчет → Мастер отчетов → «Сводная информация» → формат «Простой текст» или CSV.</div>
    </div>
    <button class="btn btn-primary align-self-start">Разобрать отчет</button>
</form>
@endsection
