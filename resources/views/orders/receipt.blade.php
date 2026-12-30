@extends('layouts.app')

@section('title', 'Nota ' . $order->invoice_number)

@section('content')
<div class="receipt-wrapper">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3 no-print">
        <a href="{{ route('orders.index') }}" class="btn btn-outline">Kembali ke Antrean</a>
        <div class="flex flex-wrap gap-2">
            @if($whatsappUrl)
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-outline">
                    Kirim via WhatsApp
                </a>
            @endif
            <a href="{{ route('orders.pdf', $order) }}" class="btn btn-dark">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Download PDF</span>
            </a>
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                <span>Cetak Nota</span>
            </button>
        </div>
    </div>

    <div class="receipt-paper">
        <div class="receipt-header">
            <div style="display:flex;align-items:center;gap:14px;">
                <x-logo :size="52" />
                <div>
                    <div style="font-size:18px;font-weight:700;color:#111827;line-height:1.2;letter-spacing:-0.015em;">
                        {{ $setting->store_name }}
                    </div>
                    <div style="font-size:12px;color:#4b5563;margin-top:3px;">
                        {{ $setting->address ?: 'Alamat toko belum diatur' }}
                    </div>
                    @if($setting->phone)
                        <div style="font-size:12px;color:#4b5563;" class="tabular">Telp / WA: {{ $setting->phone }}</div>
                    @endif
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:10.5px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.06em;">Nota Transaksi</div>
                <div class="font-mono fw-700" style="font-size:15px;color:#111827;">{{ $order->invoice_number }}</div>
                <div style="font-size:12px;color:#4b5563;" class="tabular">{{ $order->order_date->format('d/m/Y') }}</div>
                @if($order->has_express_item)
                    <span class="badge badge-express mt-1">Express</span>
                @endif
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:12.5px;margin-bottom:8px;">
            <div>
                <div class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Pelanggan</div>
                <div class="fw-700" style="font-size:14.5px;margin-top:2px;">{{ $order->customer_name }}</div>
                @if($order->customer_phone)
                    <div class="text-secondary tabular">{{ $order->customer_phone }}</div>
                @endif
            </div>
            <div style="text-align:right;">
                <div class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Status Pengerjaan</div>
                <div class="fw-600" style="margin-top:2px;">{{ $order->work_status }}</div>
                <div class="text-muted" style="font-size:11.5px;">Kasir: {{ $order->creator?->name ?? '-' }}</div>
            </div>
        </div>

        <table class="receipt-table">
            <thead>
                <tr>
                    <th style="width:38px;">No</th>
                    <th>Deskripsi Item</th>
                    <th class="text-center" style="width:68px;">Qty</th>
                    <th class="text-right" style="width:140px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $idx => $item)
                    <tr>
                        <td class="tabular">{{ $idx + 1 }}</td>
                        <td>
                            <div class="fw-600">
                                {{ $item->description }}
                                @if($item->is_express)
                                    <span class="badge badge-express" style="font-size:9.5px;">Express</span>
                                @endif
                            </div>
                            @if($item->item_type === 'banner')
                                <div class="text-muted tabular" style="font-size:11.5px;margin-top:2px;">
                                    Ukuran aktual: {{ rtrim(rtrim(number_format($item->actual_length_cm, 1, ',', ''), '0'), ',') }} × {{ rtrim(rtrim(number_format($item->actual_width_cm, 1, ',', ''), '0'), ',') }} cm
                                    · Acuan bahan: {{ $item->billed_length_cm }} × {{ $item->billed_width_cm }} cm ({{ number_format($item->billed_area_m2, 2, ',', '.') }} m²)
                                </div>
                                <div class="text-muted tabular" style="font-size:11.5px;">
                                    Tarif: Rp {{ number_format($item->price_per_m2_applied, 0, ',', '.') }}/m²
                                    @if($item->express_duration_label)
                                        · {{ $item->express_duration_label }}
                                    @endif
                                </div>
                                @if($item->has_design || $item->has_eyelet || $item->pocket_count > 0)
                                    <div class="text-muted" style="font-size:11.5px;">
                                        Tambahan:
                                        @php $extras = []; @endphp
                                        @if($item->has_design) @php $extras[] = 'Jasa Desain'; @endphp @endif
                                        @if($item->has_eyelet) @php $extras[] = 'Mata Ayam'; @endphp @endif
                                        @if($item->pocket_count > 0) @php $extras[] = "Kolong ({$item->pocket_count})"; @endphp @endif
                                        {{ implode(', ', $extras) }}
                                    </div>
                                @endif
                            @else
                                <div class="text-muted" style="font-size:11.5px;">Item Non-Banner / Florist</div>
                            @endif
                        </td>
                        <td class="text-center tabular">{{ $item->quantity }}</td>
                        <td class="text-right fw-600 tabular">Rp {{ number_format($item->subtotal_amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="margin-left:auto;max-width:300px;font-size:13px;" class="tabular">
            <div class="flex justify-between" style="padding:5px 0;border-bottom:1px solid var(--border);">
                <span class="fw-600">Grand Total</span>
                <span class="fw-700" style="font-size:15.5px;">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between" style="padding:5px 0;color:var(--text-secondary);">
                <span>Dibayar ({{ $order->payment_method }})</span>
                <span>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between" style="padding:7px 0;border-top:1.5px solid #111827;font-weight:700;">
                <span>{{ $order->is_paid_off ? 'Status' : 'Sisa Tagihan' }}</span>
                <span class="{{ $order->is_paid_off ? 'text-success' : 'text-danger' }}">
                    {{ $order->is_paid_off ? 'LUNAS' : 'Rp ' . number_format($order->remaining_amount, 0, ',', '.') }}
                </span>
            </div>
        </div>

        @if($order->payments->isNotEmpty())
            <div style="margin-top:20px;padding-top:12px;border-top:1px dashed var(--border-strong);">
                <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--text-muted);margin-bottom:6px;">
                    Riwayat Pembayaran
                </div>
                <table style="width:100%;border-collapse:collapse;font-size:11.5px;" class="tabular">
                    <thead>
                        <tr style="color:var(--text-muted);border-bottom:1px solid var(--border);">
                            <th style="text-align:left;padding:4px 6px;">Tanggal</th>
                            <th style="text-align:left;padding:4px 6px;">Keterangan</th>
                            <th style="text-align:left;padding:4px 6px;">Metode</th>
                            <th style="text-align:left;padding:4px 6px;">Penerima</th>
                            <th style="text-align:right;padding:4px 6px;">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->payments as $pay)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:4px 6px;">{{ $pay->payment_date->format('d/m/Y') }}</td>
                                <td style="padding:4px 6px;">{{ $pay->note ?: 'Pembayaran' }}</td>
                                <td style="padding:4px 6px;">{{ $pay->payment_method }}</td>
                                <td style="padding:4px 6px;color:var(--text-secondary);">{{ $pay->receiver?->name ?? '-' }}</td>
                                <td style="text-align:right;padding:4px 6px;font-weight:600;">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div style="margin-top:26px;padding-top:14px;border-top:1px solid var(--border);text-align:center;font-size:11.5px;color:#6b7280;">
            Terima kasih atas kepercayaan Anda pada <strong>{{ $setting->store_name }}</strong>.
            Simpan nota ini sebagai bukti pemesanan dan pengambilan barang.
        </div>
    </div>
</div>
@endsection
