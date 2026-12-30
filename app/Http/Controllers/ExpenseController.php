<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $search = trim((string) $request->query('search', ''));
        $method = (string) $request->query('method', '');

        $query = Expense::query()
            ->with('creator')
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        if ($dateFrom) {
            $query->whereDate('expense_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('expense_date', '<=', $dateTo);
        }
        if ($search !== '') {
            $query->where('description', 'like', "%{$search}%");
        }
        if (in_array($method, Expense::PAYMENT_METHODS, true)) {
            $query->where('payment_method', $method);
        }

        $filteredTotal = (int) (clone $query)->sum('amount');
        $expenses = $query->paginate(25)->withQueryString();

        $todayTotal = (int) Expense::query()->whereDate('expense_date', today())->sum('amount');
        $todayCashTotal = (int) Expense::query()->whereDate('expense_date', today())->where('payment_method', 'Tunai')->sum('amount');
        $todayTransferTotal = (int) Expense::query()->whereDate('expense_date', today())->where('payment_method', 'Transfer')->sum('amount');
        $allTimeTotal = (int) Expense::query()->sum('amount');
        $allCashTotal = (int) Expense::query()->where('payment_method', 'Tunai')->sum('amount');
        $allTransferTotal = (int) Expense::query()->where('payment_method', 'Transfer')->sum('amount');

        return view('expenses.index', [
            'expenses' => $expenses,
            'filteredTotal' => $filteredTotal,
            'todayTotal' => $todayTotal,
            'todayCashTotal' => $todayCashTotal,
            'todayTransferTotal' => $todayTransferTotal,
            'allTimeTotal' => $allTimeTotal,
            'allCashTotal' => $allCashTotal,
            'allTransferTotal' => $allTransferTotal,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
            'method' => $method,
            'paymentMethods' => Expense::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in(Expense::PAYMENT_METHODS)],
        ], [
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran harus lebih dari Rp 0.',
        ]);

        Expense::query()->create([
            'expense_date' => $validated['expense_date'],
            'description' => $validated['description'],
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Pengeluaran harian berhasil dicatat.');
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        if (!$request->user()->isAdmin()) {
            return back()->withErrors([
                'expense' => 'Hanya Owner / Admin yang dapat menghapus catatan pengeluaran.',
            ]);
        }

        $expense->delete();

        return back()->with('status', 'Catatan pengeluaran dihapus.');
    }
}
