// Tampilan dan aturan layar staf bagian depan. Shared state/helpers berada di app.js.
let frontApiLoaded = false;
let frontApiLoading = false;
let frontEmployeeId = null;
let frontCategories = [];
let frontCustomers = [];
let frontWorkHours = { start: 7, end: 20 };

function frontCatalog() {
  return frontCategories;
}

async function loadFrontDataFromLaravel() {
  const response = await fetch('/depan/pesanan/data', {
    headers: { Accept: 'application/json' },
    credentials: 'same-origin',
  });
  const data = await response.json();
  if (!response.ok) throw new Error(data.message || 'Gagal memuat data pesanan dari database.');
  frontCategories = Array.isArray(data.categories) ? data.categories : [];
  frontCustomers = Array.isArray(data.customers) ? data.customers : [];
  state.frontOrders = Array.isArray(data.orders) ? data.orders : [];
  frontEmployeeId = data.employeeId ?? null;
  if (
    data.workHours &&
    Number.isFinite(Number(data.workHours.start)) &&
    Number.isFinite(Number(data.workHours.end)) &&
    Number(data.workHours.start) < Number(data.workHours.end)
  ) {
    frontWorkHours = {
      start: Number(data.workHours.start),
      end: Number(data.workHours.end),
    };
  }
  save();
}

async function requestFrontApi(url, method, payload) {
  const token = document.querySelector('meta[name=csrf-token]')?.content;
  const response = await fetch(url, {
    method,
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': token || '',
    },
    body: JSON.stringify(payload),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const validation = data.errors ? Object.values(data.errors).flat().join(' ') : '';
    throw new Error(validation || data.message || 'Permintaan gagal diproses.');
  }
  return data;
}

async function frontAfterRender() {
  if (!state.user || state.user.role !== 'front') {
    frontApiLoaded = false;
    return;
  }
  if (frontApiLoaded || frontApiLoading) return;
  frontApiLoading = true;
  try {
    await loadFrontDataFromLaravel();
    frontApiLoaded = true;
    render();
  } catch (error) {
    notify(error.message || 'Gagal menyambungkan data pegawai depan ke database.');
  } finally {
    frontApiLoading = false;
  }
}

function frontHome() {
  let count = status => state.frontOrders.filter(o => o.status === status).length;
  const staffName = esc(state.user?.name || 'Pegawai');
  return header('Selamat datang, ' + staffName, 'Terima pesanan, catat pembayaran, dan siapkan nota pelanggan.', '<button class="btn primary" data-view="cashier">＋ Catat pesanan</button><span class="pill"><i class="dot"></i> Staf depan</span>') +
    '<div class="grid stats">' +
    stat('Pesanan hari ini', state.frontOrders.length, '▤', 'Catatan pesanan masuk') +
    stat('Sedang diproses', count('Diproses'), '◌', 'Pakaian sedang dikerjakan', 'gold') +
    stat('Siap diambil', count('Siap Diambil'), '✓', 'Menunggu pelanggan') +
    stat('Belum lunas', state.frontOrders.filter(o => Number(o.paid || 0) < Number(o.total || 0)).length, 'Rp', 'Periksa sebelum diserahkan', 'red') +
    '</div>' + ordersPanel(state.frontOrders.slice(0, 4));
}

function frontPaymentSelect(o) {
  let current = o.method || ((Number(o.paid || 0) < Number(o.total || 0)) ? 'Belum bayar' : 'Tunai');
  return '<select class="select payment-select" data-payment-id="' + esc(o.id) + '" aria-label="Status pembayaran ' + esc(o.name) + '"><option value="Tunai" ' + (current === 'Tunai' ? 'selected' : '') + '>Lunas · Tunai</option><option value="QRIS" ' + (current === 'QRIS' ? 'selected' : '') + '>Lunas · QRIS</option><option value="Transfer" ' + (current === 'Transfer' ? 'selected' : '') + '>Lunas · Transfer</option><option value="Belum bayar" ' + (current === 'Belum bayar' ? 'selected' : '') + '>Belum dibayar</option></select>';
}

function frontServiceDurationHours(service) {
  if (Number(service?.durationHours) > 0) return Number(service.durationHours);
  const name = String(service?.name || '').toLowerCase();
  const jam = name.match(/(\d+)\s*jam/);
  if (jam) return Math.max(1, Number(jam[1]));
  const rangeHari = name.match(/(\d+)\s*[-–]\s*(\d+)\s*hari/);
  if (rangeHari) return Math.max(1, Number(rangeHari[2])) * 24;
  const hari = name.match(/(\d+)\s*hari/);
  if (hari) return Math.max(1, Number(hari[1])) * 24;
  if (name.includes('express')) return 24;
  if (String(service?.unit || '').toLowerCase() === 'pcs') return 72;
  return 48;
}

function frontFormatDurationLabel(hours) {
  if (hours < 24) return hours + ' jam';
  return Math.ceil(hours / 24) + ' hari';
}

function frontFormatDateTime(date, withYear = true) {
  const dateText = new Intl.DateTimeFormat('id-ID', withYear
    ? { day: '2-digit', month: 'short', year: 'numeric' }
    : { day: '2-digit', month: 'short' }).format(date);
  const timeText = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  }).format(date).replace(':', '.');
  return dateText + ' · ' + timeText;
}

function frontFormatWorkHoursLabel() {
  const pad = h => String(Math.floor(Number(h) || 0)).padStart(2, '0') + '.00';
  return pad(frontWorkHours.start) + '–' + pad(frontWorkHours.end);
}

