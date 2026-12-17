<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Owner</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=owner-transaksi-1">
    <link rel="stylesheet" href="{{ asset('roles/owner/owner.css') }}?v=owner-transaksi-1">
</head>
<body>
    <main class="content">
                <header class="page-head">
            <p>Ruang Owner</p>
            <h1>Transaksi Pesanan</h1>
            <p>Lihat pesanan dan pembayaran yang dicatat pegawai.</p>
            <a class="btn soft" href="{{ route('owner.dashboard') }}">Kembali ke ringkasan</a>
        </header>

        <section aria-labelledby="transaksi-title">
            <h2 id="transaksi-title">Daftar transaksi</h2>

            @if ($errors->any())
                <div class="cash-alert-banner" role="alert">
                    <span class="cash-alert-symbol">!</span>
                    <div>
                        <strong>Filter tidak valid</strong>
                        <p>{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            <form class="range-controls" action="{{ route('owner.transactions') }}" method="GET">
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
                <label for="status_pembayaran">Status pembayaran</label>
                <select id="status_pembayaran" name="status_pembayaran">
                    <option value="">Semua status</option>
                    <option value="Lunas" @selected($status_pembayaran === 'Lunas')>Lunas</option>
                    <option value="DP" @selected($status_pembayaran === 'DP')>DP</option>
                    <option value="Belum lunas" @selected($status_pembayaran === 'Belum lunas')>Belum Lunas</option>
                </select>
                <button class="btn soft" type="submit">Tampilkan</button>
                <a class="btn soft" href="{{ route('owner.transactions') }}">Reset</a>
            </form>

            <a
                class="btn soft"
                href="{{ route('owner.transactions.export', ['tanggal_mulai' => $tanggal_mulai, 'tanggal_akhir' => $tanggal_akhir, 'status_pembayaran' => $status_pembayaran]) }}"
            >
                Unduh CSV
            </a>
            @if ($pesanan->isEmpty())
                <p>Belum ada transaksi.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>ID Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Layanan</th>
                                <th>Status Pesanan</th>
                                <th>Status Bayar</th>
                                <th>Sudah Dibayar</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pesanan as $item)
                                <tr>
                                    <td>{{ $item->tanggal_masuk?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td>{{ $item->id_pesanan }}</td>
                                    <td>{{ $item->pemesan?->nama ?? '-' }}</td>
                                    <td>
                                        @if ($item->detailPesanan->isNotEmpty())
                                            @foreach ($item->detailPesanan as $detail)
                                                {{ $detail->kategoriPesanan?->nama_kategori ?? 'Layanan' }}
                                                ({{ $detail->jumlah }} {{ $detail->satuan }})<br>
                                            @endforeach
                                        @else
                                            {{ $item->kategoriPesanan?->nama_kategori ?? '-' }}
                                        @endif
                                    </td>
                                    <td>{{ $item->status_pesanan ?? '-' }}</td>
                                    <td>{{ $item->status_pembayaran ?? '-' }}</td>
                                    <td>Rp {{ number_format($item->jumlah_dibayar_owner, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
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