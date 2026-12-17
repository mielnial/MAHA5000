<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengeluaran & Mutasi Stok Owner</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
    <link rel="stylesheet" href="{{ asset('roles/owner/owner.css') }}">
</head>
<body>
    <main class="content">
        <header class="page-head">
            <p>Ruang Owner</p>
            <h1>Pengeluaran & Mutasi Stok</h1>
            <p>Pantau pembelian barang, pemakaian stok, dan ketersediaan barang operasional.</p>
            <a class="btn soft" href="{{ route('owner.dashboard') }}">Kembali ke ringkasan</a>
        </header>

        <section aria-labelledby="periode-title" style="margin-bottom: 16px;">
            <h2 id="periode-title">Pilih Periode</h2>

            @if ($errors->any())
                <div class="cash-alert-banner" role="alert">
                    <span class="cash-alert-symbol">!</span>
                    <div>
                        <strong>Filter tidak valid</strong>
                        <p>{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            <form class="range-controls" action="{{ route('owner.expenses') }}" method="GET">
                <label for="tanggal_mulai">Dari tanggal</label>
                <input
                    id="tanggal_mulai"
                    name="tanggal_mulai"
                    type="date"
                    value="{{ $tanggal_mulai }}"
                >

                <label for="tanggal_akhir">Sampai tanggal</label>
                <input
                    id="tanggal_akhir"
                    name="tanggal_akhir"
                    type="date"
                    value="{{ $tanggal_akhir }}"
                >

                <button class="btn soft" type="submit">Tampilkan</button>
                <a class="btn soft" href="{{ route('owner.expenses') }}">Reset</a>
            </form>
        </section>

        <section aria-labelledby="ringkasan-stok-title" style="margin-bottom: 16px;">
            <h2 id="ringkasan-stok-title">Ringkasan Periode</h2>

            <div class="grid stats">
                <article class="stat">
                    <p class="stat-label">Total Biaya Pembelian</p>
                    <p class="stat-value">Rp {{ number_format($totalBiayaPembelian, 0, ',', '.') }}</p>
                    <p class="stat-foot">{{ $penerimaan->count() }} transaksi pembelian</p>
                </article>

                <article class="stat">
                    <p class="stat-label">Item Barang Masuk</p>
                    <p class="stat-value">{{ $jumlahBarangMasuk }}</p>
                    <p class="stat-foot">Catatan penambahan stok</p>
                </article>

                <article class="stat">
                    <p class="stat-label">Item Barang Keluar</p>
                    <p class="stat-value">{{ $jumlahBarangKeluar }}</p>
                    <p class="stat-foot">Catatan pemakaian stok</p>
                </article>

                <article class="stat {{ $jumlahStokMenipis > 0 ? 'cash-deficit' : 'cash-positive' }}">
                    <p class="stat-label">Stok Perlu Dibeli</p>
                    <p class="stat-value">{{ $jumlahStokMenipis }}</p>
                    <p class="stat-foot">Barang di bawah/sama dengan minimum</p>
                </article>
            </div>
        </section>

        <section aria-labelledby="pengeluaran-title" style="margin-bottom: 20px;">
            <h2 id="pengeluaran-title">Pembelian Barang (Masuk)</h2>

            @if ($penerimaan->isEmpty())
                <p>Belum ada pembelian pada periode ini.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>ID Pembelian</th>
                                <th>Dicatat oleh</th>
                                <th>Barang yang dibeli</th>
                                <th>Total biaya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($penerimaan as $item)
                                <tr>
                                    <td>{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $item->id_penerimaan }}</td>
                                    <td>{{ $item->pegawai?->nama ?? '-' }}</td>
                                    <td>
                                        @forelse ($item->barangs as $barang)
                                            {{ $barang->nama_barang }}
                                            ({{ $barang->pivot->jumlah_beli }} {{ $barang->satuan }})
                                            — Rp {{ number_format((float) $barang->pivot->harga_per_unit, 0, ',', '.') }} per unit
                                            <br>
                                        @empty
                                            Detail barang belum tersedia.
                                        @endforelse
                                    </td>
                                    <td>Rp {{ number_format((float) $item->total_biaya, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="pemakaian-title" style="margin-bottom: 20px;">
            <h2 id="pemakaian-title">Pemakaian Barang (Keluar)</h2>

            @if ($pengeluaranStok->isEmpty())
                <p>Belum ada pemakaian barang pada periode ini.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>ID Pemakaian</th>
                                <th>Dicatat oleh</th>
                                <th>Barang yang dipakai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pengeluaranStok as $item)
                                <tr>
                                    <td>{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $item->id_pengeluaran }}</td>
                                    <td>{{ $item->pegawai?->nama ?? '-' }}</td>
                                    <td>
                                        @forelse ($item->barangs as $barang)
                                            {{ $barang->nama_barang }}
                                            ({{ $barang->pivot->jumlah_pengambilan }} {{ $barang->satuan }})<br>
                                        @empty
                                            Detail barang belum tersedia.
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="mutasi-title" style="margin-bottom: 20px;">
            <h2 id="mutasi-title">Riwayat Mutasi Stok</h2>

            @if ($mutasiStok->isEmpty())
                <p>Belum ada mutasi stok pada periode ini.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kode / Barang</th>
                                <th>Jenis Mutasi</th>
                                <th>Jumlah</th>
                                <th>Dicatat oleh</th>
                                <th>Nilai Pembelian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mutasiStok as $mutasi)
                                <tr>
                                    <td>{{ $mutasi['tanggal']?->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $mutasi['kode_barang'] }} — {{ $mutasi['nama_barang'] }}</td>
                                    <td>
                                        @if ($mutasi['jenis'] === 'Masuk')
                                            <span class="status ready">Masuk</span>
                                        @else
                                            <span class="status unpaid">Keluar</span>
                                        @endif
                                    </td>
                                    <td>{{ $mutasi['jumlah'] }} {{ $mutasi['satuan'] }}</td>
                                    <td>{{ $mutasi['pegawai'] }}</td>
                                    <td>
                                        {{ $mutasi['nilai'] !== null ? 'Rp ' . number_format($mutasi['nilai'], 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="stok-tersedia-title">
            <h2 id="stok-tersedia-title">Kondisi Stok Saat Ini</h2>

            @if ($daftarStok->isEmpty())
                <p>Belum ada data barang stok.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Barang</th>
                                <th>Stok Tersedia</th>
                                <th>Stok Minimum</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftarStok as $barang)
                                @php
                                    $menipis = (float) $barang->stok_tersedia <= (float) $barang->stok_minimum;
                                @endphp
                                <tr>
                                    <td>{{ $barang->kode_barang }}</td>
                                    <td>{{ $barang->nama_barang }}</td>
                                    <td>{{ (float) $barang->stok_tersedia }} {{ $barang->satuan }}</td>
                                    <td>{{ (float) $barang->stok_minimum }} {{ $barang->satuan }}</td>
                                    <td>
                                        @if ($menipis)
                                            <span class="status unpaid">Perlu Beli</span>
                                        @else
                                            <span class="status ready">Aman</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
</body>
</html>