<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Тип</th><th>Название</th><th>Модель</th><th>Инв. номер</th><th>Серийный номер</th><th></th></tr></thead>
        <tbody>
            @forelse ($devices as $device)
                <tr>
                    <td>{{ $device->category->name }}</td>
                    <td>{{ $device->name }}</td>
                    <td>{{ $device->model ?? '—' }}</td>
                    <td>{{ $device->inventory_number ?? '—' }}</td>
                    <td>{{ $device->serial_number ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('devices.edit', $device) }}" class="btn btn-sm btn-outline-secondary">Изменить</a>
                        <form method="POST" action="{{ route('devices.destroy', $device) }}" class="d-inline" data-confirm="Удалить устройство?">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">Пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
