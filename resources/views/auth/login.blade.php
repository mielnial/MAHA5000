<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1e3a8a">
    <title>Masuk — Larisma Laundry</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/logo-larisma.jpg') }}">
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=larisma-theme-v4">
</head>
<body class="login-page">
    @php
        $showRegister = $errors->register->any();
    @endphp

    <section class="lkn-stage">
        <header class="lkn-topbar">
            <div class="lkn-id">
                <div class="brand">
                    <img
                        class="brand-logo"
                        src="{{ asset('assets/logo-larisma.jpg') }}"
                        alt="Logo Larisma Laundry"
                    >
                </div>
                <div>
                    <strong>Larisma Laundry</strong>
                    <span>Sarijadi · Ruang Kerja</span>
                </div>
            </div>
        </header>

        <main class="lkn-workbench">
            <div class="lkn-basket-side">
                <div class="lkn-illustration" aria-hidden="true">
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
                <div class="lkn-fabric-tabs" role="tablist" aria-label="Pilih mode akses">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $showRegister ? 'false' : 'true' }}"
                        class="lkn-fabric-tag {{ $showRegister ? '' : 'active' }}"
                        id="tabMasuk"
                    >
                        <span class="lkn-pin" aria-hidden="true"></span>
                        <span class="lkn-tag-text">Masuk Akun</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $showRegister ? 'true' : 'false' }}"
                        class="lkn-fabric-tag {{ $showRegister ? 'active' : '' }}"
                        id="tabDaftar"
                    >
                        <span class="lkn-pin" aria-hidden="true"></span>
                        <span class="lkn-tag-text">Daftar Pegawai</span>
                    </button>
                </div>

                <div class="lkn-receipt">
                    <div class="lkn-zig-top" aria-hidden="true"></div>
                    <div class="lkn-receipt-body">
                        <div class="lkn-receipt-head">
                            <strong>NOTA AKSES STAF</strong>
                            <span>LARISMA · SARIJADI</span>
                        </div>
                        <hr class="lkn-dash">

                        <form class="lkn-form" id="loginForm" method="POST" action="{{ route('login.store') }}" @if ($showRegister) hidden @endif>
                            @csrf
                            <div class="lkn-form-intro">
                                <h2>Masuk ke ruang kerja</h2>
                                <p>Masukkan username dan kata sandi akun kamu.</p>
                            </div>

                            @if ($errors->any())
                                <div class="login-error" role="alert">{{ $errors->first() }}</div>
                            @endif
                            @if (session('status'))
                                <div class="login-status" role="status">{{ session('status') }}</div>
                            @endif

                            <div class="lkn-fields">
                                <div class="field">
                                    <label for="username">Username</label>
                                    <input
                                        id="username"
                                        name="username"
                                        type="text"
                                        value="{{ old('username', request()->cookie('larisma_saved_username', '')) }}"
                                        autocomplete="username"
                                        autocapitalize="none"
                                        placeholder="Masukkan username"
                                        required
                                        autofocus
                                    >
                                </div>

                                <div class="field">
                                    <label for="password">Kata sandi</label>
                                    <div class="pw-field">
                                        <input
                                            id="password"
                                            name="password"
                                            type="password"
                                            autocomplete="current-password"
                                            placeholder="Masukkan kata sandi"
                                            required
                                        >
                                        <button type="button" class="pw-toggle" id="toggleLoginPw" aria-label="Tampilkan kata sandi" aria-pressed="false">Lihat</button>
                                    </div>
                                </div>
                            </div>

                            <label class="login-remember" for="remember">
                                <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                                <span>Ingat perangkat ini</span>
                            </label>

                            <button class="btn primary lkn-submit" type="submit">Buka Ruang Kerja</button>
                        </form>

                        <form class="lkn-form" id="regInlineForm" method="POST" action="{{ route('register.store') }}" @if (!$showRegister) hidden @endif>
                            @csrf
                            <div class="lkn-form-intro">
                                <h2>Buat Akun Pegawai</h2>
                                <p>Minta kode undangan aktif (6 digit) dari owner.</p>
                            </div>

                            @if ($errors->register->any())
                                <div class="login-error" role="alert">{{ $errors->register->first() }}</div>
                            @endif

                            <div class="lkn-fields">
                                <div class="field">
                                    <label for="registerName">Nama pegawai</label>
                                    <input id="registerName" name="nama" value="{{ old('nama') }}" maxlength="100" placeholder="Nama lengkap" required>
                                </div>
                                <div class="field">
                                    <label for="registerUsername">Username</label>
                                    <input id="registerUsername" name="username" value="{{ old('username') }}" maxlength="50" autocomplete="username" autocapitalize="none" placeholder="nama.pegawai" required>
                                </div>
                                <div class="field">
                                    <label for="registerArea">Bagian kerja</label>
                                    <select id="registerArea" name="area_kerja" required>
                                        <option value="" disabled @selected(! old('area_kerja'))>Pilih bagian kerja</option>
                                        <option value="front" @selected(old('area_kerja') === 'front')>Pegawai bagian depan</option>
                                        <option value="back" @selected(old('area_kerja') === 'back')>Pegawai bagian belakang</option>
                                    </select>
                                </div>
                                <div class="lkn-field-pair">
                                    <div class="field">
                                        <label for="registerPassword">Kata sandi</label>
                                        <input id="registerPassword" type="password" name="password" minlength="6" autocomplete="new-password" placeholder="Min. 6 karakter" required>
                                    </div>
                                    <div class="field">
                                        <label for="registerPasswordConfirm">Ulangi kata sandi</label>
                                        <input id="registerPasswordConfirm" type="password" name="password_confirmation" minlength="6" autocomplete="new-password" placeholder="Ulangi sandi" required>
                                    </div>
                                </div>
                                <div class="field">
                                    <label for="registerInvite">Kode undangan</label>
                                    <input id="registerInvite" name="kode_undangan" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="6 digit · berlaku 60 detik" value="{{ old('kode_undangan') }}" required>
                                </div>
                            </div>

                            <button class="btn primary lkn-submit" type="submit">Buat Akun Pegawai</button>
                        </form>

                        <hr class="lkn-dash">
                        <div class="lkn-receipt-foot">
                            <span>Larisma Laundry · Sarijadi</span>
                            <span>Akses Pegawai &amp; Owner</span>
                        </div>
                    </div>
                    <div class="lkn-zig-bottom" aria-hidden="true"></div>
                </div>
            </div>
        </main>
    </section>

    <script>
        const tabMasuk = document.getElementById('tabMasuk');
        const tabDaftar = document.getElementById('tabDaftar');
        const loginForm = document.getElementById('loginForm');
        const regForm = document.getElementById('regInlineForm');

        tabMasuk.addEventListener('click', () => {
            tabMasuk.classList.add('active');
            tabMasuk.setAttribute('aria-selected', 'true');
            tabDaftar.classList.remove('active');
            tabDaftar.setAttribute('aria-selected', 'false');
            loginForm.hidden = false;
            regForm.hidden = true;
        });

        tabDaftar.addEventListener('click', () => {
            tabDaftar.classList.add('active');
            tabDaftar.setAttribute('aria-selected', 'true');
            tabMasuk.classList.remove('active');
            tabMasuk.setAttribute('aria-selected', 'false');
            regForm.hidden = false;
            loginForm.hidden = true;
        });

        const pwInput = document.getElementById('password');
        const pwToggle = document.getElementById('toggleLoginPw');
        pwToggle.addEventListener('click', () => {
            const show = pwInput.type === 'password';
            pwInput.type = show ? 'text' : 'password';
            pwToggle.textContent = show ? 'Tutup' : 'Lihat';
            pwToggle.setAttribute('aria-pressed', String(show));
            pwToggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    </script>
</body>
</html>
