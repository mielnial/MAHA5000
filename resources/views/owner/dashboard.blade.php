<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Owner</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=owner-dashboard-1">
    <link rel="stylesheet" href="{{ asset('roles/owner/owner.css') }}?v=owner-dashboard-1">
</head>
<body>
    <main class="content">
        <header class="page-head">
            <p>Ruang Owner</p>
            <h1>Ringkasan Usaha</h1>
            <p>Pantau transaksi, pembelian, dan kondisi usaha.</p>
            <form action="{{ route('logout')}}" method="POST">
                @csrf
                <button type="submit" class="btn soft">Keluar</button>
            </form>
            <a class="btn soft" href="{{ route('owner.transactions') }}">Lihat Transaksi</a>
        </header>

        <section aria-labelledby="periode-title">
            <h2 id="periode-title">Pilih Periode</h2>

            <form class="range-controls" action="{{ route('owner.dashboard') }}" method="GET">
                <label for="tanggal_mulai">Dari tanggal</label>
                <input id="tanggal_mulai" name="tanggal_mulai" type="date"
                    value="{{ $tanggal_mulai }}">

                <label for="tanggal_akhir">Sampai tanggal</label>
                <input id="tanggal_akhir" name="tanggal_akhir" type="date"
                    value="{{ $tanggal_akhir }}">

                <button class="btn soft">Tampilkan</button>
            </form>
        </section>

        <section aria-labelledby="ringkasan-title">
            <h2 id="ringkasan-title">Ringkasan Periode</h2>

            <div class="grid stats">
                <article class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Uang Masuk</span>
                        <span class="stat-icon green" aria-hidden="true">Rp</span>
                    </div>
                    <p class="stat-value">Rp {{ number_format($uangMasuk, 0, ',', '.') }}</p>
                    <p class="stat-foot">Pembayaran pesanan</p>
                </article>

                <article class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Uang Keluar dari pembelian</span>
                        <span class="stat-icon red" aria-hidden="true">Rp</span>
                    </div>
                    <p class="stat-value">Rp {{ number_format($uangKeluar, 0, ',', '.') }}</p>
                    <p class="stat-foot">Pembelian yang dicatat</p>
                </article>

                <article class="stat cash-positive">
                    <div class="stat-top">
                        <span class="stat-label">Selisih</span>
                        <span class="stat-icon green" aria-hidden="true">=</span>
                    </div>
                    <p class="stat-value">Rp {{ number_format($selisih, 0, ',', '.') }}</p>
                    <p class="stat-foot">Selisih ini bukan laba bersih</p>
                </article>
            </div>
        </section>

        <section aria-labelledby="pesanan-title">
            <h2 id="pesanan-title">Pesanan Terbaru</h2>
            @if($pesananTerbaru->isEmpty())
                <p>Belum ada pesanan yang dicatat.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Pelanggan</th>
                                <th>Layanan</th>
                                <th>Status</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pesananTerbaru as $pesanan)
                                <tr>
                                    <td>{{$pesanan->tanggal_masuk?->format('d/m/Y') ?? '-'}}</td>
                                    <td>{{ $pesanan->pemesan?->nama ?? 'Pelanggan' }}</td>
                                    <td>{{ $pesanan->kategoriPesanan?->nama_kategori ?? '-' }}</td>
                                    <td>{{ $pesanan->status_pesanan ?? '-' }}</td>
                                    <td>Rp {{ number_format((float) $pesanan->total, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="pembelian-title">
            <h2 id="pembelian-title">Pembelian Terbaru</h2>

            @if ($pembelianTerbaru->isEmpty())
                <p>Belum ada pembelian pada periode ini.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>ID Pembelian</th>
                                <th>Barang</th>
                                <th>Total Biaya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pembelianTerbaru as $pembelian)
                                <tr>
                                    <td>{{ $pembelian->tanggal?->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $pembelian->id_penerimaan }}</td>
                                    <td>
                                        @forelse ($pembelian->barangs as $barang)
                                            {{ $barang->nama_barang }}
                                            ({{ $barang->pivot->jumlah_beli }} {{ $barang->satuan }})<br>
                                        @empty
                                            -
                                        @endforelse
                                    </td>
                                    <td>Rp {{ number_format((float) $pembelian->total_biaya, 0, ',', '.') }}</td>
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