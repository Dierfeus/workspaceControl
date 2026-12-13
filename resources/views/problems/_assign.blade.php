{{-- Выбор техника (только инженер): выбор сразу отправляет форму. --}}
<form class="inline" method="POST" action="{{ route('problems.assign', $problem) }}">
    @csrf
    <select class="sm" name="technician_id" onchange="this.form.submit()">
        <option value="">— не назначен —</option>
        @foreach ($technicians as $technician)
            <option value="{{ $technician->id }}" @selected($problem->technician_id == $technician->id)>{{ $technician->name }}</option>
        @endforeach
    </select>
</form>
