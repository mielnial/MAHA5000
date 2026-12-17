<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1e3a8a">
    <title>Pilih bagian kerja — Larisma Laundry</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/logo-larisma.jpg') }}">
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=larisma-theme-v4">
</head>
<body class="login-page">
    <section class="lkn-stage">
        <header class="lkn-topbar">
            <div class="lkn-id">
                <div class="brand">
                    <img class="brand-logo" src="{{ asset('assets/logo-larisma.jpg') }}" alt="Logo Larisma Laundry">
                </div>
                <div>
                    <strong>Larisma Laundry</strong>
                    <span>Sarijadi · Pilih Area Kerja</span>
                </div>
            </div>
        </header>

        <main class="lkn-workbench" aria-hidden="true">
            <div class="lkn-basket-side">
                <div class="lkn-illustration">
                    <svg class="lkn-hanger-svg" viewBox="0 0 320 260" width="320" height="260" fill="none">
                        <path d="M16 40H304" stroke="#1e3a8a" stroke-width="2.5" stroke-linecap="round"/>
                        <rect x="64" y="28" width="12" height="22" rx="3" fill="#f97316" stroke="#0f294a" stroke-width="2"/>
                        <path d="M160 40c0-11 14-14 14-4 0 6-14 8-14 16" stroke="#0f294a" stroke-width="3" stroke-linecap="round"/>
                        <path d="M160 52 98 88a6 6 0 0 0 3 11h118a6 6 0 0 0 3-11L160 52Z" fill="#e0f2fe" stroke="#1e3a8a" stroke-width="3" stroke-linejoin="round"/>
                        <path d="M118 82 160 72l42 10 20 34-20 12-10-16v58h-64v-58l-10 16-20-12 20-34Z" fill="#ffffff" stroke="#1e3a8a" stroke-width="2.5" stroke-linejoin="round"/>
                        <path d="M148 75l12 16 12-16" stroke="#f97316" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M70 164h180l-18 72a12 12 0 0 1-12 9H100a12 12 0 0 1-12-9l-18-72Z" fill="#fff8e8" stroke="#1e3a8a" stroke-width="3" stroke-linejoin="round"/>
                        <rect x="62" y="152" width="196" height="14" rx="7" fill="#1d4ed8" stroke="#0f294a" stroke-width="2.5"/>
                        <path d="M104 182l8 46M140 182l4 46M180 182l-4 46M216 182l-8 46" stroke="#cbd5e1" stroke-width="2.5" stroke-linecap="round"/>
                        <path d="M84 196h152M90 216h140" stroke="#cbd5e1" stroke-width="2.5" stroke-linecap="round"/>
                        <path d="M98 152c8-18 32-22 46-8 14-12 42-10 52 8" fill="#cffafe" stroke="#0891b2" stroke-width="2.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="lkn-copy">
                    <h1>Catatan rapi dari keranjang ke nota.</h1>
                    <p>Masuk ke ruang kerja untuk mencatat cucian masuk, memantau proses, dan melihat laporan usaha.</p>
                </div>
            </div>

            <div class="lkn-receipt-wrap">
                <div class="lkn-fabric-tabs">
                    <div class="lkn-fabric-tag active">
                        <span class="lkn-pin"></span>
                        <span class="lkn-tag-text">Masuk Akun</span>
                    </div>
                    <div class="lkn-fabric-tag">
                        <span class="lkn-pin"></span>
                        <span class="lkn-tag-text">Daftar Pegawai</span>
                    </div>
                </div>
                <div class="lkn-receipt">
                    <div class="lkn-zig-top"></div>
                    <div class="lkn-receipt-body">
                        <div class="lkn-receipt-head">
                            <strong>NOTA AKSES STAF</strong>
                            <span>LARISMA · SARIJADI</span>
                        </div>
                        <hr class="lkn-dash">
                        <div class="lkn-form-intro">
                            <h2>Akun terverifikasi</h2>
                            <p>Pilih area kerja untuk sesi sekarang.</p>
                        </div>
                        <div class="profile-summary" style="margin:12px 0">
                            <span class="avatar">{{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}</span>
                            <div>
                                <strong>{{ auth()->user()->nama }}</strong>
                                <small>{{ auth()->user()->username }}</small>
                            </div>
                            <span class="profile-role-badge">Akun aktif</span>
                        </div>
                        <hr class="lkn-dash">
                        <div class="lkn-receipt-foot">
                            <span>Larisma Laundry · Sarijadi</span>
                            <span>Akses Pegawai &amp; Owner</span>
                        </div>
                    </div>
                    <div class="lkn-zig-bottom"></div>
                </div>
            </div>
        </main>
    </section>

    <div class="modal-bg" role="presentation">
        <section class="modal" role="dialog" aria-modal="true" aria-labelledby="work-area-title">
            <div class="modal-head">
                <div>
                    <div class="eyebrow">Larisma Laundry</div>
                    <h3 id="work-area-title">Pilih bagian kerja</h3>
                </div>
                <form method="POST" action="{{ route('logout') }}" id="logoutForm">
                    @csrf
                    <button class="btn outline" type="submit" aria-label="Keluar">×</button>
                </form>
            </div>
            <p class="muted" style="font-size:12px;margin:0 0 14px">
                Halo {{ auth()->user()->nama }}, mau masuk ke bagian mana untuk sesi ini?
            </p>
            @if ($errors->any())
                <div role="alert" style="color:#bd4238; margin-bottom:12px;">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('work-area.store') }}">
                @csrf
                <div class="role-choice">
                    <button type="submit" name="work_area" value="front">
                        <span class="role-choice-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M4 10h16v10H4z"/><path d="M7 10V6h10v4M9 13h6v3H9zM7 20v-2h10"/></svg>
                        </span>
                        <span><strong>Bagian depan</strong><small>Pesanan dan kasir</small></span>
                        <span class="role-choice-arrow" aria-hidden="true">›</span>
                    </button>
                    <button type="submit" name="work_area" value="back">
                        <span class="role-choice-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="5" y="2.5" width="14" height="19" rx="3"/><circle cx="12" cy="13" r="4.5"/><path d="M8 6h.01M11 6h.01"/></svg>
                        </span>
                        <span><strong>Bagian belakang</strong><small>Operasional dan stok</small></span>
                        <span class="role-choice-arrow" aria-hidden="true">›</span>
                    </button>
                </div>
            </form>
        </section>
    </div>
</body>
</html>
