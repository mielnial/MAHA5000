// Tampilan dan aturan layar staf bagian belakang. Shared state/helpers berada di app.js.
function backHome() { const low = state.stock.filter(item => item.qty <= item.min).length; return header('Ruang staf bagian belakang', 'Fokus kerja: proses cucian dan kelola barang persediaan.', '<span class="pill"><i class="dot"></i> Staf belakang</span>') + '<div class="grid stats">' + stat('Antrean belum selesai', state.backOrders.filter(o => o.status !== 'Sudah Diambil').length, '◉', 'Pesanan untuk diproses') + stat('Sedang diproses', state.backOrders.filter(o => o.status === 'Diproses').length, '◌', 'Pekerjaan berjalan', 'gold') + stat('Barang menipis', low, '!', 'Periksa kebutuhan stok', low ? 'red' : 'green') + '</div><div class="quick-actions back-actions"><button class="quick" data-view="operations"><div class="qi">' + serviceGroupArtwork('Kiloan') + '</div><strong>Proses cucian</strong><span>Perbarui status cucian</span></button><button class="quick" data-view="stock"><div class="qi"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/></svg></div><strong>Kelola persediaan</strong><span>Catat barang masuk dan pemakaian</span></button></div>' + ordersPanel(state.backOrders.filter(o => o.status !== 'Sudah Diambil').slice(0, 4)); }
function backOperations() {
    const list = state.backOrders.filter(order => order.status !== 'Sudah Diambil');
    const rows = list.length ? list.map(order => '<tr><td>' + esc(order.name) + '<br><span class="tiny muted">' + esc(order.id) + '</span></td><td>' + itemsSummary(order) + '</td><td>' + esc(order.date) + '</td><td><span class="status ' + sclass(order.status) + '">' + esc(order.status) + '</span></td><td><select class="select change-status" data-id="' + esc(order.id) + '" aria-label="Ubah status pesanan ' + esc(order.id) + '"><option ' + (order.status === 'Baru Masuk' ? 'selected' : '') + '>Baru Masuk</option><option ' + (order.status === 'Diproses' ? 'selected' : '') + '>Diproses</option><option ' + (order.status === 'Siap Diambil' ? 'selected' : '') + '>Siap Diambil</option><option ' + (order.status === 'Sudah Diambil' ? 'selected' : '') + '>Sudah Diambil</option></select></td></tr>').join('') : '<tr><td colspan="5"><div class="empty">Belum ada antrean pesanan di database.</div></td></tr>';
    return header('Ruang operasional', 'Daftar kerja staf bagian belakang: proses cucian, cek stok, dan catat kebutuhan.', '<span class="pill">Staf bagian belakang</span>') + '<article class="card panel"><div class="panel-head"><div><h3>Antrean kerja laundry</h3><p>Perubahan status tersimpan ke database dan terlihat oleh pegawai depan.</p></div><button class="btn soft" data-view="stock">▧ Buka stok</button></div><div class="table-wrap"><table class="table"><thead><tr><th>Pesanan</th><th>Layanan</th><th>Masuk</th><th>Status</th><th>Ubah status</th></tr></thead><tbody>' + rows + '</tbody></table></div></article>';
}
function backStock() {
    let cards = state.stock.map(s => '<article class="card stock-item ' + (s.qty <= s.min ? 'stock-alert' : '') + '"><div class="stock-top"><span class="stock-emoji" aria-hidden="true">' + stockArtwork(s) + '</span><span class="pill ' + (s.qty <= s.min ? 'blink' : '') + '">' + (s.qty <= s.min ? 'Menipis' : 'Tersedia') + '</span></div><div class="tiny muted">' + s.code + '</div><h4>' + s.name + '</h4><div class="qty">' + s.qty + ' <span class="tiny muted">' + s.unit + '</span></div><div class="' + (s.qty <= s.min ? 'low' : 'tiny muted') + '">' + (s.qty <= s.min ? 'Perlu restok · batas ' + s.min + ' ' + s.unit : 'Batas minimum ' + s.min + ' ' + s.unit) + '</div><button class="btn primary stock-action" data-use="' + s.id + '">Catat stok keluar</button></article>').join(''); let batchRows = state.stock.flatMap(s => s.batches.map(b => '<tr><td>' + b.boughtISO + '</td><td>' + s.code + ' · ' + s.name + '</td><td>' + b.qty + ' ' + s.unit + '</td><td>' + b.remaining + ' ' + s.unit + '</td><td>' + fmt(b.unitPrice) + '</td></tr>')).join(''); return header('Stok & belanja kebutuhan', 'Kode barang tetap; harga dicatat per pembelian, jadi harga lama tidak tertimpa.', '<button class="btn primary" id="buyBtn">＋ Catat pembelian</button>') + '<div class="grid stock-grid">' + cards + '</div><article class="card panel" style="margin-top:14px"><div class="panel-head"><div><h3>Sisa stok per harga beli</h3><p>Pemakaian stok mengurangi batch yang paling lama lebih dulu.</p></div></div><div class="table-wrap"><table class="table"><thead><tr><th>Tanggal masuk</th><th>Kode / Barang</th><th>Jumlah awal</th><th>Sisa batch</th><th>Harga per unit</th></tr></thead><tbody>' + batchRows + '</tbody></table></div></article><article class="card panel" style="margin-top:13px"><div class="panel-head"><div><h3>Pembelian terakhir</h3><p>Harga beli tersimpan pada tiap transaksi.</p></div></div><div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Kode / Barang</th><th>Jumlah</th><th>Harga satuan</th><th>Total uang keluar</th></tr></thead><tbody>' + state.expenses.map(e => '<tr><td>' + e.dateISO + '</td><td>' + e.code + '<br>' + e.item + '</td><td>' + e.qty + '</td><td>' + fmt(e.unitPrice || 0) + '</td><td>' + fmt(e.total) + '</td></tr>').join('') + '</tbody></table></div></article>'
}
function backBind() {
    document.querySelectorAll('.change-status').forEach(select => {
        select.onchange = async () => {
            const order = state.backOrders.find(item => String(item.id) === select.dataset.id);
            if (!order) return;

            if (window.LarismaLaravel?.orderStatusUrl) {
                const previousStatus = order.status;
                select.disabled = true;
                try {
                    const url = window.LarismaLaravel.orderStatusUrl.replace('__ORDER_ID__', encodeURIComponent(order.id));
                    const response = await fetch(url, {
                        method: 'PATCH',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': window.LarismaLaravel.csrfToken || '',
                        },
                        body: JSON.stringify({ status: select.value }),
                    });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.errors ? Object.values(result.errors).flat().join(' ') : result.message || 'Status gagal diperbarui.');
                    order.status = result.status;
                    await loadOrdersFromLaravel();
                    render();
                    notify(result.message || 'Status pesanan berhasil diperbarui.');
                } catch (error) {
                    select.value = previousStatus;
                    select.disabled = false;
                    notify(error.message || 'Status pesanan gagal diperbarui.');
                }
                return;
            }

            const previousStatus = order.status;
            order.status = select.value;
            if (order.status === 'Sudah Diambil' && previousStatus !== 'Sudah Diambil') order.pickedUpISO = todayISO();
            else if (order.status !== 'Sudah Diambil') delete order.pickedUpISO;
            save();
            render();
            notify(order.status === 'Sudah Diambil' ? 'Pesanan ditandai sudah diambil pada ' + pickupDateLabel(order).replace(/<[^>]*>/g, '').replace(/^Diambil /, '') + '.' : 'Status pesanan diperbarui.');
        };
    });
    document.querySelectorAll('[data-use]').forEach(button => button.onclick = () => useStock(button.dataset.use));
    ['buyBtn', 'buyBtn2'].forEach(id => { const button = document.querySelector('#' + id); if (button) button.onclick = purchaseDialog; });
}
let stockApiLoaded = false;
let stockApiLoading = false;
let stockEmployeeId = null;
let ordersApiLoaded = false;
let ordersApiLoading = false;

