@if (request()->ajax())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Ruang Owner') — Larisma Laundry</title>
</head>
<body>
    <main class="content">
        @yield('content')
    </main>
</body>
</html>
@else
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b397f">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ruang Owner') — Larisma Laundry</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/logo-larisma.jpg') }}">
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=larisma-theme-v9">
    <link rel="stylesheet" href="{{ asset('roles/owner/owner.css') }}?v=owner-ajax-3">
    <style>
        .modal-bg[hidden] { display: none; }
        .sidebar a.nav { text-decoration: none; }
        .mobile-nav a {
            flex: 1;
            min-width: 0;
            min-height: 44px;
            border: 0;
            background: none;
            color: rgba(224, 242, 254, 0.72);
            font-weight: 500;
            display: grid;
            justify-items: center;
            align-content: center;
            gap: 4px;
            font-size: 8px;
            line-height: 1.15;
            padding: 4px 2px;
            border-radius: 12px;
            text-decoration: none;
            position: relative;
            transition: color 0.16s ease, background-color 0.16s ease, transform 0.12s ease;
        }
        .mobile-nav a:active {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.16);
            transform: scale(0.96);
        }
        .mobile-nav a.active {
            color: #ffffff;
            font-weight: 800;
            background: rgba(255, 255, 255, 0.18);
        }
        .mobile-nav a.active::before {
            content: '';
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 26px;
            height: 3px;
            top: 0;
            border-radius: 0 0 4px 4px;
            background: #ffffff;
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.75);
        }
        .mobile-nav a svg {
            display: block;
            width: 19px;
            height: 19px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $ownerUser = auth()->user();
        $ownerName = (string) ($ownerUser?->nama ?? 'Owner Larisma');
        $ownerUsername = (string) ($ownerUser?->username ?? 'owner');
        $ownerInitials = collect(preg_split('/\s+/', trim($ownerName)) ?: [])
            ->filter()
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'OL';
    @endphp

    <header class="topbar">
        <div class="brand">
            <img class="brand-logo" src="{{ asset('assets/logo-larisma.jpg') }}" alt="Larisma Laundry">
        </div>
        <div class="top-actions">
            <button class="profile profile-trigger" type="button" id="openOwnerProfile" aria-label="Buka profil akun">
                <span class="avatar">{{ $ownerInitials }}</span>
                <span>
                    <span class="profile-name" id="topbarOwnerName">{{ $ownerName }}</span>
                    <span class="profile-role">Owner / Pemilik</span>
                </span>
            </button>

            <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                @csrf
                <button type="submit" class="btn outline" style="padding:8px 10px">Keluar</button>
            </form>
        </div>
    </header>

    <div class="shell role-owner">
        <aside class="sidebar">
            <div class="side-label">Owner / Pemilik</div>

            <a class="nav {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}" href="{{ route('owner.dashboard') }}">
                <span class="ico">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1v-9.5Z"/></svg>
                </span>
                Ringkasan
            </a>

            <a class="nav {{ request()->routeIs('owner.transactions') ? 'active' : '' }}" href="{{ route('owner.transactions') }}">
                <span class="ico">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>
                </span>
                Transaksi
            </a>

            <a class="nav {{ request()->routeIs('owner.expenses') ? 'active' : '' }}" href="{{ route('owner.expenses') }}">
                <span class="ico">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5" width="14" height="14" rx="2"/><circle cx="9.5" cy="12" r="2"/><path d="M5.5 8h.01M13.5 16h.01M20 7v12m-3-3 3 3 3-3"/></svg>
                </span>
                Pengeluaran
            </a>

            <a class="nav {{ request()->routeIs('owner.reports') ? 'active' : '' }}" href="{{ route('owner.reports') }}">
                <span class="ico">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg>
                </span>
                Laporan
            </a>

            <a class="nav {{ request()->routeIs('owner.staff') ? 'active' : '' }}" href="{{ route('owner.staff') }}">
                <span class="ico">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                </span>
                Pegawai
            </a>
        </aside>

        <main class="content">
            @yield('content')
        </main>
    </div>

    <nav class="mobile-nav" aria-label="Navigasi Owner">
        <a class="{{ request()->routeIs('owner.dashboard') ? 'active' : '' }}" href="{{ route('owner.dashboard') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1v-9.5Z"/></svg>
            Ringkasan
        </a>
        <a class="{{ request()->routeIs('owner.transactions') ? 'active' : '' }}" href="{{ route('owner.transactions') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>
            Transaksi
        </a>
        <a class="{{ request()->routeIs('owner.expenses') ? 'active' : '' }}" href="{{ route('owner.expenses') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5" width="14" height="14" rx="2"/><circle cx="9.5" cy="12" r="2"/><path d="M20 7v12m-3-3 3 3 3-3"/></svg>
            Pengeluaran
        </a>
        <a class="{{ request()->routeIs('owner.reports') ? 'active' : '' }}" href="{{ route('owner.reports') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg>
            Laporan
        </a>
        <a class="{{ request()->routeIs('owner.staff') ? 'active' : '' }}" href="{{ route('owner.staff') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
            Pegawai
        </a>
    </nav>

    <div class="modal-bg" id="ownerProfileModal" hidden>
        <section class="modal profile-account-modal" role="dialog" aria-modal="true" aria-labelledby="ownerProfileTitle">
            <div class="modal-head">
                <div>
                    <div class="eyebrow">Larisma Laundry</div>
                    <h3 id="ownerProfileTitle">Akun & keamanan</h3>
                </div>
                <button class="close" type="button" id="closeOwnerProfile" aria-label="Tutup">×</button>
            </div>

            <div class="profile-summary">
                <span class="avatar">{{ $ownerInitials }}</span>
                <div>
                    <strong>{{ $ownerName }}</strong>
                    <small>Owner / Pemilik</small>
                </div>
                <span class="profile-role-badge">Akun aktif</span>
            </div>

            <form id="ownerProfileForm">
                <section class="profile-login-section">
                    <div class="profile-section-heading">
                        <h4>Data login</h4>
                        <span>Identitas masuk akun ini</span>
                    </div>
                    <div class="form-grid profile-fields">
                        <div class="field">
                            <label for="ownerProfileUsername">Username</label>
                            <input id="ownerProfileUsername" value="{{ $ownerUsername }}" autocomplete="username" required>
                        </div>
                        <div class="field">
                            <label for="ownerStoredPasswordLabel">Kata sandi akun</label>
                            <input id="ownerStoredPasswordLabel" value="Tersimpan aman" readonly>
                        </div>
                    </div>
                    <p class="profile-backup-note">Kata sandi tersimpan dalam bentuk hash, jadi tidak dapat ditampilkan kembali.</p>
                </section>

                <section class="profile-change-section">
                    <div class="profile-section-heading">
                        <h4>Ganti data login</h4>
                        <span>Konfirmasi dengan kata sandi saat ini</span>
                    </div>
                    <div class="form-grid">
                        <div class="field wide">
                            <label for="ownerCurrentPassword">Kata sandi saat ini</label>
                            <input id="ownerCurrentPassword" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi saat ini" required>
                        </div>
                        <div class="field">
                            <label for="ownerNewPassword">Kata sandi baru</label>
                            <input id="ownerNewPassword" type="password" autocomplete="new-password" placeholder="Minimal 6 karakter">
                        </div>
                        <div class="field">
                            <label for="ownerConfirmPassword">Ulangi kata sandi baru</label>
                            <input id="ownerConfirmPassword" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi baru">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn primary" id="saveOwnerProfile" type="submit">Simpan perubahan</button>
                    </div>
                </section>
            </form>

            <section class="profile-backup-section">
                <div class="profile-section-heading">
                    <h4>Backup data</h4>
                    <span>Simpan atau pulihkan data laundry</span>
                </div>
                <div class="profile-backup-actions">
                    <a class="btn soft" href="{{ route('backup.export') }}">Unduh backup</a>
                    <button class="btn outline" type="button" id="chooseOwnerBackup">Impor backup</button>
                    <input type="file" id="ownerBackupFile" accept=".json,application/json" hidden>
                </div>
            </section>
        </section>
    </div>

    <div id="ownerToast" class="toast" aria-live="polite"></div>

    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const modal = document.getElementById('ownerProfileModal');
            const openBtn = document.getElementById('openOwnerProfile');
            const closeBtn = document.getElementById('closeOwnerProfile');
            const toastEl = document.getElementById('ownerToast');

            function showToast(message) {
                if (!toastEl) return;
                toastEl.textContent = message;
                toastEl.classList.add('show');
                setTimeout(() => toastEl.classList.remove('show'), 2500);
            }

            if (openBtn && modal) {
                openBtn.addEventListener('click', () => { modal.hidden = false; });
            }
            if (closeBtn && modal) {
                closeBtn.addEventListener('click', () => { modal.hidden = true; });
            }
            if (modal) {
                modal.addEventListener('click', (event) => {
                    if (event.target === modal) modal.hidden = true;
                });
            }

            const profileForm = document.getElementById('ownerProfileForm');
            if (profileForm) {
                profileForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const saveBtn = document.getElementById('saveOwnerProfile');
                    saveBtn.disabled = true;
                    try {
                        const response = await fetch('{{ route('profile.update') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                username: document.getElementById('ownerProfileUsername').value.trim(),
                                current_password: document.getElementById('ownerCurrentPassword').value,
                                new_password: document.getElementById('ownerNewPassword').value,
                                new_password_confirmation: document.getElementById('ownerConfirmPassword').value,
                            }),
                        });
                        const result = await response.json();
                        if (!response.ok) {
                            throw new Error(result.message || 'Data login belum berhasil diperbarui.');
                        }
                        modal.hidden = true;
                        document.getElementById('ownerCurrentPassword').value = '';
                        document.getElementById('ownerNewPassword').value = '';
                        document.getElementById('ownerConfirmPassword').value = '';
                        showToast(result.message || 'Data login diperbarui.');
                    } catch (error) {
                        showToast(error.message || 'Terjadi kesalahan.');
                    } finally {
                        saveBtn.disabled = false;
                    }
                });
            }

            const chooseBackup = document.getElementById('chooseOwnerBackup');
            const backupInput = document.getElementById('ownerBackupFile');
            if (chooseBackup && backupInput) {
                chooseBackup.addEventListener('click', () => backupInput.click());
                backupInput.addEventListener('change', async () => {
                    const file = backupInput.files?.[0];
                    backupInput.value = '';
                    if (!file) return;
                    if (!window.confirm('Impor akan memperbarui data yang memiliki ID sama dan menambahkan data baru. Data lain tidak dihapus. Lanjutkan?')) return;

                    const formData = new FormData();
                    formData.append('backup', file);
                    try {
                        const response = await fetch('{{ route('backup.import') }}', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: formData,
                        });
                        const result = await response.json();
                        if (!response.ok) {
                            throw new Error(result.message || result.errors?.backup?.[0] || 'Backup gagal diimpor.');
                        }
                        modal.hidden = true;
                        window.location.reload();
                    } catch (error) {
                        showToast(error.message || 'File backup tidak bisa dibaca.');
                    }
                });
            }

            let activeNavigation = 0;
            let ownerContentInteraction = 0;
            const ownerPageCache = new Map();
            const ownerPageRequests = new Map();
            const ownerPageCacheTtl = 30000;

            function ownerPageKey(url) {
                const parsed = new URL(url, window.location.href);
                return parsed.pathname + parsed.search;
            }

            function cacheOwnerPage(url, title, contentHtml) {
                ownerPageCache.set(ownerPageKey(url), {
                    url: new URL(url, window.location.href).href,
                    title,
                    contentHtml,
                    cachedAt: Date.now(),
                });
            }

            function fetchOwnerPage(url) {
                const key = ownerPageKey(url);
                if (ownerPageRequests.has(key)) return ownerPageRequests.get(key);

                const request = (async () => {
                    const response = await fetch(url, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'text/html',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!response.ok) throw new Error('Halaman gagal dimuat.');

                    const finalUrl = new URL(response.url, window.location.href);
                    const loginUrl = new URL('{{ route('login') }}', window.location.href);
                    if (finalUrl.pathname === loginUrl.pathname) {
                        return { redirectUrl: finalUrl.href };
                    }

                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const nextContent = page.querySelector('.content');
                    if (!nextContent) throw new Error('Isi halaman Owner tidak ditemukan.');

                    const result = {
                        url: finalUrl.href,
                        title: page.title || document.title,
                        contentHtml: nextContent.innerHTML,
                        cachedAt: Date.now(),
                    };
                    ownerPageCache.set(key, result);
                    return result;
                })();

                ownerPageRequests.set(key, request);
                request.then(
                    () => { if (ownerPageRequests.get(key) === request) ownerPageRequests.delete(key); },
                    () => { if (ownerPageRequests.get(key) === request) ownerPageRequests.delete(key); },
                );
                return request;
            }

            function prefetchOwnerPage(url) {
                const target = new URL(url, window.location.href);
                if (target.origin !== window.location.origin) return Promise.resolve(null);

                const cached = ownerPageCache.get(ownerPageKey(target.href));
                if (cached && Date.now() - cached.cachedAt < ownerPageCacheTtl) return Promise.resolve(cached);
                return fetchOwnerPage(target.href).catch(() => null);
            }

            function syncOwnerNavigation(url) {
                const pathname = new URL(url, window.location.href).pathname;
                document.querySelectorAll('.sidebar a.nav, .mobile-nav a').forEach((link) => {
                    const active = new URL(link.href, window.location.href).pathname === pathname;
                    link.classList.toggle('active', active);
                    if (active) link.setAttribute('aria-current', 'page');
                    else link.removeAttribute('aria-current');
                });
            }

            function toggleOwnerWasher(machine) {
                const stage = machine.closest('.owner-washer-stage');
                if (!stage) return;

                const spinning = stage.classList.toggle('is-spinning');
                machine.setAttribute('aria-pressed', String(spinning));
                machine.setAttribute(
                    'aria-label',
                    spinning ? 'Hentikan putaran cucian' : 'Ketuk untuk memutar cucian'
                );
            }

            document.addEventListener('pointerover', (event) => {
                const machine = event.target.closest('[data-owner-washer-toggle]');
                if (!machine || machine.contains(event.relatedTarget)) return;

                const stage = machine.closest('.owner-washer-stage');
                if (stage) stage.classList.add('is-spinning');
            });

            document.addEventListener('pointerout', (event) => {
                const machine = event.target.closest('[data-owner-washer-toggle]');
                if (!machine || machine.contains(event.relatedTarget)) return;

                const stage = machine.closest('.owner-washer-stage');
                if (stage) stage.classList.remove('is-spinning');
            });

            async function loadOwnerPage(url, { pushState = true } = {}) {
                const content = document.querySelector('.content');
                if (!content) return;

                const navigationId = ++activeNavigation;
                const key = ownerPageKey(url);
                const cached = ownerPageCache.get(key);
                if (cached) {
                    content.innerHTML = cached.contentHtml;
                    document.title = cached.title;
                    if (pushState) history.pushState({ ownerPage: true }, '', cached.url);
                    syncOwnerNavigation(cached.url);

                    initInviteWidget();
                    content.classList.remove('is-loading');
                    content.setAttribute('aria-busy', 'false');

                    if (Date.now() - cached.cachedAt >= ownerPageCacheTtl) {
                        const interactionAtRender = ownerContentInteraction;
                        prefetchOwnerPage(url).then((freshPage) => {
                            if (!freshPage || navigationId !== activeNavigation) return;
                            if (freshPage.redirectUrl) {
                                window.location.assign(freshPage.redirectUrl);
                                return;
                            }
                            if (ownerContentInteraction !== interactionAtRender
                                || ownerPageKey(window.location.href) !== key) return;

                            content.innerHTML = freshPage.contentHtml;
                            document.title = freshPage.title;
                            syncOwnerNavigation(freshPage.url);
                            initInviteWidget();
                        });
                    }
                    return;
                }

                content.classList.add('is-loading');
                content.setAttribute('aria-busy', 'true');

                try {
                    const page = await fetchOwnerPage(url);
                    if (navigationId !== activeNavigation) return;
                    if (page.redirectUrl) {
                        window.location.assign(page.redirectUrl);
                        return;
                    }

                    content.innerHTML = page.contentHtml;
                    document.title = page.title;
                    if (pushState) history.pushState({ ownerPage: true }, '', page.url);
                    syncOwnerNavigation(page.url);
                    initInviteWidget();
                } catch (error) {
                    if (navigationId !== activeNavigation) return;
                    window.location.assign(url);
                } finally {
                    if (navigationId === activeNavigation) {
                        content.classList.remove('is-loading');
                        content.setAttribute('aria-busy', 'false');
                    }
                }
            }

            document.addEventListener('click', (event) => {
                if (event.target.closest('.content')) ownerContentInteraction++;
                const link = event.target.closest('.sidebar a.nav, .mobile-nav a, .content .range-controls a');
                if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

                const url = new URL(link.href, window.location.href);
                if (url.origin !== window.location.origin || link.target || link.hasAttribute('download')) return;

                event.preventDefault();
                loadOwnerPage(url.href);
            });

            function prefetchOwnerLink(event) {
                const link = event.target.closest('.sidebar a.nav, .mobile-nav a');
                if (link) prefetchOwnerPage(link.href);
            }

            document.addEventListener('pointerover', prefetchOwnerLink);
            document.addEventListener('focusin', prefetchOwnerLink);

            document.addEventListener('submit', (event) => {
                const form = event.target.closest('.content form.range-controls');
                if (!form || form.method.toUpperCase() !== 'GET') return;

                ownerContentInteraction++;
                event.preventDefault();
                const url = new URL(form.action, window.location.href);
                for (const [name, value] of new FormData(form)) {
                    url.searchParams.delete(name);
                    if (value !== '') url.searchParams.append(name, value);
                }
                loadOwnerPage(url.href);
            });

            window.addEventListener('popstate', () => {
                loadOwnerPage(window.location.href, { pushState: false });
            });

            document.addEventListener('input', (event) => {
                if (event.target.closest('.content')) ownerContentInteraction++;
            });

            document.addEventListener('change', (event) => {
                if (event.target.closest('.content')) ownerContentInteraction++;
            });

            const initialContent = document.querySelector('.content');
            if (initialContent) {
                cacheOwnerPage(window.location.href, document.title, initialContent.innerHTML);
            }

            function warmOwnerNavigation() {
                const currentPath = new URL(window.location.href).pathname;
                const links = [...document.querySelectorAll('.sidebar a.nav')]
                    .filter((link) => new URL(link.href, window.location.href).pathname !== currentPath)
                    .sort((a, b) => {
                        const pathA = new URL(a.href, window.location.href).pathname;
                        const pathB = new URL(b.href, window.location.href).pathname;
                        const priority = (path) => path.endsWith('/owner/transaksi') ? 0 : 1;
                        return priority(pathA) - priority(pathB);
                    });

                const warmNext = async (index = 0) => {
                    if (index >= links.length) return;
                    await prefetchOwnerPage(links[index].href);
                    warmNext(index + 1);
                };

                setTimeout(() => warmNext(), 100);
            }

            warmOwnerNavigation();

            let inviteTimer = null;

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
                if (!codeEl || !timerEl) return false;

                const now = Date.now();
                const remainingMs = 60000 - (now % 60000);
                const seconds = Math.ceil(remainingMs / 1000);
                const mm = String(Math.floor(seconds / 60)).padStart(2, '0');
                const ss = String(seconds % 60).padStart(2, '0');

                codeEl.textContent = inviteCodeAt(now);
                timerEl.textContent = 'Kode berganti dalam ' + mm + ':' + ss + ' · minta kode terbaru setelah berganti.';

                const ringEl = document.getElementById('inviteRingProgress');
                const ringSecondsEl = document.getElementById('inviteRingSeconds');
                if (ringEl) ringEl.style.strokeDashoffset = (270.18 * (1 - remainingMs / 60000)).toFixed(2);
                if (ringSecondsEl) ringSecondsEl.textContent = seconds;
                return true;
            }

            function initInviteWidget() {
                if (inviteTimer) {
                    clearInterval(inviteTimer);
                    inviteTimer = null;
                }

                if (!updateInviteWidget()) return;
                inviteTimer = setInterval(updateInviteWidget, 250);

                const copyBtn = document.getElementById('copyCode');
                if (!copyBtn) return;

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

            initInviteWidget();
        })();
    </script>
    @stack('scripts')
</body>
</html>
@endif
