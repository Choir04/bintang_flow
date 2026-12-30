<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — {{ $globalStoreSetting?->store_name ?? 'Bintang Florist & Digital Printing' }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        body {
            min-height: 100vh;
            background: #f1f5f9;
            display: grid;
            grid-template-columns: 460px 1fr;
        }
        .auth-brand-panel {
            background:
                radial-gradient(circle at 18% 18%, rgba(20, 184, 166, 0.22), transparent 46%),
                radial-gradient(circle at 88% 85%, rgba(14, 165, 233, 0.14), transparent 42%),
                linear-gradient(165deg, #0f172a 0%, #0b1220 100%);
            color: #f8fafc;
            padding: 46px 42px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-right: 1px solid rgba(255, 255, 255, 0.08);
        }
        .auth-brand-panel img {
            border: 1.5px solid rgba(255, 255, 255, 0.2) !important;
            border-radius: 12px !important;
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.3);
        }
        .auth-feature {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            font-size: 13px;
            color: #cbd5e1;
            line-height: 1.5;
        }
        .auth-feature-icon {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(20, 184, 166, 0.14);
            border: 1px solid rgba(45, 212, 191, 0.25);
            color: #5eead4;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .auth-form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 24px;
        }
        .auth-box {
            width: 100%;
            max-width: 410px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 34px 30px;
            box-shadow: 0 10px 30px -10px rgba(15, 23, 42, 0.09);
        }
        .demo-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            transition: border-color 0.14s, background 0.14s;
        }
        .demo-card:hover {
            border-color: #99f6e4;
            background: #f0fdfa;
        }
        @media (max-width: 900px) {
            body { grid-template-columns: 1fr; }
            .auth-brand-panel { padding: 28px 24px; gap: 22px; }
        }
    </style>
</head>
<body>
<aside class="auth-brand-panel">
    <div>
        <div style="display:flex;align-items:center;gap:14px;">
            <x-logo :size="52" />
            <div>
                <div style="font-size:18px;font-weight:800;color:#ffffff;line-height:1.2;letter-spacing:-0.02em;">
                    {{ $globalStoreSetting?->store_name ?? 'Bintang Florist & Digital Printing' }}
                </div>
                <div style="font-size:12px;color:#94a3b8;margin-top:2px;font-weight:500;">Sistem Kasir &amp; Pembukuan Operasional</div>
            </div>
        </div>

        <div style="margin-top:44px;display:flex;flex-direction:column;gap:18px;">
            <div class="auth-feature">
                <span class="auth-feature-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </span>
                <div><strong style="color:#f1f5f9;">Transaksi Multi-Item Cepat</strong><br>Gabungkan cetak banner otomatis &amp; produk florist dalam satu nota dan PDF.</div>
            </div>
            <div class="auth-feature">
                <span class="auth-feature-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
                </span>
                <div><strong style="color:#f1f5f9;">Kas Laci Otomatis &amp; Akurat</strong><br>Pisahkan pemasukan dan pengeluaran Tunai vs Transfer dengan rekonsiliasi selisih.</div>
            </div>
            <div class="auth-feature">
                <span class="auth-feature-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </span>
                <div><strong style="color:#f1f5f9;">Kontrol Hak Akses 2 Role</strong><br>Kunci tarif banner, riwayat pembayaran, dan proteksi hapus nota ber-DP.</div>
            </div>
        </div>
    </div>

    <div style="font-size:12px;color:#64748b;border-top:1px solid rgba(255,255,255,0.08);padding-top:16px;">
        @if($globalStoreSetting?->address)
            <div style="color:#94a3b8;">{{ $globalStoreSetting->address }}</div>
        @endif
        @if($globalStoreSetting?->phone)
            <div style="margin-top:2px;">Kontak Toko: {{ $globalStoreSetting->phone }}</div>
        @endif
        @if(!$globalStoreSetting?->address && !$globalStoreSetting?->phone)
            <div>Hak Akses: Owner / Admin &amp; Kasir / Operator Produksi</div>
        @endif
    </div>
</aside>

<main class="auth-form-panel">
    <div class="auth-box">
        <h1 style="margin:0;font-size:22px;font-weight:800;color:#0f172a;letter-spacing:-0.025em;">Selamat Datang</h1>
        <p style="margin:5px 0 24px;font-size:13px;color:#64748b;">Masuk menggunakan akun petugas untuk mulai mengelola transaksi.</p>

        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST" style="display:flex;flex-direction:column;gap:15px;">
            @csrf
            <div class="form-group">
                <label for="email" class="form-label">Email Akun</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="nama@bintangflorist.local" required autofocus>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi" required>
            </div>

            <label class="check-row" style="color:#475569;">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat sesi di perangkat ini</span>
            </label>

            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:4px;">
                Masuk ke Dashboard
            </button>
        </form>

        <div style="margin-top:24px;padding-top:18px;border-top:1px solid #e2e8f0;">
            <div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:10px;">
                Akun Testing (Klik untuk Isi Otomatis)
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;">
                <div class="demo-card">
                    <div style="min-width:0;font-size:12px;line-height:1.4;">
                        <div style="font-weight:700;color:#0f172a;">Owner / Admin</div>
                        <div class="font-mono" style="font-size:11px;color:#475569;">admin@bintangflorist.local</div>
                        <div class="font-mono" style="font-size:11px;color:#64748b;">Sandi: admin123</div>
                    </div>
                    <button type="button" class="btn btn-soft-primary btn-xs" onclick="fillAccount('admin@bintangflorist.local', 'admin123')">
                        Gunakan
                    </button>
                </div>

                <div class="demo-card">
                    <div style="min-width:0;font-size:12px;line-height:1.4;">
                        <div style="font-weight:700;color:#0f172a;">Kasir &amp; Operator</div>
                        <div class="font-mono" style="font-size:11px;color:#475569;">kasir@bintangflorist.local</div>
                        <div class="font-mono" style="font-size:11px;color:#64748b;">Sandi: kasir123</div>
                    </div>
                    <button type="button" class="btn btn-outline btn-xs" onclick="fillAccount('kasir@bintangflorist.local', 'kasir123')">
                        Gunakan
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>
<script>
function fillAccount(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
}
</script>
</body>
</html>
