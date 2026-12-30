<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\BannerPricingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly BannerPricingService $pricingService
    ) {}

    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');
        $search = trim((string) $request->query('search', ''));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = Order::query()
            ->with(['items', 'payments', 'creator'])
            ->orderByDesc('has_express_item')
            ->orderByDesc('order_date')
            ->orderByDesc('id');

        match ($filter) {
            'express' => $query->where('has_express_item', true),
            'has_banner' => $query->whereHas('items', fn ($q) => $q->where('item_type', 'banner')),
            'non_banner' => $query->whereHas('items', fn ($q) => $q->where('item_type', 'non_banner')),
            'unpaid' => $query->whereColumn('paid_amount', '<', 'total_amount'),
            'in_progress' => $query->whereIn('work_status', ['Proses Desain', 'Belum Cetak']),
            'ready_done' => $query->whereIn('work_status', ['Sudah Cetak', 'Sudah Finishing', 'Sudah Diambil']),
            'transfer' => $query->where('payment_method', 'Transfer'),
            default => null,
        };

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhereHas('items', fn ($iq) => $iq->where('description', 'like', "%{$search}%"));
            });
        }

        if ($dateFrom) {
            $query->whereDate('order_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('order_date', '<=', $dateTo);
        }

        $orders = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => Order::query()->count(),
            'express' => Order::query()->where('has_express_item', true)->where('work_status', '!=', 'Sudah Diambil')->count(),
            'unpaid' => Order::query()->whereColumn('paid_amount', '<', 'total_amount')->count(),
            'in_progress' => Order::query()->whereIn('work_status', ['Proses Desain', 'Belum Cetak'])->count(),
        ];

        $stats = [
            'today_orders' => Order::query()->whereDate('order_date', today())->count(),
            'today_total' => (int) Order::query()->whereDate('order_date', today())->sum('total_amount'),
            'total_receivable' => (int) Order::query()->whereColumn('paid_amount', '<', 'total_amount')->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as receivable')->value('receivable'),
        ];

        return view('orders.index', [
            'orders' => $orders,
            'filter' => $filter,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'counts' => $counts,
            'stats' => $stats,
            'workStatuses' => Order::WORK_STATUSES,
            'setting' => StoreSetting::current(),
        ]);
    }

    public function create(): View
    {
        return view('orders.create', [
            'setting' => StoreSetting::current(),
            'workStatuses' => Order::WORK_STATUSES,
            'paymentMethods' => Order::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_date' => ['required', 'date'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['required', Rule::in(Order::PAYMENT_METHODS)],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'work_status' => ['required', Rule::in(Order::WORK_STATUSES)],
            'items_json' => ['required', 'string'],
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'items_json.required' => 'Minimal tambahkan 1 item ke dalam keranjang nota.',
        ]);

        $rawItems = json_decode($validated['items_json'], true);
        if (!is_array($rawItems) || count($rawItems) === 0) {
            throw ValidationException::withMessages([
                'items_json' => 'Keranjang nota masih kosong. Tambahkan minimal 1 item Banner atau Non-Banner.',
            ]);
        }

        $setting = StoreSetting::current();
        $allowPriceOverride = $request->user()->isAdmin();
        $preparedItems = [];
        $grandTotal = 0;
        $hasExpress = false;

        foreach ($rawItems as $idx => $item) {
            $type = $item['item_type'] ?? 'non_banner';

            if ($type === 'banner') {
                $length = (float) ($item['actual_length_cm'] ?? 0);
                $width = (float) ($item['actual_width_cm'] ?? 0);
                if ($length <= 0 || $width <= 0) {
                    throw ValidationException::withMessages([
                        'items_json' => 'Ukuran panjang dan lebar banner pada item #' . ($idx + 1) . ' harus lebih dari 0 cm.',
                    ]);
                }

                $calc = $this->pricingService->calculate($item, $setting, $allowPriceOverride);
                $desc = trim((string) ($item['description'] ?? ''));
                if ($desc === '') {
                    $label = $calc['is_express'] ? 'Banner Express' : 'Banner Reguler';
                    $desc = "{$label} {$calc['actual_length_cm']}×{$calc['actual_width_cm']} cm";
                }

                if ($calc['is_express']) {
                    $hasExpress = true;
                }

                $preparedItems[] = [
                    'item_type' => 'banner',
                    'description' => $desc,
                    'is_express' => $calc['is_express'],
                    'express_duration_label' => $calc['express_duration_label'],
                    'price_per_m2_applied' => $calc['price_per_m2_applied'],
                    'is_price_overridden' => $calc['is_price_overridden'],
                    'actual_length_cm' => $calc['actual_length_cm'],
                    'actual_width_cm' => $calc['actual_width_cm'],
                    'billed_length_cm' => $calc['billed_length_cm'],
                    'billed_width_cm' => $calc['billed_width_cm'],
                    'quantity' => $calc['quantity'],
                    'has_design' => $calc['has_design'],
                    'has_eyelet' => $calc['has_eyelet'],
                    'pocket_count' => $calc['pocket_count'],
                    'subtotal_amount' => $calc['subtotal_amount'],
                ];

                $grandTotal += $calc['subtotal_amount'];
            } else {
                $desc = trim((string) ($item['description'] ?? ''));
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $hasUnitPrice = isset($item['unit_price']) && $item['unit_price'] !== '';
                $subtotal = $hasUnitPrice
                    ? ($qty * max(0, (int) $item['unit_price']))
                    : max(0, (int) ($item['subtotal_amount'] ?? 0));

                if ($desc === '') {
                    throw ValidationException::withMessages([
                        'items_json' => 'Nama/rincian item non-banner #' . ($idx + 1) . ' wajib diisi.',
                    ]);
                }

                $preparedItems[] = [
                    'item_type' => 'non_banner',
                    'description' => $desc,
                    'is_express' => false,
                    'express_duration_label' => null,
                    'price_per_m2_applied' => null,
                    'is_price_overridden' => false,
                    'actual_length_cm' => null,
                    'actual_width_cm' => null,
                    'billed_length_cm' => null,
                    'billed_width_cm' => null,
                    'quantity' => $qty,
                    'has_design' => false,
                    'has_eyelet' => false,
                    'pocket_count' => 0,
                    'subtotal_amount' => $subtotal,
                ];

                $grandTotal += $subtotal;
            }
        }

        $paidAmount = min($grandTotal, max(0, (int) ($validated['paid_amount'] ?? 0)));

        $order = DB::transaction(function () use ($validated, $preparedItems, $grandTotal, $paidAmount, $hasExpress, $request) {
            $order = Order::query()->create([
                'invoice_number' => Order::generateInvoiceNumber($validated['order_date']),
                'order_date' => $validated['order_date'],
                'customer_name' => $validated['customer_name'],
                'customer_phone' => ($validated['customer_phone'] ?? null) ?: null,
                'has_express_item' => $hasExpress,
                'total_amount' => $grandTotal,
                'paid_amount' => $paidAmount,
                'payment_method' => $validated['payment_method'],
                'work_status' => $validated['work_status'],
                'is_design_acc' => false,
                'is_in_spreadsheet' => false,
                'created_by' => $request->user()->id,
            ]);

            $order->items()->createMany($preparedItems);

            if ($paidAmount > 0) {
                $order->payments()->create([
                    'payment_date' => $validated['order_date'],
                    'amount' => $paidAmount,
                    'payment_method' => $validated['payment_method'],
                    'note' => $paidAmount >= $grandTotal ? 'Pembayaran Lunas Awal' : 'Pembayaran DP Awal',
                    'received_by' => $request->user()->id,
                ]);
            }

            return $order;
        });

        return redirect()
            ->route('orders.receipt', $order)
            ->with('status', "Pesanan {$order->invoice_number} berhasil disimpan!");
    }

    public function receipt(Order $order): View
    {
        $order->load(['items', 'payments.receiver', 'creator']);
        $setting = StoreSetting::current();

        return view('orders.receipt', [
            'order' => $order,
            'setting' => $setting,
            'whatsappUrl' => $order->whatsappUrl($setting),
        ]);
    }

    public function downloadPdf(Order $order): Response
    {
        $order->load(['items', 'payments.receiver', 'creator']);
        $setting = StoreSetting::current();

        $logoDataUri = null;
        $logoPath = public_path('logo.jpg');
        if (is_file($logoPath)) {
            $mime = mime_content_type($logoPath) ?: 'image/jpeg';
            $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('orders.receipt_pdf', [
            'order' => $order,
            'setting' => $setting,
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a4', 'portrait');

        $filename = 'Nota-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', $order->invoice_number) . '.pdf';

        return $pdf->download($filename);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'work_status' => ['required', Rule::in(Order::WORK_STATUSES)],
        ]);

        $order->update(['work_status' => $validated['work_status']]);

        return back()->with('status', "Status pesanan {$order->invoice_number} diubah menjadi {$order->work_status}.");
    }

    public function toggleDesignAcc(Order $order): RedirectResponse
    {
        $order->update(['is_design_acc' => !$order->is_design_acc]);

        return back()->with('status', "Penanda Desain ACC untuk {$order->invoice_number} diperbarui.");
    }

    public function toggleSpreadsheet(Order $order): RedirectResponse
    {
        $order->update(['is_in_spreadsheet' => !$order->is_in_spreadsheet]);

        return back()->with('status', "Penanda Spreadsheet untuk {$order->invoice_number} diperbarui.");
    }

    public function addPayment(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in(Order::PAYMENT_METHODS)],
        ]);

        DB::transaction(function () use ($order, $validated, $request) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $remaining = max(0, (int) $lockedOrder->total_amount - (int) $lockedOrder->paid_amount);

            if ($remaining <= 0) {
                return;
            }

            $appliedAmount = min($remaining, (int) $validated['amount']);
            $note = ($appliedAmount >= $remaining) ? 'Pelunasan' : 'Cicilan / Tambahan DP';

            $lockedOrder->payments()->create([
                'payment_date' => today()->format('Y-m-d'),
                'amount' => $appliedAmount,
                'payment_method' => $validated['payment_method'],
                'note' => $note,
                'received_by' => $request->user()->id,
            ]);

            $newPaid = (int) $lockedOrder->payments()->sum('amount');

            $lockedOrder->update([
                'paid_amount' => min((int) $lockedOrder->total_amount, $newPaid),
                'payment_method' => $lockedOrder->payments()->count() === 1
                    ? $validated['payment_method']
                    : $lockedOrder->payment_method,
            ]);
        });

        return back()->with('status', "Pembayaran untuk {$order->invoice_number} berhasil dicatat.");
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        if (((int) $order->paid_amount > 0 || $order->payments()->exists()) && !$request->user()->isAdmin()) {
            return back()->withErrors([
                'order' => 'Transaksi yang sudah ada pembayaran (DP / Lunas) hanya dapat dihapus oleh Owner / Admin.',
            ]);
        }

        $invoice = $order->invoice_number;
        $order->delete();

        return redirect()
            ->route('orders.index')
            ->with('status', "Pesanan {$invoice} telah dihapus.");
    }
}