async function loadOrdersFromLaravel() {
    const response = await fetch(window.LarismaLaravel.operationsDataUrl, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || 'Gagal membaca antrean pesanan.');
    state.backOrders = data.orders || [];
}

async function loadStockFromLaravel() {
    const response = await fetch('/belakang/stok/data', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || 'Gagal membaca data stok.');
    state.stock = data.stock || [];
    state.expenses = data.expenses || [];
    stockEmployeeId = data.employeeId;
}

async function saveStockToLaravel(url, payload) {
    if (!stockEmployeeId) throw new Error('Belum ada pegawai aktif di database untuk mencatat transaksi.');
    const token = document.querySelector('meta[name=csrf-token]')?.content;
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token || '' },
        body: JSON.stringify(payload),
    });
    const data = await response.json();
    if (!response.ok) {
        const validation = data.errors ? Object.values(data.errors).flat().join(' ') : '';
        throw new Error(validation || data.message || 'Transaksi gagal disimpan.');
    }
    await loadStockFromLaravel();
    return data.message || 'Transaksi berhasil disimpan.';
}

async function backAfterRender() {
    if (!window.LarismaLaravel || state.user?.role !== 'back') return;
    const pending = [];
    if (!ordersApiLoaded && !ordersApiLoading) {
        ordersApiLoading = true;
        pending.push(loadOrdersFromLaravel().then(() => { ordersApiLoaded = true; }).catch(error => {
            notify('Antrean belum bisa dimuat dari Laravel: ' + error.message);
        }).finally(() => { ordersApiLoading = false; }));
    }
    if (!stockApiLoaded && !stockApiLoading) {
        stockApiLoading = true;
        pending.push(loadStockFromLaravel().then(() => { stockApiLoaded = true; }).catch(error => {
            notify('Stok belum bisa dimuat dari Laravel: ' + error.message);
        }).finally(() => { stockApiLoading = false; }));
    }
    if (pending.length) {
        await Promise.all(pending);
        render();
    }
}

