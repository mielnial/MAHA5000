<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pegawai Owner</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
    <link rel="stylesheet" href="{{ asset('roles/owner/owner.css') }}">
</head>
<body>
    <main class="content">
        <header class="page-head">
            <p>Ruang Owner</p>
            <h1>Akun Pegawai & Kode Undangan</h1>
            <p>Kelola akses pegawai dan bagikan kode pendaftaran aktif.</p>
            <a class="btn soft" href="{{ route('owner.dashboard') }}">Kembali ke ringkasan</a>
        </header>

        @if (session('status'))
            <div class="callout" role="status">
                <div>
                    <strong>Berhasil</strong>
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="cash-alert-banner" role="alert">
                <span class="cash-alert-symbol">!</span>
                <div>
                    <strong>Aksi ditolak</strong>
                    <p>{{ $errors->first() }}</p>
                </div>
            </div>
        @endif

        <section aria-labelledby="invite-title" style="margin-bottom: 16px;">
            <article class="card invite-card">
                <div>
                    <div class="eyebrow" style="color:#d5e7ff" id="invite-title">Kode undangan aktif</div>
                    <div class="invite-code" id="inviteCode">{{ $inviteCode }}</div>
                    <p id="inviteCountdown">Kode berubah otomatis setiap 60 detik.</p>
                    <div class="invite-actions">
                        <button class="btn white-btn" type="button" id="copyCode">Salin kode</button>
                    </div>
                </div>
                <div class="invite-illustration invite-timer-wrap">
                    <div class="invite-countdown-ring" role="img" aria-label="Hitung mundur pergantian kode">
                        <svg class="invite-countdown-svg" viewBox="0 0 100 100" aria-hidden="true">
                            <circle class="invite-ring-track" cx="50" cy="50" r="43"></circle>
                            <circle class="invite-ring-progress" id="inviteRingProgress" cx="50" cy="50" r="43" style="stroke-dashoffset:0"></circle>
                        </svg>
                        <div class="invite-ring-center">
                            <strong class="invite-ring-value" id="inviteRingSeconds">60</strong>
                            <small>detik</small>
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <section aria-labelledby="daftar-pegawai-title">
            <div class="grid stats">
                <article class="stat">
                    <p class="stat-label">Total Akun Pegawai</p>
                    <p class="stat-value">{{ $totalPegawai }}</p>
                </article>
                <article class="stat cash-positive">
                    <p class="stat-label">Akun Aktif</p>
                    <p class="stat-value">{{ $pegawaiAktif }}</p>
                </article>
                <article class="stat">
                    <p class="stat-label">Akun Nonaktif</p>
                    <p class="stat-value">{{ $totalPegawai - $pegawaiAktif }}</p>
                </article>
            </div>

            <article class="card panel">
                <div class="panel-head">
                    <div>
                        <h2 id="daftar-pegawai-title" style="margin:0; font:700 14px Manrope;">Pegawai Terdaftar</h2>
                        <p>Akun yang dinonaktifkan tidak dapat masuk ke aplikasi.</p>
                    </div>
                </div>

                @if ($pegawaiList->isEmpty())
                    <p>Belum ada akun pegawai yang didaftarkan.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama</th>
                                    <th>Username</th>
                                    <th>Status Akun</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pegawaiList as $pegawai)
                                    <tr>
                                        <td>{{ $pegawai->id_pegawai }}</td>
                                        <td>{{ $pegawai->nama }}</td>
                                        <td>{{ $pegawai->username }}</td>
                                        <td>
                                            @if ($pegawai->status_aktif)
                                                <span class="status ready">Aktif</span>
                                            @else
                                                <span class="status unpaid">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td>
                                            <form
                                                action="{{ route('owner.staff.toggle-status', $pegawai->id_pegawai) }}"
                                                method="POST"
                                                onsubmit="return confirm('{{ $pegawai->status_aktif ? 'Nonaktifkan akses ' . e($pegawai->nama) . '?' : 'Aktifkan kembali akun ' . e($pegawai->nama) . '?' }}')"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn soft">
                                                    {{ $pegawai->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </article>
        </section>
    </main>

    <script>
        function inviteCodeAt(time = Date.now()) {
            let hash = 2166136261;
            const seed = 'larisma-' + Math.floor(time / 60000);
            for (let i = 0; i < seed.length; i++) {
                hash ^= seed.charCodeAt(i);
                hash = Math.imul(hash, 16777619);
            }
            return String((hash >>> 0) % 1000000).padStart(6, '0');
        }

        function updateInviteWidget() {
            const codeEl = document.getElementById('inviteCode');
            const timerEl = document.getElementById('inviteCountdown');
            const ringEl = document.getElementById('inviteRingProgress');
            const ringSecondsEl = document.getElementById('inviteRingSeconds');
            if (!codeEl || !timerEl) return;

            const now = Date.now();
            const remainingMs = 60000 - (now % 60000);
            const seconds = Math.ceil(remainingMs / 1000);
            const ss = String(seconds % 60).padStart(2, '0');
            const mm = String(Math.floor(seconds / 60)).padStart(2, '0');

            codeEl.textContent = inviteCodeAt(now);
            timerEl.textContent = 'Kode berganti dalam ' + mm + ':' + ss + ' · minta kode terbaru setelah berganti.';
            if (ringEl) {
                ringEl.style.strokeDashoffset = (270.18 * (1 - remainingMs / 60000)).toFixed(2);
            }
            if (ringSecondsEl) {
                ringSecondsEl.textContent = seconds;
            }
        }

        updateInviteWidget();
        setInterval(updateInviteWidget, 250);

        const copyBtn = document.getElementById('copyCode');
        if (copyBtn) {
            copyBtn.addEventListener('click', async () => {
                const code = inviteCodeAt();
                document.getElementById('inviteCode').textContent = code;
                try {
                    await navigator.clipboard.writeText(code);
                    copyBtn.textContent = 'Tersalin!';
                    setTimeout(() => { copyBtn.textContent = 'Salin kode'; }, 1500);
                } catch {
                    prompt('Salin kode undangan ini:', code);
                }
            });
        }
    </script>
</body>
</html>