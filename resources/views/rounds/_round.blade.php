{{-- Карточка одного обхода в графике --}}
<div class="round">
    <div class="row">
        <div>
            @foreach ($round->rooms->sortBy('name', SORT_NATURAL) as $room)
                <span class="tag">{{ $room->name }}</span>
            @endforeach
            <span class="badge r-{{ $round->status }}">{{ $round->statusName() }}</span>
            @if (auth()->user()->isEngineer())<span class="muted small">· {{ $round->technician?->name }}</span>@endif
        </div>
        <div class="buttons">
            <a href="{{ route('rounds.show', $round) }}" class="btn sm primary">{{ $round->status == 'completed' ? 'Открыть' : 'Перейти к обходу' }}</a>
            @if (auth()->user()->isEngineer() && $round->isEditable())
                <a href="{{ route('rounds.edit', $round) }}" class="btn sm">Изменить</a>
                <form class="inline" method="POST" action="{{ route('rounds.cancel', $round) }}" onsubmit="return confirm('Отменить обход?')">
                    @csrf
                    <button class="btn sm danger">Отменить</button>
                </form>
            @endif
        </div>
    </div>

    <div class="row small" style="margin-top: 10px">
        <div style="flex: 1; min-width: 180px">@include('rounds._progress', ['checked' => $round->checked(), 'total' => $round->total()])</div>
        <div class="muted">
            Нерешённых заявок: <strong>{{ $round->openProblems()->count() }}</strong>
        </div>
    </div>

    @if ($round->comment)
        <div class="small muted pre" style="margin-top: 8px">{{ $round->comment }}</div>
    @endif
</div>
