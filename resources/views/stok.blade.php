<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#103b78">
    <title>Stok &amp; Persediaan | Larisma Laundry</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
    <style>
        :root { color-scheme: light; }
        body { background: #f5f0e6; color: #172439; }
        .stock-shell { width: min(1180px, calc(100% - 32px)); margin: 0 auto; padding: 24px 0 56px; }
        .stock-topbar, .stock-heading, .stock-actions, .stock-toolbar, .stock-row, .form-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .stock-topbar { margin-bottom: 30px; }
        .brand { color: #103b78; font-weight: 800; letter-spacing: .08em; text-decoration: none; }
        .back-link { color: #103b78; font-weight: 700; text-decoration: none; }
        .eyebrow { margin: 0 0 8px; color: #1e5aa6; font-size: 11px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        h1, h2, h3, p { margin-top: 0; }
        h1 { margin-bottom: 8px; font-size: clamp(30px, 5vw, 46px); line-height: 1.08; }
        .lead, .muted { color: #6f7f99; }
        .stock-heading { align-items: end; margin-bottom: 24px; }
        .stock-actions { flex-wrap: wrap; }
        .button { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 10px 15px; border: 0; border-radius: 11px; background: #103b78; color: #fff; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .button.secondary { background: #e2edfa; color: #103b78; }
        .button.ghost { border: 1px solid #d6dfeb; background: #fffefa; color: #103b78; }
        .button:hover { filter: brightness(.96); transform: translateY(-1px); }
        .stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
        .stat, .panel, .form-card { border: 1px solid #e2ddcf; border-radius: 18px; background: #fffefa; box-shadow: 0 8px 24px #10264b0b; }
        .stat { padding: 18px 20px; }
        .stat-label { color: #6f7f99; font-size: 13px; }
        .stat-value { margin: 6px 0 0; color: #103b78; font-size: 30px; font-weight: 800; }
        .panel { padding: 20px; margin-bottom: 20px; }
        .stock-toolbar { flex-wrap: wrap; margin: 12px 0 16px; }
        .search-form { display: flex; gap: 8px; flex: 1 1 330px; }
        .input, .select { width: 100%; min-height: 42px; padding: 9px 12px; border: 1px solid #d9d5ca; border-radius: 10px; background: #fff; color: #172439; font: inherit; }
        .search-form .input { max-width: 400px; }
        .filter-link { padding: 10px 12px; border-radius: 9px; color: #103b78; font-size: 13px; font-weight: 700; text-decoration: none; }
        .filter-link.active { background: #e2edfa; }
        .stock-list { display: grid; gap: 10px; }
        .stock-row { padding: 14px; border: 1px solid #eee9df; border-radius: 13px; }
        .stock-row.low { border-color: #edb9ad; background: #fff9f6; }
        .item-name { margin: 0 0 4px; font-weight: 800; }
        .item-code { color: #71819a; font-size: 12px; }
        .stock-amount { min-width: 150px; text-align: right; font-weight: 800; }
        .stock-badge { display: inline-block; margin-top: 5px; padding: 4px 9px; border-radius: 99px; background: #e5f2ea; color: #236844; font-size: 11px; font-weight: 800; }
        .stock-badge.low { background: #f8e3dd; color: #a63f32; }
        .empty { padding: 28px 12px; color: #71819a; text-align: center; }
        .forms-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; align-items: start; }
        .form-card { padding: 20px; scroll-margin-top: 18px; }
        .form-card h2 { margin-bottom: 5px; color: #103b78; font-size: 20px; }
        .form-card > p { color: #71819a; font-size: 13px; }
        .field { display: grid; gap: 6px; margin: 14px 0; }
        .field label { font-size: 13px; font-weight: 700; }
        .line-items { display: grid; gap: 10px; }
        .line-item { padding: 12px; border: 1px solid #e8e2d7; border-radius: 12px; background: #fcfaf5; }
        .line-item-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; color: #71819a; font-size: 12px; font-weight: 700; }
        .line-fields { display: grid; grid-template-columns: 1.5fr .8fr .9fr; gap: 8px; }
        .line-fields.two { grid-template-columns: 1.5fr 1fr; }
        .remove-line { border: 0; background: transparent; color: #b44336; font: inherit; font-weight: 700; cursor: pointer; }
        .form-footer { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
        .alert { padding: 12px 15px; border-radius: 11px; margin-bottom: 16px; }
        .alert.success { border: 1px solid #b8d9c2; background: #edf8f0; color: #245c37; }
        .alert.error { border: 1px solid #edb9ad; background: #fff2ee; color: #87372e; }
        .alert ul { margin: 0; padding-left: 20px; }
        .pagination { margin-top: 16px; }
        @media (max-width: 760px) {
            .stock-shell { width: min(100% - 22px, 560px); padding-top: 14px; }
            .stock-topbar { margin-bottom: 22px; }
            .stock-heading { align-items: start; flex-direction: column; }
            .stock-actions { width: 100%; }
            .stock-actions .button { flex: 1 1 140px; }
            .stats, .forms-grid { grid-template-columns: 1fr; }
            .panel, .form-card { padding: 15px; }
            .stock-toolbar { align-items: stretch; flex-direction: column; }
            .search-form { flex-basis: auto; }
            .search-form .input { max-width: none; }
            .stock-row { align-items: start; }
            .stock-amount { min-width: auto; text-align: right; }
            .line-fields, .line-fields.two { grid-template-columns: 1fr 1fr; }
            .line-fields .select { grid-column: 1 / -1; }
        }
        @media (max-width: 430px) {
            .stock-row { flex-direction: column; }
            .stock-amount { text-align: left; }
            .search-form { flex-direction: column; }
        }
    </style>
</head>
<body>
<main class="stock-shell">
    <div class="stock-topbar">
        <a class="brand" href="{{ route('belakang.stok.index') }}">LARISMA LAUNDRY</a>
        <a class="back-link" href="{{ route('belakang.home') }}">Kembali ke halaman utama</a>
    </div>

    <section class="stock-heading">
        <div>
            <p class="eyebrow">Pegawai belakang · Operasional</p>
            <h1>Stok &amp; persediaan</h1>
            <p class="lead">Pantau persediaan, catat barang masuk, dan kendalikan pemakaian.</p>
        </div>
        <div class="stock-actions">
            <a class="button secondary" href="#form-masuk">Catat barang masuk</a>
            <a class="button" href="#form-keluar">Catat pemakaian</a>
        </div>
    </section>

    @if (session('success'))
        <div class="alert success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert error" role="alert">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="stats" aria-label="Ringkasan stok">
        <article class="stat">
            <div class="stat-label">Jenis barang</div>
            <div class="stat-value">{{ $jumlahBarang }}</div>
        </article>
        <article class="stat">
            <div class="stat-label">Stok menipis atau habis</div>
            <div class="stat-value">{{ $jumlahMenipis }}</div>
        </article>
    </section>

    <section class="panel">
        <div class="stock-toolbar">
            <form class="search-form" method="GET" action="{{ route('belakang.stok.index') }}">
                <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Cari nama atau kode barang" aria-label="Cari nama atau kode barang">
                @if ($lowStockOnly)
                    <input type="hidden" name="stok" value="menipis">
                @endif
                <button class="button secondary" type="submit">Cari</button>
            </form>
            <a class="filter-link {{ $lowStockOnly ? 'active' : '' }}" href="{{ route('belakang.stok.index', array_filter(['q' => $search, 'stok' => $lowStockOnly ? null : 'menipis'])) }}">
                {{ $lowStockOnly ? 'Tampilkan semua stok' : 'Hanya stok menipis' }}
            </a>
        </div>

        <div class="stock-list">
            @forelse ($barang as $item)
                @php($isLow = (float) $item->stok_tersedia <= (float) $item->stok_minimum)
                <article class="stock-row {{ $isLow ? 'low' : '' }}">
                    <div>
                        <p class="item-name">{{ $item->nama_barang }}</p>
                        <div class="item-code">{{ $item->kode_barang }} · {{ $item->satuan }}</div>
                        <span class="stock-badge {{ $isLow ? 'low' : '' }}">
                            {{ $isLow ? 'Perlu restok' : 'Tersedia' }}
                        </span>
                    </div>
                    <div class="stock-amount">
                        {{ number_format((float) $item->stok_tersedia, 2, ',', '.') }}
                        <span class="item-code">{{ $item->satuan }}</span>
                        <div class="item-code">Batas minimum {{ number_format((float) $item->stok_minimum, 2, ',', '.') }}</div>
                    </div>
                </article>
            @empty
                <div class="empty">Tidak ada barang yang cocok dengan pencarian ini.</div>
            @endforelse
        </div>

        @if ($barang->hasPages())
            <div class="pagination">{{ $barang->links() }}</div>
        @endif
    </section>

    <section class="forms-grid" aria-label="Pencatatan pergerakan stok">
        <form id="form-masuk" class="form-card" method="POST" action="{{ route('belakang.stok.masuk') }}">
            @csrf
            <h2>Barang masuk</h2>
            <p>Catat penerimaan. Stok dan total biaya dihitung dari rincian barang.</p>

            <div class="field">
                <label for="penerimaan-tanggal">Tanggal penerimaan</label>
                <input class="input" id="penerimaan-tanggal" type="date" name="penerimaan[tanggal]" value="{{ old('penerimaan.tanggal', now()->toDateString()) }}" required>
            </div>
            <div class="field">
                <label for="penerimaan-pegawai">Pegawai pencatat</label>
                <select class="select" id="penerimaan-pegawai" name="penerimaan[id_pegawai]" required>
                    <option value="">Pilih pegawai</option>
                    @foreach ($pegawai as $staff)
                        <option value="{{ $staff->id_pegawai }}" @selected((string) old('penerimaan.id_pegawai') === (string) $staff->id_pegawai)>
                            {{ $staff->nama }} · ID {{ $staff->id_pegawai }}
                        </option>
                    @endforeach
                </select>
                @if ($pegawai->isEmpty())
                    <span class="item-code">Tidak ada pegawai aktif. Periksa data pegawai di database.</span>
                @endif
            </div>

            <div class="line-items" data-lines="penerimaan">
                @foreach (old('penerimaan.items', [['id_barang' => '', 'jumlah' => '', 'harga_per_unit' => '']]) as $index => $oldItem)
                    <div class="line-item">
                        <div class="line-item-top"><span>Rincian barang</span><button class="remove-line" type="button" data-remove-line>Hapus</button></div>
                        <div class="line-fields">
                            <select class="select" name="penerimaan[items][{{ $index }}][id_barang]" required>
                                <option value="">Pilih barang</option>
                                @foreach ($barangPilihan as $option)
                                    <option value="{{ $option->id_barang }}" @selected((string) ($oldItem['id_barang'] ?? '') === (string) $option->id_barang)>
                                        {{ $option->nama_barang }} · {{ $option->satuan }}
                                    </option>
                                @endforeach
                            </select>
                            <input class="input" type="number" min="0.01" step="0.01" name="penerimaan[items][{{ $index }}][jumlah]" value="{{ $oldItem['jumlah'] ?? '' }}" placeholder="Jumlah" aria-label="Jumlah barang masuk" required>
                            <input class="input" type="number" min="0" step="0.01" name="penerimaan[items][{{ $index }}][harga_per_unit]" value="{{ $oldItem['harga_per_unit'] ?? '' }}" placeholder="Harga/unit" aria-label="Harga per unit saat beli" required>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="form-footer">
                <button class="button ghost" type="button" data-add-line="penerimaan">Tambah barang</button>
                <button class="button" type="submit" @disabled($pegawai->isEmpty() || $barangPilihan->isEmpty())>Simpan barang masuk</button>
            </div>
        </form>

        <form id="form-keluar" class="form-card" method="POST" action="{{ route('belakang.stok.keluar') }}">
            @csrf
            <h2>Barang keluar / pemakaian</h2>
            <p>Jumlah yang diambil tidak boleh melebihi stok yang tersedia.</p>

            <div class="field">
                <label for="pengeluaran-tanggal">Tanggal pemakaian</label>
                <input class="input" id="pengeluaran-tanggal" type="date" name="pengeluaran[tanggal]" value="{{ old('pengeluaran.tanggal', now()->toDateString()) }}" required>
            </div>
            <div class="field">
                <label for="pengeluaran-pegawai">Pegawai pencatat</label>
                <select class="select" id="pengeluaran-pegawai" name="pengeluaran[id_pegawai]" required>
                    <option value="">Pilih pegawai</option>
                    @foreach ($pegawai as $staff)
                        <option value="{{ $staff->id_pegawai }}" @selected((string) old('pengeluaran.id_pegawai') === (string) $staff->id_pegawai)>
                            {{ $staff->nama }} · ID {{ $staff->id_pegawai }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="line-items" data-lines="pengeluaran">
                @foreach (old('pengeluaran.items', [['id_barang' => '', 'jumlah_pengambilan' => '']]) as $index => $oldItem)
                    <div class="line-item">
                        <div class="line-item-top"><span>Rincian barang</span><button class="remove-line" type="button" data-remove-line>Hapus</button></div>
                        <div class="line-fields two">
                            <select class="select" name="pengeluaran[items][{{ $index }}][id_barang]" required>
                                <option value="">Pilih barang</option>
                                @foreach ($barangPilihan as $option)
                                    <option value="{{ $option->id_barang }}" @selected((string) ($oldItem['id_barang'] ?? '') === (string) $option->id_barang)>
                                        {{ $option->nama_barang }} · sisa {{ number_format((float) $option->stok_tersedia, 2, ',', '.') }} {{ $option->satuan }}
                                    </option>
                                @endforeach
                            </select>
                            <input class="input" type="number" min="0.01" step="0.01" name="pengeluaran[items][{{ $index }}][jumlah_pengambilan]" value="{{ $oldItem['jumlah_pengambilan'] ?? '' }}" placeholder="Jumlah dipakai" aria-label="Jumlah barang dipakai" required>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="form-footer">
                <button class="button ghost" type="button" data-add-line="pengeluaran">Tambah barang</button>
                <button class="button" type="submit" @disabled($pegawai->isEmpty() || $barangPilihan->isEmpty())>Simpan pemakaian</button>
            </div>
        </form>
    </section>
</main>

<template id="penerimaan-template">
    <div class="line-item">
        <div class="line-item-top"><span>Rincian barang</span><button class="remove-line" type="button" data-remove-line>Hapus</button></div>
        <div class="line-fields">
            <select class="select" name="penerimaan[items][__INDEX__][id_barang]" required>
                <option value="">Pilih barang</option>
                @foreach ($barangPilihan as $option)
                    <option value="{{ $option->id_barang }}">{{ $option->nama_barang }} · {{ $option->satuan }}</option>
                @endforeach
            </select>
            <input class="input" type="number" min="0.01" step="0.01" name="penerimaan[items][__INDEX__][jumlah]" placeholder="Jumlah" aria-label="Jumlah barang masuk" required>
            <input class="input" type="number" min="0" step="0.01" name="penerimaan[items][__INDEX__][harga_per_unit]" placeholder="Harga/unit" aria-label="Harga per unit saat beli" required>
        </div>
    </div>
</template>
<template id="pengeluaran-template">
    <div class="line-item">
        <div class="line-item-top"><span>Rincian barang</span><button class="remove-line" type="button" data-remove-line>Hapus</button></div>
        <div class="line-fields two">
            <select class="select" name="pengeluaran[items][__INDEX__][id_barang]" required>
                <option value="">Pilih barang</option>
                @foreach ($barangPilihan as $option)
                    <option value="{{ $option->id_barang }}">{{ $option->nama_barang }} · sisa {{ number_format((float) $option->stok_tersedia, 2, ',', '.') }} {{ $option->satuan }}</option>
                @endforeach
            </select>
            <input class="input" type="number" min="0.01" step="0.01" name="pengeluaran[items][__INDEX__][jumlah_pengambilan]" placeholder="Jumlah dipakai" aria-label="Jumlah barang dipakai" required>
        </div>
    </div>
</template>
<script>
    document.querySelectorAll('[data-add-line]').forEach((button) => {
        button.addEventListener('click', () => {
            const name = button.dataset.addLine;
            const container = document.querySelector('[data-lines="' + name + '"]');
            const template = document.querySelector('#' + name + '-template');
            const index = Date.now() + Math.floor(Math.random() * 1000);
            container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
        });
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-line]');
        if (!button) {
            return;
        }

        const container = button.closest('[data-lines]');
        if (container.querySelectorAll('.line-item').length > 1) {
            button.closest('.line-item').remove();
        }
    });
</script>
</body>
</html>
