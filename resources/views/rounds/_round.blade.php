{{-- Карточка одного обхода в графике. --}}
<div class="border rounded p-2 mb-2 bg-white">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            @foreach ($round->rooms->sortBy('name', SORT_NATURAL) as $room)
                <span class="badge text-bg-light border">{{ $room->name }}</span>
            @endforeach
            @include('rounds._status', ['status' => $round->status])
        </div>
        <div class="d-flex gap-1">
            <a href="{{ route('rounds.show', $round) }}" class="btn btn-sm btn-primary">{{ $round->status === 'completed' ? 'Открыть' : 'Перейти к обходу' }}</a>
            @if (\App\Support\Access::is('engineer') && $round->isEditable())
                <a href="{{ route('rounds.edit', $round) }}" class="btn btn-sm btn-outline-secondary">Изменить</a>
                <form method="POST" action="{{ route('rounds.cancel', $round) }}" data-confirm="Отменить обход?">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger">Отменить</button>
                </form>
            @endif
        </div>
    </div>
    <div class="row g-2 mt-1 align-items-center small">
        <div class="col-sm-5">@include('rounds._progress', ['checked' => $round->checked_total, 'total' => $round->workplaces_total])</div>
        <div class="col-sm-7 text-sm-end">
            Рабочих мест: <strong>{{ $round->workplaces_total }}</strong> ·
            новых проблем: <strong class="{{ $round->new_problems ? 'text-danger' : '' }}">{{ $round->new_problems }}</strong> ·
            нерешённых: <strong class="{{ $round->open_problems ? 'text-warning' : '' }}">{{ $round->open_problems }}</strong>
        </div>
    </div>
    @if ($round->comment)
        <div class="small text-muted mt-1" style="white-space: pre-line">{{ $round->comment }}</div>
    @endif
</div>
