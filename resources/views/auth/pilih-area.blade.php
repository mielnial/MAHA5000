<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#092f72">
    <title>Pilih bagian kerja — Larisma Laundry</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body>
    <main class="login-wrap">
        <section class="login-art">
            <div class="brand">
                <img class="brand-logo" src="{{ asset('assets/logo-larisma.jpg') }}" alt="Logo Larisma Laundry">
            </div>
            <div class="login-story">
                <div class="eyebrow" style="color:#d4e7ff">Laundry, terasa lebih teratur</div>
                <h1>Setiap helai,<br><i>tercatat rapi.</i></h1>
                <p>Ruang kerja untuk menerima pesanan, mengelola proses laundry, dan melihat catatan usaha.</p>
                <div class="shapes"><i class="shape"></i><i class="shape"></i><i class="shape"></i></div>
            </div>
            <span class="tiny" style="color:#b9d4f3">LARISMA LAUNDRY · SARIJADI</span>
        </section>

        <section class="login-panel">
            <div class="login-form">
                <div class="eyebrow">Selamat datang</div>
                <h2>Masuk ke ruang kerja</h2>
                <p>Masukkan akun. Setelah berhasil, pegawai memilih bagian kerja untuk sesi ini.</p>
                <div class="login-fields">
                    <div class="field"><label>Username</label><input placeholder="Username" disabled></div>
                    <div class="field"><label>Kata sandi</label><input placeholder="Kata sandi" disabled></div>
                </div>
                <button class="btn primary" type="button" disabled>Masuk</button>
                <div class="demo-roles">
                    <button type="button" disabled><strong>Demo Pegawai</strong>Pilih depan atau belakang setelah masuk</button>
                    <button type="button" disabled><strong>Demo Owner</strong>Ringkasan dan laporan</button>
                </div>
                <button class="register" type="button" disabled>Buat akun pegawai</button>
                <div class="tiny muted" style="margin-top:15px">Larisma Laundry · Ruang kerja pegawai</div>
            </div>
        </section>
    </main>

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
