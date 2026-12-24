<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pembayaran Pesanan</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 24px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #17345e;
        }

        h1 {
            margin: 0 0 6px;
            font-size: 18px;
        }

        .periode {
            margin: 0 0 16px;
            color: #526783;
        }

        .ringkasan {
            width: 100%;
            margin-bottom: 16px;
        }

        .ringkasan td {
            width: 33.33%;
            padding: 9px;
            border: 1px solid #cbd5e1;
            background-color: #f3f7fc;
        }

        .label {
            display: block;
            margin-bottom: 5px;
            color: #526783;
        }

        .nilai {
            font-size: 14px;
            font-weight: bold;
        }

        table.rincian {
            width: 100%;
            border-collapse: collapse;
        }

        .rincian th,
        .rincian td {
            border: 1px solid #cbd5e1;
            padding: 7px;
            text-align: left;
            vertical-align: top;
        }

        .rincian th {
            background-color: #123f82;
            color: #ffffff;
        }

        .angka {
            text-align: right !important;
            white-space: nowrap;
        }

        tr {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <h1>Laporan Pembayaran Pesanan</h1>

    <p class="periode">
        Periode:
        {{ \Carbon\Carbon::parse($tanggal_mulai)->format('d/m/Y') }}
        sampai
        {{ \Carbon\Carbon::parse($tanggal_akhir)->format('d/m/Y') }}
    </p>

    <table class="ringkasan">
        <tr>
            <td>
                <span class="label">Total Tagihan</span>
                <span class="nilai">
                    Rp {{ number_format($totalTagihan, 0, ',', '.') }}
                </span>
            </td>
            <td>
                <span class="label">Sudah Dibayar</span>
                <span class="nilai">
                    Rp {{ number_format($totalDibayar, 0, ',', '.') }}
                </span>
            </td>
            <td>
                <span class="label">Sisa Pembayaran</span>
                <span class="nilai">
                    Rp {{ number_format($sisaPembayaran, 0, ',', '.') }}
                </span>
            </td>
        </tr>
    </table>

    <table class="rincian">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Pelanggan / ID</th>
                <th>Status Pembayaran</th>
                <th>Sudah Dibayar</th>
                <th>Sisa Pembayaran</th>
                <th>Total Tagihan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pesanan as $item)
                <tr>
                    <td>{{ $item->tanggal_masuk?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>
                        {{ $item->pemesan?->nama ?? '-' }}<br>
                        {{ $item->id_pesanan }}
                    </td>
                    <td>{{ $item->status_pembayaran ?? '-' }}</td>
                    <td class="angka">
                        Rp {{ number_format((float) $item->jumlah_dibayar_owner, 0, ',', '.') }}
                    </td>
                    <td class="angka">
                        Rp {{ number_format((float) $item->sisa_pembayaran_owner, 0, ',', '.') }}
                    </td>
                    <td class="angka">
                        Rp {{ number_format((float) $item->total, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Tidak ada pesanan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>