function frontCalculateEstimatedDone(startDate, hours) {
  const startHour = Number(frontWorkHours?.start ?? 7);
  const endHour = Number(frontWorkHours?.end ?? 20);
  const startMinute = startHour * 60;
  const endMinute = endHour * 60;

  const cursor = new Date(startDate.getTime());
  cursor.setSeconds(0, 0);
  let minuteOfDay = (cursor.getHours() * 60) + cursor.getMinutes();

  if (minuteOfDay < startMinute) {
    cursor.setHours(startHour, 0, 0, 0);
  } else if (minuteOfDay > endMinute) {
    cursor.setDate(cursor.getDate() + 1);
    cursor.setHours(startHour, 0, 0, 0);
  }

  const safeHours = Math.max(0, Math.floor(Number(hours) || 0));
  const days = Math.floor(safeHours / 24);
  let remainingMinutes = (safeHours % 24) * 60;

  if (days > 0) {
    cursor.setDate(cursor.getDate() + days);
  }

  while (remainingMinutes > 0) {
    minuteOfDay = (cursor.getHours() * 60) + cursor.getMinutes();

    if (minuteOfDay < startMinute) {
      cursor.setHours(startHour, 0, 0, 0);
      minuteOfDay = startMinute;
    } else if (minuteOfDay >= endMinute) {
      cursor.setDate(cursor.getDate() + 1);
      cursor.setHours(startHour, 0, 0, 0);
      minuteOfDay = startMinute;
    }

    const availableMinutes = endMinute - minuteOfDay;

    if (remainingMinutes <= availableMinutes) {
      cursor.setMinutes(cursor.getMinutes() + remainingMinutes);
      remainingMinutes = 0;
    } else {
      remainingMinutes -= availableMinutes;
      cursor.setDate(cursor.getDate() + 1);
      cursor.setHours(startHour, 0, 0, 0);
    }
  }

  return cursor;
}

function frontEstimatedDoneFromRows(rows, svcFn) {
  const now = new Date();
  const entries = rows.map(r => {
    const service = svcFn(r.service);
    const hours = frontServiceDurationHours(service);
    const target = frontCalculateEstimatedDone(now, hours);
    return {
      name: service.name,
      hours,
      label: frontFormatDurationLabel(hours),
      full: frontFormatDateTime(target, true),
      short: frontFormatDateTime(target, false),
    };
  });
  const distinct = new Set(entries.map(e => e.hours));
  if (distinct.size <= 1) {
    const first = entries[0];
    return first ? esc(first.full + ' (' + first.label + ')') : '-';
  }
  return '<div class="order-eta-list">' + entries.map(e =>
    '<div class="order-eta-item"><span>' + esc(e.name) + '</span><strong>' + esc(e.short) + ' (' + esc(e.label) + ')</strong></div>'
  ).join('') + '</div>';
}

function frontHasMixedEstimates(o) {
  if (typeof o.hasMixedEstimates === 'boolean') return o.hasMixedEstimates;
  const items = orderItems(o);
  const distinct = new Set(items.map(i => Number(i.estimatedHours || 0)).filter(Boolean));
  return distinct.size > 1;
}

function frontItemsWithEta(o) {
  const items = orderItems(o);
  const mixed = frontHasMixedEstimates(o);
  if (mixed) {
    return '<div class="front-service-list">' + items.map(i =>
      '<div class="front-service-item"><span>' + esc(i.service) + ' · ' + esc(qtyText(i)) + '</span>' +
      (i.estimatedDoneShort || i.estimatedDone
        ? '<small class="front-item-eta">Selesai ' + esc(i.estimatedDoneShort || i.estimatedDone) + '</small>'
        : '') +
      '</div>'
    ).join('') + '</div>';
  }
  return '<div class="front-service-list">' + itemsSummary(o) +
    (o.estimatedDone ? '<div class="front-eta tiny muted">Rencana selesai: ' + esc(o.estimatedDone) + '</div>' : '') +
    '</div>';
}

function frontReceipt(o) {
  const items = orderItems(o);
  const mixed = frontHasMixedEstimates(o);
  if (!mixed) {
    let html = receipt(o);
    if (o.estimatedDone) {
      const etaLine = '<div class="receipt-line"><span>Rencana selesai</span><span>' + esc(o.estimatedDone) + '</span></div>';
      html = html.replace(
        '<div class="receipt-line"><strong>',
        etaLine + '<div class="receipt-line"><strong>'
      );
    }
    return html;
  }
  return '<div class="receipt"><div class="receipt-head"><img class="receipt-logo" src="' + esc((window.LarismaLaravel?.assetBase || '') + 'assets/logo-larisma.jpg') + '" alt="Larisma Laundry"><p>Sarijadi · Terima kasih sudah mempercayakan cucianmu</p></div><div class="receipt-line"><span>No. nota</span><span>' + esc(o.id) + '</span></div><div class="receipt-line"><span>Tanggal</span><span>' + esc(o.date) + '</span></div><div class="receipt-line"><strong>' + esc(o.name) + '</strong><span></span></div>' +
    items.map(i => '<div class="receipt-line"><span>' + esc(i.service) + '<br><span class="tiny muted">' + esc(qtyText(i)) + ' × ' + fmt(i.rate) + '</span>' + (i.estimatedDoneShort || i.estimatedDone ? '<br><span class="tiny receipt-item-eta">Rencana selesai: ' + esc(i.estimatedDoneShort || i.estimatedDone) + '</span>' : '') + '</span><span>' + fmt(i.subtotal) + '</span></div>').join('') +
    '<div class="receipt-line"><span>Pembayaran</span><span>' + esc(o.method) + '</span></div><div class="receipt-line receipt-total"><span>Total</span><span>' + fmt(o.total) + '</span></div><div class="receipt-note">Akan kami rawat sepenuh hati ✿</div><button class="btn outline no-print" style="width:100%;margin-top:12px" onclick="window.print()">▧ Cetak nota</button></div>';
}

function frontOrderStatusControl(o) {
  const paid = Number(o.paid || 0) >= Number(o.total || 0);
  const pickupAction = o.status === 'Siap Diambil'
    ? '<button class="front-pickup-action" type="button" data-pickup="' + esc(o.id) + '" ' + (paid ? '' : 'disabled title="Lunasi pesanan sebelum diserahkan kepada pelanggan."') + '><span aria-hidden="true">✓</span> Tandai sudah diambil</button>' + (paid ? '' : '<small class="front-pickup-hint">Lunasi pembayaran dulu untuk mengaktifkan.</small>')
    : '';
  return '<div class="order-status-cell"><span class="status ' + sclass(o.status) + '">' + esc(o.status) + '</span>' + pickupDateLabel(o) + pickupAction + '</div>';
}

