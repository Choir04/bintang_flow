@extends('layouts.app')

@section('title', 'Catat Pesanan Baru')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Catat Pesanan Baru</h1>
        <p class="page-desc">Tambahkan satu atau beberapa item Banner (hitung otomatis) dan Non-Banner / Florist (input manual) ke dalam satu nota.</p>
    </div>
    <a href="{{ route('orders.index') }}" class="btn btn-outline">Kembali ke Antrean</a>
</div>

<form action="{{ route('orders.store') }}" method="POST" id="orderForm">
    @csrf
    <input type="hidden" name="items_json" id="itemsJson" value="[]">

    <div class="card mb-4">
        <div class="card-head">
            <h2 class="card-title">Informasi Pelanggan</h2>
        </div>
        <div class="card-pad">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="customer_name">Nama Pelanggan *</label>
                    <input type="text" id="customer_name" name="customer_name" class="form-control" value="{{ old('customer_name') }}" placeholder="Contoh: Bu Fatim" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="order_date">Tanggal Pesanan *</label>
                    <input type="date" id="order_date" name="order_date" class="form-control" value="{{ old('order_date', today()->format('Y-m-d')) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="customer_phone">No. WhatsApp (Opsional)</label>
                    <input type="text" id="customer_phone" name="customer_phone" class="form-control tabular" value="{{ old('customer_phone') }}" placeholder="081234567890">
                </div>
                <div class="form-group">
                    <label class="form-label" for="work_status">Status Awal Pengerjaan</label>
                    <select id="work_status" name="work_status" class="form-control">
                        @foreach($workStatuses as $st)
                            <option value="{{ $st }}" {{ old('work_status', 'Proses Desain') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="builder-layout">
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="filter-pills" style="margin-bottom:0;">
                <button type="button" id="tabBannerBtn" class="pill active" onclick="switchBuilderTab('banner')">
                    Tambah Item Banner (Hitung Otomatis)
                </button>
                <button type="button" id="tabNonBannerBtn" class="pill" onclick="switchBuilderTab('non_banner')">
                    Tambah Non-Banner / Florist (Manual)
                </button>
            </div>

            <!-- Panel Banner -->
            <div class="card" id="bannerPanel">
                <div class="card-head">
                    <h2 class="card-title" id="bannerPanelTitle">Item Banner (Kalkulator Otomatis)</h2>
                    <span class="badge badge-banner">Reguler &amp; Express</span>
                </div>
                <div class="card-pad" style="display:flex;flex-direction:column;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Jenis Layanan</label>
                        <div class="flex flex-wrap gap-2">
                            <label class="check-row" style="padding:7px 12px;border:1px solid var(--border-strong);border-radius:6px;background:#fff;">
                                <input type="radio" name="b_service" value="regular" checked onchange="onBannerServiceChange()">
                                <span>Reguler — <strong class="tabular">Rp {{ number_format($setting->banner_price_per_m2, 0, ',', '.') }}/m²</strong></span>
                            </label>
                            <label class="check-row" style="padding:7px 12px;border:1px solid var(--danger-border);border-radius:6px;background:var(--danger-soft);color:var(--danger);">
                                <input type="radio" name="b_service" value="express" onchange="onBannerServiceChange()">
                                <span><strong>Express (Kilat)</strong></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group" id="expressTierWrap" style="display:none;">
                        <label class="form-label" for="b_express_tier">Estimasi Pengerjaan Express</label>
                        <select id="b_express_tier" class="form-control" onchange="onExpressTierChange()">
                            @foreach($setting->expressTiers() as $key => $tier)
                                <option value="{{ $key }}" data-price="{{ $tier['price'] }}" data-label="{{ $tier['label'] }}">
                                    {{ $tier['label'] }} — Rp {{ number_format($tier['price'], 0, ',', '.') }}/m²
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="b_desc">Nama / Keterangan Banner</label>
                            <input type="text" id="b_desc" class="form-control" placeholder="Contoh: Banner Warung Makan">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="b_price_m2">
                                Tarif per m² (Rp{{ auth()->user()->isAdmin() ? ' — Editable Admin' : ' — Terkunci' }})
                            </label>
                            <input type="number" id="b_price_m2" class="form-control tabular" min="0" value="{{ $setting->banner_price_per_m2 }}" {{ auth()->user()->isAdmin() ? 'oninput=updateBannerPreview()' : 'readonly style=background:#f3f4f6;color:#4b5563;' }}>
                            @unless(auth()->user()->isAdmin())
                                <span class="form-hint">Tarif resmi toko (hanya Owner / Admin yang dapat mengubah).</span>
                            @endunless
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="b_length">Panjang Aktual (cm) *</label>
                            <input type="number" id="b_length" class="form-control tabular" min="1" step="0.1" value="100" oninput="updateBannerPreview()">
                            <div class="quick-sizes">
                                <button type="button" class="quick-btn" onclick="setSize('b_length', 100)">100</button>
                                <button type="button" class="quick-btn" onclick="setSize('b_length', 150)">150</button>
                                <button type="button" class="quick-btn" onclick="setSize('b_length', 200)">200</button>
                                <button type="button" class="quick-btn" onclick="setSize('b_length', 300)">300</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="b_width">Lebar Aktual (cm) *</label>
                            <input type="number" id="b_width" class="form-control tabular" min="1" step="0.1" value="100" oninput="updateBannerPreview()">
                            <div class="quick-sizes">
                                <button type="button" class="quick-btn" onclick="setSize('b_width', 100)">100</button>
                                <button type="button" class="quick-btn" onclick="setSize('b_width', 150)">150</button>
                                <button type="button" class="quick-btn" onclick="setSize('b_width', 200)">200</button>
                                <button type="button" class="quick-btn" onclick="setSize('b_width', 300)">300</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="b_qty">Jumlah (Lembar)</label>
                            <input type="number" id="b_qty" class="form-control tabular" min="1" value="1" oninput="updateBannerPreview()">
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:10px;padding:12px;background:var(--surface-subtle);border:1px solid var(--border);border-radius:6px;">
                        <label class="check-row">
                            <input type="checkbox" id="b_design" onchange="updateBannerPreview()">
                            <span>Jasa Desain (+Rp {{ number_format($setting->design_fee, 0, ',', '.') }})</span>
                        </label>
                        <label class="check-row">
                            <input type="checkbox" id="b_eyelet" onchange="updateBannerPreview()">
                            <span>Mata Ayam (+Rp {{ number_format($setting->eyelet_fee, 0, ',', '.') }}/lbr)</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <label class="form-label" for="b_pocket" style="margin:0;white-space:nowrap;">Kolong (+{{ number_format($setting->pocket_fee, 0, ',', '.') }}):</label>
                            <input type="number" id="b_pocket" class="form-control form-control-sm tabular" style="width:68px;" min="0" value="0" oninput="updateBannerPreview()">
                        </div>
                    </div>

                    <div class="preview-box" id="bannerPreview">
                        Menghitung acuan ukuran...
                    </div>

                    <div class="flex justify-between gap-2">
                        <button type="button" id="cancelBannerEditBtn" class="btn btn-outline" style="display:none;" onclick="cancelEdit()">Batal Edit</button>
                        <button type="button" id="addBannerBtn" class="btn btn-dark" style="margin-left:auto;" onclick="addBannerItem()">
                            Masukkan Banner ke Keranjang
                        </button>
                    </div>
                </div>
            </div>

            <!-- Panel Non-Banner -->
            <div class="card" id="nonBannerPanel" style="display:none;">
                <div class="card-head">
                    <h2 class="card-title" id="nonBannerPanelTitle">Item Non-Banner / Florist (Manual)</h2>
                    <span class="badge badge-nonbanner">Input Manual</span>
                </div>
                <div class="card-pad" style="display:flex;flex-direction:column;gap:14px;">
                    <div class="form-group">
                        <label class="form-label" for="nb_desc">Nama / Rincian Item *</label>
                        <input type="text" id="nb_desc" class="form-control" placeholder="Contoh: Stiker vinyl 3 lembar, Buket mawar, Papan bunga">
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="nb_qty">Jumlah (Qty) *</label>
                            <input type="number" id="nb_qty" class="form-control tabular" min="1" value="1" oninput="updateNonBannerPreview()">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="nb_unit_price">Harga Satuan / per Item (Rp) *</label>
                            <input type="number" id="nb_unit_price" class="form-control tabular" min="0" placeholder="Contoh: 150000" oninput="updateNonBannerPreview()" data-rp-preview="nbUnitPriceRp">
                            <div class="rp-preview" id="nbUnitPriceRp"></div>
                        </div>
                    </div>
                    <div class="preview-box" id="nonBannerPreview">
                        <div class="flex justify-between items-center flex-wrap gap-2">
                            <div class="text-muted tabular">Total = Qty × Harga Satuan</div>
                            <div class="fw-700 tabular" style="font-size:16px;">Rp 0</div>
                        </div>
                    </div>
                    <div class="flex justify-between gap-2">
                        <button type="button" id="cancelNbEditBtn" class="btn btn-outline" style="display:none;" onclick="cancelEdit()">Batal Edit</button>
                        <button type="button" id="addNbBtn" class="btn btn-dark" style="margin-left:auto;" onclick="addNonBannerItem()">
                            Masukkan Item ke Keranjang
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Keranjang Nota -->
        <div class="card" style="position:sticky;top:76px;">
            <div class="card-head">
                <h2 class="card-title">Ringkasan Keranjang (<span id="cartCount">0</span>)</h2>
                <span class="badge badge-express" id="cartExpressBadge" style="display:none;">Express</span>
            </div>
            <div class="card-pad">
                <div id="cartEmpty" class="empty-state" style="padding:26px 12px;">
                    <p style="margin:0;">Belum ada item dalam nota ini. Tambahkan item Banner atau Non-Banner dari panel di sebelah kiri.</p>
                </div>
                <div id="cartList"></div>

                <div class="cart-total-box">
                    <div class="flex justify-between items-center">
                        <span class="fw-600 text-secondary">Grand Total Nota</span>
                        <span class="cart-grand-total" id="cartGrandTotal">Rp 0</span>
                    </div>
                </div>

                <div style="display:flex;flex-direction:column;gap:12px;margin-top:14px;">
                    <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                        <div class="form-group">
                            <label class="form-label" for="payment_method">Metode Bayar</label>
                            <select name="payment_method" id="payment_method" class="form-control">
                                @foreach($paymentMethods as $method)
                                    <option value="{{ $method }}">{{ $method }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="paid_amount">Nominal Dibayar (Rp)</label>
                            <input type="number" name="paid_amount" id="paid_amount" class="form-control tabular" min="0" value="0" oninput="updatePaymentPreview()" data-rp-preview="paidAmountRp">
                            <div class="rp-preview" id="paidAmountRp"></div>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="quick-btn" onclick="setPayFull()">Lunas</button>
                        <button type="button" class="quick-btn" onclick="setPayHalf()">DP 50%</button>
                        <button type="button" class="quick-btn" onclick="setPayZero()">Belum Bayar</button>
                    </div>
                    <div id="paymentStatusText" class="text-muted tabular" style="font-size:12px;font-weight:600;">
                        Sisa tagihan: Rp 0
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">
                        Simpan Pesanan &amp; Buka Nota
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
const SETTINGS = {
    regularPrice: {{ (int) $setting->banner_price_per_m2 }},
    designFee: {{ (int) $setting->design_fee }},
    eyeletFee: {{ (int) $setting->eyelet_fee }},
    pocketFee: {{ (int) $setting->pocket_fee }},
};

let cart = [];
let editingIndex = null;

function formatRp(n) {
    return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
}

function billedDimensionCm(actual) {
    const val = Number(actual) || 0;
    if (val <= 100) return 100;
    if (val <= 150) return 150;
    if (val <= 200) return 200;
    if (val <= 300) return 300;
    return Math.ceil(val / 100) * 100;
}

function switchBuilderTab(tab) {
    const isBanner = tab === 'banner';
    document.getElementById('bannerPanel').style.display = isBanner ? 'block' : 'none';
    document.getElementById('nonBannerPanel').style.display = isBanner ? 'none' : 'block';
    document.getElementById('tabBannerBtn').classList.toggle('active', isBanner);
    document.getElementById('tabNonBannerBtn').classList.toggle('active', !isBanner);
}

function setSize(inputId, val) {
    document.getElementById(inputId).value = val;
    updateBannerPreview();
}

function onBannerServiceChange() {
    const service = document.querySelector('input[name="b_service"]:checked').value;
    const isExpress = service === 'express';
    document.getElementById('expressTierWrap').style.display = isExpress ? 'flex' : 'none';
    if (isExpress) {
        onExpressTierChange();
    } else {
        document.getElementById('b_price_m2').value = SETTINGS.regularPrice;
        updateBannerPreview();
    }
}

function onExpressTierChange() {
    const sel = document.getElementById('b_express_tier');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('b_price_m2').value = Number(opt.dataset.price);
    updateBannerPreview();
}

function calculateBannerFromForm() {
    const service = document.querySelector('input[name="b_service"]:checked').value;
    const isExpress = service === 'express';
    const tierSel = document.getElementById('b_express_tier');
    const tierOpt = tierSel.options[tierSel.selectedIndex];

    const actualLength = Math.max(1, parseFloat(document.getElementById('b_length').value) || 0);
    const actualWidth = Math.max(1, parseFloat(document.getElementById('b_width').value) || 0);
    const billedLength = billedDimensionCm(actualLength);
    const billedWidth = billedDimensionCm(actualWidth);
    const areaM2 = (billedLength / 100) * (billedWidth / 100);
    const qty = Math.max(1, parseInt(document.getElementById('b_qty').value, 10) || 1);
    const priceM2 = Math.max(0, parseInt(document.getElementById('b_price_m2').value, 10) || 0);

    const hasDesign = document.getElementById('b_design').checked;
    const hasEyelet = document.getElementById('b_eyelet').checked;
    const pocketCount = Math.max(0, parseInt(document.getElementById('b_pocket').value, 10) || 0);

    const basePrint = Math.round(areaM2 * priceM2) * qty;
    const designCost = hasDesign ? SETTINGS.designFee : 0;
    const eyeletCost = hasEyelet ? (SETTINGS.eyeletFee * qty) : 0;
    const pocketCost = pocketCount * SETTINGS.pocketFee;
    const subtotal = basePrint + designCost + eyeletCost + pocketCost;

    return {
        item_type: 'banner',
        description: (document.getElementById('b_desc').value || '').trim() ||
            ((isExpress ? 'Banner Express ' : 'Banner Reguler ') + actualLength + '×' + actualWidth + ' cm'),
        is_express: isExpress,
        express_tier: isExpress ? tierSel.value : null,
        express_duration_label: isExpress ? tierOpt.dataset.label : null,
        price_per_m2_applied: priceM2,
        actual_length_cm: actualLength,
        actual_width_cm: actualWidth,
        billed_length_cm: billedLength,
        billed_width_cm: billedWidth,
        area_m2: areaM2,
        quantity: qty,
        has_design: hasDesign,
        has_eyelet: hasEyelet,
        pocket_count: pocketCount,
        base_print: basePrint,
        design_cost: designCost,
        eyelet_cost: eyeletCost,
        pocket_cost: pocketCost,
        subtotal_amount: subtotal,
    };
}

function updateBannerPreview() {
    const c = calculateBannerFromForm();
    const extras = [];
    if (c.design_cost > 0) extras.push('Desain ' + formatRp(c.design_cost));
    if (c.eyelet_cost > 0) extras.push('Mata Ayam ' + formatRp(c.eyelet_cost));
    if (c.pocket_cost > 0) extras.push('Kolong ' + c.pocket_count + '× ' + formatRp(c.pocket_cost));

    document.getElementById('bannerPreview').innerHTML = `
        <div class="flex justify-between flex-wrap gap-2 items-center">
            <div>
                <div class="tabular"><strong>Acuan Bahan:</strong> ${c.billed_length_cm} × ${c.billed_width_cm} cm (${c.area_m2.toFixed(2).replace('.', ',')} m²) × ${c.quantity} lembar</div>
                <div class="text-muted tabular">${c.area_m2.toFixed(2).replace('.', ',')} m² × ${formatRp(c.price_per_m2_applied)} × ${c.quantity} = ${formatRp(c.base_print)}${extras.length ? ' + ' + extras.join(' + ') : ''}</div>
            </div>
            <div style="text-align:right;">
                <div class="text-muted" style="font-size:11px;">Subtotal Item</div>
                <div class="fw-700 tabular" style="font-size:17px;">${formatRp(c.subtotal_amount)}</div>
            </div>
        </div>
    `;
}

function addBannerItem() {
    const item = calculateBannerFromForm();
    if (editingIndex !== null) {
        cart[editingIndex] = item;
    } else {
        cart.push(item);
    }
    resetBannerForm();
    renderCart();
}

function resetBannerForm() {
    editingIndex = null;
    document.getElementById('b_desc').value = '';
    document.getElementById('b_length').value = 100;
    document.getElementById('b_width').value = 100;
    document.getElementById('b_qty').value = 1;
    document.getElementById('b_design').checked = false;
    document.getElementById('b_eyelet').checked = false;
    document.getElementById('b_pocket').value = 0;
    document.querySelector('input[name="b_service"][value="regular"]').checked = true;
    onBannerServiceChange();
    document.getElementById('bannerPanelTitle').textContent = 'Item Banner (Kalkulator Otomatis)';
    document.getElementById('addBannerBtn').textContent = 'Masukkan Banner ke Keranjang';
    document.getElementById('cancelBannerEditBtn').style.display = 'none';
}

function updateNonBannerPreview() {
    const qty = Math.max(1, parseInt(document.getElementById('nb_qty').value, 10) || 1);
    const unitPrice = Math.max(0, parseInt(document.getElementById('nb_unit_price').value, 10) || 0);
    const subtotal = qty * unitPrice;
    const preview = document.getElementById('nonBannerPreview');
    if (preview) {
        preview.innerHTML = `
            <div class="flex justify-between items-center flex-wrap gap-2">
                <div class="text-muted tabular"><strong>Perhitungan:</strong> ${qty} × ${formatRp(unitPrice)}</div>
                <div style="text-align:right;">
                    <div class="text-muted" style="font-size:11px;">Subtotal Item</div>
                    <div class="fw-700 tabular" style="font-size:17px;">${formatRp(subtotal)}</div>
                </div>
            </div>
        `;
    }
}

function addNonBannerItem() {
    const desc = (document.getElementById('nb_desc').value || '').trim();
    const qty = Math.max(1, parseInt(document.getElementById('nb_qty').value, 10) || 1);
    const unitPrice = Math.max(0, parseInt(document.getElementById('nb_unit_price').value, 10) || 0);
    const subtotal = qty * unitPrice;

    if (!desc) {
        alert('Nama/rincian item non-banner wajib diisi.');
        document.getElementById('nb_desc').focus();
        return;
    }

    const item = {
        item_type: 'non_banner',
        description: desc,
        quantity: qty,
        unit_price: unitPrice,
        subtotal_amount: subtotal,
    };

    if (editingIndex !== null) {
        cart[editingIndex] = item;
    } else {
        cart.push(item);
    }
    resetNonBannerForm();
    renderCart();
}

function resetNonBannerForm() {
    editingIndex = null;
    document.getElementById('nb_desc').value = '';
    document.getElementById('nb_qty').value = 1;
    const priceEl = document.getElementById('nb_unit_price');
    priceEl.value = '';
    if (window.refreshRupiahPreview) window.refreshRupiahPreview(priceEl);
    updateNonBannerPreview();
    document.getElementById('nonBannerPanelTitle').textContent = 'Item Non-Banner / Florist (Manual)';
    document.getElementById('addNbBtn').textContent = 'Masukkan Item ke Keranjang';
    document.getElementById('cancelNbEditBtn').style.display = 'none';
}

function editCartItem(index) {
    const item = cart[index];
    editingIndex = index;

    if (item.item_type === 'banner') {
        switchBuilderTab('banner');
        document.querySelector(`input[name="b_service"][value="${item.is_express ? 'express' : 'regular'}"]`).checked = true;
        document.getElementById('expressTierWrap').style.display = item.is_express ? 'flex' : 'none';
        if (item.is_express && item.express_tier) {
            document.getElementById('b_express_tier').value = item.express_tier;
        }
        document.getElementById('b_desc').value = item.description;
        document.getElementById('b_price_m2').value = item.price_per_m2_applied;
        document.getElementById('b_length').value = item.actual_length_cm;
        document.getElementById('b_width').value = item.actual_width_cm;
        document.getElementById('b_qty').value = item.quantity;
        document.getElementById('b_design').checked = !!item.has_design;
        document.getElementById('b_eyelet').checked = !!item.has_eyelet;
        document.getElementById('b_pocket').value = item.pocket_count || 0;
        document.getElementById('bannerPanelTitle').textContent = 'Edit Item Banner #' + (index + 1);
        document.getElementById('addBannerBtn').textContent = 'Simpan Perubahan';
        document.getElementById('cancelBannerEditBtn').style.display = 'inline-flex';
        updateBannerPreview();
    } else {
        switchBuilderTab('non_banner');
        document.getElementById('nb_desc').value = item.description;
        document.getElementById('nb_qty').value = item.quantity;
        const unitPrice = item.unit_price !== undefined
            ? item.unit_price
            : Math.round((item.subtotal_amount || 0) / Math.max(1, item.quantity || 1));
        const priceEl = document.getElementById('nb_unit_price');
        priceEl.value = unitPrice;
        if (window.refreshRupiahPreview) window.refreshRupiahPreview(priceEl);
        updateNonBannerPreview();
        document.getElementById('nonBannerPanelTitle').textContent = 'Edit Item Non-Banner #' + (index + 1);
        document.getElementById('addNbBtn').textContent = 'Simpan Perubahan';
        document.getElementById('cancelNbEditBtn').style.display = 'inline-flex';
    }
}

function cancelEdit() {
    resetBannerForm();
    resetNonBannerForm();
}

function removeCartItem(index) {
    cart.splice(index, 1);
    if (editingIndex === index) cancelEdit();
    renderCart();
}

function getGrandTotal() {
    return cart.reduce((sum, item) => sum + (Number(item.subtotal_amount) || 0), 0);
}

function renderCart() {
    const list = document.getElementById('cartList');
    const empty = document.getElementById('cartEmpty');
    const count = document.getElementById('cartCount');
    const expressBadge = document.getElementById('cartExpressBadge');

    count.textContent = cart.length;
    empty.style.display = cart.length === 0 ? 'block' : 'none';
    expressBadge.style.display = cart.some(i => i.is_express) ? 'inline-flex' : 'none';

    list.innerHTML = cart.map((item, idx) => {
        if (item.item_type === 'banner') {
            const tags = [];
            if (item.has_design) tags.push('Desain');
            if (item.has_eyelet) tags.push('Mata Ayam');
            if (item.pocket_count > 0) tags.push(`${item.pocket_count} Kolong`);

            return `
            <div class="cart-item ${item.is_express ? 'express' : ''}">
                <div class="cart-item-top">
                    <div>
                        <span class="badge badge-banner">Banner</span>
                        ${item.is_express ? '<span class="badge badge-express">Express</span>' : ''}
                        <div class="fw-600 mt-1">${escapeHtml(item.description)}</div>
                        <div class="text-muted tabular" style="font-size:11.5px;">
                            ${item.actual_length_cm}×${item.actual_width_cm} cm → ${item.billed_length_cm}×${item.billed_width_cm} cm (${item.area_m2.toFixed(2).replace('.', ',')} m²) × ${item.quantity} lbr
                        </div>
                        <div class="text-muted tabular" style="font-size:11.5px;">
                            ${formatRp(item.price_per_m2_applied)}/m²${tags.length ? ' · ' + tags.join(', ') : ''}
                        </div>
                    </div>
                    <div style="text-align:right;white-space:nowrap;">
                        <div class="fw-700 tabular">${formatRp(item.subtotal_amount)}</div>
                        <div class="flex gap-2 mt-2">
                            <button type="button" class="btn btn-outline btn-xs" onclick="editCartItem(${idx})">Edit</button>
                            <button type="button" class="btn btn-soft-danger btn-xs" onclick="removeCartItem(${idx})">Hapus</button>
                        </div>
                    </div>
                </div>
            </div>`;
        } else {
            const unitPrice = item.unit_price !== undefined
                ? item.unit_price
                : Math.round((item.subtotal_amount || 0) / Math.max(1, item.quantity || 1));
            return `
            <div class="cart-item">
                <div class="cart-item-top">
                    <div>
                        <span class="badge badge-nonbanner">Non-Banner</span>
                        <div class="fw-600 mt-1">${escapeHtml(item.description)}</div>
                        <div class="text-muted tabular" style="font-size:11.5px;">${item.quantity} × ${formatRp(unitPrice)}</div>
                    </div>
                    <div style="text-align:right;white-space:nowrap;">
                        <div class="fw-700 tabular">${formatRp(item.subtotal_amount)}</div>
                        <div class="flex gap-2 mt-2">
                            <button type="button" class="btn btn-outline btn-xs" onclick="editCartItem(${idx})">Edit</button>
                            <button type="button" class="btn btn-soft-danger btn-xs" onclick="removeCartItem(${idx})">Hapus</button>
                        </div>
                    </div>
                </div>
            </div>`;
        }
    }).join('');

    document.getElementById('cartGrandTotal').textContent = formatRp(getGrandTotal());
    document.getElementById('itemsJson').value = JSON.stringify(cart);
    updatePaymentPreview();
}

function setPayFull() {
    const el = document.getElementById('paid_amount');
    el.value = getGrandTotal();
    if (window.refreshRupiahPreview) window.refreshRupiahPreview(el);
    updatePaymentPreview();
}
function setPayHalf() {
    const el = document.getElementById('paid_amount');
    el.value = Math.round(getGrandTotal() / 2);
    if (window.refreshRupiahPreview) window.refreshRupiahPreview(el);
    updatePaymentPreview();
}
function setPayZero() {
    const el = document.getElementById('paid_amount');
    el.value = 0;
    if (window.refreshRupiahPreview) window.refreshRupiahPreview(el);
    updatePaymentPreview();
}

function updatePaymentPreview() {
    const total = getGrandTotal();
    const paid = Math.max(0, parseInt(document.getElementById('paid_amount').value, 10) || 0);
    const rem = Math.max(0, total - paid);
    const el = document.getElementById('paymentStatusText');
    if (total === 0) {
        el.textContent = 'Sisa tagihan: Rp 0';
        el.className = 'text-muted tabular';
    } else if (paid >= total) {
        el.textContent = 'Status pembayaran: Lunas';
        el.className = 'text-success tabular';
    } else {
        el.textContent = 'DP / Belum Lunas — Sisa: ' + formatRp(rem);
        el.className = 'text-danger tabular';
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

document.getElementById('orderForm').addEventListener('submit', function (e) {
    if (cart.length === 0) {
        e.preventDefault();
        alert('Keranjang nota masih kosong. Tambahkan minimal 1 item terlebih dahulu.');
        return;
    }
    document.getElementById('itemsJson').value = JSON.stringify(cart);
});

updateBannerPreview();
</script>
@endpush
