@php $percent = $total > 0 ? (int) round($checked / $total * 100) : 0; @endphp
<div class="d-flex align-items-center gap-2" title="Проверено {{ $checked }} из {{ $total }}">
    <div class="progress flex-grow-1" style="height: .6rem; min-width: 80px">
        <div class="progress-bar bg-success" style="width: {{ $percent }}%"></div>
    </div>
    <span class="small text-muted text-nowrap">{{ $checked }}/{{ $total }}</span>
</div>