function frontEmployeeOrderRows(arr) {
  return arr.length
    ? arr.map(o => '<tr><td data-label="Pelanggan / ID nota"><div class="customer"><span class="customer-badge">' + initials(o.name) + '</span><span>' + esc(o.name) + '<br><span class="tiny muted">' + esc(o.id) + (o.phone ? ' · ' + esc(o.phone) : '') + '</span></span></div></td><td data-label="Layanan">' + frontItemsWithEta(o) + '</td><td data-label="Total">' + fmt(o.total) + '</td><td data-label="Status cucian">' + frontOrderStatusControl(o) + '</td><td data-label="Pembayaran">' + frontPaymentSelect(o) + '</td><td data-label="Detail"><button class="text-btn" type="button" data-detail="' + esc(o.id) + '">Detail</button></td><td data-label="Nota"><button class="text-btn" type="button" data-receipt="' + esc(o.id) + '">Nota</button></td></tr>').join('')
    : '<tr><td colspan="7"><div class="empty">Tidak ada pesanan yang cocok dengan filter.</div></td></tr>';
}

function getFilteredFrontOrders() {
  const f = state.filter || 'Semua';
  const q = String(state.frontSearch || '').trim().toLowerCase();
  const dateFrom = String(state.frontDateFrom || '').trim();
  const dateTo = String(state.frontDateTo || '').trim();
  return state.frontOrders.filter(o => {
    const orderDate = String(o.dateISO || '');
    const matchStatus = f === 'Semua' || o.status === f || (f === 'Belum Lunas' && Number(o.paid || 0) < Number(o.total || 0));
    const matchFrom = !dateFrom || (orderDate && orderDate >= dateFrom);
    const matchTo = !dateTo || (orderDate && orderDate <= dateTo);
    const matchQuery = !q ||
      String(o.name || '').toLowerCase().includes(q) ||
      String(o.id || '').toLowerCase().includes(q) ||
      String(o.phone || '').toLowerCase().includes(q);
    return matchStatus && matchFrom && matchTo && matchQuery;
  });
}

function openFrontOrderDetail(o) {
  const items = orderItems(o);
  const total = Number(o.total || 0);
  const paid = Number(o.paid || 0);
  const remaining = Math.max(0, total - paid);
  const payLabel = o.paymentStatus || (paid >= total ? 'Lunas' : paid > 0 ? 'DP' : 'Belum lunas');
  const payClass = paid >= total ? 'ready' : 'unpaid';
  modal('Detail pesanan · ' + esc(o.id), `
    <div class="order-detail">
      <div class="order-detail-grid">
        <div class="order-detail-box">
          <div class="tiny muted">Pelanggan</div>
          <strong>${esc(o.name)}</strong>
          <div class="tiny muted">${o.customerId ? esc(o.customerId) + ' · ' : ''}${o.phone ? esc(o.phone) : 'Tanpa no. HP'}</div>
        </div>
        <div class="order-detail-box">
          <div class="tiny muted">Masuk & Rencana Selesai</div>
          <strong>${esc(o.date || o.dateISO || '-')}</strong>
          <div class="tiny muted">${o.estimatedDone ? 'Rencana selesai: ' + esc(o.estimatedDone) + (o.estimatedLabel ? ' (' + esc(o.estimatedLabel) + ')' : '') : ''}</div>
          <div class="tiny muted">${o.employeeName ? 'Dicatat oleh ' + esc(o.employeeName) : 'Pegawai depan'}</div>
        </div>
        <div class="order-detail-box">
          <div class="tiny muted">Status Cucian</div>
          <div style="margin-top:4px">${orderStatusCell(o)}</div>
        </div>
        <div class="order-detail-box">
          <div class="tiny muted">Pembayaran</div>
          <div class="order-detail-pay"><span class="status ${payClass}">${esc(payLabel)}</span><span class="tiny muted">${esc(o.method || 'Belum bayar')}</span></div>
        </div>
      </div>

      <div class="order-detail-section">
        <h4>Rincian layanan</h4>
        <div class="table-wrap">
          <table class="table order-detail-table">
            <thead><tr><th>Layanan</th><th>Jumlah</th><th>Tarif</th><th>Rencana selesai</th><th>Subtotal</th></tr></thead>
            <tbody>
              ${items.map(i => '<tr><td>' + esc(i.service) + '</td><td>' + esc(qtyText(i)) + '</td><td>' + fmt(i.rate) + '/' + esc(i.unit) + '</td><td>' + esc(i.estimatedDoneShort || i.estimatedDone || o.estimatedDone || '-') + '</td><td><strong>' + fmt(i.subtotal) + '</strong></td></tr>').join('')}
            </tbody>
          </table>
        </div>
      </div>

      <div class="order-detail-summary">
        <div class="order-detail-line"><span>Total tagihan</span><strong>${fmt(total)}</strong></div>
        <div class="order-detail-line"><span>Sudah dibayar</span><span>${fmt(paid)}</span></div>
        <div class="order-detail-line"><span>Sisa tagihan</span><strong class="${remaining > 0 ? 'low' : ''}">${fmt(remaining)}</strong></div>
      </div>

      <div class="order-detail-note">
        <span class="tiny muted">Catatan pesanan</span>
        <p>${o.note ? esc(o.note) : '<span class="muted">Tidak ada catatan.</span>'}</p>
      </div>

      <div class="form-actions">
        <button type="button" class="btn primary" id="detailOpenReceipt">Lihat / Cetak Nota</button>
      </div>
    </div>
  `);
  const receiptBtn = document.querySelector('#detailOpenReceipt');
  if (receiptBtn) receiptBtn.onclick = () => modal('Nota pesanan', frontReceipt(o));
  document.querySelector('.modal')?.classList.add('order-detail-modal');
}

