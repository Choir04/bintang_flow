@extends('layouts.app')

@section('title', 'Rekap & Pengaturan')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Rekap Keuangan, Profil Toko &amp; Pengguna</h1>
        <p class="page-desc">Panel administrasi Owner / Admin untuk laporan omzet, piutang, tarif cetak, catatan saldo, dan manajemen akun.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.export.excel', array_filter(['date_from' => $dateFrom, 'date_to' => $dateTo])) }}" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span>Export Excel (.xls)</span>
        </a>
        <a href="{{ route('admin.export.csv', array_filter(['date_from' => $dateFrom, 'date_to' => $dateTo])) }}" class="btn btn-outline">
            <span>CSV (;)</span>
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-head">
        <form action="{{ route('admin.rekap') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <span class="fw-600" style="font-size:12.5px;color:var(--text-secondary);">Periode Laporan:</span>
            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm tabular" style="max-width:155px;">
            <span class="text-muted" style="font-size:12px;">s.d.</span>
            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm tabular" style="max-width:155px;">
            <button type="submit" class="btn btn-dark btn-sm">Terapkan</button>
            @if($dateFrom || $dateTo)
                <a href="{{ route('admin.rekap') }}" class="btn btn-outline btn-sm">Semua Periode</a>
            @endif
        </form>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-label"><span>Total Nilai Pesanan</span><span class="stat-dot"></span></div>
        <div class="stat-value">Rp {{ number_format($summary['total_orders_value'], 0, ',', '.') }}</div>
        <div class="stat-sub tabular">{{ number_format($summary['total_orders_count'], 0, ',', '.') }} nota pesanan</div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-label"><span>Omzet Banner</span><span class="stat-dot"></span></div>
        <div class="stat-value">Rp {{ number_format($summary['banner_revenue'], 0, ',', '.') }}</div>
        <div class="stat-sub tabular">Non-Banner/Florist: Rp {{ number_format($summary['non_banner_revenue'], 0, ',', '.') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><span>Pemasukan Tunai</span><span class="stat-dot"></span></div>
        <div class="stat-value text-success">Rp {{ number_format($summary['cash_income'], 0, ',', '.') }}</div>
        <div class="stat-sub tabular">Transfer: Rp {{ number_format($summary['transfer_income'], 0, ',', '.') }} · Riwayat pembayaran</div>
    </div>
    <div class="stat-card stat-accent">
        <div class="stat-label"><span>Piutang Pelanggan</span><span class="stat-dot"></span></div>
        <div class="stat-value">Rp {{ number_format($summary['receivables'], 0, ',', '.') }}</div>
        <div class="stat-sub">Sisa tagihan belum lunas</div>
    </div>
    <div class="stat-card stat-danger">
        <div class="stat-label"><span>Total Uang Keluar</span><span class="stat-dot"></span></div>
        <div class="stat-value">Rp {{ number_format($summary['total_expenses'], 0, ',', '.') }}</div>
        <div class="stat-sub tabular">Tunai: Rp {{ number_format($summary['cash_expenses'], 0, ',', '.') }} · Transfer: Rp {{ number_format($summary['transfer_expenses'], 0, ',', '.') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><span>Saldo Khusus Pemilik</span><span class="stat-dot"></span></div>
        <div class="stat-value" style="font-size:16px;">Sisa: Rp {{ number_format($setting->remaining_cash_note, 0, ',', '.') }}</div>
        <div class="stat-sub tabular">
            <span class="text-danger"><strong>Hutang: Rp {{ number_format($setting->debt_note, 0, ',', '.') }}</strong></span>
            @if(($summary['overridden_items_count'] ?? 0) > 0)
                · <span style="color:var(--warning);font-weight:600;">{{ $summary['overridden_items_count'] }} item tarif khusus</span>
            @endif
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-head">
        <h2 class="card-title">Profil Toko, Tarif Banner (Reguler &amp; Express) &amp; Catatan Saldo Khusus</h2>
    </div>
    <form action="{{ route('admin.settings.update') }}" method="POST" class="card-pad" style="display:flex;flex-direction:column;gap:18px;">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="store_name">Nama Usaha *</label>
                <input type="text" name="store_name" id="store_name" class="form-control" value="{{ old('store_name', $setting->store_name) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="phone">Nomor Ponsel / WA Toko</label>
                <input type="text" name="phone" id="phone" class="form-control tabular" value="{{ old('phone', $setting->phone) }}" placeholder="0812-3456-7890">
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label" for="address">Alamat Toko (Header &amp; Nota Cetak)</label>
                <input type="text" name="address" id="address" class="form-control" value="{{ old('address', $setting->address) }}" placeholder="Jl. Raya Utama No. 12...">
            </div>
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:0;">

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Tarif Banner Reguler (/m²)</label>
                <input type="number" name="banner_price_per_m2" class="form-control tabular" min="0" value="{{ old('banner_price_per_m2', $setting->banner_price_per_m2) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Express 1–2 Jam (/m²)</label>
                <input type="number" name="express_1_2h_price" class="form-control tabular" min="0" value="{{ old('express_1_2h_price', $setting->express_1_2h_price) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Express 3–5 Jam (/m²)</label>
                <input type="number" name="express_3_5h_price" class="form-control tabular" min="0" value="{{ old('express_3_5h_price', $setting->express_3_5h_price) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Express 6–12 Jam (/m²)</label>
                <input type="number" name="express_6_12h_price" class="form-control tabular" min="0" value="{{ old('express_6_12h_price', $setting->express_6_12h_price) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Express Maks. 1 Hari (/m²)</label>
                <input type="number" name="express_max_1d_price" class="form-control tabular" min="0" value="{{ old('express_max_1d_price', $setting->express_max_1d_price) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Biaya Jasa Desain</label>
                <input type="number" name="design_fee" class="form-control tabular" min="0" value="{{ old('design_fee', $setting->design_fee) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Biaya Mata Ayam (/banner)</label>
                <input type="number" name="eyelet_fee" class="form-control tabular" min="0" value="{{ old('eyelet_fee', $setting->eyelet_fee) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Biaya Kolong (/kolong)</label>
                <input type="number" name="pocket_fee" class="form-control tabular" min="0" value="{{ old('pocket_fee', $setting->pocket_fee) }}" required>
            </div>
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:0;">

        <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr));">
            <div class="form-group">
                <label class="form-label" for="remaining_cash_note">Catatan Uang Sisa (Rp)</label>
                <input type="number" name="remaining_cash_note" id="remaining_cash_note" class="form-control tabular" value="{{ old('remaining_cash_note', $setting->remaining_cash_note) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="debt_note">Catatan Hutang Pemilik (Rp)</label>
                <input type="number" name="debt_note" id="debt_note" class="form-control tabular" value="{{ old('debt_note', $setting->debt_note) }}">
            </div>
        </div>

        <div>
            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
        </div>
    </form>
</div>

<div class="builder-layout" style="grid-template-columns: 0.85fr 1.15fr;">
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Tambah Akun Pengguna</h2>
        </div>
        <form action="{{ route('admin.users.store') }}" method="POST" class="card-pad" style="display:flex;flex-direction:column;gap:13px;">
            @csrf
            <div class="form-group">
                <label class="form-label" for="u_name">Nama Lengkap *</label>
                <input type="text" name="name" id="u_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="u_email">Email *</label>
                <input type="email" name="email" id="u_email" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="u_password">Kata Sandi (Min. 6 Karakter) *</label>
                <input type="password" name="password" id="u_password" class="form-control" minlength="6" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="u_role">Role / Hak Akses *</label>
                <select name="role" id="u_role" class="form-control" required>
                    <option value="kasir_operator">Kasir &amp; Operator Produksi</option>
                    <option value="admin">Owner / Admin</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Tambah Akun</button>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Daftar Pengguna (2 Role)</h2>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td class="fw-600">{{ $u->name }}</td>
                            <td class="text-secondary">{{ $u->email }}</td>
                            <td>
                                <span class="badge {{ $u->isAdmin() ? 'badge-paid' : 'badge-banner' }}">
                                    {{ $u->roleLabel() }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $u->is_active ? 'badge-paid' : 'badge-unpaid' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-right" style="white-space:nowrap;">
                                @if($u->id !== auth()->id())
                                    <div class="flex gap-2" style="justify-content:flex-end;">
                                        <form action="{{ route('admin.users.toggle', $u) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline btn-xs">
                                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.users.destroy', $u) }}" method="POST" onsubmit="return confirm('Hapus akun {{ $u->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-soft-danger btn-xs">Hapus</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted" style="font-size:12px;">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
