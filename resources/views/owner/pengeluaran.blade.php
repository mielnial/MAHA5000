@extends('owner.layout.owner')

@section('title', 'Pengeluaran & Mutasi Stok')

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">Larisma · Ruang Pemilik</div>
            <h1>Pengeluaran</h1>
            <p>Pembelian dan pergerakan stok pada tanggal yang dipilih.</p>
        </div>

        <div class="head-actions">
            <form class="range-controls" action="{{ route('owner.expenses') }}" method="GET">
                <label>
                    Dari
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ $tanggal_mulai }}">
                </label>
                <label>
                    Sampai
                    <input id="tanggal_akhir" name="tanggal_akhir" type="date" value="{{ $tanggal_akhir }}">
                </label>
                <button class="btn soft" type="submit">Tampilkan</button>
                <a class="btn soft" href="{{ route('owner.expenses') }}">Bulan ini</a>
            </form>
        </div>
    </div>
========
    <button
        class="btn soft"
        type="button"
        onclick="document.getElementById('pilih-format-pengeluaran').showModal()"
    >
        Unduh laporan pengeluaran
    </button>

   <dialog id="pilih-format-pengeluaran" class="owner-download-dialog">
        <div class="download-dialog-header">
            LARISMA LAUNDRY
        </div>

        <div class="download-dialog-body">
            <h3>Pilih format unduhan</h3>
            <p>Pilih format laporan pengeluaran yang ingin diunduh.</p>

            <div class="download-dialog-options">
                <a href="{{ route('owner.expenses.export.excel', [
                    'tanggal_mulai' => $tanggal_mulai,
                    'tanggal_akhir' => $tanggal_akhir
                ]) }}">Excel</a>

                <a href="{{ route('owner.expenses.export.pdf', [
                    'tanggal_mulai' => $tanggal_mulai,
                    'tanggal_akhir' => $tanggal_akhir
                ]) }}">Pdf</a>
            </div>

            <form method="dialog">
                <button class="download-dialog-close" type="submit">
                    Tutup
                </button>
            </form>
        </div>
    </dialog>

    @if ($errors->any())
        <div class="cash-alert-banner" role="alert">
            <span class="cash-alert-symbol">!</span>
            <div>
                <strong>Filter tidak valid</strong>
                <p>{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <div class="grid stats">
        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Uang keluar</span>
                <span class="stat-icon red" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3.5" y="8" width="17" height="11" rx="2"/><circle cx="12" cy="13.5" r="2.5"/><path d="M6.5 11h.01M17.5 16h.01" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="stat-value">Rp {{ number_format($totalBiayaPembelian, 0, ',', '.') }}</div>
            <div class="stat-foot">{{ $penerimaan->count() }} transaksi pembelian</div>
        </article>

        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Barang masuk</span>
                <span class="stat-icon green" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M6 3.5h9l3 3V21H6z"/><path d="M14.5 3.5V7H18M9 11h6m-6 3h6m-6 3h4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <div class="stat-value">{{ $jumlahBarangMasuk }}</div>
            <div class="stat-foot">Jumlah catatan masuk</div>
        </article>

        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Barang keluar</span>
                <span class="stat-icon red" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="14" rx="2"/><path d="M7 9h10M7 12h5m-5 4h10" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="stat-value">{{ $jumlahBarangKeluar }}</div>
            <div class="stat-foot">Jumlah catatan keluar</div>
        </article>

        <article class="card stat {{ $jumlahStokMenipis > 0 ? 'cash-deficit' : 'cash-positive' }}">
            <div class="stat-top">
                <span class="stat-label">Stok perlu dibeli</span>
                <span class="stat-icon {{ $jumlahStokMenipis > 0 ? 'red' : 'green' }}" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="m3 7 9-4 9 4-9 4-9-4Z" stroke-linejoin="round"/><path d="M3 7v10l9 4 9-4V7M12 11v10" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <div class="stat-value">{{ $jumlahStokMenipis }}</div>
            <div class="stat-foot">Di bawah/sama dengan minimum</div>
        </article>
    </div>

    <article class="card panel" style="margin-bottom:14px">
        <div class="panel-head">
            <div>
                <h3>Catatan pembelian</h3>
                <p>Setiap baris menyimpan harga pada saat barang dibeli.</p>
            </div>
        </div>

        @if ($penerimaan->isEmpty())
            <p class="empty">Tidak ada pembelian pada rentang ini.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>ID Pembelian</th>
                            <th>Dicatat oleh</th>
                            <th>Barang yang dibeli</th>
                            <th>Uang keluar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penerimaan as $item)
                            <tr>
                                <td data-label="Tanggal">{{ $item->tanggal?->format('Y-m-d') ?? '-' }}</td>
                                <td data-label="ID Pembelian">{{ $item->id_penerimaan }}</td>
                                <td data-label="Dicatat oleh">{{ $item->pegawai?->nama ?? '-' }}</td>
                                <td data-label="Barang yang dibeli">
                                    @forelse ($item->barangs as $barang)
                                        {{ $barang->nama_barang }} ({{ (float) $barang->pivot->jumlah_beli }} {{ $barang->satuan }}) — Rp {{ number_format((float) $barang->pivot->harga_per_unit, 0, ',', '.') }} / unit
                                        @if (!$loop->last)<br>@endif
                                    @empty
                                        Detail barang belum tersedia.
                                    @endforelse
                                </td>
                                <td data-label="Uang keluar">Rp {{ number_format((float) $item->total_biaya, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </article>

    <article class="card panel" style="margin-bottom:14px">
        <div class="panel-head">
            <div>
                <h3>Pemakaian barang (keluar)</h3>
                <p>Pengambilan barang operasional yang dicatat pegawai belakang.</p>
            </div>
        </div>

        @if ($pengeluaranStok->isEmpty())
            <p class="empty">Tidak ada pemakaian barang pada rentang ini.</p>
        @else
            <div class="table-wrap">
                <table class="table">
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
                                <td data-label="Tanggal">{{ $item->tanggal?->format('Y-m-d') ?? '-' }}</td>
                                <td data-label="ID Pemakaian">{{ $item->id_pengeluaran }}</td>
                                <td data-label="Dicatat oleh">{{ $item->pegawai?->nama ?? '-' }}</td>
                                <td data-label="Barang yang dipakai">
                                    @forelse ($item->barangs as $barang)
                                        {{ $barang->nama_barang }} ({{ (float) $barang->pivot->jumlah_pengambilan }} {{ $barang->satuan }})@if (!$loop->last)<br>@endif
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
    </article>

    <article class="card panel" style="margin-bottom:14px">
        <div class="panel-head">
            <div>
                <h3>Barang masuk dan keluar</h3>
                <p>Pergerakan gudang memakai rentang tanggal yang sama.</p>
            </div>
        </div>

        @if ($mutasiStok->isEmpty())
            <p class="empty">Tidak ada pergerakan pada rentang ini.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kode / Barang</th>
                            <th>Pergerakan</th>
                            <th>Jumlah</th>
                            <th>Dicatat oleh</th>
                            <th>Nilai pembelian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mutasiStok as $mutasi)
                            <tr>
                                <td data-label="Tanggal">{{ $mutasi['tanggal']?->format('Y-m-d') ?? '-' }}</td>
                                <td data-label="Kode / Barang">
                                    <strong>{{ $mutasi['kode_barang'] }}</strong><br>
                                    {{ $mutasi['nama_barang'] }}
                                </td>
                                <td data-label="Pergerakan">
                                    @if ($mutasi['jenis'] === 'Masuk')
                                        <span class="status ready">Masuk</span>
                                    @else
                                        <span class="status unpaid">Keluar</span>
                                    @endif
                                </td>
                                <td data-label="Jumlah">{{ $mutasi['jumlah'] }} {{ $mutasi['satuan'] }}</td>
                                <td data-label="Dicatat oleh">{{ $mutasi['pegawai'] }}</td>
                                <td data-label="Nilai pembelian">
                                    {{ $mutasi['nilai'] !== null ? 'Rp ' . number_format($mutasi['nilai'], 0, ',', '.') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </article>

    <article class="card panel">
        <div class="panel-head">
            <div>
                <h3>Kondisi stok saat ini</h3>
                <p>Pantau saldo tersedia dibandingkan stok minimum.</p>
            </div>
        </div>

        @if ($daftarStok->isEmpty())
            <p class="empty">Belum ada data barang stok.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama barang</th>
                            <th>Stok tersedia</th>
                            <th>Stok minimum</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarStok as $barang)
                            @php
                                $menipis = (float) $barang->stok_tersedia <= (float) $barang->stok_minimum;
                            @endphp
                            <tr>
                                <td data-label="Kode">{{ $barang->kode_barang }}</td>
                                <td data-label="Nama barang">{{ $barang->nama_barang }}</td>
                                <td data-label="Stok tersedia">{{ (float) $barang->stok_tersedia }} {{ $barang->satuan }}</td>
                                <td data-label="Stok minimum">{{ (float) $barang->stok_minimum }} {{ $barang->satuan }}</td>
                                <td data-label="Status">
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
    </article>
@endsection