function frontOrders() {
  let f = state.filter || 'Semua',
    q = state.frontSearch || '',
    dateFrom = state.frontDateFrom || '',
    dateTo = state.frontDateTo || '',
    hasRange = Boolean(dateFrom || dateTo),
    arr = getFilteredFrontOrders();
  return header('Daftar pesanan', 'Cari nama, no. HP, nomor nota, atau filter berdasarkan rentang tanggal dan status.', '<button class="btn primary" data-view="cashier">＋ Pesanan baru</button>') +
    '<article class="card panel front-orders-panel"><div class="toolbar front-toolbar front-orders-toolbar"><div class="search front-order-search"><input id="searchOrder" value="' + esc(q) + '" placeholder="Cari pelanggan, no. HP, atau nomor nota..."></div><div class="front-date-filter"><label class="tiny muted" for="filterDateFrom">Dari</label><input type="date" id="filterDateFrom" value="' + esc(dateFrom) + '" aria-label="Tanggal mulai"><label class="tiny muted" for="filterDateTo">Sampai</label><input type="date" id="filterDateTo" value="' + esc(dateTo) + '" aria-label="Tanggal akhir">' + (hasRange ? '<button type="button" class="text-btn" id="clearFilterDate">Reset tanggal</button>' : '') + '</div><div class="tabs front-order-tabs">' +
    ['Semua', 'Baru Masuk', 'Diproses', 'Siap Diambil', 'Sudah Diambil', 'Belum Lunas'].map(x => '<button type="button" class="' + (f === x ? 'active' : '') + '" data-filter="' + x + '">' + x + '</button>').join('') +
    '</div></div><div class="front-order-count tiny muted" id="frontOrderCount">Menampilkan ' + arr.length + ' dari ' + state.frontOrders.length + ' pesanan</div><div class="table-wrap"><table class="table front-orders-table"><colgroup><col><col><col><col><col><col><col></colgroup><thead><tr><th rowspan="2">Pelanggan / ID nota</th><th rowspan="2">Layanan</th><th rowspan="2">Total</th><th rowspan="2">Status cucian</th><th rowspan="2">Pembayaran</th><th colspan="2" class="front-actions-heading">Aksi</th></tr><tr><th>Detail</th><th>Nota</th></tr></thead><tbody id="orderBody">' +
    frontEmployeeOrderRows(arr) +
    '</tbody></table></div></article>';
}

function frontCustomerDatalistOptions() {
  return frontCustomers.map(c => {
    const label = c.phone ? c.name + ' · ' + c.phone : c.name;
    return '<option value="' + esc(c.name) + '" label="' + esc(label) + '"></option>';
  }).join('');
}

function frontCashier() {
  return header('Kasir · pesanan baru', 'Catat pesanan pelanggan. Total dihitung otomatis sebelum nota dibuat.', '<span class="pill"><i class="dot"></i> Mode Kasir</span>') + `
    <div class="split cashier-layout">
      <article class="card panel cashier-panel">
        <div class="panel-head cashier-panel-head"><div><h3>Pesanan baru</h3><p>Isi detail cucian dan pembayaran pelanggan.</p></div><span class="pill">Nota digital</span></div>
        <form id="orderForm" class="cashier-form">
          <input type="hidden" name="customer_id" id="customerIdInput" value="">
          <section class="cashier-section">
            <div class="cashier-section-heading"><span>1</span><div><h4>Data pelanggan</h4><p>Pilih pelanggan terdaftar atau ketik nama pelanggan baru.</p></div></div>
            <div class="form-grid">
              <div class="field"><label>Nama pelanggan</label><input name="name" id="customerNameInput" list="frontCustomerList" required placeholder="Nama pelanggan" autocomplete="off"><datalist id="frontCustomerList">${frontCustomerDatalistOptions()}</datalist><small class="tiny muted" id="customerMatchHint"></small></div>
              <div class="field"><label>No. telepon</label><input name="phone" id="customerPhoneInput" inputmode="tel" placeholder="08xx xxxx xxxx"></div>
            </div>
          </section>
          <section class="cashier-section">
            <div class="cashier-section-heading"><span>2</span><div><h4>Item cucian</h4><p>Pilih layanan, lalu masukkan berat atau jumlah.</p></div></div>
            <div id="itemRows" class="item-rows"></div>
            <button type="button" class="btn soft item-add" id="addItem">＋ Tambah item</button>
          </section>
          <section class="cashier-section">
            <div class="cashier-section-heading"><span>3</span><div><h4>Pembayaran</h4><p>Pilih metode atau tandai belum dibayar.</p></div></div>
            <div class="field"><label>Metode pembayaran</label><select name="payment"><option value="Tunai">Lunas · Tunai</option><option value="QRIS">Lunas · QRIS</option><option value="Transfer">Lunas · Transfer</option><option value="Belum bayar">Belum dibayar</option></select></div>
            <div class="field cashier-note"><label>Catatan pesanan <span class="muted">opsional</span></label><input name="note" placeholder="Contoh: pisahkan pakaian putih"></div>
          </section>
          <div class="order-total"><div class="order-total-row"><span class="order-total-label">Total pembayaran</span><strong class="order-total-value" id="calc">Rp14.000</strong></div><div class="order-eta-row"><span class="tiny muted">Rencana selesai</span><strong id="estimatedDone">-</strong></div><span class="order-total-hint">Subtotal dan rencana selesai dihitung otomatis sesuai paket layanan dan jam operasional (${esc(frontFormatWorkHoursLabel())}).</span></div>
          <div class="form-actions order-actions"><button type="submit" class="btn primary cashier-submit" id="orderSubmitBtn">Simpan pesanan & buat nota</button><button type="reset" class="btn danger cashier-reset" id="clearOrder">Kosongkan form</button></div>
        </form>
      </article>
      <article class="card panel cashier-receipt-panel"><div class="panel-head"><div><h3>Pratinjau nota</h3><p>Nota digital setelah pesanan disimpan.</p></div></div><div id="receiptPreview"><div class="empty">Nota akan muncul setelah pesanan disimpan.</div></div></article>
    </div>`;
}

