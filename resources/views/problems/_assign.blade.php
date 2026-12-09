{{-- Назначение техника (только инженер): выбор сразу отправляет форму. --}}
<form method="POST" action="{{ route('problems.assign', $problem) }}" class="d-inline-block">
    @csrf
    <select name="technician_id" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Техник">
        <option value="">— не назначен —</option>
        @foreach ($technicians as $technician)
            <option value="{{ $technician->id }}" @selected($problem->technician_id === $technician->id)>{{ $technician->name }}</option>
        @endforeach
    </select>
</form>
