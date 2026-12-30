<?php

namespace App\Http\Controllers;

use App\Models\DailyCash;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\StoreSetting;
use App\Models\User;
use Carbon\Carbon;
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
        $cashExpenses = (int) (clone $expenseQuery)->where('payment_method', 'Tunai')->sum('amount');
        $transferExpenses = (int) (clone $expenseQuery)->where('payment_method', 'Transfer')->sum('amount');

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
                'cash_expenses' => $cashExpenses,
                'transfer_expenses' => $transferExpenses,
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

    public function exportExcel(Request $request): StreamedResponse
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $setting = StoreSetting::current();

        $ordersQuery = Order::query()->with(['items', 'payments', 'creator'])->orderByDesc('order_date')->orderByDesc('id');
        $paymentsQuery = OrderPayment::query()->with(['order', 'receiver'])->orderByDesc('payment_date')->orderByDesc('id');
        $expensesQuery = Expense::query()->with('creator')->orderByDesc('expense_date')->orderByDesc('id');
        $dailyCashQuery = DailyCash::query()->with('updater')->orderByDesc('cash_date');

        if ($dateFrom) {
            $ordersQuery->whereDate('order_date', '>=', $dateFrom);
            $paymentsQuery->whereDate('payment_date', '>=', $dateFrom);
            $expensesQuery->whereDate('expense_date', '>=', $dateFrom);
            $dailyCashQuery->whereDate('cash_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $ordersQuery->whereDate('order_date', '<=', $dateTo);
            $paymentsQuery->whereDate('payment_date', '<=', $dateTo);
            $expensesQuery->whereDate('expense_date', '<=', $dateTo);
            $dailyCashQuery->whereDate('cash_date', '<=', $dateTo);
        }

        $orders = $ordersQuery->get();
        $payments = $paymentsQuery->get();
        $expenses = $expensesQuery->get();
        $dailyCashRecords = $dailyCashQuery->get()->keyBy(fn ($r) => $r->cash_date->format('Y-m-d'));

        $totalOrdersValue = (int) $orders->sum('total_amount');
        $cashIncome = (int) $payments->where('payment_method', 'Tunai')->sum('amount');
        $transferIncome = (int) $payments->where('payment_method', 'Transfer')->sum('amount');
        $receivables = (int) $orders->sum(fn ($o) => max(0, (int) $o->total_amount - (int) $o->paid_amount));
        $totalExpenses = (int) $expenses->sum('amount');
        $cashExpenses = (int) $expenses->where('payment_method', 'Tunai')->sum('amount');
        $transferExpenses = (int) $expenses->where('payment_method', 'Transfer')->sum('amount');
        $bannerRevenue = (int) $orders->flatMap->items->where('item_type', 'banner')->sum('subtotal_amount');
        $nonBannerRevenue = (int) $orders->flatMap->items->where('item_type', 'non_banner')->sum('subtotal_amount');
        $overriddenCount = (int) $orders->flatMap->items->where('is_price_overridden', true)->count();

        $periodLabel = match (true) {
            $dateFrom && $dateTo => Carbon::parse($dateFrom)->format('d/m/Y') . ' s.d. ' . Carbon::parse($dateTo)->format('d/m/Y'),
            (bool) $dateFrom => 'Mulai ' . Carbon::parse($dateFrom)->format('d/m/Y'),
            (bool) $dateTo => 'Sampai ' . Carbon::parse($dateTo)->format('d/m/Y'),
            default => 'Semua Periode',
        };

        $xmlEsc = fn ($val): string => htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        // Kumpulkan semua tanggal kas harian otomatis dalam periode
        $allCashDates = $dailyCashRecords->keys()
            ->merge($payments->where('payment_method', 'Tunai')->map(fn ($p) => $p->payment_date->format('Y-m-d')))
            ->merge($expenses->where('payment_method', 'Tunai')->map(fn ($e) => $e->expense_date->format('Y-m-d')))
            ->unique()
            ->sortDesc()
            ->values();

        $filename = 'Laporan-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', 'Bintang-Florist') . '-' . date('Ymd-His') . '.xls';

        return response()->streamDownload(function () use (
            $setting, $periodLabel, $orders, $payments, $expenses, $dailyCashRecords, $allCashDates,
            $totalOrdersValue, $cashIncome, $transferIncome, $receivables, $totalExpenses,
            $cashExpenses, $transferExpenses,
            $bannerRevenue, $nonBannerRevenue, $overriddenCount, $xmlEsc
        ) {
            echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
            echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
                . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
                . ' xmlns:x="urn:schemas-microsoft-com:office:excel"'
                . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n";

            // Styles
            echo '<Styles>
                <Style ss:ID="Default" ss:Name="Normal">
                    <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#111827"/>
                    <Alignment ss:Vertical="Center"/>
                </Style>
                <Style ss:ID="Title">
                    <Font ss:FontName="Calibri" ss:Size="14" ss:Bold="1" ss:Color="#0F766E"/>
                    <Alignment ss:Vertical="Center"/>
                </Style>
                <Style ss:ID="Subtitle">
                    <Font ss:FontName="Calibri" ss:Size="10" ss:Italic="1" ss:Color="#4B5563"/>
                    <Alignment ss:Vertical="Center"/>
                </Style>
                <Style ss:ID="Header">
                    <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/>
                    <Interior ss:Color="#0F766E" ss:Pattern="Solid"/>
                    <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
                    <Borders>
                        <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0D625B"/>
                        <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0D625B"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0D625B"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0D625B"/>
                    </Borders>
                </Style>
                <Style ss:ID="Cell">
                    <Alignment ss:Vertical="Center" ss:WrapText="1"/>
                    <Borders>
                        <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                    </Borders>
                </Style>
                <Style ss:ID="CellCenter">
                    <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
                    <Borders>
                        <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                    </Borders>
                </Style>
                <Style ss:ID="Money">
                    <NumberFormat ss:Format="&quot;Rp &quot;#,##0"/>
                    <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
                    <Borders>
                        <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                    </Borders>
                </Style>
                <Style ss:ID="TotalLabel">
                    <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#111827"/>
                    <Interior ss:Color="#F0FDFA" ss:Pattern="Solid"/>
                    <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
                    <Borders>
                        <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F766E"/>
                        <Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="3" ss:Color="#0F766E"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
                    </Borders>
                </Style>
                <Style ss:ID="TotalMoney">
                    <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#111827"/>
                    <Interior ss:Color="#F0FDFA" ss:Pattern="Solid"/>
                    <NumberFormat ss:Format="&quot;Rp &quot;#,##0"/>
                    <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
                    <Borders>
                        <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F766E"/>
                        <Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="3" ss:Color="#0F766E"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
                    </Borders>
                </Style>
                <Style ss:ID="SummaryLabel">
                    <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#374151"/>
                    <Borders>
                        <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                        <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                        <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E5E7EB"/>
                    </Borders>
                </Style>
            </Styles>' . "\n";

            // Sheet 1: Ringkasan
            echo '<Worksheet ss:Name="Ringkasan"><Table>';
            echo '<Column ss:Width="260"/><Column ss:Width="170"/>';
            echo '<Row ss:Height="24"><Cell ss:MergeAcross="1" ss:StyleID="Title"><Data ss:Type="String">' . $xmlEsc($setting->store_name) . '</Data></Cell></Row>';
            echo '<Row ss:Height="18"><Cell ss:MergeAcross="1" ss:StyleID="Subtitle"><Data ss:Type="String">Rekap Keuangan — Periode: ' . $xmlEsc($periodLabel) . ' | Diekspor: ' . date('d/m/Y H:i') . '</Data></Cell></Row>';
            echo '<Row ss:Height="10"/>';
            echo '<Row ss:Height="22"><Cell ss:StyleID="Header"><Data ss:Type="String">Komponen Rekap</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Nilai</Data></Cell></Row>';

            $summaryRows = [
                ['Jumlah Nota Pesanan', $orders->count(), 'CellCenter'],
                ['Total Nilai Seluruh Pesanan', $totalOrdersValue, 'Money'],
                ['Omzet Kategori Banner', $bannerRevenue, 'Money'],
                ['Omzet Non-Banner / Florist', $nonBannerRevenue, 'Money'],
                ['Pemasukan Tunai (Riwayat Pembayaran)', $cashIncome, 'Money'],
                ['Pemasukan Transfer (Riwayat Pembayaran)', $transferIncome, 'Money'],
                ['Total Pemasukan Masuk', $cashIncome + $transferIncome, 'TotalMoney'],
                ['Piutang Pelanggan (Belum Lunas)', $receivables, 'Money'],
                ['Uang Keluar — Tunai', $cashExpenses, 'Money'],
                ['Uang Keluar — Transfer', $transferExpenses, 'Money'],
                ['Total Uang Keluar', $totalExpenses, 'Money'],
                ['Arus Kas Bersih (Masuk − Keluar)', ($cashIncome + $transferIncome) - $totalExpenses, 'TotalMoney'],
                ['Catatan Uang Sisa Pemilik', (int) $setting->remaining_cash_note, 'Money'],
                ['Catatan Hutang Pemilik', (int) $setting->debt_note, 'Money'],
                ['Jumlah Item Tarif Khusus (Override Admin)', $overriddenCount, 'CellCenter'],
            ];

            foreach ($summaryRows as [$label, $val, $style]) {
                $lblStyle = $style === 'TotalMoney' ? 'TotalLabel' : 'SummaryLabel';
                echo '<Row ss:Height="20">';
                echo '<Cell ss:StyleID="' . $lblStyle . '"><Data ss:Type="String">' . $xmlEsc($label) . '</Data></Cell>';
                echo '<Cell ss:StyleID="' . $style . '"><Data ss:Type="Number">' . $val . '</Data></Cell>';
                echo '</Row>';
            }
            echo '</Table></Worksheet>' . "\n";

            // Sheet 2: Transaksi
            echo '<Worksheet ss:Name="Transaksi"><Table>';
            foreach ([115, 78, 130, 95, 58, 260, 105, 105, 105, 70, 105, 58, 68, 110] as $w) {
                echo '<Column ss:Width="' . $w . '"/>';
            }
            echo '<Row ss:Height="24"><Cell ss:MergeAcross="13" ss:StyleID="Title"><Data ss:Type="String">Laporan Transaksi — ' . $xmlEsc($setting->store_name) . '</Data></Cell></Row>';
            echo '<Row ss:Height="18"><Cell ss:MergeAcross="13" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: ' . $xmlEsc($periodLabel) . '</Data></Cell></Row>';
            echo '<Row ss:Height="8"/>';
            echo '<Row ss:Height="26">';
            foreach (['No. Nota', 'Tanggal', 'Pelanggan', 'No. WA', 'Express', 'Rincian Item', 'Total', 'Dibayar', 'Sisa Piutang', 'Metode', 'Status', 'ACC', 'Sheet', 'Petugas'] as $h) {
                echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $xmlEsc($h) . '</Data></Cell>';
            }
            echo '</Row>';

            $sumTotal = 0;
            $sumPaid = 0;
            $sumRem = 0;
            foreach ($orders as $order) {
                $itemSummary = $order->items->map(function (OrderItem $i) {
                    if ($i->item_type === 'banner') {
                        $tag = $i->is_price_overridden ? ' [Tarif Khusus]' : '';
                        return "{$i->description}{$tag} ({$i->billed_length_cm}x{$i->billed_width_cm}cm x{$i->quantity}: Rp " . number_format($i->subtotal_amount, 0, ',', '.') . ')';
                    }
                    return "{$i->description} (x{$i->quantity}: Rp " . number_format($i->subtotal_amount, 0, ',', '.') . ')';
                })->implode(' | ');

                $rem = max(0, (int) $order->total_amount - (int) $order->paid_amount);
                $sumTotal += (int) $order->total_amount;
                $sumPaid += (int) $order->paid_amount;
                $sumRem += $rem;

                echo '<Row>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($order->invoice_number) . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($order->order_date->format('d/m/Y')) . '</Data></Cell>';
                echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $xmlEsc($order->customer_name) . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($order->customer_phone ?? '-') . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . ($order->has_express_item ? 'YA' : 'TIDAK') . '</Data></Cell>';
                echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $xmlEsc($itemSummary) . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . (int) $order->total_amount . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . (int) $order->paid_amount . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . $rem . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($order->payment_method) . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($order->work_status) . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . ($order->is_design_acc ? 'YA' : 'TIDAK') . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . ($order->is_in_spreadsheet ? 'YA' : 'TIDAK') . '</Data></Cell>';
                echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $xmlEsc($order->creator?->name ?? '-') . '</Data></Cell>';
                echo '</Row>';
            }
            echo '<Row ss:Height="22">';
            echo '<Cell ss:MergeAcross="5" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL TRANSAKSI</Data></Cell>';
            echo '<Cell ss:StyleID="TotalMoney"><Data ss:Type="Number">' . $sumTotal . '</Data></Cell>';
            echo '<Cell ss:StyleID="TotalMoney"><Data ss:Type="Number">' . $sumPaid . '</Data></Cell>';
            echo '<Cell ss:StyleID="TotalMoney"><Data ss:Type="Number">' . $sumRem . '</Data></Cell>';
            echo '<Cell ss:MergeAcross="4" ss:StyleID="TotalLabel"><Data ss:Type="String"></Data></Cell>';
            echo '</Row>';
            echo '</Table></Worksheet>' . "\n";

            // Sheet 3: Riwayat Pembayaran
            echo '<Worksheet ss:Name="Riwayat Pembayaran"><Table>';
            foreach ([120, 140, 88, 115, 80, 150, 125] as $w) {
                echo '<Column ss:Width="' . $w . '"/>';
            }
            echo '<Row ss:Height="24"><Cell ss:MergeAcross="6" ss:StyleID="Title"><Data ss:Type="String">Riwayat Pembayaran (DP &amp; Pelunasan)</Data></Cell></Row>';
            echo '<Row ss:Height="18"><Cell ss:MergeAcross="6" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: ' . $xmlEsc($periodLabel) . '</Data></Cell></Row>';
            echo '<Row ss:Height="8"/>';
            echo '<Row ss:Height="24">';
            foreach (['No. Nota', 'Pelanggan', 'Tanggal Bayar', 'Nominal', 'Metode', 'Keterangan', 'Penerima'] as $h) {
                echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $xmlEsc($h) . '</Data></Cell>';
            }
            echo '</Row>';
            $payTotal = 0;
            foreach ($payments as $p) {
                $payTotal += (int) $p->amount;
                echo '<Row>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($p->order?->invoice_number ?? '-') . '</Data></Cell>';
                echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $xmlEsc($p->order?->customer_name ?? '-') . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($p->payment_date->format('d/m/Y')) . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . (int) $p->amount . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($p->payment_method) . '</Data></Cell>';
                echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $xmlEsc($p->note ?? '-') . '</Data></Cell>';
                echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $xmlEsc($p->receiver?->name ?? '-') . '</Data></Cell>';
                echo '</Row>';
            }
            echo '<Row ss:Height="22">';
            echo '<Cell ss:MergeAcross="2" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL PEMASUKAN</Data></Cell>';
            echo '<Cell ss:StyleID="TotalMoney"><Data ss:Type="Number">' . $payTotal . '</Data></Cell>';
            echo '<Cell ss:MergeAcross="2" ss:StyleID="TotalLabel"><Data ss:Type="String"></Data></Cell>';
            echo '</Row>';
            echo '</Table></Worksheet>' . "\n";

            // Sheet 4: Uang Keluar
            echo '<Worksheet ss:Name="Uang Keluar"><Table>';
            foreach ([95, 280, 85, 120, 130] as $w) {
                echo '<Column ss:Width="' . $w . '"/>';
            }
            echo '<Row ss:Height="24"><Cell ss:MergeAcross="4" ss:StyleID="Title"><Data ss:Type="String">Laporan Uang Keluar (Pengeluaran Harian)</Data></Cell></Row>';
            echo '<Row ss:Height="18"><Cell ss:MergeAcross="4" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: ' . $xmlEsc($periodLabel) . '</Data></Cell></Row>';
            echo '<Row ss:Height="8"/>';
            echo '<Row ss:Height="24">';
            foreach (['Tanggal', 'Keterangan', 'Metode', 'Nominal', 'Petugas'] as $h) {
                echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $xmlEsc($h) . '</Data></Cell>';
            }
            echo '</Row>';
            $expTotal = 0;
            foreach ($expenses as $e) {
                $expTotal += (int) $e->amount;
                echo '<Row>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($e->expense_date->format('d/m/Y')) . '</Data></Cell>';
                echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $xmlEsc($e->description) . '</Data></Cell>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc($e->payment_method ?? 'Tunai') . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . (int) $e->amount . '</Data></Cell>';
                echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $xmlEsc($e->creator?->name ?? '-') . '</Data></Cell>';
                echo '</Row>';
            }
            echo '<Row ss:Height="22">';
            echo '<Cell ss:MergeAcross="2" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL UANG KELUAR</Data></Cell>';
            echo '<Cell ss:StyleID="TotalMoney"><Data ss:Type="Number">' . $expTotal . '</Data></Cell>';
            echo '<Cell ss:StyleID="TotalLabel"><Data ss:Type="String"></Data></Cell>';
            echo '</Row>';
            echo '</Table></Worksheet>' . "\n";

            // Sheet 5: Kas Harian (Otomatis)
            echo '<Worksheet ss:Name="Kas Harian"><Table>';
            foreach ([90, 108, 108, 108, 112, 105, 105, 105, 115] as $w) {
                echo '<Column ss:Width="' . $w . '"/>';
            }
            echo '<Row ss:Height="24"><Cell ss:MergeAcross="8" ss:StyleID="Title"><Data ss:Type="String">Kas Harian Kantor (Otomatis &amp; Rekonsiliasi)</Data></Cell></Row>';
            echo '<Row ss:Height="18"><Cell ss:MergeAcross="8" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: ' . $xmlEsc($periodLabel) . '</Data></Cell></Row>';
            echo '<Row ss:Height="8"/>';
            echo '<Row ss:Height="26">';
            foreach (['Tanggal', 'Saldo Awal', 'Tunai Masuk', 'Uang Keluar', 'Kas Seharusnya', 'Pagi Akhir', 'Malam Akhir', 'Selisih', 'Petugas Shift'] as $h) {
                echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $xmlEsc($h) . '</Data></Cell>';
            }
            echo '</Row>';

            foreach ($allCashDates as $d) {
                $rec = $dailyCashRecords->get($d);
                $prevRec = DailyCash::query()->whereDate('cash_date', '<', $d)->orderByDesc('cash_date')->first();
                $start = ($rec && (int) $rec->morning_start > 0) ? (int) $rec->morning_start : ($prevRec ? (int) $prevRec->night_end : 0);
                $in = (int) OrderPayment::query()->whereDate('payment_date', $d)->where('payment_method', 'Tunai')->sum('amount');
                $out = (int) Expense::query()->whereDate('expense_date', $d)->where('payment_method', 'Tunai')->sum('amount');
                $expected = $start + $in - $out;
                $mEnd = $rec ? (int) $rec->morning_end : 0;
                $nEnd = $rec ? (int) $rec->night_end : 0;
                $diff = ($rec && $nEnd > 0) ? ($nEnd - $expected) : null;

                echo '<Row>';
                echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $xmlEsc(Carbon::parse($d)->format('d/m/Y')) . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . $start . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . $in . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . $out . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . $expected . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . $mEnd . '</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . $nEnd . '</Data></Cell>';
                if ($diff !== null) {
                    echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . $diff . '</Data></Cell>';
                } else {
                    echo '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">-</Data></Cell>';
                }
                echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $xmlEsc($rec?->updater?->name ?? 'Otomatis') . '</Data></Cell>';
                echo '</Row>';
            }
            echo '</Table></Worksheet>' . "\n";

            echo '</Workbook>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Cache-Control' => 'max-age=0',
        ]);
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
            // UTF-8 BOM + semicolon delimiter for Indonesian Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['LAPORAN TRANSAKSI - BINTANG FLORIST & DIGITAL PRINTING'], ';');
            fputcsv($handle, [], ';');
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
            ], ';');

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
                ], ';');
            }

            fputcsv($handle, [], ';');
            fputcsv($handle, ['LAPORAN UANG KELUAR (PENGELUARAN HARIAN)'], ';');
            fputcsv($handle, ['Tanggal', 'Keterangan', 'Metode', 'Nominal (Rp)', 'Petugas'], ';');

            foreach ($expenses as $expense) {
                fputcsv($handle, [
                    $expense->expense_date->format('Y-m-d'),
                    $expense->description,
                    $expense->payment_method ?? 'Tunai',
                    $expense->amount,
                    $expense->creator?->name ?? '-',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
