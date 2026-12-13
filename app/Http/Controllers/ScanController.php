<?php

namespace App\Http\Controllers;

use App\Models\Workplace;
use App\Models\WorkplaceHistory;
use App\Support\Aida64parserVersion2;
use Illuminate\Http\Request;

/** Вкладка «Сканирование»: загрузка отчёта AIDA64 в карточку компьютера. */
class ScanController extends Controller
{
    public function index(Request $request)
    {
        $workplaces = $this->workplaces();
        $selected = $request->query('workplace');

        return view('scan.index', compact('workplaces', 'selected'));
    }

    /** Показывает, что нашлось в отчёте, чтобы данные можно было поправить. */
    public function preview(Request $request)
    {
        $data = $request->validate([
            'workplace_id' => 'required|exists:workplaces,id',
            'report' => 'required|file|max:5120',
        ], [
            'workplace_id.required' => 'Выберите рабочее место.',
            'report.required' => 'Выберите файл отчёта.',
            'report.max' => 'Файл слишком большой (не более 5 МБ).',
        ]);

        $parsed = Aida64parserVersion2::parse(file_get_contents($request->file('report')->getRealPath()));

        if ($parsed == []) {
            return back()->withInput()->with('error', 'В файле не найдено данных AIDA64. Проверьте, что это текстовый отчёт.');
        }

        $workplace = Workplace::with(['room', 'computer'])->find($data['workplace_id']);

        return view('scan.preview', compact('workplace', 'parsed'));
    }

    public function apply(Request $request, Workplace $workplace)
    {
        $data = $request->validate([
            'computer.name' => 'nullable|max:255',
            'computer.manufacturer' => 'nullable|max:255',
            'computer.model' => 'nullable|max:255',
            'computer.motherboard' => 'nullable|max:255',
            'computer.cpu' => 'nullable|max:255',
            'computer.ram_gb' => 'nullable|integer|min:1|max:4096',
            'computer.ram_modules' => 'nullable|max:5000',
            'computer.gpu' => 'nullable|max:255',
            'computer.storage' => 'nullable|max:5000',
            'computer.os' => 'nullable|max:255',
        ], [
            'computer.ram_gb.integer' => 'Оперативная память указывается целым числом гигабайт.',
        ]);

        // Пустые поля не затирают то, что уже есть в карточке.
        $computer = array_filter($data['computer'] ?? [], fn ($value) => $value !== null && $value !== '');

        $workplace->saveComputer($computer);
        $workplace->update(['inventoried_at' => today()]);
        WorkplaceHistory::add($workplace, 'Инвентаризация', 'Данные компьютера обновлены по отчёту AIDA64.');

        return redirect()->route('workplaces.show', $workplace)->with('success', 'Данные компьютера обновлены по отчёту AIDA64.');
    }

    private function workplaces()
    {
        return Workplace::with(['room', 'computer'])->get()
            ->sortBy(fn ($workplace) => $workplace->room->name . ' ' . $workplace->name, SORT_NATURAL);
    }
}
