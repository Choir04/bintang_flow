@extends('layouts.app')

@section('title', 'Transaksi & Antrean Produksi')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Transaksi &amp; Antrean Produksi</h1>
        <p class="page-desc">Daftar pesanan multi-item (banner &amp; non-banner/florist), pemantauan status produksi, dan pelunasan tagihan.</p>
    </div>
    <a href="{{ route('orders.create') }}" class="btn btn-primary btn-lg">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        <span>Catat Pesanan Baru</span>
    </a>
</div>

<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-label">
            <span>Pesanan Hari Ini</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg></span>
        </div>
        <div class="stat-value">{{ number_format($stats['today_orders'], 0, ',', '.') }}</div>
        <div class="stat-sub tabular">Nilai: Rp {{ number_format($stats['today_total'], 0, ',', '.') }}</div>
    </div>
    <div class="stat-card stat-danger">
        <div class="stat-label">
            <span>Express Aktif</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></span>
        </div>
        <div class="stat-value">{{ number_format($counts['express'], 0, ',', '.') }}</div>
        <div class="stat-sub">Prioritas pengerjaan kilat</div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-label">
            <span>Proses / Belum Cetak</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg></span>
        </div>
        <div class="stat-value">{{ number_format($counts['in_progress'], 0, ',', '.') }}</div>
        <div class="stat-sub tabular">Total keseluruhan: {{ number_format($counts['all'], 0, ',', '.') }} nota</div>
    </div>
    <div class="stat-card stat-accent">
        <div class="stat-label">
            <span>Piutang Belum Lunas</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg></span>
        </div>
        <div class="stat-value">Rp {{ number_format($stats['total_receivable'], 0, ',', '.') }}</div>
        <div class="stat-sub tabular">{{ number_format($counts['unpaid'], 0, ',', '.') }} nota menunggu pelunasan</div>
    </div>
</div>

@php
    $filterLabels = [
        'all' => ['label' => 'Semua Pesanan', 'count' => $counts['all']],
        'express' => ['label' => 'Prioritas Express', 'count' => $counts['express'], 'class' => 'pill-express'],
        'has_banner' => ['label' => 'Ada Banner', 'count' => null],
        'non_banner' => ['label' => 'Non-Banner / Florist', 'count' => null],
        'unpaid' => ['label' => 'Belum Lunas', 'count' => $counts['unpaid']],
        'in_progress' => ['label' => 'Proses / Belum Cetak', 'count' => $counts['in_progress']],
        'ready_done' => ['label' => 'Siap / Selesai', 'count' => null],
        'transfer' => ['label' => 'Transfer', 'count' => null],
    ];
@endphp

<div class="filter-pills">
    @foreach($filterLabels as $key => $meta)
        <a href="{{ route('orders.index', array_filter(['filter' => $key, 'search' => $search, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}"
           class="pill {{ $meta['class'] ?? '' }} {{ $filter === $key ? 'active' : '' }}">
            {{ $meta['label'] }}
            @if($meta['count'] !== null)
                <span class="pill-count">{{ $meta['count'] }}</span>
            @endif
        </a>
    @endforeach
</div>

