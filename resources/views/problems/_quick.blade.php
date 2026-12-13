{{-- Быстрая смена статуса: выбор сразу отправляет форму. --}}
@if ($problem->canBeHandledBy(auth()->user()))
    <form class="inline" method="POST" action="{{ route('problems.status', $problem) }}">
        @csrf
        <select class="sm" name="status" onchange="this.form.submit()">
            @if (! in_array($problem->status, \App\Models\Problem::allowedStatuses(auth()->user())))
                <option selected disabled>{{ $problem->statusName() }}</option>
            @endif
            @foreach (\App\Models\Problem::allowedStatuses(auth()->user()) as $key)
                <option value="{{ $key }}" @selected($key == $problem->status)>{{ \App\Models\Problem::STATUSES[$key] }}</option>
            @endforeach
        </select>
    </form>
@endif