function frontBind() {
  const washerControl = document.querySelector('[data-washer-toggle]');
  if (washerControl) {
    const washerArt = washerControl.closest('.banner-art');
    const toggleWasher = () => {
      const spinning = washerArt.classList.toggle('is-spinning');
      washerControl.setAttribute('aria-pressed', String(spinning));
      washerControl.setAttribute('aria-label', spinning ? 'Hentikan putaran cucian' : 'Ketuk untuk memutar cucian');
    };
    washerControl.addEventListener('click', toggleWasher);
    washerControl.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); toggleWasher(); }
    });
  }

  document.querySelectorAll('[data-filter]').forEach(button => button.onclick = () => {
    state.filter = button.dataset.filter;
    save();
    render();
  });

  const viewRoot = document.querySelector('#view');
  if (viewRoot) {
    viewRoot.addEventListener('click', async e => {
      const pickupBtn = e.target.closest('[data-pickup]');
      if (pickupBtn) {
        const orderId = pickupBtn.dataset.pickup;
        const order = state.frontOrders.find(item => String(item.id) === String(orderId));
        if (!order) return;
        if (Number(order.paid || 0) < Number(order.total || 0)) {
          notify('Lunasi pesanan sebelum menandai sudah diambil.');
          return;
        }
        pickupBtn.disabled = true;
        try {
          const result = await requestFrontApi('/depan/pesanan/' + encodeURIComponent(orderId) + '/status', 'PATCH', {
            status_pesanan: 'Sudah Diambil',
          });
          if (result.order) {
            const index = state.frontOrders.findIndex(item => String(item.id) === String(orderId));
            if (index !== -1) state.frontOrders[index] = result.order;
          }
          save();
          render();
          notify(result.message || 'Pesanan ditandai sudah diambil pelanggan.');
        } catch (error) {
          pickupBtn.disabled = false;
          notify(error.message || 'Status pengambilan gagal diperbarui.');
        }
        return;
      }
      let detailBtn = e.target.closest('[data-detail]');
      if (detailBtn) {
        let order = state.frontOrders.find(item => String(item.id) === detailBtn.dataset.detail);
        if (order) openFrontOrderDetail(order);
        return;
      }
      let receiptBtn = e.target.closest('[data-receipt]');
      if (receiptBtn) {
        let order = state.frontOrders.find(item => String(item.id) === receiptBtn.dataset.receipt);
        if (order) modal('Nota pesanan', frontReceipt(order));
      }
    });
  }

  let orderBody = document.querySelector('#orderBody');
  if (orderBody) {
    orderBody.addEventListener('change', async e => {
      let control = e.target.closest('[data-payment-id]');
      if (!control) return;
      let orderId = control.dataset.paymentId;
      let o = state.frontOrders.find(x => String(x.id) === String(orderId));
      if (!o) return;
      const previousMethod = o.method;
      control.disabled = true;
      try {
        const res = await requestFrontApi('/depan/pesanan/' + encodeURIComponent(orderId) + '/pembayaran', 'PATCH', {
          metode_bayar: control.value,
        });
        if (res.order) {
          const idx = state.frontOrders.findIndex(x => String(x.id) === String(orderId));
          if (idx !== -1) state.frontOrders[idx] = res.order;
        }
        save();
        render();
        notify(res.message || 'Status pembayaran diperbarui.');
      } catch (error) {
        control.value = previousMethod;
        notify(error.message || 'Gagal memperbarui pembayaran.');
      } finally {
        control.disabled = false;
      }
    });
  }

  const repaintOrderList = () => {
    const arr = getFilteredFrontOrders();
    const tbody = document.querySelector('#orderBody');
    if (tbody) tbody.innerHTML = frontEmployeeOrderRows(arr);
    const countEl = document.querySelector('#frontOrderCount');
    if (countEl) countEl.textContent = 'Menampilkan ' + arr.length + ' dari ' + state.frontOrders.length + ' pesanan';
    prepareResponsiveTables(document.querySelector('#view'));
  };

  let search = document.querySelector('#searchOrder');
  if (search) {
    search.oninput = () => {
      state.frontSearch = search.value;
      repaintOrderList();
    };
  }

  let filterDateFrom = document.querySelector('#filterDateFrom');
  if (filterDateFrom) {
    filterDateFrom.onchange = () => {
      state.frontDateFrom = filterDateFrom.value;
      if (state.frontDateTo && state.frontDateFrom && state.frontDateFrom > state.frontDateTo) {
        state.frontDateTo = state.frontDateFrom;
      }
      save();
      render();
    };
  }

  let filterDateTo = document.querySelector('#filterDateTo');
  if (filterDateTo) {
    filterDateTo.onchange = () => {
      state.frontDateTo = filterDateTo.value;
      if (state.frontDateFrom && state.frontDateTo && state.frontDateTo < state.frontDateFrom) {
        state.frontDateFrom = state.frontDateTo;
      }
      save();
      render();
    };
  }

  let clearFilterDate = document.querySelector('#clearFilterDate');
  if (clearFilterDate) {
    clearFilterDate.onclick = () => {
      state.frontDateFrom = '';
      state.frontDateTo = '';
      save();
      render();
    };
  }

  let form = document.querySelector('#orderForm');
  if (form) {
    const catalog = () => frontCatalog();
    const first = () => {
      const cat = catalog()[0];
      return { service: cat.name, categoryId: cat.id || null, qty: cat.unit === 'kg' ? String(MIN_KG) : '1' };
    };
    const svc = n => catalog().find(x => x.name === n) || catalog()[0];
    const sub = r => Math.round(Number(r.qty || 0) * svc(r.service).rate);
    let rows = [first()];
    const box = document.querySelector('#itemRows');
    const customerNameInput = document.querySelector('#customerNameInput');
    const customerPhoneInput = document.querySelector('#customerPhoneInput');
    const customerIdInput = document.querySelector('#customerIdInput');
    const customerMatchHint = document.querySelector('#customerMatchHint');

    const syncCustomerMatch = () => {
      const typed = (customerNameInput?.value || '').trim().toLowerCase();
      const matched = typed ? frontCustomers.find(c => c.name.toLowerCase() === typed) : null;
      if (matched) {
        customerIdInput.value = matched.id;
        if (matched.phone && !customerPhoneInput.value.trim()) {
          customerPhoneInput.value = matched.phone;
        }
        if (customerMatchHint) customerMatchHint.textContent = 'Pelanggan terdaftar (' + matched.id + ')';
      } else {
        customerIdInput.value = '';
        if (customerMatchHint) customerMatchHint.textContent = typed ? 'Akan disimpan sebagai pelanggan baru' : '';
      }
    };

    if (customerNameInput) {
      customerNameInput.addEventListener('input', syncCustomerMatch);
      customerNameInput.addEventListener('change', syncCustomerMatch);
    }

    const upd = () => {
      rows.forEach((r, i) => {
        let el = document.querySelector('#sub' + i);
        if (el) {
          let amount = fmt(sub(r)), digits = amount.replace(/\D/g, '').length;
          el.textContent = amount;
          el.style.fontSize = Math.max(10, 16 - Math.max(0, digits - 5) * 0.8) + 'px';
        }
      });
      document.querySelector('#calc').textContent = fmt(rows.reduce((n, r) => n + sub(r), 0));
      const etaEl = document.querySelector('#estimatedDone');
      if (etaEl) etaEl.innerHTML = frontEstimatedDoneFromRows(rows, svc);
    };

    const draw = () => {
      box.innerHTML = rows.map((r, i) => {
        let service = svc(r.service), u = service.unit, kg = u === 'kg';
        return '<div class="item-row"><button type="button" class="item-service-choice" data-change-service="' + i + '" aria-label="Pilih layanan untuk item ' + (i + 1) + '"><span class="service-choice-icon" aria-hidden="true">' + serviceArtwork(service) + '</span><span class="service-choice-copy"><strong>' + esc(service.name) + '</strong><small>' + fmt(service.rate) + ' / ' + u + '</small></span><span class="service-choice-arrow" aria-hidden="true">⌄</span></button><div class="item-qty"><input type="number" class="item-qty-input" data-i="' + i + '" min="' + (kg ? MIN_KG : '1') + '" step="' + (kg ? '.1' : '1') + '" value="' + esc(r.qty) + '" placeholder="Jumlah" aria-label="Jumlah item ' + (i + 1) + '"><span>' + u + '</span></div><strong class="item-sub" id="sub' + i + '">' + fmt(sub(r)) + '</strong><button type="button" class="item-del" data-del="' + i + '" aria-label="Hapus item ' + (i + 1) + '"' + (rows.length < 2 ? ' disabled' : '') + '>×</button></div>';
      }).join('');
      upd();
    };

    const openServicePicker = index => {
      let activeGroup = 'Kiloan', query = '';
      modal('Pilih layanan laundry', '<div class="service-picker"><p class="service-picker-intro">Pilih layanan untuk item ' + (index + 1) + '. Harga dan satuan akan terisi otomatis.</p><div class="service-picker-search"><span aria-hidden="true">⌕</span><input id="serviceSearch" type="search" placeholder="Cari layanan, misalnya setrika atau selimut" aria-label="Cari layanan"></div><div class="service-picker-tabs" role="group" aria-label="Kategori layanan"><button type="button" class="active" data-service-group="Kiloan"><span class="service-group-icon" aria-hidden="true">' + serviceGroupArtwork('Kiloan') + '</span>Kiloan</button><button type="button" data-service-group="Satuan"><span class="service-group-icon" aria-hidden="true">' + serviceGroupArtwork('Satuan') + '</span>Satuan</button></div><div class="service-picker-grid" id="servicePickerGrid"></div></div>');
      document.querySelector('.modal').classList.add('service-picker-modal');
      let grid = document.querySelector('#servicePickerGrid'),
        searchInput = document.querySelector('#serviceSearch'),
        paint = () => {
          let list = catalog().map((item, serviceIndex) => ({ item, serviceIndex })).filter(x => x.item.group === activeGroup && x.item.name.toLowerCase().includes(query));
          grid.innerHTML = list.length
            ? list.map(({ item, serviceIndex }) => '<button type="button" class="service-option' + (item.name === rows[index].service ? ' selected' : '') + '" data-pick-service="' + serviceIndex + '" aria-pressed="' + (item.name === rows[index].service) + '"><span class="service-option-icon" aria-hidden="true">' + serviceArtwork(item) + '</span><span class="service-option-copy"><strong>' + esc(item.name) + '</strong><small>' + (item.group === 'Kiloan' ? 'Laundry Kiloan' : 'Laundry Satuan') + '</small></span><span class="service-option-price"><strong>' + fmt(item.rate) + '</strong><small>/' + item.unit + '</small></span></button>').join('')
            : '<div class="service-picker-empty">Layanan tidak ditemukan. Coba kata pencarian lain.</div>';
        };
      searchInput.oninput = () => { query = searchInput.value.trim().toLowerCase(); paint(); };
      document.querySelectorAll('[data-service-group]').forEach(button => button.onclick = () => {
        activeGroup = button.dataset.serviceGroup;
        document.querySelectorAll('[data-service-group]').forEach(tab => tab.classList.toggle('active', tab === button));
        paint();
      });
      grid.onclick = event => {
        let choice = event.target.closest('[data-pick-service]');
        if (!choice) return;
        let previousUnit = svc(rows[index].service).unit,
          selectedService = catalog()[Number(choice.dataset.pickService)];
        rows[index].service = selectedService.name;
        rows[index].categoryId = selectedService.id || null;
        if (previousUnit !== selectedService.unit) rows[index].qty = selectedService.unit === 'kg' ? String(MIN_KG) : '1';
        else if (selectedService.unit === 'kg' && Number(rows[index].qty) < MIN_KG) rows[index].qty = String(MIN_KG);
        document.querySelector('.modal-bg')?.remove();
        draw();
      };
      paint();
    };

    box.addEventListener('input', e => {
      let q = e.target.closest('.item-qty-input');
      if (!q) return;
      rows[q.dataset.i].qty = q.value;
      upd();
    });
    box.addEventListener('change', e => {
      let x = e.target.closest('.item-service');
      if (!x) return;
      rows[x.dataset.i].service = x.value;
      rows[x.dataset.i].categoryId = svc(x.value).id || null;
      draw();
    });
    box.addEventListener('click', e => {
      let picker = e.target.closest('[data-change-service]');
      if (picker) { openServicePicker(Number(picker.dataset.changeService)); return; }
      let d = e.target.closest('[data-del]');
      if (!d || rows.length < 2) return;
      rows.splice(Number(d.dataset.del), 1);
      draw();
    });
    document.querySelector('#addItem').onclick = () => {
      rows.push(first());
      draw();
    };
    form.addEventListener('reset', () => setTimeout(() => {
      rows = [first()];
      if (customerIdInput) customerIdInput.value = '';
      if (customerMatchHint) customerMatchHint.textContent = '';
      draw();
    }));
    document.querySelector('#clearOrder').addEventListener('click', e => {
      if (!confirm('Kosongkan semua isian pesanan? Data yang sudah diisi akan hilang.')) e.preventDefault();
    });
    draw();

    form.onsubmit = async e => {
      e.preventDefault();
      let data = new FormData(form);
      let items = rows
        .filter(r => Number(r.qty) > 0)
        .map(r => {
          let x = svc(r.service), qty = Number(r.qty);
          return { categoryId: x.id || r.categoryId, service: x.name, unit: x.unit, qty, rate: x.rate, subtotal: Math.round(qty * x.rate) };
        });

      if (!items.length) {
        notify('Isi minimal satu item cucian dengan jumlah yang benar.');
        return;
      }
      if (items.some(i => i.unit === 'kg' && i.qty < MIN_KG)) {
        notify('Laundry kiloan minimal ' + MIN_KG + ' kg.');
        return;
      }
      if (items.some(i => !i.categoryId)) {
        notify('Data kategori layanan belum termuat dari database. Muat ulang halaman.');
        return;
      }

      const submitBtn = document.querySelector('#orderSubmitBtn');
      const originalLabel = submitBtn ? submitBtn.textContent : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';
      }

      try {
        const res = await requestFrontApi('/depan/pesanan', 'POST', {
          pemesan: {
            id_pemesan: (data.get('customer_id') || '').toString().trim() || null,
            nama: (data.get('name') || '').toString().trim(),
            no_hp: (data.get('phone') || '').toString().trim() || null,
          },
          items: items.map(i => ({ id_kategori: i.categoryId, qty: i.qty })),
          metode_bayar: (data.get('payment') || 'Tunai').toString(),
          catatan: (data.get('note') || '').toString().trim() || null,
        });

        await loadFrontDataFromLaravel();
        const savedOrder = res.order || state.frontOrders[0];
        if (savedOrder) {
          document.querySelector('#receiptPreview').innerHTML = frontReceipt(savedOrder);
        }
        const dl = document.querySelector('#frontCustomerList');
        if (dl) dl.innerHTML = frontCustomerDatalistOptions();
        form.reset();
        notify(res.message || 'Pesanan tersimpan dan nota digital sudah dibuat.');
      } catch (error) {
        notify(error.message || 'Gagal menyimpan pesanan ke database.');
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = originalLabel;
        }
      }
    };
  }
}

