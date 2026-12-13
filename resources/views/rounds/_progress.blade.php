@php $percent = $total > 0 ? round($checked / $total * 100) : 0; @endphp
<div class="progress">
    <div class="bar"><span style="width: {{ $percent }}%"></span></div>
    <span class="small muted nowrap">{{ $checked }} из {{ $total }}</span>
</div>
