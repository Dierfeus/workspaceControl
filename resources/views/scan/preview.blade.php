@extends('layouts.app')

@section('title', 'Сканирование: проверка данных')

@section('content')
<div class="head">
    <div>
        <h1>Проверьте данные из отчёта</h1>
        <div class="muted">Рабочее место {{ $workplace->room->name }} — {{ $workplace->name }}. Пустые поля не меняют то, что уже записано.</div>
    </div>
</div>

<form class="form" method="POST" action="{{ route('scan.apply', $workplace) }}">
    @csrf

    <div class="card">
        <div class="form-grid">
            @foreach (\App\Models\Computer::FIELDS as $field => $label)
                @continue($field == 'inventory_number')
                @php $multiline = in_array($field, \App\Models\Computer::MULTILINE); @endphp
                <div class="field {{ $multiline ? 'wide' : '' }}">
                    <label for="c_{{ $field }}">{{ $label }}</label>
                    @if ($multiline)
                        <textarea id="c_{{ $field }}" name="computer[{{ $field }}]" rows="2">{{ old('computer.' . $field, $parsed[$field] ?? '') }}</textarea>
                    @else
                        <input id="c_{{ $field }}" name="computer[{{ $field }}]" value="{{ old('computer.' . $field, $parsed[$field] ?? '') }}" @if ($field == 'ram_gb') type="number" min="1" @endif>
                    @endif
                    @if ($workplace->computer?->$field && ($parsed[$field] ?? null) != $workplace->computer->$field)
                        <div class="hint">Сейчас: {{ \Illuminate\Support\Str::limit(str_replace("\n", '; ', $workplace->computer->$field), 80) }}</div>
                    @endif
                    @error('computer.' . $field)<div class="error">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>
    </div>

    <div class="buttons">
        <button class="btn primary">Применить и отметить инвентаризацию</button>
        <a href="{{ route('scan.index', ['workplace' => $workplace->id]) }}" class="btn">Назад</a>
    </div>
</form>
@endsection
