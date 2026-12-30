@extends('layouts.app')

@section('title', 'Kas Harian Kantor')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Kas Harian Kantor (Uang Laci)</h1>
        <p class="page-desc">Pencatatan saldo fisik uang tunai di laci kasir per tanggal untuk pergantian shift Pagi &amp; Malam.</p>
    </div>
</div>

<div class="builder-layout" style="grid-template-columns: 0.9fr 1.1fr;">
    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Input Saldo Laci Harian</h2>
            <form action="{{ route('daily-cashes.index') }}" method="GET">
                <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm tabular" onchange="this.form.submit()">
            </form>
        </div>
        <form action="{{ route('daily-cashes.store') }}" method="POST" class="card-pad" style="display:flex;flex-direction:column;gap:14px;">
            @csrf
            <input type="hidden" name="cash_date" value="{{ $selectedDate }}">
            <div class="preview-box">
                <div>Tanggal: <strong class="tabular">{{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</strong></div>
                @if($todayRecord)
                    <div class="text-muted" style="font-size:11.5px;margin-top:2px;">Terakhir diperbarui oleh {{ $todayRecord->updater?->name ?? '-' }}</div>
                @endif
            </div>
            <div class="form-group">
                <label class="form-label" for="morning_start">Pagi Awal (Rp)</label>
                <input type="number" name="morning_start" id="morning_start" class="form-control tabular" min="0" value="{{ old('morning_start', $todayRecord?->morning_start ?? 0) }}" data-rp-preview="morningStartRp">
                <div class="rp-preview" id="morningStartRp"></div>
            </div>
            <div class="form-group">
                <label class="form-label" for="morning_end">Pagi Akhir (Rp)</label>
                <input type="number" name="morning_end" id="morning_end" class="form-control tabular" min="0" value="{{ old('morning_end', $todayRecord?->morning_end ?? 0) }}" data-rp-preview="morningEndRp">
                <div class="rp-preview" id="morningEndRp"></div>
            </div>
            <div class="form-group">
                <label class="form-label" for="night_end">Malam Akhir (Rp)</label>
                <input type="number" name="night_end" id="night_end" class="form-control tabular" min="0" value="{{ old('night_end', $todayRecord?->night_end ?? 0) }}" data-rp-preview="nightEndRp">
                <div class="rp-preview" id="nightEndRp"></div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Simpan Kas Harian</button>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Riwayat Kas Harian Laci</h2>
        </div>
        @if($records->isEmpty())
            <div class="empty-state">
                <h3>Belum ada catatan kas harian</h3>
                <p>Saldo laci dimulai dari Rp 0. Isi formulir di sebelah kiri untuk menyimpan saldo tanggal pertama.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-right">Pagi Awal</th>
                            <th class="text-right">Pagi Akhir</th>
                            <th class="text-right">Malam Akhir</th>
                            <th>Petugas Shift</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($records as $rec)
                            <tr>
                                <td class="tabular" style="white-space:nowrap;">
                                    <a href="{{ route('daily-cashes.index', ['date' => $rec->cash_date->format('Y-m-d')]) }}" class="fw-600">
                                        {{ $rec->cash_date->format('d/m/Y') }}
                                    </a>
                                </td>
                                <td class="text-right tabular">Rp {{ number_format($rec->morning_start, 0, ',', '.') }}</td>
                                <td class="text-right tabular">Rp {{ number_format($rec->morning_end, 0, ',', '.') }}</td>
                                <td class="text-right fw-600 tabular">Rp {{ number_format($rec->night_end, 0, ',', '.') }}</td>
                                <td class="text-muted">{{ $rec->updater?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($records->hasPages())
                <div class="pagination-wrap">{{ $records->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
