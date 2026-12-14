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
        </header>

        <section aria-labelledby="transaksi-title">
            <h2 id="transaksi-title">Daftar transaksi</h2>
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
                                <th>Status Bayar</th>
                                <th>Sudah Dibayar</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pesanan as $item)
                                <tr>
                                    <td>{{ $item->tanggal_masuk?->format('d/m/Y H:i')?? '-'}}</td>
                                    <td>{{ $item->id_pesanan}}</td>
                                    <td>{{ $item->pemesan?->nama ?? '-'}}</td>
                                    <td>
                                        @forelse ($item->detailPesanan as $detail)
                                            {{ $detail->kategoriPesanan?->nama_kategori ?? 'Layanan'}}
                                            ({{ $detail->jumlah }} {{ $detail->satuan}})<br>
                                        @empty
                                            -
                                        @endforelse 
                                    </td>
                                    <td>{{ $item->status_pembayaran ?? '-'}}</td>
                                    <td>Rp {{ number_format($item->jumlah_dibayar_owner, 0, ',', '.')}}</td>
                                    <td>Rp {{ number_format((float) $item->total, 0, ',', '.')}}</td>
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