function serviceOptions(sel) {
  return ['Kiloan', 'Satuan'].map(g => '<optgroup label="Laundry ' + g + '">' + frontCatalog().filter(x => x.group === g).map(x => '<option value="' + esc(x.name) + '"' + (x.name === sel ? ' selected' : '') + '>' + esc(x.name) + ' · ' + fmt(x.rate) + '/' + x.unit + '</option>').join('') + '</optgroup>').join('');
}

// Shoe silhouette adapted from Lucide's sport-shoe icon (ISC License; Lucide contributors).
function serviceArtwork(service) {
  let name = service.name.toLowerCase(), washer = '<rect x="7" y="5" width="28" height="38" rx="5" fill="#eaf4ff" stroke="#092f72" stroke-width="2.4"/><path d="M12 11h18" stroke="#84b9ed" stroke-width="2" stroke-linecap="round"/><circle cx="21" cy="27" r="9" fill="#dcecff" stroke="#1265b4" stroke-width="2.2"/><path d="M16 28c2-5 7-7 10-3 2 3 0 7-3 8-3 1-6-1-7-5Z" fill="#8bbff0" stroke="#1265b4" stroke-width="1.4"/><circle cx="13" cy="8" r="1" fill="#c34b3c"/>', iron = '<path d="M18 21 16 13a4 4 0 0 1 4-5h16a5 5 0 0 1 4.8 3.5L44 22" fill="#8bbff0" stroke="#092f72" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/><path d="M22 13h13a2 2 0 0 1 2 1.5l1.1 4H23l-1-5.5Z" fill="#f7f2e8" stroke="#1265b4" stroke-width="1.5" stroke-linejoin="round"/><path d="M5 35c7-9 14-15 26-15h12l4 16H5Z" fill="#f3e4c9" stroke="#092f72" stroke-width="2.4" stroke-linejoin="round"/><path d="M8 35h37l2 4H5l3-4Z" fill="#84b9ed" stroke="#092f72" stroke-width="2.2" stroke-linejoin="round"/><circle cx="39" cy="28" r="2.4" fill="#092f72"/><path d="M14 29h7" stroke="#bd8b43" stroke-width="1.6" stroke-linecap="round"/>', pillowGuling = '<path d="M5 15c4-4 16-4 20 0 3 4 3 14 0 18-4 4-16 4-20 0-3-4-3-14 0-18Z" fill="#f7f2e8" stroke="#092f72" stroke-width="2.2"/><path d="M9 18c2 3 2 9 0 12m12-12c-2 3-2 9 0 12" fill="none" stroke="#84b9ed" stroke-width="1.8" stroke-linecap="round"/><rect x="23" y="17" width="21" height="15" rx="7.5" fill="#f1d8b3" stroke="#092f72" stroke-width="2.2"/><path d="M28 19c-2 3-2 8 0 11m11-11c2 3 2 8 0 11" fill="none" stroke="#bd8b43" stroke-width="1.6" stroke-linecap="round"/>', bedCover = '<rect x="7" y="14" width="34" height="25" rx="6" fill="#dcecff" stroke="#1e3a8a" stroke-width="2.3"/><path d="M7 21h34" stroke="#1e3a8a" stroke-width="2.2"/><path d="M12 14c0-3 3-5 6-5h12c3 0 6 2 6 5" fill="#fff8e8" stroke="#1e3a8a" stroke-width="2.1"/><path d="M14 26l5 5 5-5 5 5 5-5" fill="none" stroke="#1d4ed8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 34h20" stroke="#f97316" stroke-width="2" stroke-linecap="round"/>', blanket = '<rect x="8" y="13" width="32" height="23" rx="8" fill="#fff8e8" stroke="#1e3a8a" stroke-width="2.3"/><ellipse cx="14" cy="24.5" rx="6" ry="11.5" fill="#e0f2fe" stroke="#1e3a8a" stroke-width="2.2"/><path d="M14 19a3.5 5.5 0 1 0 0 11 3.5 5.5 0 1 0 0-11Z" fill="#ffffff" stroke="#1d4ed8" stroke-width="1.7"/><path d="M25 13v23m5-23v23" stroke="#f97316" stroke-width="2.2" stroke-linecap="round"/><path d="M19 20h15m-15 9h15" stroke="#93c5fd" stroke-width="1.7" stroke-linecap="round"/>', teddy = '<circle cx="15" cy="14" r="6" fill="#f1d8b3" stroke="#092f72" stroke-width="2"/><circle cx="33" cy="14" r="6" fill="#f1d8b3" stroke="#092f72" stroke-width="2"/><circle cx="24" cy="20" r="14" fill="#f1d8b3" stroke="#092f72" stroke-width="2.3"/><ellipse cx="24" cy="25" rx="7" ry="5" fill="#fff9ef" stroke="#092f72" stroke-width="1.6"/><circle cx="19" cy="19" r="1.5" fill="#092f72"/><circle cx="29" cy="19" r="1.5" fill="#092f72"/><circle cx="24" cy="23" r="1.5" fill="#c34b3c"/>', bag = '<path d="M10 18h28l-3 22H13l-3-22Z" fill="#ecf5ff" stroke="#092f72" stroke-width="2.4" stroke-linejoin="round"/><path d="M17 19v-5a7 7 0 0 1 14 0v5" fill="none" stroke="#1265b4" stroke-width="2.4" stroke-linecap="round"/><path d="M18 26h12" stroke="#bd8b43" stroke-width="2" stroke-linecap="round"/>', shoe = '<g transform="scale(1.85) translate(.4 .5)" fill="none" stroke="#092f72" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="m15 10.42 4.8-5.07"/><path d="M19 18h3"/><path d="M9.5 22 21.414 9.415A2 2 0 0 0 21.2 6.4l-5.61-4.208A1 1 0 0 0 14 3v2a2 2 0 0 1-1.394 1.906L8.677 8.053A1 1 0 0 0 8 9c-.155 6.393-2.082 9-4 9a2 2 0 0 0 0 4h14"/><path d="M9.5 22h10" stroke="#c34b3c" stroke-width="1.4"/></g>', folded = '<rect x="27" y="29" width="16" height="12" rx="3" fill="#f3e4c9" stroke="#092f72" stroke-width="1.8"/><path d="M29 34h12" stroke="#bd8b43" stroke-width="1.6" stroke-linecap="round"/>', svg = body => '<svg viewBox="0 0 48 48" width="28" height="28" fill="none" aria-hidden="true" focusable="false">' + body + '</svg>';
  if (service.group === 'Kiloan') {
    if (name.includes('setrika') && name.includes('cuci')) return svg('<g transform="translate(-1 1) scale(.78)">' + washer + '</g><g transform="translate(13 14) scale(.55)">' + iron + '</g>');
    if (name.includes('setrika')) return svg(iron);
    if (name.includes('lipat')) return svg('<g transform="translate(-2 0) scale(.9)">' + washer + '</g>' + folded);
    return svg(washer);
  }
  if (name.includes('bantal') || name.includes('guling')) return svg(pillowGuling);
  if (name.includes('bed cover')) return svg(bedCover);
  if (name.includes('selimut')) return svg(blanket);
  if (name.includes('boneka kecil')) return svg('<g transform="translate(7 7) scale(.72)">' + teddy + '</g>');
  if (name.includes('boneka besar')) return svg('<g transform="translate(-1 -1) scale(1.04)">' + teddy + '</g><path d="m38 8 1.2 2.6 2.8.4-2 1.9.5 2.8-2.5-1.3-2.5 1.3.5-2.8-2-1.9 2.8-.4L38 8Z" fill="#84b9ed" stroke="#1265b4" stroke-width=".8"/>');
  if (name.includes('boneka')) return svg(teddy);
  if (name.includes('tas')) return svg(bag);
  if (name.includes('sepatu')) return svg(shoe);
  return svg(washer);
}

