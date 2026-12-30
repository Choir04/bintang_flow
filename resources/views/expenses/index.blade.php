@extends('layouts.app')

@section('title', 'Uang Keluar')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Uang Keluar (Pengeluaran Harian)</h1>
        <p class="page-desc">Catat pengeluaran <strong>Tunai</strong> (memotong kas laci harian) maupun <strong>Transfer</strong> (rekening bank, tidak memotong laci).</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card stat-danger">
        <div class="stat-label">
            <span>Pengeluaran Hari Ini</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M19 12l-7 7-7-7"/></svg></span>
        </div>
        <div class="stat-value">Rp {{ number_format($todayTotal, 0, ',', '.') }}</div>
        <div class="stat-sub tabular">Tunai: Rp {{ number_format($todayCashTotal, 0, ',', '.') }} · Transfer: Rp {{ number_format($todayTransferTotal, 0, ',', '.') }}</div>
    </div>
    <div class="stat-card stat-primary">
        <div class="stat-label">
            <span>Total Sesuai Filter</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg></span>
        </div>
        <div class="stat-value">Rp {{ number_format($filteredTotal, 0, ',', '.') }}</div>
        <div class="stat-sub">Akumulasi data ditampilkan</div>
    </div>
    <div class="stat-card stat-accent">
        <div class="stat-label">
            <span>Total Semua Uang Keluar</span>
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span>
        </div>
        <div class="stat-value">Rp {{ number_format($allTimeTotal, 0, ',', '.') }}</div>
        <div class="stat-sub tabular">Tunai: Rp {{ number_format($allCashTotal, 0, ',', '.') }} · Transfer: Rp {{ number_format($allTransferTotal, 0, ',', '.') }}</div>
    </div>
</div>

<div class="builder-layout" style="grid-template-columns: 0.82fr 1.18fr;">
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Catat Pengeluaran Baru</h2>
        </div>
        <form action="{{ route('expenses.store') }}" method="POST" class="card-pad" style="display:flex;flex-direction:column;gap:14px;">
            @csrf
            <div class="form-group">
                <label class="form-label" for="expense_date">Tanggal *</label>
                <input type="date" name="expense_date" id="expense_date" class="form-control tabular" value="{{ old('expense_date', today()->format('Y-m-d')) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="description">Keterangan Pengeluaran *</label>
                <input type="text" name="description" id="description" class="form-control" value="{{ old('description') }}" placeholder="Contoh: Belanja bahan bunga, sb, rtech, listrik" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="payment_method">Metode Pembayaran *</label>
                <select name="payment_method" id="payment_method" class="form-control" required>
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm }}" {{ old('payment_method', 'Tunai') === $pm ? 'selected' : '' }}>
                            {{ $pm === 'Tunai' ? 'Tunai (Cash — memotong laci)' : 'Transfer (Rekening bank)' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="amount">Nominal (Rp) *</label>
                <input type="number" name="amount" id="amount" class="form-control tabular" min="1" value="{{ old('amount') }}" placeholder="50000" required data-rp-preview="expenseAmountRp">
                <div class="rp-preview" id="expenseAmountRp"></div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Simpan Pengeluaran</button>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <form action="{{ route('expenses.index') }}" method="GET" class="flex flex-wrap items-center gap-2" style="width:100%;">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" style="max-width:170px;" placeholder="Cari keterangan...">
                <select name="method" class="form-control form-control-sm" style="max-width:130px;">
                    <option value="">Semua Metode</option>
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm }}" {{ $method === $pm ? 'selected' : '' }}>{{ $pm }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm" style="max-width:140px;">
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm" style="max-width:140px;">
                <button type="submit" class="btn btn-dark btn-sm">Filter</button>
                @if($search || $dateFrom || $dateTo || $method)
                    <a href="{{ route('expenses.index') }}" class="btn btn-outline btn-sm">Reset</a>
                @endif
            </form>
        </div>

        @if($expenses->isEmpty())
            <div class="empty-state">
                <h3>Belum ada catatan uang keluar</h3>
                <p>Seluruh pengeluaran operasional dimulai dari Rp 0.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Metode</th>
                            <th>Petugas</th>
                            <th class="text-right">Nominal</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($expenses as $expense)
                            <tr>
                                <td class="tabular" style="white-space:nowrap;">{{ $expense->expense_date->format('d/m/Y') }}</td>
                                <td>{{ $expense->description }}</td>
                                <td>
                                    @if(($expense->payment_method ?? 'Tunai') === 'Transfer')
                                        <span class="badge badge-banner">Transfer</span>
                                    @else
                                        <span class="badge badge-dp">Tunai</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $expense->creator?->name ?? '-' }}</td>
                                <td class="text-right fw-600 text-danger tabular" style="white-space:nowrap;">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                                <td class="text-right">
                                    @if(auth()->user()->isAdmin())
                                        <form action="{{ route('expenses.destroy', $expense) }}" method="POST" onsubmit="return confirm('Hapus catatan pengeluaran ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-soft-danger btn-xs">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($expenses->hasPages())
                <div class="pagination-wrap">{{ $expenses->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
