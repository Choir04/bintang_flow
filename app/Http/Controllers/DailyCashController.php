<?php

namespace App\Http\Controllers;

use App\Models\DailyCash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyCashController extends Controller
{
    public function index(Request $request): View
    {
        $selectedDate = (string) $request->query('date', today()->format('Y-m-d'));

        $todayRecord = DailyCash::query()
            ->with('updater')
            ->whereDate('cash_date', $selectedDate)
            ->first();

        $records = DailyCash::query()
            ->with('updater')
            ->orderByDesc('cash_date')
            ->paginate(20);

        return view('daily_cashes.index', [
            'selectedDate' => $selectedDate,
            'todayRecord' => $todayRecord,
            'records' => $records,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cash_date' => ['required', 'date'],
            'morning_start' => ['nullable', 'integer', 'min:0'],
            'morning_end' => ['nullable', 'integer', 'min:0'],
            'night_end' => ['nullable', 'integer', 'min:0'],
        ]);

        DailyCash::query()->updateOrCreate(
            ['cash_date' => $validated['cash_date']],
            [
                'morning_start' => (int) ($validated['morning_start'] ?? 0),
                'morning_end' => (int) ($validated['morning_end'] ?? 0),
                'night_end' => (int) ($validated['night_end'] ?? 0),
                'updated_by' => $request->user()->id,
            ]
        );

        return redirect()
            ->route('daily-cashes.index', ['date' => $validated['cash_date']])
            ->with('status', 'Saldo kas harian laci berhasil disimpan.');
    }
}
