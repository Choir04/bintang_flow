<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function index(Request $request): View
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $orderQuery = Order::query();
        $expenseQuery = Expense::query();
        $itemQuery = OrderItem::query();
        $paymentQuery = OrderPayment::query();

        if ($dateFrom) {
            $orderQuery->whereDate('order_date', '>=', $dateFrom);
            $expenseQuery->whereDate('expense_date', '>=', $dateFrom);
            $itemQuery->whereHas('order', fn ($q) => $q->whereDate('order_date', '>=', $dateFrom));
            $paymentQuery->whereDate('payment_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $orderQuery->whereDate('order_date', '<=', $dateTo);
            $expenseQuery->whereDate('expense_date', '<=', $dateTo);
            $itemQuery->whereHas('order', fn ($q) => $q->whereDate('order_date', '<=', $dateTo));
            $paymentQuery->whereDate('payment_date', '<=', $dateTo);
        }

        $totalOrdersValue = (int) (clone $orderQuery)->sum('total_amount');
        $totalOrdersCount = (int) (clone $orderQuery)->count();
        $cashIncome = (int) (clone $paymentQuery)->where('payment_method', 'Tunai')->sum('amount');
        $transferIncome = (int) (clone $paymentQuery)->where('payment_method', 'Transfer')->sum('amount');
        $overriddenItemsCount = (int) (clone $itemQuery)->where('is_price_overridden', true)->count();
        $receivables = (int) (clone $orderQuery)
            ->whereColumn('paid_amount', '<', 'total_amount')
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as total')
            ->value('total');
        $totalExpenses = (int) (clone $expenseQuery)->sum('amount');

        $bannerRevenue = (int) (clone $itemQuery)->where('item_type', 'banner')->sum('subtotal_amount');
        $nonBannerRevenue = (int) (clone $itemQuery)->where('item_type', 'non_banner')->sum('subtotal_amount');

        $setting = StoreSetting::current();
        $users = User::query()->orderBy('role')->orderBy('name')->get();

        return view('admin.rekap', [
            'setting' => $setting,
            'users' => $users,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'summary' => [
                'total_orders_value' => $totalOrdersValue,
                'total_orders_count' => $totalOrdersCount,
                'banner_revenue' => $bannerRevenue,
                'non_banner_revenue' => $nonBannerRevenue,
                'cash_income' => $cashIncome,
                'transfer_income' => $transferIncome,
                'total_paid_income' => $cashIncome + $transferIncome,
                'receivables' => $receivables,
                'total_expenses' => $totalExpenses,
                'net_cash_flow' => ($cashIncome + $transferIncome) - $totalExpenses,
                'overridden_items_count' => $overriddenItemsCount,
            ],
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'banner_price_per_m2' => ['required', 'integer', 'min:0'],
            'express_1_2h_price' => ['required', 'integer', 'min:0'],
            'express_3_5h_price' => ['required', 'integer', 'min:0'],
            'express_6_12h_price' => ['required', 'integer', 'min:0'],
            'express_max_1d_price' => ['required', 'integer', 'min:0'],
            'design_fee' => ['required', 'integer', 'min:0'],
            'eyelet_fee' => ['required', 'integer', 'min:0'],
            'pocket_fee' => ['required', 'integer', 'min:0'],
            'remaining_cash_note' => ['nullable', 'integer'],
            'debt_note' => ['nullable', 'integer'],
        ]);

        $setting = StoreSetting::current();
        $setting->update([
            'store_name' => $validated['store_name'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'banner_price_per_m2' => $validated['banner_price_per_m2'],
            'express_1_2h_price' => $validated['express_1_2h_price'],
            'express_3_5h_price' => $validated['express_3_5h_price'],
            'express_6_12h_price' => $validated['express_6_12h_price'],
            'express_max_1d_price' => $validated['express_max_1d_price'],
            'design_fee' => $validated['design_fee'],
            'eyelet_fee' => $validated['eyelet_fee'],
            'pocket_fee' => $validated['pocket_fee'],
            'remaining_cash_note' => (int) ($validated['remaining_cash_note'] ?? 0),
            'debt_note' => (int) ($validated['debt_note'] ?? 0),
        ]);

        return back()->with('status', 'Pengaturan toko, tarif, dan catatan saldo berhasil disimpan.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_KASIR_OPERATOR])],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        return back()->with('status', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function toggleUserActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.']);
        }

        $user->update(['is_active' => !$user->is_active]);

        return back()->with('status', "Status akun {$user->name} berhasil diperbarui.");
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($user->orders()->exists() || $user->expenses()->exists() || $user->dailyCashes()->exists()) {
            return back()->withErrors([
                'user' => 'Akun ini sudah memiliki riwayat transaksi. Nonaktifkan saja agar riwayat tetap aman.',
            ]);
        }

        $user->delete();

        return back()->with('status', 'Akun pengguna berhasil dihapus.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $ordersQuery = Order::query()->with(['items', 'creator'])->orderByDesc('order_date')->orderByDesc('id');
        $expensesQuery = Expense::query()->with('creator')->orderByDesc('expense_date')->orderByDesc('id');

        if ($dateFrom) {
            $ordersQuery->whereDate('order_date', '>=', $dateFrom);
            $expensesQuery->whereDate('expense_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $ordersQuery->whereDate('order_date', '<=', $dateTo);
            $expensesQuery->whereDate('expense_date', '<=', $dateTo);
        }

        $orders = $ordersQuery->get();
        $expenses = $expensesQuery->get();
        $filename = 'laporan-bintang-florist-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($orders, $expenses) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['LAPORAN TRANSAKSI - BINTANG FLORIST & DIGITAL PRINTING']);
            fputcsv($handle, []);
            fputcsv($handle, [
                'No. Nota',
                'Tanggal',
                'Pelanggan',
                'No. WA',
                'Express',
                'Rincian Item',
                'Total (Rp)',
                'Dibayar (Rp)',
                'Sisa Piutang (Rp)',
                'Metode',
                'Status Pengerjaan',
                'Desain ACC',
                'Spreadsheet',
                'Petugas',
            ]);

            foreach ($orders as $order) {
                $itemSummary = $order->items->map(function (OrderItem $i) {
                    if ($i->item_type === 'banner') {
                        return "{$i->description} ({$i->billed_length_cm}x{$i->billed_width_cm}cm x{$i->quantity}: Rp {$i->subtotal_amount})";
                    }
                    return "{$i->description} (x{$i->quantity}: Rp {$i->subtotal_amount})";
                })->implode(' | ');

                fputcsv($handle, [
                    $order->invoice_number,
                    $order->order_date->format('Y-m-d'),
                    $order->customer_name,
                    $order->customer_phone ?? '',
                    $order->has_express_item ? 'YA' : 'TIDAK',
                    $itemSummary,
                    $order->total_amount,
                    $order->paid_amount,
                    $order->remaining_amount,
                    $order->payment_method,
                    $order->work_status,
                    $order->is_design_acc ? 'YA' : 'TIDAK',
                    $order->is_in_spreadsheet ? 'YA' : 'TIDAK',
                    $order->creator?->name ?? '-',
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['LAPORAN UANG KELUAR (PENGELUARAN HARIAN)']);
            fputcsv($handle, ['Tanggal', 'Keterangan', 'Nominal (Rp)', 'Petugas']);

            foreach ($expenses as $expense) {
                fputcsv($handle, [
                    $expense->expense_date->format('Y-m-d'),
                    $expense->description,
                    $expense->amount,
                    $expense->creator?->name ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