const stockQtyAllowsFraction = item => ['liter', 'kg', 'kilogram'].includes(String(item.unit).toLowerCase());

const stockQtyValid = (qty, item) => Number.isFinite(qty) && qty > 0 && (stockQtyAllowsFraction(item) ? Math.abs(qty * 10 - Math.round(qty * 10)) < 1e-8 : Number.isInteger(qty));

const stockQtyStep = item => stockQtyAllowsFraction(item) ? '.1' : '1';

const stockQtyMin = item => stockQtyAllowsFraction(item) ? '.1' : '1';

function stockArtwork(item) {
    const common = 'stroke="#092f72" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"';
    const bottle = '<path d="M18 8h12v5l4 4v22a3 3 0 0 1-3 3H17a3 3 0 0 1-3-3V17l4-4V8Z" fill="#dcecff" ' + common + '/><path d="M19 8h10V5H19z" fill="#84b9ed" ' + common + '/><path d="M15 22h18v11H15z" fill="#fffefa" stroke="#1265b4" stroke-width="1.7"/><path d="M19 27h10" stroke="#1265b4" stroke-width="1.8" stroke-linecap="round"/>',
        name = String(item.name || '').toLowerCase();
    let art;
    if (name.includes('plastik')) art = '<path d="M15 13c2 3 5 4 9 4s7-1 9-4l-2 8 3 17H14l3-17-2-8Z" fill="#eaf4ff" fill-opacity=".8" ' + common + '/><path d="M17 13c2 3 4 4 7 4s5-1 7-4m-14 8h14" fill="none" stroke="#1265b4" stroke-width="1.7" stroke-linecap="round"/><path d="M20 13c0-2 2-3 4-3s4 1 4 3" fill="none" stroke="#84b9ed" stroke-width="2" stroke-linecap="round"/>';
    else if (name.includes('solasi')) art = '<circle cx="22" cy="25" r="15" fill="#f3e4c9" ' + common + '/><circle cx="22" cy="25" r="7" fill="#fffefa" stroke="#1265b4" stroke-width="2"/><path d="m32 35 8 7-8 1-5-5" fill="#84b9ed" ' + common + '/><path d="M34 16c2 2 3 4 3 7" fill="none" stroke="#1265b4" stroke-width="1.6" stroke-linecap="round"/>';
    else if (name.includes('molto')) art = '<path d="M19 10h11v5l5 5v19a3 3 0 0 1-3 3H15a3 3 0 0 1-3-3V20l7-5v-5Z" fill="#dcecff" ' + common + '/><path d="M20 10h9V6h-9z" fill="#84b9ed" ' + common + '/><path d="M16 25h18v9H16z" fill="#fffefa" stroke="#1265b4" stroke-width="1.7"/><path d="m25 26 1.6 3.2 3.5.5-2.5 2.4.6 3.4-3.2-1.7-3.1 1.7.6-3.4-2.5-2.4 3.4-.5L25 26Z" fill="#84b9ed" stroke="#1265b4" stroke-width="1.2"/>';
    else if (name.includes('pemutih')) art = '<path d="M20 7h11v6l5 5v21a3 3 0 0 1-3 3H16a3 3 0 0 1-3-3V18l7-5V7Z" fill="#eaf4ff" ' + common + '/><path d="M20 7h11V4H20z" fill="#fffefa" ' + common + '/><path d="M16 23h17v10H16z" fill="#fffefa" stroke="#1265b4" stroke-width="1.7"/><path d="m24 24 1.2 2.7 2.9.4-2.1 2 .5 2.8-2.5-1.3-2.5 1.3.5-2.8-2.1-2 2.9-.4L24 24Z" fill="#84b9ed" stroke="#1265b4" stroke-width="1.1"/>';
    else if (name.includes('sabun colek')) art = '<path d="M10 24h28l-3 15H13l-3-15Z" fill="#dcecff" ' + common + '/><path d="M13 24c1-6 5-8 8-5 3-6 8-6 10 0 4-2 7 0 7 5" fill="#fffefa" ' + common + '/><circle cx="18" cy="18" r="2.2" fill="#84b9ed"/><circle cx="25" cy="16" r="2.5" fill="#dcecff" stroke="#1265b4" stroke-width="1.5"/><circle cx="32" cy="19" r="2" fill="#84b9ed"/><path d="M17 31h14" stroke="#1265b4" stroke-width="1.7" stroke-linecap="round"/>';
    else if (name.includes('kertas cetak bon')) art = '<path d="M15 15a12 12 0 1 1 24 0v2H15v-2Z" fill="#dcecff" ' + common + '/><path d="M15 17h24v3H15z" fill="#84b9ed" ' + common + '/><path d="M19 20h16v22H19z" fill="#fffefa" ' + common + '/><path d="M23 26h8m-8 5h8m-8 5h5" stroke="#1265b4" stroke-width="1.7" stroke-linecap="round"/><path d="M19 39h2l2 3 2-3 2 3 2-3 2 3 2-3 2 3" fill="none" stroke="#1265b4" stroke-width="1.5" stroke-linejoin="round"/>';
    else art = bottle;
    return '<svg viewBox="0 0 48 48" width="27" height="27" fill="none" aria-hidden="true" focusable="false">' + art + '</svg>';
}
// Satu pesanan = banyak item. Pesanan lama (satu layanan + berat) otomatis dibaca sebagai satu item.