window.LarismaRoles = window.LarismaRoles || {};
window.LarismaRoles.front = {
  backupLabel: 'Pegawai bagian depan',
  backupFile: 'pegawai-bagian-depan',
  backupNote: 'Backup ini mencakup pesanan dan pembayaran bagian depan. Impor hanya memperbarui bagian depan.',
  exportBackup: () => ({ front: { orders: structuredClone(state.frontOrders) } }),
  applyBackup: ({ front }) => { state.frontOrders = structuredClone(front.orders); },
  topActions: () => '<div class="top-shortcuts"><button class="top-shortcut" type="button" data-view="cashier" aria-label="Pesanan baru" title="Pesanan baru"><span class="top-shortcut-icon" aria-hidden="true">＋</span><span class="top-shortcut-label">Pesanan baru</span></button><button class="top-shortcut" type="button" data-view="orders" aria-label="Cari pesanan" title="Cari pesanan"><span class="top-shortcut-icon" aria-hidden="true">⌕</span><span class="top-shortcut-label">Cari pesanan</span></button></div>',
  label: 'Pegawai bagian depan',
  nav: [['home', '⌂', 'Beranda'], ['orders', '▤', 'Pesanan'], ['cashier', '＋', 'Kasir']],
  views: ['home', 'orders', 'cashier'],
  home: frontHome,
  orders: frontOrders,
  cashier: frontCashier,
  bind: frontBind,
  afterRender: frontAfterRender,
};
