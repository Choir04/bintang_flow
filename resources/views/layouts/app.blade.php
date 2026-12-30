<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Kasir & Pembukuan') — {{ $globalStoreSetting?->store_name ?? 'Bintang Florist & Digital Printing' }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
@php
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
@endphp
<div class="app-shell">
    <div class="sidebar-backdrop no-print" id="sidebarBackdrop" onclick="toggleSidebar(false)"></div>

    <aside class="sidebar no-print" id="appSidebar" aria-label="Navigasi Utama">
        <a href="{{ route('orders.index') }}" class="sidebar-brand">
            <x-logo :size="36" />
            <div style="min-width:0;">
                <div class="sidebar-brand-name">Bintang Florist</div>
                <div class="sidebar-brand-sub">Digital Printing &amp; Kasir</div>
            </div>
        </a>

        <nav class="sidebar-nav">
            <div class="nav-section">Operasional</div>
            <a href="{{ route('orders.index') }}" class="sidebar-link {{ request()->routeIs('orders.index', 'orders.receipt') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
                <span>Transaksi &amp; Antrean</span>
            </a>
            <a href="{{ route('orders.create') }}" class="sidebar-link {{ request()->routeIs('orders.create') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
                <span>Catat Pesanan Baru</span>
            </a>

            <div class="nav-section">Keuangan Harian</div>
            <a href="{{ route('expenses.index') }}" class="sidebar-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18M17 7.5c0-1.9-2.2-3.5-5-3.5s-5 1.6-5 3.5c0 4 10 2.5 10 6.5 0 1.9-2.2 3.5-5 3.5s-5-1.6-5-3.5"/></svg>
                <span>Uang Keluar</span>
            </a>
            <a href="{{ route('daily-cashes.index') }}" class="sidebar-link {{ request()->routeIs('daily-cashes.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg>
                <span>Kas Harian Kantor</span>
            </a>

            @if($user->isAdmin())
                <div class="nav-section">Administrasi</div>
                <a href="{{ route('admin.rekap') }}" class="sidebar-link {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 5-6"/></svg>
                    <span>Rekap &amp; Pengaturan</span>
                </a>
            @endif
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="user-avatar">{{ $initials ?: 'U' }}</div>
                <div style="min-width:0;">
                    <div class="sidebar-user-name">{{ $user->name }}</div>
                    <div class="sidebar-user-role">{{ $user->roleLabel() }}</div>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-sidebar-logout">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="main-col">
        <header class="topbar no-print">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" aria-label="Buka menu" onclick="toggleSidebar(true)">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="topbar-crumb">
                    <span>{{ $globalStoreSetting?->store_name ?? 'Bintang Florist & Digital Printing' }}</span>
                    <span style="color:#d1d5db;">/</span>
                    <strong>@yield('title', 'Dashboard')</strong>
                </div>
            </div>
            <div class="topbar-right">
                @if($globalStoreSetting?->address || $globalStoreSetting?->phone)
                    <div class="store-meta-pill">
                        @if($globalStoreSetting?->phone)
                            <span>{{ $globalStoreSetting->phone }}</span>
                        @endif
                        @if($globalStoreSetting?->address && $globalStoreSetting?->phone)
                            <span style="color:#d1d5db;">|</span>
                        @endif
                        @if($globalStoreSetting?->address)
                            <span>{{ \Illuminate\Support\Str::limit($globalStoreSetting->address, 36) }}</span>
                        @endif
                    </div>
                @endif
                <span class="date-chip tabular">{{ now()->translatedFormat('d M Y') }}</span>
            </div>
        </header>

        <main class="content">
            @if(session('status'))
                <div class="alert alert-success no-print">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger no-print">
                    <strong>Terdapat kesalahan:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@else
    <main class="content">
        @yield('content')
    </main>
@endauth

<script>
function toggleSidebar(open) {
    const sb = document.getElementById('appSidebar');
    const bd = document.getElementById('sidebarBackdrop');
    if (!sb || !bd) return;
    sb.classList.toggle('open', open);
    bd.classList.toggle('open', open);
}

(function initRupiahPreviews() {
    function formatInput(input) {
        const targetId = input.dataset.rpPreview;
        const el = document.getElementById(targetId);
        if (!el) return;
        const raw = Number(input.value);
        if (input.value === '' || Number.isNaN(raw)) {
            el.textContent = '';
            return;
        }
        el.textContent = '= Rp ' + Math.round(raw).toLocaleString('id-ID');
    }

    document.querySelectorAll('input[data-rp-preview]').forEach((input) => {
        formatInput(input);
        input.addEventListener('input', () => formatInput(input));
        input.addEventListener('change', () => formatInput(input));
    });
    window.refreshRupiahPreview = formatInput;
})();
</script>
@stack('scripts')
</body>
</html>