function parseMoneyInput(value) { return Number(String(value).replace(/\D/g, '')) || 0 }

function purchaseDialog() { modal('Catat pembelian kebutuhan', '<div class="form-grid"><div class="field wide"><label>Barang</label><select id="buyItem">' + state.stock.map(s => '<option value="' + s.id + '">' + s.code + ' · ' + s.name + '</option>').join('') + '</select></div><div class="field"><label>Tanggal pembelian</label><input id="buyDate" type="date" value="' + todayISO() + '"></div><div class="field"><label id="buyQtyLabel">Jumlah dibeli</label><input id="buyQty" type="number" min="1" step="1" value="1"></div><div class="field"><label id="buyPriceLabel">Harga per unit saat beli</label><input id="buyPrice" type="text" inputmode="numeric" autocomplete="off" placeholder="Contoh: 22.000"></div><div class="field"><label>Total uang keluar</label><input id="buyTotal" readonly value="Rp0"></div></div><div class="notice">Masukkan jumlah barang dalam satuannya dan harga untuk setiap satuan. Total pembelian otomatis menjadi uang keluar, sedangkan jumlah barang menambah stok.</div><div class="form-actions"><button class="btn primary" id="saveBuy">Simpan pembelian</button></div></div>'); let item = document.querySelector('#buyItem'), q = document.querySelector('#buyQty'), p = document.querySelector('#buyPrice'), total = document.querySelector('#buyTotal'), calc = () => total.value = fmt(Number(q.value) * parseMoneyInput(p.value)), setUnit = () => { let s = state.stock.find(x => x.id === item.value); document.querySelector('#buyQtyLabel').textContent = 'Jumlah dibeli (' + s.unit + ')'; document.querySelector('#buyPriceLabel').textContent = 'Harga per ' + s.unit + ' saat beli'; q.min = stockQtyMin(s); q.step = stockQtyStep(s); if (q.value && !stockQtyValid(Number(q.value), s)) q.value = '1'; calc() }; item.onchange = setUnit; setUnit(); q.oninput = calc; p.oninput = () => { let value = p.value, cursor = p.selectionStart ?? value.length, digitsBefore = value.slice(0, cursor).replace(/\D/g, '').length, digits = value.replace(/\D/g, ''); p.value = digits ? Number(digits).toLocaleString('id-ID') : ''; let next = 0, seen = 0; while (next < p.value.length && seen < digitsBefore) { if (/\d/.test(p.value[next])) seen++; next++ } p.setSelectionRange(next, next); calc() }; document.querySelector('#saveBuy').onclick = async () => { let s = state.stock.find(x => x.id === item.value), qty = Number(q.value), unitPrice = parseMoneyInput(p.value), dateISO = document.querySelector('#buyDate').value; if (!dateISO || !unitPrice) { notify('Lengkapi tanggal, jumlah, dan harga per satuan.'); return } if (!stockQtyValid(qty, s)) { notify(stockQtyAllowsFraction(s) ? 'Jumlah harus lebih dari 0 dan kelipatan 0,1 ' + s.unit + '.' : 'Jumlah ' + s.unit + ' harus bilangan bulat minimal 1.'); return } const button = document.querySelector('#saveBuy'); button.disabled = true; try { const message = await saveStockToLaravel('/belakang/stok/barang-masuk', { penerimaan: { tanggal: dateISO, id_pegawai: stockEmployeeId, items: [{ id_barang: s.id, jumlah: qty, harga_per_unit: unitPrice }] } }); render(); notify(message); } catch (error) { button.disabled = false; notify(error.message); } } }

