@extends('layouts.app')

@section('title', 'Сканирование: проверка данных')

@section('content')
<h1 class="h3 mb-1">Проверьте данные из отчета</h1>
<p class="text-muted">Рабочее место {{ $workplace->room->name }} — {{ $workplace->name }}. Пустые поля не меняют существующие данные.</p>

<form method="POST" action="{{ route('scan.apply', $workplace) }}">
    @csrf
    <div class="card shadow-sm mb-3">
        <div class="card-body row g-3">
            @foreach (\App\Models\Computer::FIELDS as $field => $label)
                @continue($field === 'inventory_number')
                <div class="{{ in_array($field, \App\Models\Computer::MULTILINE) ? 'col-12' : 'col-sm-6' }}">
                    <label class="form-label" for="c_{{ $field }}">{{ $label }}</label>
                    @if (in_array($field, \App\Models\Computer::MULTILINE))
                        <textarea id="c_{{ $field }}" name="computer[{{ $field }}]" rows="2" class="form-control">{{ old("computer.$field", $parsed[$field] ?? '') }}</textarea>
                    @else
                        <input id="c_{{ $field }}" name="computer[{{ $field }}]" class="form-control" value="{{ old("computer.$field", $parsed[$field] ?? '') }}" @if ($field === 'ram_gb') type="number" min="1" max="4096" @endif>
                    @endif
                    @if ($workplace->computer?->$field && ($parsed[$field] ?? null) !== (string) $workplace->computer->$field)
                        <div class="form-text">Сейчас: {{ \Illuminate\Support\Str::limit(str_replace("\n", '; ', (string) $workplace->computer->$field), 80) }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary">Применить и отметить инвентаризацию</button>
        <a href="{{ route('scan.index', ['workplace' => $workplace->id]) }}" class="btn btn-outline-secondary">Назад</a>
    </div>
</form>
@endsection
