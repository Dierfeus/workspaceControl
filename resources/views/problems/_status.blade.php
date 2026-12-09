@php [$label, $color] = \App\Models\Problem::STATUSES[$status] ?? [$status, 'secondary']; @endphp
<span class="badge bg-{{ $color }} {{ $color === 'warning' ? 'text-dark' : '' }}">{{ $label }}</span>