function useStock(id) { let s = state.stock.find(x => x.id === id); modal('Catat pemakaian stok', '<p class="muted" style="font-size:11px">Stok akan dikurangi dari batch pembelian paling lama (FIFO).</p><div class="field"><label>Jumlah ' + s.unit + ' digunakan · tersedia ' + s.qty + '</label><input id="useQty" type="number" min="' + stockQtyMin(s) + '" step="' + stockQtyStep(s) + '" max="' + s.qty + '" value="1"></div><div class="field" style="margin-top:10px"><label>Tanggal pemakaian</label><input id="useDate" type="date" value="' + todayISO() + '"></div><div class="form-actions"><button class="btn primary" id="saveUse">Simpan pemakaian</button></div>'); let input = document.querySelector('#useQty'); if (input.value && Number(input.value) > s.qty && s.qty > 0) input.value = String(s.qty); document.querySelector('#saveUse').onclick = async () => { let qty = Number(input.value), dateISO = document.querySelector('#useDate').value; if (!dateISO || !stockQtyValid(qty, s)) { notify(stockQtyAllowsFraction(s) ? 'Jumlah harus lebih dari 0 dan kelipatan 0,1 ' + s.unit + '.' : 'Jumlah ' + s.unit + ' harus bilangan bulat minimal 1.'); return } if (qty > s.qty) { notify('Jumlah melebihi stok tersedia.'); return } const button = document.querySelector('#saveUse'); button.disabled = true; try { const message = await saveStockToLaravel('/belakang/stok/barang-keluar', { pengeluaran: { tanggal: dateISO, id_pegawai: stockEmployeeId, items: [{ id_barang: s.id, jumlah_pengambilan: qty }] } }); render(); notify(message); } catch (error) { button.disabled = false; notify(error.message); } } }window.LarismaRoles = window.LarismaRoles || {}; window.LarismaRoles.back = { backupLabel: 'Pegawai bagian belakang', backupFile: 'pegawai-bagian-belakang', backupNote: 'Backup ini mencakup antrean proses dan data stok bagian belakang. Impor hanya memperbarui bagian belakang.', exportBackup: () => ({ back: { orders: structuredClone(state.backOrders), stock: structuredClone(state.stock), expenses: structuredClone(state.expenses), movements: structuredClone(state.movements), stockCatalogVersion: state.stockCatalogVersion } }), applyBackup: ({ back }) => { state.backOrders = structuredClone(back.orders); state.stock = structuredClone(back.stock); state.expenses = structuredClone(back.expenses); state.movements = structuredClone(back.movements); state.stockCatalogVersion = Number(back.stockCatalogVersion); const progress = new Map(state.backOrders.map(order => [order.id, order])); state.frontOrders = state.frontOrders.map(order => { const operational = progress.get(order.id); return operational ? { ...order, status: operational.status || order.status, pickedUpISO: operational.pickedUpISO || order.pickedUpISO } : order; }); }, label: "Pegawai bagian belakang", nav: [["home", "⌂", "Beranda"], ["operations", "◉", "Operasional"], ["stock", "▧", "Stok & Belanja"]], views: ["home", "operations", "stock"], home: backHome, operations: backOperations, stock: backStock, bind: backBind, afterRender: backAfterRender };


