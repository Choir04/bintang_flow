<?php

namespace App\Http\Controllers;

use App\Models\DailyCash;
use App\Models\Expense;
use App\Models\OrderPayment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DailyCashController extends Controller
{
    public function index(Request $request): View
    {
        $selectedDate = (string) $request->query('date', today()->format('Y-m-d'));

        $todaySummary = $this->computeDaySummary($selectedDate);
        $historyRows = $this->buildHistoryRows();

        return view('daily_cashes.index', [
            'selectedDate' => $selectedDate,
            'todaySummary' => $todaySummary,
            'historyRows' => $historyRows,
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
            ->with('status', 'Saldo fisik kas harian laci berhasil disimpan.');
    }

    /**
     * Hitung ringkasan kas otomatis untuk 1 tanggal.
     *
     * @return array<string, mixed>
     */
    private function computeDaySummary(string $date): array
    {
        $record = DailyCash::query()
            ->with('updater')
            ->whereDate('cash_date', $date)
            ->first();

        $cashIn = (int) OrderPayment::query()
            ->whereDate('payment_date', $date)
            ->where('payment_method', 'Tunai')
            ->sum('amount');

        $cashOut = (int) Expense::query()
            ->whereDate('expense_date', $date)
            ->where('payment_method', 'Tunai')
            ->sum('amount');

        $transferOut = (int) Expense::query()
            ->whereDate('expense_date', $date)
            ->where('payment_method', 'Transfer')
            ->sum('amount');

        // Carry-forward otomatis dari saldo malam akhir hari sebelumnya bila pagi awal belum diisi manual
        $prevRecord = DailyCash::query()
            ->whereDate('cash_date', '<', $date)
            ->orderByDesc('cash_date')
            ->first();

        $carryForward = $prevRecord ? (int) $prevRecord->night_end : 0;
        $hasManualStart = $record !== null && (int) $record->morning_start > 0;
        $morningStart = $hasManualStart ? (int) $record->morning_start : $carryForward;

        $expectedCash = $morningStart + $cashIn - $cashOut;
        $morningEnd = $record ? (int) $record->morning_end : 0;
        $nightEnd = $record ? (int) $record->night_end : 0;
        $hasNightCount = $record !== null && $nightEnd > 0;
        $difference = $hasNightCount ? ($nightEnd - $expectedCash) : null;

        return [
            'date' => $date,
            'record' => $record,
            'morning_start' => $morningStart,
            'carry_forward' => $carryForward,
            'is_auto_start' => !$hasManualStart && $carryForward > 0,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'transfer_out' => $transferOut,
            'expected_cash' => $expectedCash,
            'morning_end' => $morningEnd,
            'night_end' => $nightEnd,
            'has_night_count' => $hasNightCount,
            'difference' => $difference,
            'updater_name' => $record?->updater?->name ?? 'Otomatis',
        ];
    }

    /**
     * Kumpulkan semua tanggal aktif dari kas harian, pembayaran tunai, dan pengeluaran.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function buildHistoryRows(): Collection
    {
        $cashDates = DailyCash::query()->pluck('cash_date')->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'));
        $paymentDates = OrderPayment::query()->where('payment_method', 'Tunai')->pluck('payment_date')->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'));
        $expenseDates = Expense::query()->where('payment_method', 'Tunai')->pluck('expense_date')->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'));

        $allDates = $cashDates
            ->merge($paymentDates)
            ->merge($expenseDates)
            ->unique()
            ->sortDesc()
            ->values()
            ->take(45);

        return $allDates->map(fn (string $d) => $this->computeDaySummary($d));
    }
}
