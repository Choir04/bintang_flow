@extends('layouts.app')

@section('title', 'Kas Harian Kantor')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Kas Harian Kantor (Otomatis &amp; Rekonsiliasi)</h1>
        <p class="page-desc">Tunai masuk, uang keluar, saldo awal, dan kas seharusnya dihitung otomatis dari transaksi. Petugas cukup input hasil hitung fisik laci.</p>
    </div>
    <form action="{{ route('daily-cashes.index') }}" method="GET" class="flex items-center gap-2">
        <label for="datePick" class="form-label" style="margin:0;">Tanggal:</label>
        <input type="date" id="datePick" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm tabular" onchange="this.form.submit()">
    </form>
</div>

<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-label">
            <span>Saldo Awal (Pagi Awal)</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg></span>
        </div>
        <div class="stat-value">Rp {{ number_format($todaySummary['morning_start'], 0, ',', '.') }}</div>
        <div class="stat-sub">
            {{ $todaySummary['is_auto_start'] ? 'Otomatis dari Malam Akhir hari sebelumnya' : 'Input manual / awal' }}
        </div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-label">
            <span>Tunai Masuk (Otomatis)</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg></span>
        </div>
        <div class="stat-value text-success">+ Rp {{ number_format($todaySummary['cash_in'], 0, ',', '.') }}</div>
        <div class="stat-sub">Dari riwayat pembayaran Tunai</div>
    </div>
    <div class="stat-card stat-danger">
        <div class="stat-label">
            <span>Uang Keluar Tunai (Otomatis)</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M19 12l-7 7-7-7"/></svg></span>
        </div>
        <div class="stat-value">− Rp {{ number_format($todaySummary['cash_out'], 0, ',', '.') }}</div>
        <div class="stat-sub tabular">
            Hanya Tunai
            @if(($todaySummary['transfer_out'] ?? 0) > 0)
                · Transfer: Rp {{ number_format($todaySummary['transfer_out'], 0, ',', '.') }} (tdk potong laci)
            @endif
        </div>
    </div>
    <div class="stat-card stat-accent">
        <div class="stat-label">
            <span>Kas Seharusnya di Laci</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
        </div>
        <div class="stat-value">Rp {{ number_format($todaySummary['expected_cash'], 0, ',', '.') }}</div>
        <div class="stat-sub">
            @if($todaySummary['difference'] === null)
                Belum ada hitung fisik Malam Akhir
            @elseif($todaySummary['difference'] === 0)
                <span class="text-success fw-600">Sesuai / Pas (Selisih Rp 0)</span>
            @elseif($todaySummary['difference'] > 0)
                <span class="text-primary fw-600">Lebih +Rp {{ number_format($todaySummary['difference'], 0, ',', '.') }}</span>
            @else
                <span class="text-danger fw-600">Kurang −Rp {{ number_format(abs($todaySummary['difference']), 0, ',', '.') }}</span>
            @endif
        </div>
    </div>
</div>

<div class="builder-layout" style="grid-template-columns: 0.72fr 1.28fr;">
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Hitung Fisik Laci</h2>
            <span class="badge badge-muted tabular">{{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</span>
        </div>
        <form action="{{ route('daily-cashes.store') }}" method="POST" class="card-pad" style="display:flex;flex-direction:column;gap:14px;">
            @csrf
            <input type="hidden" name="cash_date" value="{{ $selectedDate }}">
            <div class="preview-box">
                <div style="font-size:12px;color:var(--text-secondary);">
                    Rumus otomatis: <strong>Saldo Awal + Tunai Masuk − Uang Keluar</strong> = <strong class="tabular">Rp {{ number_format($todaySummary['expected_cash'], 0, ',', '.') }}</strong>
                </div>
                @if($todaySummary['record'])
                    <div class="text-muted" style="font-size:11.5px;margin-top:3px;">Terakhir disimpan oleh {{ $todaySummary['record']->updater?->name ?? '-' }}</div>
                @endif
            </div>
            <div class="form-group">
                <label class="form-label" for="morning_start">Pagi Awal / Modal Laci (Rp)</label>
                <input type="number" name="morning_start" id="morning_start" class="form-control tabular" min="0" value="{{ old('morning_start', $todaySummary['morning_start']) }}" data-rp-preview="morningStartRp">
                <div class="rp-preview" id="morningStartRp"></div>
                <span class="form-hint">Terisi otomatis dari Malam Akhir sebelumnya jika belum diubah.</span>
            </div>
            <div class="form-group">
                <label class="form-label" for="morning_end">Pagi Akhir — Fisik (Rp)</label>
                <input type="number" name="morning_end" id="morning_end" class="form-control tabular" min="0" value="{{ old('morning_end', $todaySummary['morning_end']) }}" data-rp-preview="morningEndRp">
                <div class="rp-preview" id="morningEndRp"></div>
            </div>
            <div class="form-group">
                <label class="form-label" for="night_end">Malam Akhir — Fisik (Rp)</label>
                <input type="number" name="night_end" id="night_end" class="form-control tabular" min="0" value="{{ old('night_end', $todaySummary['night_end']) }}" data-rp-preview="nightEndRp">
                <div class="rp-preview" id="nightEndRp"></div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Simpan Hasil Hitung Fisik</button>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Riwayat Kas Harian &amp; Rekonsiliasi Otomatis</h2>
        </div>
        @if($historyRows->isEmpty())
            <div class="empty-state">
                <h3>Belum ada aktivitas kas</h3>
                <p>Tanggal akan muncul otomatis di sini begitu ada pembayaran Tunai, Uang Keluar, atau saldo fisik laci disimpan.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-right">Awal</th>
                            <th class="text-right">Tunai Masuk</th>
                            <th class="text-right">Keluar</th>
                            <th class="text-right">Seharusnya</th>
                            <th class="text-right">Malam Akhir</th>
                            <th class="text-right">Selisih</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($historyRows as $row)
                            <tr>
                                <td class="tabular" style="white-space:nowrap;">
                                    <a href="{{ route('daily-cashes.index', ['date' => $row['date']]) }}" class="fw-600">
                                        {{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}
                                    </a>
                                </td>
                                <td class="text-right tabular">Rp {{ number_format($row['morning_start'], 0, ',', '.') }}</td>
                                <td class="text-right tabular text-success">+{{ number_format($row['cash_in'], 0, ',', '.') }}</td>
                                <td class="text-right tabular text-danger">−{{ number_format($row['cash_out'], 0, ',', '.') }}</td>
                                <td class="text-right tabular fw-600">Rp {{ number_format($row['expected_cash'], 0, ',', '.') }}</td>
                                <td class="text-right tabular">
                                    {{ $row['has_night_count'] ? 'Rp ' . number_format($row['night_end'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="text-right tabular" style="white-space:nowrap;">
                                    @if($row['difference'] === null)
                                        <span class="badge badge-muted">Belum Hitung</span>
                                    @elseif($row['difference'] === 0)
                                        <span class="badge badge-paid">Pas</span>
                                    @elseif($row['difference'] > 0)
                                        <span class="badge badge-banner">+{{ number_format($row['difference'], 0, ',', '.') }}</span>
                                    @else
                                        <span class="badge badge-unpaid">−{{ number_format(abs($row['difference']), 0, ',', '.') }}</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $row['updater_name'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