<div class="card mb-4">
    <div class="card-head">
        <form action="{{ route('orders.index') }}" method="GET" class="flex flex-wrap items-center gap-2" style="width:100%;">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" style="max-width:290px;" placeholder="Cari nama pelanggan, no. nota, WA, atau item...">
            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm" style="max-width:155px;" title="Dari tanggal">
            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm" style="max-width:155px;" title="Sampai tanggal">
            <button type="submit" class="btn btn-dark btn-sm">Terapkan</button>
            @if($search || $dateFrom || $dateTo || $filter !== 'all')
                <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </div>

    @if($orders->isEmpty())
        <div class="empty-state">
            <h3>Belum ada transaksi tercatat</h3>
            <p>Database saat ini bersih (Rp 0). Mulai catat pesanan pelanggan pertama melalui tombol di bawah.</p>
            <a href="{{ route('orders.create') }}" class="btn btn-primary">Catat Pesanan Baru</a>
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nota &amp; Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Rincian Item</th>
                        <th class="text-right">Tagihan &amp; Pembayaran</th>
                        <th>Status &amp; Verifikasi</th>
                        <th class="text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr class="{{ $order->has_express_item ? 'row-express' : '' }}">
                            <td style="white-space:nowrap;">
                                <div class="font-mono fw-600">{{ $order->invoice_number }}</div>
                                <div class="text-muted tabular" style="font-size:12px;">{{ $order->order_date->format('d/m/Y') }}</div>
                                @if($order->has_express_item)
                                    <span class="badge badge-express mt-1">Express</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-600">{{ $order->customer_name }}</div>
                                @if($order->customer_phone)
                                    <div class="text-muted tabular" style="font-size:12px;">{{ $order->customer_phone }}</div>
                                @endif
                                <div class="text-muted" style="font-size:11px;">Oleh: {{ $order->creator?->name ?? '-' }}</div>
                            </td>
                            <td style="min-width:260px;">
                                @foreach($order->items as $item)
                                    <div style="margin-bottom:6px;line-height:1.4;">
                                        @if($item->item_type === 'banner')
                                            <span class="badge badge-banner">Banner</span>
                                            @if($item->is_express)
                                                <span class="badge badge-express" style="font-size:9.5px;">Exp</span>
                                            @endif
                                            @if($item->is_price_overridden)
                                                <span class="badge badge-dp" style="font-size:9.5px;" title="Tarif diubah manual oleh Admin">Tarif Khusus</span>
                                            @endif
                                            <span class="fw-600">{{ $item->description }}</span>
                                            <div class="text-muted tabular" style="font-size:11.5px;">
                                                {{ rtrim(rtrim(number_format($item->actual_length_cm, 1, ',', ''), '0'), ',') }}×{{ rtrim(rtrim(number_format($item->actual_width_cm, 1, ',', ''), '0'), ',') }} cm
                                                → {{ $item->billed_length_cm }}×{{ $item->billed_width_cm }} cm
                                                × {{ $item->quantity }} lbr
                                                @if($item->has_design) · Desain @endif
                                                @if($item->has_eyelet) · Mata Ayam @endif
                                                @if($item->pocket_count > 0) · {{ $item->pocket_count }} Kolong @endif
                                                — <span class="fw-600 text-secondary">Rp {{ number_format($item->subtotal_amount, 0, ',', '.') }}</span>
                                            </div>
                                        @else
                                            <span class="badge badge-nonbanner">Non-Banner</span>
                                            <span class="fw-600">{{ $item->description }}</span>
                                            <div class="text-muted tabular" style="font-size:11.5px;">
                                                Qty: {{ $item->quantity }} — <span class="fw-600 text-secondary">Rp {{ number_format($item->subtotal_amount, 0, ',', '.') }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="text-right tabular" style="white-space:nowrap;">
                                <div class="fw-700" style="font-size:13.5px;">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                <div class="text-muted" style="font-size:12px;">
                                    Bayar: Rp {{ number_format($order->paid_amount, 0, ',', '.') }}
                                    @if($order->payments->count() > 1)
                                        · {{ $order->payments->count() }}× bayar
                                    @else
                                        · {{ $order->payment_method }}
                                    @endif
                                </div>
                                @if($order->is_paid_off)
                                    <span class="badge badge-paid mt-1">Lunas</span>
                                @elseif($order->paid_amount > 0)
                                    <span class="badge badge-dp mt-1">Sisa Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</span>
                                @else
                                    <span class="badge badge-unpaid mt-1">Belum Bayar</span>
                                @endif
                            </td>
                            <td style="min-width:168px;">
                                <form action="{{ route('orders.status', $order) }}" method="POST" style="margin-bottom:6px;">
                                    @csrf
                                    @method('PATCH')
                                    <select name="work_status" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Status produksi {{ $order->invoice_number }}">
                                        @foreach($workStatuses as $st)
                                            <option value="{{ $st }}" {{ $order->work_status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                </form>
                                <div class="flex gap-2">
                                    <form action="{{ route('orders.acc', $order) }}" method="POST" style="flex:1;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-xs {{ $order->is_design_acc ? 'btn-soft-primary' : 'btn-outline' }}" style="width:100%;" title="Tandai Desain ACC">
                                            {{ $order->is_design_acc ? 'ACC ✓' : 'ACC' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('orders.spreadsheet', $order) }}" method="POST" style="flex:1;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-xs {{ $order->is_in_spreadsheet ? 'btn-soft-info' : 'btn-outline' }}" style="width:100%;" title="Tandai Masuk Spreadsheet">
                                            {{ $order->is_in_spreadsheet ? 'Sheet ✓' : 'Sheet' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td class="text-right" style="white-space:nowrap;">
                                <div style="display:flex;flex-direction:column;gap:5px;align-items:flex-end;">
                                    <div class="flex gap-2">
                                        <a href="{{ route('orders.receipt', $order) }}" class="btn btn-outline btn-xs">Nota</a>
                                        <a href="{{ route('orders.pdf', $order) }}" class="btn btn-outline btn-xs" title="Download PDF Nota">PDF</a>
                                        @if(!$order->is_paid_off)
                                            <button type="button"
                                                    class="btn btn-primary btn-xs"
                                                    onclick="openPayModal({{ $order->id }}, '{{ e($order->invoice_number) }}', {{ $order->remaining_amount }}, '{{ $order->payment_method }}')">
                                                Lunasi
                                            </button>
                                        @endif
                                    </div>
                                    <div class="flex gap-2">
                                        @if($waUrl = $order->whatsappUrl($setting))
                                            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-outline btn-xs">WhatsApp</a>
                                        @endif
                                        @if((int) $order->paid_amount === 0 || auth()->user()->isAdmin())
                                            <form action="{{ route('orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Hapus permanen nota {{ $order->invoice_number }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-soft-danger btn-xs">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="pagination-wrap">{{ $orders->links() }}</div>
        @endif
    @endif
</div>

<!-- Modal Pelunasan -->
<div class="modal-backdrop" id="payModal">
    <div class="modal-card">
        <div class="card-head">
            <h3 class="card-title">Terima Pembayaran / Pelunasan</h3>
            <button type="button" class="btn btn-outline btn-xs" onclick="closePayModal()">Tutup</button>
        </div>
        <form id="payForm" method="POST" class="card-pad" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div>
                <div class="text-muted" style="font-size:11.5px;">Nomor Nota</div>
                <div class="fw-600 font-mono" id="payInvoice">-</div>
            </div>
            <div class="form-group">
                <label class="form-label" for="payAmount">Nominal Pembayaran (Rp)</label>
                <input type="number" name="amount" id="payAmount" class="form-control tabular" min="1" required data-rp-preview="payAmountRp">
                <div class="rp-preview" id="payAmountRp"></div>
                <span class="form-hint tabular" id="payHint">Sisa tagihan: Rp 0</span>
            </div>
            <div class="form-group">
                <label class="form-label" for="payMethod">Metode Pembayaran</label>
                <select name="payment_method" id="payMethod" class="form-control">
                    <option value="Tunai">Tunai</option>
                    <option value="Transfer">Transfer</option>
                </select>
            </div>
            <div class="flex justify-between gap-2 mt-2">
                <button type="button" class="btn btn-outline" onclick="closePayModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openPayModal(orderId, invoice, remaining, method) {
    document.getElementById('payForm').action = '/transaksi/' + orderId + '/bayar';
    document.getElementById('payInvoice').textContent = invoice;
    const payInput = document.getElementById('payAmount');
    payInput.value = remaining;
    payInput.max = remaining;
    if (window.refreshRupiahPreview) window.refreshRupiahPreview(payInput);
    document.getElementById('payHint').textContent = 'Sisa tagihan: Rp ' + remaining.toLocaleString('id-ID');
    document.getElementById('payMethod').value = method || 'Tunai';
    document.getElementById('payModal').classList.add('open');
    setTimeout(() => payInput.focus(), 50);
}
function closePayModal() {
    document.getElementById('payModal').classList.remove('open');
}
document.getElementById('payModal').addEventListener('click', function (e) {
    if (e.target === this) closePayModal();
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closePayModal();
});
</script>
@endpush
