<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi Owner</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 24px;
        }

        body{
            font-family: Dejavu Sans, sans-serif;
            font-size: 10px;
            color: #17345e;
        }

        h1 {
            margin: 0 0 6px;
            font-size: 18px;
        }

        p {
            margin: 0 0 16px;
            color: #526783;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 7px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background-color: #123f82;
            color: #ffffff;
        }

        .angka {
            text-align: right;
            white-space: nowrap;
        }

        tr {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <h1>Laporan Transaksi Pesanan</h1>

    <p>
        Periode:
        {{ \Carbon\Carbon::parse($tanggal_mulai)->format('d/m/Y') }}
        sampai
        {{ \Carbon\Carbon::parse($tanggal_akhir)->format('d/m/Y') }}
    </p>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Pelanggan / ID</th>
                <th>Layanan</th>
                <th>Status Pesanan</th>
                <th>Status Bayar</th>
                <th>Uang Masuk</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pesanan as $item)
                <tr>
                    <td>
                        {{ $item->tanggal_masuk?->format('d/m/Y H:i') ?? '-' }}
                    </td>
                    <td>
                        {{ $item->pemesan?->nama ?? '-' }}<br>
                        {{ $item->id_pesanan }}
                    </td>
                    <td>
                        @if ($item->detailPesanan->isNotEmpty())
                            @foreach ($item->detailPesanan as $detail)
                                {{ $detail->kategoriPesanan?->nama_kategori ?? 'Layanan' }}
                                . {{ (float) $detail->jumlah}} {{ $detail->satuan }}
                                @if (!$loop->last)<br>@endif
                            @endforeach
                        @else
                            {{ $item->kategoriPesanan?->nama_kategori ?? '-' }}
                        @endif
                    </td>
                    <td>{{ $item->status_pesanan ?? '-' }}</td>
                    <td>{{ $item->status_pembayaran ?? '-' }}</td>
                    <td class="angka">
                        Rp {{ number_format((float) $item->jumlah_dibayar_owner, 0, ',', '.') }}
                    </td>
                    <td class="angka">
                        Rp {{ number_format((float) $item->total, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Belum ada transaksi pada rentang ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>