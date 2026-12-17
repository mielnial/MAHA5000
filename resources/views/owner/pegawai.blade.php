@extends('owner.layout.owner')

@section('title', 'Akun Pegawai')

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">Larisma · Ruang Pemilik</div>
            <h1>Akun pegawai</h1>
            <p>Kelola akun pegawai. Bagian depan atau belakang dipilih saat pegawai masuk.</p>
        </div>
    </div>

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

    <article class="card invite-card">
        <div>
            <div class="eyebrow" style="color:#d5e7ff">Kode undangan aktif</div>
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

    <div class="notice" style="margin:14px 0">
        Gunakan satu akun pegawai; pilih ruang kerja yang sesuai setelah username dan kata sandi berhasil diverifikasi.
    </div>

    <div class="grid stats">
        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Total akun pegawai</span>
                <span class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                </span>
            </div>
            <div class="stat-value">{{ $totalPegawai }}</div>
            <div class="stat-foot">Akun terdaftar di sistem</div>
        </article>

        <article class="card stat cash-positive">
            <div class="stat-top">
                <span class="stat-label">Akun aktif</span>
                <span class="stat-icon green" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16.5 9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <div class="stat-value">{{ $pegawaiAktif }}</div>
            <div class="stat-foot">Dapat masuk ke ruang kerja</div>
        </article>

        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Akun nonaktif</span>
                <span class="stat-icon red" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="stat-value">{{ $totalPegawai - $pegawaiAktif }}</div>
            <div class="stat-foot">Akses login dibatasi</div>
        </article>
    </div>

    <article class="card panel">
        <div class="panel-head">
            <div>
                <h3>Pegawai terdaftar</h3>
                <p>{{ $totalPegawai }} akun pegawai</p>
            </div>
        </div>

        @if ($pegawaiList->isEmpty())
            <p class="empty">Belum ada akun pegawai yang didaftarkan.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Status akun</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pegawaiList as $pegawai)
                            @php
                                $initials = collect(preg_split('/\s+/', trim((string) $pegawai->nama)) ?: [])
                                    ->filter()
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->take(2)
                                    ->implode('') ?: 'PG';
                            @endphp
                            <tr>
                                <td data-label="Nama">
                                    <div class="customer">
                                        <span class="customer-badge">{{ $initials }}</span>
                                        <span>
                                            {{ $pegawai->nama }}<br>
                                            <span class="tiny muted">ID #{{ $pegawai->id_pegawai }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td data-label="Username">{{ $pegawai->username }}</td>
                                <td data-label="Status akun">
                                    @if ($pegawai->status_aktif)
                                        <span class="status ready">Aktif</span>
                                    @else
                                        <span class="status unpaid">Nonaktif</span>
                                    @endif
                                </td>
                                <td data-label="Aksi">
                                    <form
                                        action="{{ route('owner.staff.toggle-status', $pegawai->id_pegawai) }}"
                                        method="POST"
                                        onsubmit="return confirm('{{ $pegawai->status_aktif ? 'Nonaktifkan akses ' . e($pegawai->nama) . '?' : 'Aktifkan kembali akun ' . e($pegawai->nama) . '?' }}')"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-btn">
                                            {{ $pegawai->status_aktif ? 'Nonaktifkan akun' : 'Aktifkan akun' }}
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
@endsection

@push('scripts')
    <script>
        (function () {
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
        })();
    </script>
@endpush