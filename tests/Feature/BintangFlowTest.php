<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\BannerPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BintangFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_banner_rounding_rules(): void
    {
        $service = new BannerPricingService();

        $this->assertSame(100, $service->billedDimensionCm(50));
        $this->assertSame(100, $service->billedDimensionCm(90));
        $this->assertSame(100, $service->billedDimensionCm(100));
        $this->assertSame(150, $service->billedDimensionCm(101));
        $this->assertSame(150, $service->billedDimensionCm(150));
        $this->assertSame(200, $service->billedDimensionCm(151));
        $this->assertSame(200, $service->billedDimensionCm(200));
        $this->assertSame(300, $service->billedDimensionCm(220));
        $this->assertSame(300, $service->billedDimensionCm(300));
        $this->assertSame(400, $service->billedDimensionCm(310));
        $this->assertSame(400, $service->billedDimensionCm(400));
        $this->assertSame(500, $service->billedDimensionCm(410));
        $this->assertSame(500, $service->billedDimensionCm(500));
    }

    public function test_bu_fatim_multi_item_order_calculation(): void
    {
        $this->seed();
        $kasir = User::where('role', User::ROLE_KASIR_OPERATOR)->firstOrFail();

        $items = [
            [
                'item_type' => 'banner',
                'description' => 'Banner Reguler Polosan',
                'is_express' => false,
                'actual_length_cm' => 220,
                'actual_width_cm' => 70,
                'quantity' => 1,
                'has_design' => false,
                'has_eyelet' => false,
                'pocket_count' => 0,
            ],
            [
                'item_type' => 'non_banner',
                'description' => 'Stiker vinyl 3 lembar',
                'quantity' => 3,
                'subtotal_amount' => 40000,
            ],
        ];

        $response = $this->actingAs($kasir)->post(route('orders.store'), [
            'order_date' => '2026-12-29',
            'customer_name' => 'Bu Fatim',
            'customer_phone' => '081234567890',
            'payment_method' => 'Tunai',
            'paid_amount' => 100000,
            'work_status' => 'Proses Desain',
            'items_json' => json_encode($items),
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.receipt', $order));

        $this->assertSame(100000, $order->total_amount);
        $this->assertSame(100000, $order->paid_amount);
        $this->assertFalse($order->has_express_item);
        $this->assertCount(2, $order->items);

        $bannerItem = $order->items->firstWhere('item_type', 'banner');
        $this->assertSame(300, $bannerItem->billed_length_cm);
        $this->assertSame(100, $bannerItem->billed_width_cm);
        $this->assertSame(60000, $bannerItem->subtotal_amount);

        // Verify 1-click PDF download works
        $pdfResponse = $this->actingAs($kasir)->get(route('orders.pdf', $order));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());
    }

    public function test_express_banner_with_extras_sets_express_flag(): void
    {
        $this->seed();
        $kasir = User::where('role', User::ROLE_KASIR_OPERATOR)->firstOrFail();

        $items = [
            [
                'item_type' => 'banner',
                'description' => 'Banner Kilat',
                'is_express' => true,
                'express_tier' => '1_2h', // 50000 / m2
                'actual_length_cm' => 90, // -> 100 cm
                'actual_width_cm' => 50,  // -> 100 cm (1 m2)
                'quantity' => 2,          // base: 1 * 50000 * 2 = 100000
                'has_design' => true,     // +10000
                'has_eyelet' => true,     // +5000 * 2 = +10000
                'pocket_count' => 1,      // +10000
            ],
        ];

        $this->actingAs($kasir)->post(route('orders.store'), [
            'order_date' => '2026-12-29',
            'customer_name' => 'Pak Budi',
            'payment_method' => 'Transfer',
            'paid_amount' => 50000,
            'work_status' => 'Proses Desain',
            'items_json' => json_encode($items),
        ]);

        $order = Order::firstOrFail();
        $this->assertTrue($order->has_express_item);
        $this->assertSame(130000, $order->total_amount);
        $this->assertSame(80000, $order->remaining_amount);
    }

    public function test_role_access_and_paid_order_delete_restriction(): void
    {
        $this->seed();
        $kasir = User::where('role', User::ROLE_KASIR_OPERATOR)->firstOrFail();
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        // Clean DB check
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseCount('daily_cashes', 0);
        $setting = StoreSetting::current();
        $this->assertSame(0, $setting->remaining_cash_note);
        $this->assertSame(0, $setting->debt_note);

        // Kasir cannot access Admin Rekap
        $this->actingAs($kasir)->get(route('admin.rekap'))->assertForbidden();

        // Admin can access Rekap & CSV export
        $this->actingAs($admin)->get(route('admin.rekap'))->assertOk();
        $this->actingAs($admin)->get(route('admin.export.csv'))->assertOk();

        // Create a paid-off order as Kasir
        $order = Order::create([
            'invoice_number' => 'BF-20261229-001',
            'order_date' => '2026-12-29',
            'customer_name' => 'Test Lunas',
            'total_amount' => 50000,
            'paid_amount' => 50000,
            'payment_method' => 'Tunai',
            'work_status' => 'Sudah Diambil',
            'created_by' => $kasir->id,
        ]);

        // Kasir cannot delete paid-off order
        $this->actingAs($kasir)->delete(route('orders.destroy', $order))->assertSessionHasErrors('order');
        $this->assertDatabaseHas('orders', ['id' => $order->id]);

        // Admin can delete paid-off order
        $this->actingAs($admin)->delete(route('orders.destroy', $order))->assertRedirect(route('orders.index'));
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_anti_fraud_controls_payments_dp_lock_expense_lock_and_price_lock(): void
    {
        $this->seed();
        $kasir = User::where('role', User::ROLE_KASIR_OPERATOR)->firstOrFail();
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        // 1. Kasir tries to tamper banner price_per_m2_applied from 20000 to 1000 -> MUST stay 20000
        $items = [
            [
                'item_type' => 'banner',
                'description' => 'Banner Uji Kunci Tarif',
                'is_express' => false,
                'price_per_m2_applied' => 1000, // tampered!
                'actual_length_cm' => 100,
                'actual_width_cm' => 100,
                'quantity' => 1,
                'has_design' => false,
                'has_eyelet' => false,
                'pocket_count' => 0,
            ],
        ];

        $this->actingAs($kasir)->post(route('orders.store'), [
            'order_date' => '2026-12-30',
            'customer_name' => 'Pelanggan Uji',
            'payment_method' => 'Tunai',
            'paid_amount' => 10000, // DP Tunai
            'work_status' => 'Proses Desain',
            'items_json' => json_encode($items),
        ]);

        $order = Order::with('items', 'payments')->firstOrFail();
        $banner = $order->items->first();
        $this->assertSame(20000, $banner->price_per_m2_applied);
        $this->assertFalse($banner->is_price_overridden);
        $this->assertSame(20000, $order->total_amount);
        $this->assertSame(10000, $order->paid_amount);

        // 2. Kasir CANNOT delete an order that already has DP (paid_amount > 0)
        $this->actingAs($kasir)->delete(route('orders.destroy', $order))->assertSessionHasErrors('order');
        $this->assertDatabaseHas('orders', ['id' => $order->id]);

        // 3. Mixed payment: DP Rp 10.000 Tunai + Pelunasan Rp 10.000 Transfer -> logged separately
        $this->actingAs($kasir)->post(route('orders.pay', $order), [
            'amount' => 10000,
            'payment_method' => 'Transfer',
        ]);

        $this->assertSame(2, OrderPayment::count());
        $this->assertSame(10000, (int) OrderPayment::where('payment_method', 'Tunai')->sum('amount'));
        $this->assertSame(10000, (int) OrderPayment::where('payment_method', 'Transfer')->sum('amount'));

        $order->refresh();
        $this->assertSame(20000, $order->paid_amount);
        $this->assertSame('Tunai', $order->payment_method); // initial payment method preserved

        // 4. Kasir CANNOT delete expense record (even their own)
        $expense = Expense::create([
            'expense_date' => '2026-12-30',
            'description' => 'Belanja ATK',
            'amount' => 15000,
            'created_by' => $kasir->id,
        ]);

        $this->actingAs($kasir)->delete(route('expenses.destroy', $expense))->assertSessionHasErrors('expense');
        $this->assertDatabaseHas('expenses', ['id' => $expense->id]);

        // Admin CAN delete expense record
        $this->actingAs($admin)->delete(route('expenses.destroy', $expense));
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);

        // 5. Admin CAN override banner price and it gets flagged as is_price_overridden = true
        $adminItems = [
            [
                'item_type' => 'banner',
                'description' => 'Banner Diskon Khusus Admin',
                'is_express' => false,
                'price_per_m2_applied' => 15000,
                'actual_length_cm' => 100,
                'actual_width_cm' => 100,
                'quantity' => 1,
                'has_design' => false,
                'has_eyelet' => false,
                'pocket_count' => 0,
            ],
        ];

        $this->actingAs($admin)->post(route('orders.store'), [
            'order_date' => '2026-12-30',
            'customer_name' => 'Klien Diskon',
            'payment_method' => 'Transfer',
            'paid_amount' => 15000,
            'work_status' => 'Proses Desain',
            'items_json' => json_encode($adminItems),
        ]);

        $adminOrder = Order::with('items')->latest('id')->firstOrFail();
        $this->assertSame(15000, $adminOrder->items->first()->price_per_m2_applied);
        $this->assertTrue($adminOrder->items->first()->is_price_overridden);

        // 6. Auto Daily Cash reconciliation (Tunai expense cuts drawer, Transfer does NOT) & Multi-Sheet Excel Export (.xls)
        Expense::create([
            'expense_date' => '2026-12-30',
            'description' => 'Belanja Bunga Tunai',
            'amount' => 3000,
            'payment_method' => 'Tunai',
            'created_by' => $kasir->id,
        ]);
        Expense::create([
            'expense_date' => '2026-12-30',
            'description' => 'Bayar Supplier Transfer',
            'amount' => 50000,
            'payment_method' => 'Transfer',
            'created_by' => $kasir->id,
        ]);

        // Expected cash = 0 (start) + 10000 (tunai in) - 3000 (tunai out) = 7000 (50000 Transfer ignored)
        $this->actingAs($kasir)->get(route('daily-cashes.index', ['date' => '2026-12-30']))
            ->assertOk()
            ->assertSee('10.000')
            ->assertSee('7.000');

        $excelResponse = $this->actingAs($admin)->get(route('admin.export.excel'));
        $excelResponse->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $excelResponse->headers->get('content-type'));
        $xml = $excelResponse->streamedContent();
        $this->assertStringContainsString('ss:Name="Ringkasan"', $xml);
        $this->assertStringContainsString('ss:Name="Transaksi"', $xml);
        $this->assertStringContainsString('ss:Name="Riwayat Pembayaran"', $xml);
        $this->assertStringContainsString('ss:Name="Uang Keluar"', $xml);
        $this->assertStringContainsString('ss:Name="Kas Harian"', $xml);
    }
}
