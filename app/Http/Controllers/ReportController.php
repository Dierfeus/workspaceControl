<?php

namespace App\Http\Controllers;

use App\Models\Computer;
use App\Models\Device;
use App\Models\Problem;
use App\Models\Room;
use App\Models\Round;
use App\Models\Workplace;
use Illuminate\Http\Request;

/** Вкладка «Отчёты»: сводка и выгрузка в CSV (открывается в Excel). */
class ReportController extends Controller
{
    public function index()
    {
        $totals = [
            'Аудиторий' => Room::count(),
            'Рабочих мест' => Workplace::count(),
            'Компьютеров' => Computer::count(),
            'Устройств' => Device::count(),
            'Мест без компьютера' => Workplace::whereDoesntHave('computer')->count(),
            'Не проверялись больше года' => Workplace::whereNull('inventoried_at')->orWhere('inventoried_at', '<', today()->subYear())->count(),
        ];

        $problemStats = Problem::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $roundStats = Round::whereDate('date', '>=', today()->subDays(30))->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $rooms = Room::all()->sortBy('name', SORT_NATURAL);

        return view('reports.index', compact('totals', 'problemStats', 'roundStats', 'rooms'));
    }

    /** Выгрузка: inventory, problems или rounds. */
    public function export(Request $request, string $type)
    {
        abort_unless(in_array($type, ['inventory', 'problems', 'rounds']), 404);

        if ($type == 'inventory') {
            [$header, $rows] = $this->inventory($request->query('room_id'));
        } elseif ($type == 'problems') {
            [$header, $rows] = $this->problems();
        } else {
            [$header, $rows] = $this->rounds();
        }

        return response()->streamDownload(function () use ($header, $rows) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // BOM, чтобы Excel правильно читал кириллицу
            fputcsv($file, $header, ';');
            foreach ($rows as $row) {
                fputcsv($file, $row, ';');
            }
            fclose($file);
        }, $type . '-' . today()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function inventory($roomId): array
    {
        $workplaces = Workplace::with(['room', 'computer', 'devices.category'])
            ->when($roomId, fn ($query) => $query->where('room_id', $roomId))
            ->get()
            ->sortBy(fn ($workplace) => $workplace->room->name . ' ' . $workplace->name, SORT_NATURAL);

        $rows = [];
        foreach ($workplaces as $workplace) {
            $pc = $workplace->computer;
            $devices = $workplace->devices->map(fn ($d) => $d->category->name . ' ' . $d->name . ($d->inventory_number ? ' (инв. ' . $d->inventory_number . ')' : ''));

            $rows[] = [
                $workplace->room->name, $workplace->name,
                $pc?->name, $pc?->inventory_number, $pc?->manufacturer, $pc?->model,
                $pc?->cpu, $pc?->ram_gb, $pc?->gpu, str_replace("\n", '; ', (string) $pc?->storage), $pc?->os,
                $workplace->inventoried_at?->format('d.m.Y'),
                $devices->implode('; '),
            ];
        }

        $header = [
            'Аудитория', 'Рабочее место', 'Имя ПК', 'Инв. номер ПК', 'Производитель', 'Модель',
            'Процессор', 'ОЗУ, ГБ', 'Видеокарта', 'Накопители', 'ОС', 'Инвентаризация', 'Периферия',
        ];

        return [$header, $rows];
    }

    private function problems(): array
    {
        $rows = [];
        foreach (Problem::with(['workplace.room', 'device.category', 'author', 'technician'])->orderBy('id')->get() as $problem) {
            $rows[] = [
                $problem->id, $problem->created_at->format('d.m.Y H:i'),
                $problem->workplace->room->name, $problem->workplace->name,
                $problem->device ? $problem->device->category->name . ' ' . $problem->device->name : '',
                $problem->description, $problem->statusName(),
                $problem->author?->name, $problem->technician?->name, $problem->resolved_at?->format('d.m.Y H:i'),
            ];
        }

        return [['№', 'Создана', 'Аудитория', 'Место', 'Оборудование', 'Описание', 'Статус', 'Автор', 'Техник', 'Решена'], $rows];
    }

    private function rounds(): array
    {
        $rows = [];
        foreach (Round::with(['technician', 'rooms'])->orderByDesc('date')->orderByDesc('id')->get() as $round) {
            $rows[] = [
                $round->date->format('d.m.Y'), $round->technician?->name, $round->roomNames(),
                $round->statusName(), $round->checked(), $round->total(),
                $round->started_at?->format('H:i'), $round->finished_at?->format('H:i'),
            ];
        }

        return [['Дата', 'Техник', 'Аудитории', 'Статус', 'Проверено мест', 'Всего мест', 'Начат', 'Завершён'], $rows];
    }
}
