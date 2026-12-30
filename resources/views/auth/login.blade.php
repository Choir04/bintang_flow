<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — {{ $globalStoreSetting?->store_name ?? 'Bintang Florist & Digital Printing' }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        body {
            min-height: 100vh;
            background: #f5f6f8;
            display: grid;
            grid-template-columns: 440px 1fr;
        }
        .auth-brand-panel {
            background: #111827;
            color: #f9fafb;
            padding: 44px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-right: 1px solid #1f2937;
        }
        .auth-brand-panel img {
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            border-radius: 10px !important;
        }
        .auth-form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 24px;
        }
        .auth-box {
            width: 100%;
            max-width: 390px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 32px 28px;
            box-shadow: 0 1px 3px rgba(16, 24, 40, 0.05);
        }
        @media (max-width: 860px) {
            body { grid-template-columns: 1fr; }
            .auth-brand-panel { padding: 26px 24px; gap: 18px; }
        }
    </style>
</head>
<body>
<aside class="auth-brand-panel">
    <div>
        <div style="display:flex;align-items:center;gap:14px;">
            <x-logo :size="48" />
            <div>
                <div style="font-size:17px;font-weight:700;color:#ffffff;line-height:1.25;letter-spacing:-0.015em;">
                    {{ $globalStoreSetting?->store_name ?? 'Bintang Florist & Digital Printing' }}
                </div>
                <div style="font-size:12px;color:#9ca3af;margin-top:2px;">Point of Sale &amp; Pembukuan Operasional</div>
            </div>
        </div>

        <div style="margin-top:42px;color:#d1d5db;font-size:14px;line-height:1.65;">
            Kelola transaksi multi-item banner dan florist, antrean produksi desain hingga finishing, kas laci harian, serta rekap keuangan dalam satu sistem terpadu.
        </div>
    </div>

    <div style="font-size:12px;color:#6b7280;border-top:1px solid #1f2937;padding-top:16px;">
        @if($globalStoreSetting?->address)
            <div style="color:#9ca3af;">{{ $globalStoreSetting->address }}</div>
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
        <h1 style="margin:0;font-size:20px;font-weight:700;color:#111827;letter-spacing:-0.02em;">Masuk ke Akun</h1>
        <p style="margin:4px 0 22px;font-size:13px;color:#6b7280;">Silakan masukkan email dan kata sandi petugas Anda.</p>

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
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="nama@bintangflorist.local" required autofocus>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi" required>
            </div>

            <label class="check-row" style="color:#4b5563;">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat sesi di perangkat ini</span>
            </label>

            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:4px;">
                Masuk
            </button>
        </form>

        <div style="margin-top:22px;padding-top:16px;border-top:1px solid #e5e7eb;">
            <div style="font-size:11.5px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:10px;">
                Akun Testing (Klik untuk Isi Otomatis)
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 11px;border:1px solid #e5e7eb;border-radius:6px;background:#f9fafb;">
                    <div style="min-width:0;font-size:12px;line-height:1.4;">
                        <div style="font-weight:600;color:#111827;">Owner / Admin</div>
                        <div class="font-mono" style="font-size:11px;color:#4b5563;">admin@bintangflorist.local</div>
                        <div class="font-mono" style="font-size:11px;color:#6b7280;">Sandi: admin123</div>
                    </div>
                    <button type="button" class="btn btn-outline btn-xs" onclick="fillAccount('admin@bintangflorist.local', 'admin123')">
                        Gunakan
                    </button>
                </div>

                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 11px;border:1px solid #e5e7eb;border-radius:6px;background:#f9fafb;">
                    <div style="min-width:0;font-size:12px;line-height:1.4;">
                        <div style="font-weight:600;color:#111827;">Kasir &amp; Operator</div>
                        <div class="font-mono" style="font-size:11px;color:#4b5563;">kasir@bintangflorist.local</div>
                        <div class="font-mono" style="font-size:11px;color:#6b7280;">Sandi: kasir123</div>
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
