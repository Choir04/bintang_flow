<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const WORK_STATUSES = [
        'Proses Desain',
        'Belum Cetak',
        'Sudah Cetak',
        'Sudah Finishing',
        'Sudah Diambil',
    ];

    public const PAYMENT_METHODS = ['Tunai', 'Transfer'];

    protected $fillable = [
        'invoice_number',
        'order_date',
        'customer_name',
        'customer_phone',
        'has_express_item',
        'total_amount',
        'paid_amount',
        'payment_method',
        'work_status',
        'is_design_acc',
        'is_in_spreadsheet',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'has_express_item' => 'boolean',
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'is_design_acc' => 'boolean',
            'is_in_spreadsheet' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->orderBy('payment_date')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getRemainingAmountAttribute(): int
    {
        return max(0, (int) $this->total_amount - (int) $this->paid_amount);
    }

    public function getIsPaidOffAttribute(): bool
    {
        return (int) $this->paid_amount >= (int) $this->total_amount && (int) $this->total_amount > 0;
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        if ((int) $this->total_amount === 0) {
            return 'Rp 0';
        }
        if ($this->paid_amount >= $this->total_amount) {
            return 'Lunas';
        }
        if ($this->paid_amount > 0) {
            return 'DP / Belum Lunas';
        }
        return 'Belum Bayar';
    }

    public function whatsappUrl(?StoreSetting $setting = null): ?string
    {
        $rawPhone = preg_replace('/[^0-9]/', '', (string) $this->customer_phone);
        if (!$rawPhone) {
            return null;
        }
        if (str_starts_with($rawPhone, '0')) {
            $rawPhone = '62' . substr($rawPhone, 1);
        } elseif (!str_starts_with($rawPhone, '62')) {
            $rawPhone = '62' . $rawPhone;
        }

        $storeName = $setting?->store_name ?? 'Bintang Florist & Digital Printing';
        $total = 'Rp ' . number_format($this->total_amount, 0, ',', '.');
        $paid = 'Rp ' . number_format($this->paid_amount, 0, ',', '.');
        $rem = 'Rp ' . number_format($this->remaining_amount, 0, ',', '.');
        $statusBayar = $this->is_paid_off ? 'LUNAS' : "Sisa Tagihan: {$rem}";

        $lines = [
            "Halo Kak *{$this->customer_name}*,",
            "Terima kasih telah memesan di *{$storeName}*.",
            "",
            "No. Nota: *{$this->invoice_number}*",
            "Tanggal: " . $this->order_date->format('d/m/Y'),
            "Status Pengerjaan: *{$this->work_status}*",
            "Total: *{$total}*",
            "Dibayar: {$paid} ({$this->payment_method})",
            "Status Pembayaran: *{$statusBayar}*",
            "",
            "Terima kasih!",
        ];

        return 'https://wa.me/' . $rawPhone . '?text=' . rawurlencode(implode("\n", $lines));
    }

    public static function generateInvoiceNumber(string $date): string
    {
        $prefix = 'BF-' . date('Ymd', strtotime($date)) . '-';
        $last = static::query()
            ->where('invoice_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last);
            $seq = ((int) end($parts)) + 1;
        }

        return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }
}
