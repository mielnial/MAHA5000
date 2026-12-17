const app = document.querySelector('#app');
const fmt = n => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n) || 0);
function assetUrl(path) { const base = window.LarismaLaravel?.assetBase; return base ? new URL(path, base).toString() : path; }
const MIN_KG = 2; // sesuai ketentuan Larisma Laundry: kiloan minimal 2 kg
function serviceGroupArtwork(group) {
    return group === 'Kiloan'
        ? '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true"><rect x="5" y="2.5" width="14" height="19" rx="3" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="13" r="4.5" stroke="currentColor" stroke-width="1.8"/><path d="M8 6h.01M11 6h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>'
        : '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true"><path d="m8 4 4 2 4-2 4 3-2 4v10H6V11L4 7l4-3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m8 4 1.5 5h5L16 4M8 14h8" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
}
function orderItems(o) { return o.items && o.items.length ? o.items : [{ service: o.service, unit: 'kg', qty: o.weight, rate: o.weight ? Math.round(o.total / o.weight) : o.total, subtotal: o.total }] }
function qtyText(i) { return i.qty + ' ' + i.unit }
function itemsSummary(o) { return orderItems(o).map(i => esc(i.service) + ' · ' + qtyText(i)).join('<br>') }
const todayISO = () => { let d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0') };
const initialState = {
    user: null,
    view: 'home',
    mode: 'kasir',
    filter: 'Semua',
    staff: [],
    frontOrders: [],
    backOrders: [],
    stock: [],
    expenses: [],
    movements: [],
    stockCatalogVersion: 3,
};
let state;
try { state = JSON.parse(localStorage.getItem('larisma_ui')) || structuredClone(initialState) } catch { state = structuredClone(initialState) }
const laravelContext = window.LarismaLaravel || null;
state.user = laravelContext?.user ? structuredClone(laravelContext.user) : null;
state.view ||= 'home'; state.mode ||= 'kasir'; state.filter ||= 'Semua';
if (state.user) {
    state.view = laravelContext.initialView || 'home';
    state.mode = state.user.role === 'back' ? 'back' : state.user.role === 'owner' ? 'owner' : 'kasir';
}
state.staff = Array.isArray(state.staff) ? state.staff : [];
state.frontOrders = Array.isArray(state.frontOrders) ? state.frontOrders : [];
state.backOrders = Array.isArray(state.backOrders) ? state.backOrders : [];
state.stock = Array.isArray(state.stock) ? state.stock : [];
state.expenses = Array.isArray(state.expenses) ? state.expenses : [];
state.movements = Array.isArray(state.movements) ? state.movements : [];
state.rangeFrom ||= todayISO().slice(0, 8) + '01'; state.rangeTo ||= todayISO();
function save() { localStorage.setItem('larisma_ui', JSON.stringify(state)) } function esc(s) { return String(s || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])) } function initials(s) { return (s || 'LR').split(' ').map(x => x[0]).slice(0, 2).join('').toUpperCase() }
function notify(s) { let t = document.querySelector('#toast'); t.textContent = s; t.classList.add('show'); setTimeout(() => t.classList.remove('show'), 2300) }
function logo() { return '<div class="brand"><img class="brand-logo" src="' + assetUrl('assets/logo-larisma.jpg') + '" alt="Larisma Laundry"></div>' }
function enter(role, name, username) { state.user = { role, name, username }; state.view = 'home'; state.mode = 'kasir'; save(); render() }
function header(title, desc, action = '') { const role = state.user.role || 'front'; const label = role === 'owner' ? 'ruang pemilik' : role === 'back' ? 'ruang staf belakang' : 'ruang staf depan'; return '<div class="page-head"><div><div class="eyebrow">Larisma · ' + label + '</div><h1>' + title + '</h1><p>' + desc + '</p></div><div class="head-actions">' + action + '</div></div>' }
function statGlyph(icon) { const svg = body => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + body + '</svg>'; const bank = '<rect x="3.5" y="8" width="17" height="11" rx="2"/><circle cx="12" cy="13.5" r="2.5"/><path d="M6.5 11h.01M17.5 16h.01" stroke-linecap="round"/>'; const icons = { '↗': svg(bank), '↘': svg(bank), '≈': svg('<rect x="3.5" y="5" width="17" height="14" rx="2"/><path d="M7 9h10M7 12h5m-5 4h10" stroke-linecap="round"/>'), '＝': svg('<circle cx="12" cy="12" r="9"/><path d="M8 10h8M8 14h8" stroke-linecap="round"/>'), '▤': svg('<path d="M6 3.5h9l3 3V21H6z"/><path d="M14.5 3.5V7H18M9 11h6m-6 3h6m-6 3h4" stroke-linecap="round" stroke-linejoin="round"/>'), '◌': svg('<circle cx="12" cy="12" r="8.5" stroke-dasharray="3 2"/><path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round"/>'), '✓': svg('<circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16.5 9" stroke-linecap="round" stroke-linejoin="round"/>'), 'Rp': svg('<ellipse cx="12" cy="6" rx="7" ry="2.5"/><path d="M5 6v4c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5V6m-14 4v4c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5v-4"/>'), '!': svg('<path d="M12 3 22 20H2L12 3Z" stroke-linejoin="round"/><path d="M12 9v5m0 3h.01" stroke-linecap="round"/>'), '＋': svg('<circle cx="12" cy="12" r="9"/><path d="M12 8v8m-4-4h8" stroke-linecap="round"/>'), '▧': svg('<path d="m3 7 9-4 9 4-9 4-9-4Z" stroke-linejoin="round"/><path d="M3 7v10l9 4 9-4V7M12 11v10" stroke-linejoin="round"/>') }; return icons[icon] || '<span aria-hidden="true">' + icon + '</span>' }
function stat(label, value, icon, foot, kind = '', cardClass = '') { return '<article class="card stat ' + cardClass + '"><div class="stat-top"><span class="stat-label">' + label + '</span><span class="stat-icon ' + kind + '" aria-hidden="true">' + statGlyph(icon) + '</span></div><div class="stat-value">' + value + '</div><div class="stat-foot">' + foot + '</div></article>' }
function sclass(s) { return s === 'Diproses' ? 'processing' : s === 'Siap Diambil' ? 'ready' : s === 'Sudah Diambil' ? 'done' : '' }
function pickupDateLabel(order) { if (order.status !== 'Sudah Diambil' || !order.pickedUpISO) return ''; let [year, month, day] = order.pickedUpISO.split('-').map(Number), date = new Date(year, month - 1, day); return '<small class="pickup-date">Diambil ' + new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(date) + '</small>' }
function orderStatusCell(order) { return '<div class="order-status-cell"><span class="status ' + sclass(order.status) + '">' + esc(order.status) + '</span>' + pickupDateLabel(order) + '</div>' }
function orderRows(arr) { return arr.length ? arr.map(o => '<tr><td data-label="Pelanggan / ID"><div class="customer"><span class="customer-badge">' + initials(o.name) + '</span><span>' + esc(o.name) + '<br><span class="tiny muted">' + esc(o.id) + '</span></span></div></td><td data-label="Layanan"><div class="front-service-list latest-order-services">' + itemsSummary(o) + '</div></td><td data-label="Total">' + fmt(o.total) + '</td><td data-label="Status">' + orderStatusCell(o) + '</td><td data-label="Pembayaran"><span class="status ' + (o.paid >= o.total ? 'ready' : 'unpaid') + '">' + (o.paid >= o.total ? 'Lunas' : 'Belum lunas') + '</span></td><td data-label="Nota"><button class="text-btn" data-receipt="' + esc(o.id) + '">Nota</button></td></tr>').join('') : '<tr><td colspan="6"><div class="empty">Belum ada pesanan.</div></td></tr>' }
function receipt(o) { return '<div class="receipt"><div class="receipt-head"><img class="receipt-logo" src="' + assetUrl('assets/logo-larisma.jpg') + '" alt="Larisma Laundry"><p>Sarijadi · Terima kasih sudah mempercayakan cucianmu</p></div><div class="receipt-line"><span>No. nota</span><span>' + o.id + '</span></div><div class="receipt-line"><span>Tanggal</span><span>' + o.date + '</span></div><div class="receipt-line"><strong>' + esc(o.name) + '</strong><span></span></div>' + orderItems(o).map(i => '<div class="receipt-line"><span>' + esc(i.service) + '<br><span class="tiny muted">' + qtyText(i) + ' × ' + fmt(i.rate) + '</span></span><span>' + fmt(i.subtotal) + '</span></div>').join('') + '<div class="receipt-line"><span>Pembayaran</span><span>' + o.method + '</span></div><div class="receipt-line receipt-total"><span>Total</span><span>' + fmt(o.total) + '</span></div><div class="receipt-note">Akan kami rawat sepenuh hati ✿</div><button class="btn outline no-print" style="width:100%;margin-top:12px" onclick="window.print()">▧ Cetak nota</button></div>' }
function modal(title, body) { document.querySelector('.modal-bg')?.remove(); app.insertAdjacentHTML('beforeend', '<div class="modal-bg"><section class="modal"><div class="modal-head"><div><div class="eyebrow">Larisma Laundry</div><h3>' + title + '</h3></div><button class="close" id="closeModal">×</button></div>' + body + '</section></div>'); document.querySelector('#closeModal').onclick = () => document.querySelector('.modal-bg').remove(); document.querySelector('.modal-bg').onclick = e => { if (e.target.classList.contains('modal-bg')) e.currentTarget.remove() } }
function profileDialog() {
    if (window.LarismaLaravel?.user) {
        const account = window.LarismaLaravel.user;
        const roleName = window.LarismaRoles[state.user.role]?.label || 'Pegawai';
        modal('Akun & keamanan', `
            <div class="profile-summary">
                <span class="avatar">${initials(account.name)}</span>
                <div><strong>${esc(account.name)}</strong><small>${roleName}</small></div>
                <span class="profile-role-badge">Akun aktif</span>
            </div>
            ${state.user.role !== 'owner' ? `
            <section class="profile-switch-section">
                <button class="btn soft" type="button" id="switchWorkArea">Pindah bagian kerja</button>
                <p class="profile-backup-note">Beralih antara bagian depan dan belakang tanpa masuk ulang.</p>
            </section>` : ''}
            <form id="laravelProfileForm">
            <section class="profile-login-section">
                <div class="profile-section-heading"><h4>Data login</h4><span>Identitas masuk akun ini</span></div>
                <div class="form-grid profile-fields">
                    <div class="field"><label>Username</label><input id="profileUsername" value="${esc(account.username)}" autocomplete="username"></div>
                    <div class="field"><label>Kata sandi akun</label><input value="Tersimpan aman" readonly></div>
                </div>
                <p class="profile-backup-note">Kata sandi tersimpan dalam bentuk hash, jadi tidak dapat ditampilkan kembali.</p>
            </section>
            <section class="profile-change-section">
                <div class="profile-section-heading"><h4>Ganti data login</h4><span>Konfirmasi dengan kata sandi saat ini</span></div>
                <div class="form-grid">
                    <div class="field wide"><label>Kata sandi saat ini</label><input id="currentPassword" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi saat ini" required></div>
                    <div class="field"><label>Kata sandi baru</label><input id="newPassword" type="password" autocomplete="new-password" placeholder="Minimal 6 karakter"></div>
                    <div class="field"><label>Ulangi kata sandi baru</label><input id="confirmPassword" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi baru"></div>
                </div>
                <div class="form-actions"><button class="btn primary" id="saveProfile" type="submit">Simpan perubahan</button></div>
            </section>
            </form>
            <section class="profile-backup-section">
                <div class="profile-section-heading"><h4>Backup data</h4><span>Simpan atau pulihkan data laundry</span></div>
                <div class="profile-backup-actions">
                    <button class="btn soft" type="button" id="exportLaravelBackup">Unduh backup</button>
                    <button class="btn outline" type="button" id="chooseLaravelBackup">Impor backup</button>
                    <input type="file" id="laravelBackupFile" accept=".json,application/json" hidden>
                </div>
            </section>
        `);
        document.querySelector('.modal').classList.add('profile-account-modal');
        const switchWorkArea = document.querySelector('#switchWorkArea');
        if (switchWorkArea) switchWorkArea.onclick = () => {
            window.location.assign(window.LarismaLaravel.workAreaUrl);
        };
        document.querySelector('#laravelProfileForm').onsubmit = async event => {
            event.preventDefault();
            const button = document.querySelector('#saveProfile');
            button.disabled = true;
            try {
                const response = await fetch(window.LarismaLaravel.profileUpdateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': window.LarismaLaravel.csrfToken,
                    },
                    body: JSON.stringify({
                        username: document.querySelector('#profileUsername').value.trim(),
                        current_password: document.querySelector('#currentPassword').value,
                        new_password: document.querySelector('#newPassword').value,
                        new_password_confirmation: document.querySelector('#confirmPassword').value,
                    }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Data login belum berhasil diperbarui.');
                account.username = result.username;
                document.querySelector('.modal-bg').remove();
                notify(result.message);
            } catch (error) {
                notify(error.message || 'Data login belum berhasil diperbarui.');
            } finally {
                if (document.querySelector('#saveProfile')) document.querySelector('#saveProfile').disabled = false;
            }
        };
        document.querySelector('#exportLaravelBackup').onclick = () => {
            const link = document.createElement('a');
            link.href = window.LarismaLaravel.backupExportUrl;
            link.download = '';
            document.body.appendChild(link);
            link.click();
            link.remove();
            notify('Backup database sedang diunduh.');
        };
        const backupFileInput = document.querySelector('#laravelBackupFile');
        document.querySelector('#chooseLaravelBackup').onclick = () => backupFileInput.click();
        backupFileInput.onchange = async () => {
            const file = backupFileInput.files?.[0];
            backupFileInput.value = '';
            if (!file) return;
            if (!window.confirm('Impor akan memperbarui data yang memiliki ID sama dan menambahkan data baru. Data lain tidak dihapus. Lanjutkan?')) return;
            const formData = new FormData();
            formData.append('backup', file);
            try {
                const response = await fetch(window.LarismaLaravel.backupImportUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.LarismaLaravel.csrfToken },
                    body: formData,
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || result.errors?.backup?.[0] || 'Backup gagal diimpor.');
                document.querySelector('.modal-bg')?.remove();
                window.location.reload();
            } catch (error) {
                notify(error.message || 'File backup tidak bisa dibaca.');
            }
        };
        return;
    }

    const isOwner = state.user.role === 'owner';
    const account = isOwner ? state.ownerAccount : state.staff.find(x => x.username === state.user.username);
    if (!account) { notify('Akun ini tidak ditemukan. Keluar lalu masuk kembali.'); return }
    const roleName = window.LarismaRoles[state.user.role]?.label || 'Pegawai';
    modal('Akun & keamanan', `
        <div class="profile-summary">
            <span class="avatar">${initials(account.name)}</span>
            <div><strong>${esc(account.name)}</strong><small>${roleName}</small></div>
            <span class="profile-role-badge">Akun aktif</span>
        </div>
        ${!isOwner ? `
        <section class="profile-switch-section">
            <button class="btn soft" type="button" id="switchWorkArea">Pindah bagian kerja</button>
            <p class="profile-backup-note">Beralih antara bagian depan dan belakang tanpa masuk ulang.</p>
        </section>` : ''}
        <section class="profile-login-section">
            <div class="profile-section-heading"><h4>Data login</h4><span>Identitas masuk akun ini</span></div>
            <div class="form-grid profile-fields">
                <div class="field"><label>Username</label><input id="profileUsername" value="${esc(account.username)}" autocomplete="username"></div>
                <div class="field"><label>Kata sandi akun</label><div class="password-reveal"><input id="storedPassword" type="password" value="${esc(account.password)}" readonly><button type="button" id="toggleStoredPassword" aria-label="Tampilkan kata sandi">Lihat</button></div></div>
            </div>
        </section>
        <section class="profile-change-section">
            <div class="profile-section-heading"><h4>Ganti data login</h4><span>Konfirmasi dengan kata sandi saat ini</span></div>
            <div class="form-grid">
                <div class="field wide"><label>Kata sandi saat ini</label><input id="currentPassword" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi saat ini"></div>
                <div class="field"><label>Kata sandi baru</label><input id="newPassword" type="password" autocomplete="new-password" placeholder="Minimal 6 karakter"></div>
                <div class="field"><label>Ulangi kata sandi baru</label><input id="confirmPassword" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi baru"></div>
            </div>
            <div class="form-actions"><button class="btn primary" id="saveProfile">Simpan perubahan</button></div>
        </section>
        <section class="profile-backup-section">
            <div class="profile-section-heading"><h4>Backup data</h4><span>Simpan atau pulihkan data laundry</span></div>
            <div class="profile-backup-actions">
                <button class="btn soft" type="button" id="exportBackup">Unduh backup</button>
                <button class="btn outline" type="button" id="chooseBackup">Impor backup</button>
                <input type="file" id="backupFile" accept=".json,application/json" hidden>
            </div>
        </section>
    `);
    document.querySelector('.modal').classList.add('profile-account-modal');
    const switchWorkArea = document.querySelector('#switchWorkArea');
    if (switchWorkArea) switchWorkArea.onclick = () => chooseWorkArea(state.user.name, state.user.username);
    document.querySelector('#toggleStoredPassword').onclick = e => { const input = document.querySelector('#storedPassword'); input.type = input.type === 'password' ? 'text' : 'password'; e.currentTarget.textContent = input.type === 'password' ? 'Lihat' : 'Sembunyikan' };
    document.querySelector('#exportBackup').onclick = downloadBackup;
    const backupFile = document.querySelector('#backupFile');
    document.querySelector('#chooseBackup').onclick = () => backupFile.click();
    backupFile.onchange = importBackup;
    document.querySelector('#saveProfile').onclick = () => {
        const username = document.querySelector('#profileUsername').value.trim(), current = document.querySelector('#currentPassword').value, next = document.querySelector('#newPassword').value, confirmation = document.querySelector('#confirmPassword').value;
        if (!username) { notify('Username tidak boleh kosong.'); return }
        if (current !== account.password) { notify('Kata sandi saat ini tidak cocok.'); return }
        const duplicateOwner = !isOwner && state.ownerAccount.username.toLowerCase() === username.toLowerCase();
        const duplicateStaff = state.staff.some(x => x !== account && x.username.toLowerCase() === username.toLowerCase());
        if (duplicateOwner || duplicateStaff) { notify('Username sudah dipakai akun lain.'); return }
        if (next && next.length < 6) { notify('Kata sandi baru minimal 6 karakter.'); return }
        if (next !== confirmation) { notify('Ulangi kata sandi baru dengan benar.'); return }
        account.username = username;
        if (next) account.password = next;
        state.user.username = username;
        save(); document.querySelector('.modal-bg').remove(); notify('Profil akun berhasil diperbarui.');
    };
}
function downloadBackup() {
    const role = state.user?.role || 'front';
    const roleConfig = window.LarismaRoles[role];
    const sourceLabel = roleConfig.backupLabel;
    const sourceFile = roleConfig.backupFile;
    const sections = roleConfig.exportBackup();
    const backup = { format: 'larisma-laundry-backup', version: 2, sourceRole: role, sourceLabel, exportedAt: new Date().toISOString(), sections };
    const blob = new Blob([JSON.stringify(backup, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob), link = document.createElement('a');
    link.href = url;
    link.download = 'larisma-backup-' + sourceFile + '-' + todayISO() + '.json';
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
    notify('Backup ' + sourceLabel.toLowerCase() + ' berhasil diunduh.');
}
async function importBackup(event) {
    const file = event.currentTarget.files?.[0];
    event.currentTarget.value = '';
    if (!file) return;
    try {
        const backup = JSON.parse(await file.text());
        const isObject = value => value && typeof value === 'object' && !Array.isArray(value);
        const hasUnsafeText = value => typeof value === 'string' ? /[<>]/.test(value) : Array.isArray(value) ? value.some(hasUnsafeText) : isObject(value) ? Object.values(value).some(hasUnsafeText) : false;
        const validOrders = rows => Array.isArray(rows) && rows.every(order => isObject(order) && typeof order.id === 'string' && typeof order.name === 'string' && Number.isFinite(Number(order.total)));
        const validBack = section => isObject(section) && validOrders(section.orders) && Array.isArray(section.stock) && section.stock.every(item => isObject(item) && typeof item.id === 'string' && typeof item.name === 'string' && typeof item.unit === 'string' && Number.isFinite(Number(item.qty)) && Array.isArray(item.batches)) && Array.isArray(section.expenses) && section.expenses.every(isObject) && Array.isArray(section.movements) && section.movements.every(isObject) && Number.isFinite(Number(section.stockCatalogVersion));
        let sourceRole = backup.sourceRole || 'owner', frontSection, backSection;
        if (!['front', 'back', 'owner'].includes(sourceRole) || backup.format !== 'larisma-laundry-backup') { notify('File backup tidak cocok atau isinya tidak valid.'); return; }
        if (backup.version === 2) {
            frontSection = backup.sections?.front;
            backSection = backup.sections?.back;
        } else if (backup.version === 1 && isObject(backup.data)) {
            frontSection = { orders: backup.data.orders };
            backSection = { orders: backup.data.orders, stock: backup.data.stock, expenses: backup.data.expenses, movements: backup.data.movements, stockCatalogVersion: backup.data.stockCatalogVersion };
        } else { notify('File backup tidak cocok atau isinya tidak valid.'); return; }
        const hasFront = validOrders(frontSection?.orders), hasBack = validBack(backSection);
        if ((sourceRole === 'front' && !hasFront) || (sourceRole === 'back' && !hasBack) || (sourceRole === 'owner' && (!hasFront || !hasBack)) || hasUnsafeText(backup.sections || backup.data)) { notify('File backup tidak cocok atau isinya tidak valid.'); return; }
        const targetRole = state.user?.role || 'owner';
        const canImport = targetRole === 'owner' || sourceRole === 'owner' || targetRole === sourceRole;
        if (!canImport) { notify('File ' + (sourceRole === 'front' ? 'pegawai depan' : 'pegawai belakang') + ' hanya bisa diimpor ke akun role yang sama atau owner.'); return; }
        const sectionsToApply = targetRole === 'owner' ? (sourceRole === 'owner' ? 'both' : sourceRole) : targetRole;
        const names = sectionsToApply === 'both' ? 'bagian depan dan belakang' : sectionsToApply === 'front' ? 'bagian depan' : 'bagian belakang';
        if (!window.confirm('Impor akan mengganti data ' + names + ' yang sesuai di browser ini. Bagian lain dan akun login tetap. Lanjutkan?')) return;
        const roleConfig = window.LarismaRoles[targetRole];
        roleConfig.applyBackup({ sourceRole, front: frontSection, back: backSection, sectionsToApply });
        state.view = 'home';
        save();
        document.querySelector('.modal-bg')?.remove();
        render();
        notify('Backup ' + names + ' berhasil diimpor.');
    } catch {
        notify('File tidak bisa dibaca. Pilih file backup JSON Larisma.');
    }
}
function chooseWorkArea(name, username) { const frontIcon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 10h16v10H4z"/><path d="M7 10V6h10v4"/><path d="M9 13h6v3H9z"/><path d="M7 20v-2h10"/></svg>'; const backIcon = serviceGroupArtwork('Kiloan'); modal('Pilih bagian kerja', '<p class="muted" style="font-size:12px;margin:0 0 14px">Halo ' + esc(name) + ', mau masuk ke bagian mana untuk sesi ini?</p><div class="role-choice"><button type="button" data-enter-role="front"><span class="role-choice-icon">' + frontIcon + '</span><span><strong>Bagian depan</strong><small>Pesanan dan kasir</small></span><span class="role-choice-arrow">›</span></button><button type="button" data-enter-role="back"><span class="role-choice-icon">' + backIcon + '</span><span><strong>Bagian belakang</strong><small>Operasional dan stok</small></span><span class="role-choice-arrow">›</span></button></div>'); document.querySelectorAll('[data-enter-role]').forEach(button => button.onclick = () => { const role = button.dataset.enterRole; document.querySelector('.modal-bg')?.remove(); enter(role, name, username) }) }
function login() {
    window.location.replace('/login');
}
function shell() {
    const role = state.user.role || 'front', roleConfig = window.LarismaRoles[role] || window.LarismaRoles.front;
    return '<header class="topbar">' + logo() + '<div class="top-actions">' + (roleConfig.topActions ? roleConfig.topActions() : '') + (roleConfig.topBadge ? roleConfig.topBadge() : '') + '<button class="profile profile-trigger" type="button" id="openProfile" aria-label="Buka profil akun"><span class="avatar">' + initials(state.user.name) + '</span><span><span class="profile-name">' + esc(state.user.name) + '</span><span class="profile-role">' + roleConfig.label + '</span></span></button><button class="btn outline" id="logout" style="padding:8px 10px">Keluar</button></div></header><div class="shell role-' + role + '"><aside class="sidebar"><div class="side-label">' + roleConfig.label + '</div>' + roleConfig.nav.map(x => '<button class="nav ' + (state.view === x[0] ? 'active' : '') + '" data-view="' + x[0] + '"><span class="ico">' + x[1] + '</span>' + x[2] + '</button>').join('') + '</aside><section class="content" id="view"></section></div><nav class="mobile-nav">' + roleConfig.nav.map(x => '<button class="' + (state.view === x[0] ? 'active' : '') + '" data-view="' + x[0] + '"><span>' + x[1] + '</span>' + x[2] + '</button>').join('') + '</nav>';
}
function ordersPanel(arr) { return '<article class="card panel latest-orders-panel"><div class="panel-head"><div><h3>Pesanan terbaru</h3><p>Pantau status pesanan yang sedang berjalan.</p></div><button class="text-btn" data-view="orders">Lihat semua</button></div><div class="table-wrap"><table class="table latest-orders-table"><colgroup><col><col><col><col><col><col></colgroup><thead><tr><th>Pelanggan / ID</th><th>Layanan</th><th>Total</th><th>Status</th><th>Pembayaran</th><th>Nota</th></tr></thead><tbody>' + orderRows(arr) + '</tbody></table></div></article>' }
function bind() {
    document.querySelectorAll('[data-view]').forEach(b => b.onclick = () => navigateView(b.dataset.view));
    document.querySelectorAll('[data-mode]').forEach(b => b.onclick = () => { state.mode = b.dataset.mode; navigateView(state.mode === 'back' ? 'operations' : 'home'); });
    let logout = document.querySelector('#logout'); if (logout) logout.onclick = () => {
        if (window.LarismaLaravel?.logoutUrl) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.LarismaLaravel.logoutUrl;
            const token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = window.LarismaLaravel.csrfToken || '';
            form.append(token);
            document.body.append(form);
            form.submit();
            return;
        }
        state.user = null; save(); render();
    };
    let openProfile = document.querySelector('#openProfile'); if (openProfile) openProfile.onclick = profileDialog;
    const roleConfig = window.LarismaRoles[state.user.role || 'front'] || window.LarismaRoles.front; if (roleConfig.bind) roleConfig.bind();
}
function navigateView(view) {
    state.view = view;
    save();
    const destination = window.LarismaLaravel?.viewUrls?.[view];
    if (destination && new URL(destination, location.href).pathname !== location.pathname) {
        history.pushState({ larismaView: view }, '', destination);
    }
    render();
}
window.addEventListener('popstate', () => {
    const urls = window.LarismaLaravel?.viewUrls || {};
    const currentPath = location.pathname;
    const entry = Object.entries(urls).find(([, url]) => new URL(url, location.href).pathname === currentPath);
    if (entry) {
        state.view = entry[0];
        render();
    }
});
function prepareResponsiveTables(root) { root.querySelectorAll('.table').forEach(table => { let headers = [...(table.tHead?.rows[0]?.cells || [])].map(cell => cell.textContent.trim()); table.querySelectorAll('tbody tr').forEach(row => [...row.cells].forEach((cell, index) => { let label = headers[index] || ''; if (label) cell.dataset.label = label; else delete cell.dataset.label })) }) }
function render() {
    if (!state.user) { Object.values(window.LarismaRoles).forEach(config => config.afterRender?.()); login(); return; }
    const role = state.user.role || 'front', roleConfig = window.LarismaRoles[role] || window.LarismaRoles.front;
    if (!roleConfig.views.includes(state.view)) state.view = 'home';
    app.innerHTML = shell(); const view = state.view, el = document.querySelector('#view');
    el.innerHTML = roleConfig[view] ? roleConfig[view]() : roleConfig.home();
    prepareResponsiveTables(el); bind(); roleConfig.afterRender?.();
}
render();
