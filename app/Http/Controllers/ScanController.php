<?php

namespace App\Http\Controllers;

use App\Models\Computer;
use App\Models\Workplace;
use App\Support\Aida64parserVersion2;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Вкладка «Сканирование»: загрузка отчета AIDA64 в карточку компьютера. */
class ScanController extends Controller
{
    public function index(Request $request)
    {
        return view('scan.index', [
            'workplaces' => $this->workplaces(),
            'selected' => $request->integer('workplace') ?: null,
        ]);
    }

    public function preview(Request $request)
    {
        $data = $request->validate([
            'workplace_id' => ['required', 'integer', 'exists:workplaces,id'],
            'report' => ['required', 'file', 'max:5120'],
        ], [
            'workplace_id.required' => 'Выберите рабочее место.',
            'workplace_id.exists' => 'Рабочее место не найдено.',
            'report.required' => 'Выберите файл отчета.',
            'report.file' => 'Нужно загрузить файл.',
            'report.max' => 'Файл слишком большой (не более 5 МБ).',
        ]);

        $parsed = Aida64parserVersion2::parse((string) file_get_contents($request->file('report')->getRealPath()));

        if ($parsed === []) {
            return back()->withInput()->with('error', 'В файле не найдено данных AIDA64. Проверьте, что это текстовый или CSV-отчет.');
        }

        $workplace = Workplace::with(['room', 'computer'])->findOrFail($data['workplace_id']);

        return view('scan.preview', compact('workplace', 'parsed'));
    }

    public function apply(Request $request, Workplace $workplace)
    {
        $data = $request->validate([
            'computer.name' => ['nullable', 'string', 'max:255'],
            'computer.manufacturer' => ['nullable', 'string', 'max:255'],
            'computer.model' => ['nullable', 'string', 'max:255'],
            'computer.motherboard' => ['nullable', 'string', 'max:255'],
            'computer.cpu' => ['nullable', 'string', 'max:255'],
            'computer.ram_gb' => ['nullable', 'integer', 'min:1', 'max:4096'],
            'computer.ram_modules' => ['nullable', 'string', 'max:5000'],
            'computer.gpu' => ['nullable', 'string', 'max:255'],
            'computer.storage' => ['nullable', 'string', 'max:5000'],
            'computer.os' => ['nullable', 'string', 'max:255'],
        ], [
            'computer.ram_gb.integer' => 'Оперативная память должна быть целым числом гигабайт.',
            'computer.ram_gb.min' => 'Оперативная память должна быть не меньше 1 ГБ.',
            'computer.ram_gb.max' => 'Слишком большое значение оперативной памяти.',
        ]);

        DB::transaction(function () use ($workplace, $data) {
            // Инвентарный номер и прочие поля, которых нет в отчете, остаются как были.
            $workplace->computer()->updateOrCreate([], array_filter(
                $data['computer'] ?? [], fn ($value) => $value !== null && $value !== ''
            ));
            $workplace->update(['inventoried_at' => today()]);
        });

        return redirect()->route('workplaces.show', $workplace)->with('success', 'Данные компьютера обновлены по отчету AIDA64.');
    }

    private function workplaces()
    {
        return Workplace::with(['room', 'computer'])->get()
            ->sortBy(fn ($w) => $w->room->name . ' ' . $w->name, SORT_NATURAL);
    }
}
