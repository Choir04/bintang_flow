<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $search = trim((string) $request->query('search', ''));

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

        $filteredTotal = (int) (clone $query)->sum('amount');
        $expenses = $query->paginate(25)->withQueryString();

        $todayTotal = (int) Expense::query()->whereDate('expense_date', today())->sum('amount');
        $allTimeTotal = (int) Expense::query()->sum('amount');

        return view('expenses.index', [
            'expenses' => $expenses,
            'filteredTotal' => $filteredTotal,
            'todayTotal' => $todayTotal,
            'allTimeTotal' => $allTimeTotal,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'integer', 'min:1'],
        ], [
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran harus lebih dari Rp 0.',
        ]);

        Expense::query()->create([
            'expense_date' => $validated['expense_date'],
            'description' => $validated['description'],
            'amount' => $validated['amount'],
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Pengeluaran harian berhasil dicatat.');
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        if (!$request->user()->isAdmin() && $expense->created_by !== $request->user()->id) {
            return back()->withErrors([
                'expense' => 'Anda hanya dapat menghapus catatan pengeluaran yang Anda buat sendiri.',
            ]);
        }

        $expense->delete();

        return back()->with('status', 'Catatan pengeluaran dihapus.');
    }
}
