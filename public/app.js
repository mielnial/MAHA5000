const app = document.querySelector('#app');
const fmt = n => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n) || 0);
function assetUrl(path) { const base = window.LarismaLaravel?.assetBase; return base ? new URL(path, base).toString() : path; }
// Katalog layanan kasir = daftar harga di banner Larisma Laundry. Ubah/tambah di sini.
const SERVICES = [{ group: 'Kiloan', name: 'Cuci Siap Pakai 2-3 Hari', rate: 7000, unit: 'kg' }, { group: 'Kiloan', name: 'Cuci Siap Pakai 1 Hari Express', rate: 12000, unit: 'kg' }, { group: 'Kiloan', name: 'Cuci Siap Pakai Express (8 Jam)', rate: 15000, unit: 'kg' }, { group: 'Kiloan', name: 'Cuci Siap Pakai Kilat Khusus (4 Jam)', rate: 20000, unit: 'kg' }, { group: 'Kiloan', name: 'Setrika (Tanpa Mencuci) 2 Hari', rate: 6000, unit: 'kg' }, { group: 'Kiloan', name: 'Setrika Express 1 Hari', rate: 9000, unit: 'kg' }, { group: 'Kiloan', name: 'Cuci Lipat', rate: 5000, unit: 'kg' }, { group: 'Kiloan', name: 'Cuci Lipat Express 1 Hari', rate: 8000, unit: 'kg' }, { group: 'Satuan', name: 'Bantal / Guling', rate: 20000, unit: 'pcs' }, { group: 'Satuan', name: 'Selimut Kecil', rate: 12000, unit: 'pcs' }, { group: 'Satuan', name: 'Selimut Sedang', rate: 17000, unit: 'pcs' }, { group: 'Satuan', name: 'Selimut Besar', rate: 22000, unit: 'pcs' }, { group: 'Satuan', name: 'Bed Cover Kecil (120 cm)', rate: 20000, unit: 'pcs' }, { group: 'Satuan', name: 'Bed Cover Besar (160 cm)', rate: 30000, unit: 'pcs' }, { group: 'Satuan', name: 'Bed Cover King (180 cm)', rate: 40000, unit: 'pcs' }, { group: 'Satuan', name: 'Bed Cover Supper Tebal', rate: 50000, unit: 'pcs' }, { group: 'Satuan', name: 'Boneka Kecil (tinggi 20 cm)', rate: 15000, unit: 'pcs' }, { group: 'Satuan', name: 'Boneka Besar (tinggi 40 cm)', rate: 25000, unit: 'pcs' }, { group: 'Satuan', name: 'Tas', rate: 20000, unit: 'pcs' }, { group: 'Satuan', name: 'Sepatu', rate: 25000, unit: 'pcs' }];
const MIN_KG = 2; // sesuai ketentuan Larisma Laundry: kiloan minimal 2 kg
function serviceGroupArtwork(group) {
    return group === 'Kiloan'
        ? '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true"><rect x="5" y="2.5" width="14" height="19" rx="3" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="13" r="4.5" stroke="currentColor" stroke-width="1.8"/><path d="M8 6h.01M11 6h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>'
        : '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true"><path d="m8 4 4 2 4-2 4 3-2 4v10H6V11L4 7l4-3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m8 4 1.5 5h5L16 4M8 14h8" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
}
function orderItems(o) { return o.items && o.items.length ? o.items : [{ service: o.service, unit: 'kg', qty: o.weight, rate: o.weight ? Math.round(o.total / o.weight) : o.total, subtotal: o.total }] }
function qtyText(i) { return i.qty + ' ' + i.unit }
function itemsSummary(o) { return orderItems(o).map(i => esc(i.service) + ' · ' + qtyText(i)).join('<br>') }
const starter = {
    user: null, view: 'home', mode: 'kasir', filter: 'Semua', orders: [
        { id: 'LR-2311-018', name: 'Nadia Putri', service: 'Cuci + Setrika', weight: 4.5, total: 36000, paid: 36000, method: 'QRIS', status: 'Diproses', date: '23 Nov · 09.12' },
        { id: 'LR-2311-017', name: 'Rizky Maulana', service: 'Cuci Kering', weight: 3, total: 21000, paid: 0, method: 'Belum bayar', status: 'Siap Diambil', date: '23 Nov · 08.46' },
        { id: 'LR-2311-016', name: 'Siti Rahma', service: 'Setrika', weight: 2.5, total: 20000, paid: 20000, method: 'Tunai', status: 'Sudah Diambil', date: '22 Nov · 16.34' },
        { id: 'LR-2311-015', name: 'Dimas Pratama', service: 'Cuci + Setrika', weight: 6, total: 48000, paid: 48000, method: 'Transfer', status: 'Baru Masuk', date: '22 Nov · 15.02' }],
    stock: [
        { id: 's1', code: 'BRG-001', name: 'Deterjen', qty: 8, unit: 'liter', min: 4, icon: '🫧' },
        { id: 's3', code: 'BRG-003', name: 'Plastik', qty: 0, unit: 'kg', min: 1, icon: '▤', batches: [] },
        { id: 's4', code: 'BRG-004', name: 'Molto', qty: 6, unit: 'liter', min: 3, icon: '🧴' },
        { id: 's7', code: 'BRG-007', name: 'Solasi', qty: 0, unit: 'roll', min: 1, icon: '🧻', batches: [] },
        { id: 's8', code: 'BRG-008', name: 'Pemutih baju', qty: 0, unit: 'liter', min: 1, icon: '🧴', batches: [] },
        { id: 's9', code: 'BRG-009', name: 'Sabun colek', qty: 0, unit: 'liter', min: 1, icon: '🧼', batches: [] },
        { id: 's10', code: 'BRG-010', name: 'Kertas cetak bon', qty: 0, unit: 'roll', min: 1, icon: '🧾', batches: [] }
    ],
    expenses: [{ item: 'Deterjen', qty: '4 liter', total: 112000, date: '22 Nov · 10.10', by: 'Teh Rina' }]
};
let state; try { state = JSON.parse(localStorage.getItem('larisma_demo')) || structuredClone(starter) } catch { state = structuredClone(starter) }
const todayISO = () => { let d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0') };
function pickupDateLabel(order) { if (order.status !== 'Sudah Diambil' || !order.pickedUpISO) return ''; let [year, month, day] = order.pickedUpISO.split('-').map(Number), date = new Date(year, month - 1, day); return '<small class="pickup-date">Diambil ' + new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(date) + '</small>' }
function orderStatusCell(order) { return '<div class="order-status-cell"><span class="status ' + sclass(order.status) + '">' + esc(order.status) + '</span>' + pickupDateLabel(order) + '</div>' }
const laravelContext = window.LarismaLaravel || null;
state.user = laravelContext?.user ? structuredClone(laravelContext.user) : null;
if (state.user) {
    state.view = laravelContext.initialView || 'home';
    state.mode = state.user.role === 'back' ? 'back' : state.user.role === 'owner' ? 'owner' : 'kasir';
}
state.staff ||= []; state.movements ||= [];
state.frontOrders ||= state.orders || structuredClone(starter.orders);
state.backOrders ||= structuredClone(state.orders || starter.orders);
delete state.orders;
state.ownerAccount ||= { name: 'Owner Larisma', username: 'owner', password: 'larisma123' };
state.rangeFrom ||= todayISO().slice(0, 8) + '01'; state.rangeTo ||= todayISO();
if (Number(state.stockCatalogVersion || 0) < 2) {
    const oldStock = state.stock || [];
    state.stock = starter.stock.map(seed => {
        const existing = oldStock.find(item => item.id === seed.id);
        if (!existing) return structuredClone(seed);
        return { ...seed, ...existing, id: seed.id, name: seed.name, unit: seed.unit, icon: seed.icon, min: seed.min };
    });
    const itemNames = { 'Deterjen cair': 'Deterjen', 'Plastik kemasan': 'Plastik', 'Pelembut pakaian': 'Molto' };
    [...(state.expenses || []), ...(state.movements || [])].forEach(record => {
        if (itemNames[record.item]) record.item = itemNames[record.item];
        const stockItem = state.stock.find(item => item.name === record.item);
        if (stockItem && !record.code) record.code = stockItem.code;
    });
    state.stockCatalogVersion = 2;
}
if (Number(state.stockCatalogVersion || 0) < 3) {
    const resetIds = new Set(['s3', 's9']);
    state.stock = state.stock.map(item => {
        if (!resetIds.has(item.id)) return item;
        const seed = starter.stock.find(entry => entry.id === item.id);
        return { ...item, ...seed, qty: 0, batches: [] };
    });
    const oldUnitItems = new Set(['Plastik', 'Plastik kemasan', 'Sabun colek']);
    const oldUnitCodes = new Set(['BRG-003', 'BRG-009']);
    state.expenses = state.expenses.filter(entry => !oldUnitItems.has(entry.item) && !oldUnitCodes.has(entry.code));
    state.movements = state.movements.filter(entry => !oldUnitItems.has(entry.item) && !oldUnitCodes.has(entry.code));
    state.stockCatalogVersion = 3;
}
state.stock.forEach((s, i) => { s.code ||= 'BRG-' + String(i + 1).padStart(3, '0'); if (!s.batches) s.batches = [{ id: 'B-' + s.id, boughtISO: '2026-11-20', qty: s.qty, remaining: s.qty, unitPrice: 12000 }]; s.qty = s.batches.reduce((n, b) => n + Number(b.remaining || 0), 0) });
[...state.frontOrders, ...state.backOrders].forEach(o => { o.dateISO ||= '2026-11-' + (String(o.date || '').startsWith('22') ? '22' : '23'); if (o.status === 'Sudah Diambil') o.pickedUpISO ||= todayISO() });
state.expenses.forEach(e => { e.dateISO ||= e.date.startsWith('20') ? '2026-11-20' : '2026-11-22'; e.code ||= (state.stock.find(s => s.name === e.item) || {}).code || ''; e.unitPrice ||= Math.round(Number(e.total || 0) / Math.max(1, parseFloat(e.qty) || 1)) });
save();
function save() { localStorage.setItem('larisma_demo', JSON.stringify(state)) } function esc(s) { return String(s || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])) } function initials(s) { return (s || 'LR').split(' ').map(x => x[0]).slice(0, 2).join('').toUpperCase() }
function notify(s) { let t = document.querySelector('#toast'); t.textContent = s; t.classList.add('show'); setTimeout(() => t.classList.remove('show'), 2300) }
function logo() { return '<div class="brand"><img class="brand-logo" src="' + assetUrl('assets/logo-larisma.jpg') + '" alt="Larisma Laundry"></div>' }
function enter(role, name, username) { state.user = { role, name, username }; state.view = 'home'; state.mode = 'kasir'; save(); render() }
function header(title, desc, action = '') { const role = state.user.role || 'front'; const label = role === 'owner' ? 'ruang pemilik' : role === 'back' ? 'ruang staf belakang' : 'ruang staf depan'; return '<div class="page-head"><div><div class="eyebrow">Larisma · ' + label + '</div><h1>' + title + '</h1><p>' + desc + '</p></div><div class="head-actions">' + action + '</div></div>' }
function statGlyph(icon) { const svg = body => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + body + '</svg>'; const bank = '<rect x="3.5" y="8" width="17" height="11" rx="2"/><circle cx="12" cy="13.5" r="2.5"/><path d="M6.5 11h.01M17.5 16h.01" stroke-linecap="round"/>'; const icons = { '↗': svg(bank), '↘': svg(bank), '≈': svg('<rect x="3.5" y="5" width="17" height="14" rx="2"/><path d="M7 9h10M7 12h5m-5 4h10" stroke-linecap="round"/>'), '＝': svg('<circle cx="12" cy="12" r="9"/><path d="M8 10h8M8 14h8" stroke-linecap="round"/>'), '▤': svg('<path d="M6 3.5h9l3 3V21H6z"/><path d="M14.5 3.5V7H18M9 11h6m-6 3h6m-6 3h4" stroke-linecap="round" stroke-linejoin="round"/>'), '◌': svg('<circle cx="12" cy="12" r="8.5" stroke-dasharray="3 2"/><path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round"/>'), '✓': svg('<circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16.5 9" stroke-linecap="round" stroke-linejoin="round"/>'), 'Rp': svg('<ellipse cx="12" cy="6" rx="7" ry="2.5"/><path d="M5 6v4c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5V6m-14 4v4c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5v-4"/>'), '!': svg('<path d="M12 3 22 20H2L12 3Z" stroke-linejoin="round"/><path d="M12 9v5m0 3h.01" stroke-linecap="round"/>'), '＋': svg('<circle cx="12" cy="12" r="9"/><path d="M12 8v8m-4-4h8" stroke-linecap="round"/>'), '▧': svg('<path d="m3 7 9-4 9 4-9 4-9-4Z" stroke-linejoin="round"/><path d="M3 7v10l9 4 9-4V7M12 11v10" stroke-linejoin="round"/>') }; return icons[icon] || '<span aria-hidden="true">' + icon + '</span>' }
function stat(label, value, icon, foot, kind = '', cardClass = '') { return '<article class="card stat ' + cardClass + '"><div class="stat-top"><span class="stat-label">' + label + '</span><span class="stat-icon ' + kind + '" aria-hidden="true">' + statGlyph(icon) + '</span></div><div class="stat-value">' + value + '</div><div class="stat-foot">' + foot + '</div></article>' }
function sclass(s) { return s === 'Diproses' ? 'processing' : s === 'Siap Diambil' ? 'ready' : s === 'Sudah Diambil' ? 'done' : '' }
function orderRows(arr) { return arr.length ? arr.map(o => '<tr><td><div class="customer"><span class="customer-badge">' + initials(o.name) + '</span><span>' + esc(o.name) + '<br><span class="tiny muted">' + o.id + '</span></span></div></td><td>' + itemsSummary(o) + '</td><td>' + fmt(o.total) + '</td><td>' + orderStatusCell(o) + '</td><td><span class="status ' + (o.paid >= o.total ? 'ready' : 'unpaid') + '">' + (o.paid >= o.total ? 'Lunas' : 'Belum lunas') + '</span></td><td><button class="text-btn" data-receipt="' + o.id + '">Nota</button></td></tr>').join('') : '<tr><td colspan="6"><div class="empty">Belum ada pesanan.</div></td></tr>' }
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
                    <div class="field"><label>Kata sandi baru <span class="muted">opsional</span></label><input id="newPassword" type="password" autocomplete="new-password" placeholder="Minimal 6 karakter"></div>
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
                <p class="profile-backup-note">Backup berisi data database untuk role ini; akun dan kata sandi tidak disertakan. Impor hanya menerima backup Laravel Larisma, memperbarui ID yang sama, dan tidak menghapus data lain.</p>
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
    const backupNote = window.LarismaRoles[state.user.role]?.backupNote || '';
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
                <div class="field"><label>Kata sandi baru <span class="muted">opsional</span></label><input id="newPassword" type="password" autocomplete="new-password" placeholder="Minimal 6 karakter"></div>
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
            <p class="profile-backup-note">${backupNote}</p>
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
function demoEmployeeLogin() { let account = state.staff.find(x => x.demoAccount); if (!account) { account = { name: 'Teh Rina', username: 'tehrina', password: 'larisma123', createdAt: todayISO(), active: true, demoAccount: true }; state.staff.push(account); save() } chooseWorkArea(account.name, account.username) }
function login() {
    app.innerHTML = '<section class="login-wrap"><div class="login-art">' + logo() + '<div class="login-story"><div class="eyebrow" style="color:#d4e7ff">Laundry, terasa lebih teratur</div><h1>Setiap helai,<br><i>tercatat rapi.</i></h1><p>Ruang kerja untuk menerima pesanan, mengelola proses laundry, dan melihat catatan usaha.</p><div class="shapes"><i class="shape"></i><i class="shape"></i><i class="shape"></i></div></div><span class="tiny" style="color:#b9d4f3">LARISMA LAUNDRY · SARIJADI</span></div><div class="login-panel"><form class="login-form" id="loginForm"><div class="eyebrow">Selamat datang</div><h2>Masuk ke ruang kerja</h2><p>Masukkan akun. Setelah berhasil, pegawai memilih bagian kerja untuk sesi ini.</p><div class="login-fields"><div class="field"><label>Username</label><input id="username" autocomplete="username" placeholder="Username"></div><div class="field"><label>Kata sandi</label><input id="password" type="password" autocomplete="current-password" placeholder="Kata sandi"></div></div><button class="btn primary" type="submit">Masuk</button><div class="demo-roles"><button type="button" data-demo="employee"><strong>Demo Pegawai</strong>Pilih depan atau belakang setelah masuk</button><button type="button" data-demo="owner"><strong>Demo Owner</strong>Ringkasan dan laporan</button></div><button class="register" type="button" id="register">Buat akun pegawai</button><button class="login-clear-data" type="button" id="clearOperationalData">Kosongkan data operasional</button><div class="tiny muted" style="margin-top:15px">Prototype · data contoh tersimpan di browser ini</div></form></div></section>';
    document.querySelector('#loginForm').onsubmit = e => {
        e.preventDefault();
        const username = document.querySelector('#username').value.trim();
        const password = document.querySelector('#password').value;
        const owner = state.ownerAccount;
        if (owner && owner.username.toLowerCase() === username.toLowerCase() && owner.password === password) { enter('owner', owner.name || 'Owner Larisma', owner.username); return }
        const found = state.staff.find(x => x.username.toLowerCase() === username.toLowerCase() && x.password === password && x.active !== false);
        if (found) { chooseWorkArea(found.name, found.username); return }
        notify('Username atau kata sandi tidak cocok.');
    };
    document.querySelectorAll('[data-demo]').forEach(button => button.onclick = () => button.dataset.demo === 'owner' ? enter('owner', state.ownerAccount.name, state.ownerAccount.username) : demoEmployeeLogin());
    document.querySelector('#register').onclick = registerDialog;
    document.querySelector('#clearOperationalData').onclick = () => {
        if (!window.confirm('Kosongkan semua pesanan dan riwayat stok di browser ini untuk owner serta pegawai depan dan belakang? Akun dan daftar barang tetap.')) return;
        state.frontOrders = [];
        state.backOrders = [];
        state.stock.forEach(item => { item.qty = 0; item.batches = [] });
        state.expenses = [];
        state.movements = [];
        state.filter = 'Semua';
        save();
        notify('Data operasional berhasil dikosongkan.');
    };
}
function registerDialog() { modal('Buat akun pegawai', '<div class="form-grid"><div class="field wide"><label>Nama pegawai</label><input id="regName" placeholder="Nama lengkap"></div><div class="field"><label>Username</label><input id="regUser" placeholder="nama.pegawai"></div><div class="field"><label>Kata sandi</label><input id="regPass" type="password" placeholder="Minimal 6 karakter"></div><div class="field wide"><label>Kode undangan dari owner</label><input id="invite" placeholder="Contoh: ' + esc(state.inviteCode) + '"></div></div><div class="notice">Pegawai memilih bagian depan atau belakang setiap kali masuk.</div><div class="form-actions"><button class="btn primary" id="regSubmit">Buat akun pegawai</button></div>'); document.querySelector('#regSubmit').onclick = () => { let name = document.querySelector('#regName').value.trim(), username = document.querySelector('#regUser').value.trim(), password = document.querySelector('#regPass').value, code = document.querySelector('#invite').value.trim().toUpperCase(); if (!name || !username || password.length < 6) { notify('Lengkapi data; kata sandi minimal 6 karakter.'); return } if (username.toLowerCase() === 'owner' || state.staff.some(x => x.username.toLowerCase() === username.toLowerCase())) { notify('Username sudah digunakan.'); return } if (code !== state.inviteCode) { notify('Kode undangan salah atau sudah tidak berlaku.'); return } state.staff.push({ name, username, password, createdAt: todayISO(), active: true }); save(); document.querySelector('.modal-bg').remove(); chooseWorkArea(name, username); notify('Akun pegawai berhasil dibuat.') } }
function shell() {
    const role = state.user.role || 'front', roleConfig = window.LarismaRoles[role] || window.LarismaRoles.front;
    return '<header class="topbar">' + logo() + '<div class="top-actions">' + (roleConfig.topActions ? roleConfig.topActions() : '') + (roleConfig.topBadge ? roleConfig.topBadge() : '') + '<button class="profile profile-trigger" type="button" id="openProfile" aria-label="Buka profil akun"><span class="avatar">' + initials(state.user.name) + '</span><span><span class="profile-name">' + esc(state.user.name) + '</span><span class="profile-role">' + roleConfig.label + '</span></span></button><button class="btn outline" id="logout" style="padding:8px 10px">Keluar</button></div></header><div class="shell role-' + role + '"><aside class="sidebar"><div class="side-label">' + roleConfig.label + '</div>' + roleConfig.nav.map(x => '<button class="nav ' + (state.view === x[0] ? 'active' : '') + '" data-view="' + x[0] + '"><span class="ico">' + x[1] + '</span>' + x[2] + '</button>').join('') + '</aside><section class="content" id="view"></section></div><nav class="mobile-nav">' + roleConfig.nav.map(x => '<button class="' + (state.view === x[0] ? 'active' : '') + '" data-view="' + x[0] + '"><span>' + x[1] + '</span>' + x[2] + '</button>').join('') + '</nav>';
}
function ordersPanel(arr) { return '<article class="card panel"><div class="panel-head"><div><h3>Pesanan terbaru</h3><p>Pantau status pesanan yang sedang berjalan.</p></div><button class="text-btn" data-view="orders">Lihat semua</button></div><div class="table-wrap"><table class="table"><thead><tr><th>Pelanggan / ID</th><th>Layanan</th><th>Total</th><th>Status</th><th>Pembayaran</th><th></th></tr></thead><tbody>' + orderRows(arr) + '</tbody></table></div></article>' }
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
