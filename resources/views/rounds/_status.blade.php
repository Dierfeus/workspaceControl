@php [$label, $color] = \App\Models\Round::STATUSES[$status] ?? [$status, 'secondary']; @endphp
<span class="badge bg-{{ $color }} {{ $color === 'warning' ? 'text-dark' : '' }}">{{ $label }}</span>
