<?php

namespace App\Http\Controllers;

use App\Models\Computer;
use App\Models\Device;
use App\Models\Problem;
use App\Models\Room;
use App\Models\Round;
use App\Models\Workplace;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Вкладка «Отчеты»: сводка и выгрузка в CSV (открывается в Excel). */
class ReportController extends Controller
{
    public function index()
    {
        $monthAgo = today()->subDays(30);

        return view('reports.index', [
            'totals' => [
                'Аудиторий' => Room::count(),
                'Рабочих мест' => Workplace::count(),
                'Компьютеров' => Computer::count(),
                'Устройств' => Device::count(),
                'Мест без компьютера' => Workplace::whereDoesntHave('computer')->count(),
                'Не инвентаризировались больше года' => Workplace::where(fn ($q) => $q
                    ->whereNull('inventoried_at')->orWhere('inventoried_at', '<', today()->subYear()))->count(),
            ],
            'problemStats' => Problem::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'roundStats' => Round::whereDate('date', '>=', $monthAgo)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'rooms' => Room::orderBy('name')->get()->sortBy('name', SORT_NATURAL),
        ]);
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['inventory', 'problems', 'rounds'], true), 404);

        [$header, $rows] = match ($type) {
            'inventory' => $this->inventory($request->integer('room_id')),
            'problems' => $this->problems(),
            'rounds' => $this->rounds(),
        };

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel правильно читает кириллицу
            fputcsv($out, $header, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, "{$type}-" . today()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function inventory(int $roomId): array
    {
        $workplaces = Workplace::with(['room', 'computer', 'devices.category'])
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->get()
            ->sortBy(fn ($w) => $w->room->name . ' ' . $w->name, SORT_NATURAL);

        $rows = $workplaces->map(fn ($w) => [
            $w->room->name, $w->name,
            $w->computer?->name, $w->computer?->inventory_number, $w->computer?->manufacturer, $w->computer?->model,
            $w->computer?->cpu, $w->computer?->ram_gb, $w->computer?->gpu,
            str_replace("\n", '; ', (string) $w->computer?->storage), $w->computer?->os,
            $w->inventoried_at?->format('d.m.Y'),
            $w->devices->map(fn ($d) => $d->category->name . ' ' . $d->name . ($d->inventory_number ? " (инв. {$d->inventory_number})" : ''))->implode('; '),
        ])->all();

        return [[
            'Аудитория', 'Рабочее место', 'Имя ПК', 'Инв. номер ПК', 'Производитель', 'Модель',
            'Процессор', 'ОЗУ, ГБ', 'Видеокарта', 'Накопители', 'ОС', 'Инвентаризация', 'Периферия',
        ], $rows];
    }

    private function problems(): array
    {
        $rows = Problem::with(['workplace.room', 'device.category', 'author', 'technician'])->orderBy('id')->get()
            ->map(fn ($p) => [
                $p->id, $p->created_at->format('d.m.Y H:i'),
                $p->workplace->room->name, $p->workplace->name,
                $p->device ? $p->device->category->name . ' ' . $p->device->name : '',
                $p->description, Problem::STATUSES[$p->status][0],
                $p->author?->name, $p->technician?->name, $p->resolved_at?->format('d.m.Y H:i'),
            ])->all();

        return [['№', 'Создана', 'Аудитория', 'Место', 'Оборудование', 'Описание', 'Статус', 'Автор', 'Техник', 'Решена'], $rows];
    }

    private function rounds(): array
    {
        $rounds = Round::with(['technician', 'rooms'])->orderByDesc('date')->orderByDesc('id')->get();
        Round::attachStats($rounds);

        $rows = $rounds->map(fn ($r) => [
            $r->date->format('d.m.Y'), $r->technician?->name,
            $r->rooms->pluck('name')->sortBy(fn ($n) => $n, SORT_NATURAL)->implode(', '),
            Round::STATUSES[$r->status][0], $r->checked_total, $r->workplaces_total,
            $r->started_at?->format('H:i'), $r->finished_at?->format('H:i'),
        ])->all();

        return [['Дата', 'Техник', 'Аудитории', 'Статус', 'Проверено мест', 'Всего мест', 'Начат', 'Завершён'], $rows];
    }
}
