<div class="table-wrap" style="border: 0; margin: 0">
    <table>
        <thead>
            <tr><th>Тип</th><th>Название</th><th>Модель</th><th>Инв. номер</th><th>Серийный номер</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($devices as $device)
                <tr>
                    <td>{{ $device->category->name }}</td>
                    <td>{{ $device->name }}</td>
                    <td>{{ $device->model ?? '—' }}</td>
                    <td>{{ $device->inventory_number ?? '—' }}</td>
                    <td>{{ $device->serial_number ?? '—' }}</td>
                    <td class="right nowrap">
                        @if (auth()->user()->isEngineer())
                            <a href="{{ route('devices.edit', $device) }}" class="btn sm">Изменить</a>
                            <form class="inline" method="POST" action="{{ route('devices.destroy', $device) }}" onsubmit="return confirm('Удалить устройство?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn sm danger">Удалить</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
