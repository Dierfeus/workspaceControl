{{-- Быстрая смена статуса: выбор в списке сразу отправляет форму. --}}
@php
    $allowed = \App\Models\Problem::allowedStatuses(auth()->user());
    $canChange = $allowed !== [] && $problem->canBeHandledBy(auth()->user());
@endphp
@if ($canChange)
    <form method="POST" action="{{ route('problems.status', $problem) }}" class="d-inline-block">
        @csrf
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Статус заявки">
            @unless (in_array($problem->status, $allowed, true))
                <option selected disabled>{{ \App\Models\Problem::STATUSES[$problem->status][0] }}</option>
            @endunless
            @foreach ($allowed as $key)
                <option value="{{ $key }}" @selected($key === $problem->status)>{{ \App\Models\Problem::STATUSES[$key][0] }}</option>
            @endforeach
        </select>
    </form>
@endif
