<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota {{ $order->invoice_number }}</title>
    <style>
        @page {
            margin: 18mm 16mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111827;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #111827;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: top;
            padding-bottom: 12px;
        }
        .logo-img {
            width: 54px;
            height: 54px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
        }
        .store-name {
            font-size: 16px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 3px;
        }
        .store-meta {
            font-size: 10px;
            color: #4b5563;
            line-height: 1.4;
        }
        .invoice-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #6b7280;
        }
        .invoice-number {
            font-size: 13px;
            font-weight: bold;
            font-family: DejaVu Sans Mono, monospace;
            color: #111827;
            margin-top: 2px;
        }
        .badge-express {
            display: inline-block;
            margin-top: 5px;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
        }
        .badge-express-sm {
            display: inline-block;
            margin-left: 4px;
            padding: 1px 5px;
            border-radius: 8px;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .info-table td {
            vertical-align: top;
            width: 50%;
            font-size: 10.5px;
        }
        .info-label {
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b7280;
            margin-bottom: 2px;
        }
        .customer-name {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .items-table th {
            background: #f3f4f6;
            border-top: 1px solid #9ca3af;
            border-bottom: 1px solid #9ca3af;
            padding: 7px 8px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #374151;
            text-align: left;
        }
        .items-table td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            font-size: 10.5px;
        }
        .item-sub {
            font-size: 9.2px;
            color: #6b7280;
            margin-top: 2px;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .fw-bold { font-weight: bold; }
        .totals-wrap {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-box {
            width: 245px;
            border-collapse: collapse;
        }
        .totals-box td {
            padding: 5px 6px;
            font-size: 10.5px;
        }
        .totals-grand td {
            border-bottom: 1px solid #d1d5db;
            font-size: 12px;
            font-weight: bold;
        }
        .totals-status td {
            border-top: 2px solid #111827;
            font-size: 11px;
            font-weight: bold;
            padding-top: 7px;
        }
        .status-paid { color: #166534; }
        .status-unpaid { color: #b91c1c; }
        .footer {
            margin-top: 28px;
            padding-top: 10px;
            border-top: 1px solid #d1d5db;
            text-align: center;
            font-size: 9.5px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 66px;">
                @if(!empty($logoDataUri))
                    <img src="{{ $logoDataUri }}" alt="Logo" class="logo-img">
                @endif
            </td>
            <td style="padding-left: 8px;">
                <div class="store-name">{{ $setting->store_name }}</div>
                <div class="store-meta">
                    {{ $setting->address ?: 'Alamat toko belum diatur' }}
                    @if($setting->phone)
                        <br>Telp / WA: {{ $setting->phone }}
                    @endif
                </div>
            </td>
            <td class="text-right" style="width: 185px;">
                <div class="invoice-label">Nota Transaksi</div>
                <div class="invoice-number">{{ $order->invoice_number }}</div>
                <div class="store-meta">{{ $order->order_date->format('d/m/Y') }}</div>
                @if($order->has_express_item)
                    <span class="badge-express">Express</span>
                @endif
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td>
                <div class="info-label">Pelanggan</div>
                <div class="customer-name">{{ $order->customer_name }}</div>
                @if($order->customer_phone)
                    <div class="store-meta">{{ $order->customer_phone }}</div>
                @endif
            </td>
            <td class="text-right">
                <div class="info-label">Status Pengerjaan</div>
                <div class="fw-bold">{{ $order->work_status }}</div>
                <div class="store-meta">Kasir: {{ $order->creator?->name ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th>Deskripsi Item</th>
                <th class="text-center" style="width: 52px;">Qty</th>
                <th class="text-right" style="width: 112px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <div class="fw-bold">
                            {{ $item->description }}
                            @if($item->is_express)
                                <span class="badge-express-sm">Express</span>
                            @endif
                        </div>
                        @if($item->item_type === 'banner')
                            <div class="item-sub">
                                Ukuran aktual: {{ rtrim(rtrim(number_format($item->actual_length_cm, 1, ',', ''), '0'), ',') }} &times; {{ rtrim(rtrim(number_format($item->actual_width_cm, 1, ',', ''), '0'), ',') }} cm
                                &middot; Acuan bahan: {{ $item->billed_length_cm }} &times; {{ $item->billed_width_cm }} cm ({{ number_format($item->billed_area_m2, 2, ',', '.') }} m&sup2;)
                            </div>
                            <div class="item-sub">
                                Tarif: Rp {{ number_format($item->price_per_m2_applied, 0, ',', '.') }}/m&sup2;
                                @if($item->express_duration_label)
                                    &middot; {{ $item->express_duration_label }}
                                @endif
                            </div>
                            @if($item->has_design || $item->has_eyelet || $item->pocket_count > 0)
                                @php $extras = []; @endphp
                                @if($item->has_design) @php $extras[] = 'Jasa Desain'; @endphp @endif
                                @if($item->has_eyelet) @php $extras[] = 'Mata Ayam'; @endphp @endif
                                @if($item->pocket_count > 0) @php $extras[] = "Kolong ({$item->pocket_count})"; @endphp @endif
                                <div class="item-sub">Tambahan: {{ implode(', ', $extras) }}</div>
                            @endif
                        @else
                            <div class="item-sub">Item Non-Banner / Florist</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right fw-bold">Rp {{ number_format($item->subtotal_amount, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-wrap">
        <tr>
            <td></td>
            <td style="width: 245px; padding: 0;">
                <table class="totals-box">
                    <tr class="totals-grand">
                        <td>Grand Total</td>
                        <td class="text-right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="color: #4b5563;">Dibayar ({{ $order->payment_method }})</td>
                        <td class="text-right" style="color: #4b5563;">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="totals-status">
                        <td>{{ $order->is_paid_off ? 'Status' : 'Sisa Tagihan' }}</td>
                        <td class="text-right {{ $order->is_paid_off ? 'status-paid' : 'status-unpaid' }}">
                            {{ $order->is_paid_off ? 'LUNAS' : 'Rp ' . number_format($order->remaining_amount, 0, ',', '.') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        Terima kasih atas kepercayaan Anda pada <strong>{{ $setting->store_name }}</strong>.<br>
        Simpan nota ini sebagai bukti pemesanan dan pengambilan barang.
    </div>
</body>
</html>
