<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengeluaran</title>
    <style>
        @page { size: A4 landscape; margin: 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #17345e; }
        h1 { font-size: 19px; margin-bottom: 5px; }
        h2 { font-size: 13px; margin: 16px 0 6px; }
        p { color: #526783; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; vertical-align: top; }
        th { background-color: #123f82; color: white; text-align: left; }
        .angka { text-align: right; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>Laporan Pengeluaran dan Mutasi Stok</h1>
    <p>Periode {{ $tanggal_mulai }} sampai {{ $tanggal_akhir }}</p>

    <p>
        Total biaya pembelian
        <strong>Rp {{ number_format($totalBiayaPembelian, 0, ',', '.') }}</strong>
    </p>

    <h2>1. Pembelian Barang</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>ID Pembelian</th>
                <th>Dicatat oleh</th>
                <th>Barang</th>
                <th>Total biaya</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($penerimaan as $item)
                <tr>
                    <td>{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $item->id_penerimaan }}</td>
                    <td>{{ $item->pegawai?->nama ?? '-' }}</td>
                    <td>
                        @forelse ($item->barangs as $barang)
                            {{ $barang->nama_barang }} ·
                            {{ (float) $barang->pivot->jumlah_beli }} {{ $barang->satuan }}
                            @if (!$loop->last)<br>@endif
                        @empty
                            -
                        @endforelse
                    </td>
                    <td class="angka">
                        Rp {{ number_format((float) $item->total_biaya, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada pembelian pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>2. Pemakaian Barang</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>ID Pemakaian</th>
                <th>Dicatat oleh</th>
                <th>Barang dipakai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pengeluaranStok as $item)
                <tr>
                    <td>{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $item->id_pengeluaran }}</td>
                    <td>{{ $item->pegawai?->nama ?? '-' }}</td>
                    <td>
                        @forelse ($item->barangs as $barang)
                            {{ $barang->nama_barang }} ·
                            {{ (float) $barang->pivot->jumlah_pengambilan }} {{ $barang->satuan }}
                            @if (!$loop->last)<br>@endif
                        @empty
                            -
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Tidak ada pemakaian pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>3. Mutasi Stok</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Barang</th>
                <th>Pergerakan</th>
                <th>Jumlah</th>
                <th>Dicatat oleh</th>
                <th>Nilai pembelian</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($mutasiStok as $mutasi)
                <tr>
                    <td>{{ $mutasi['tanggal']?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $mutasi['kode_barang'] }} · {{ $mutasi['nama_barang'] }}</td>
                    <td>{{ $mutasi['jenis'] }}</td>
                    <td>{{ $mutasi['jumlah'] }} {{ $mutasi['satuan'] }}</td>
                    <td>{{ $mutasi['pegawai'] }}</td>
                    <td class="angka">
                        {{ $mutasi['nilai'] !== null ? 'Rp ' . number_format($mutasi['nilai'], 0, ',', '.') : '-' }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada mutasi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>4. Kondisi Stok Saat Ini</h2>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Barang</th>
                <th>Stok tersedia</th>
                <th>Stok minimum</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarStok as $barang)
                <tr>
                    <td>{{ $barang->kode_barang }}</td>
                    <td>{{ $barang->nama_barang }}</td>
                    <td>{{ (float) $barang->stok_tersedia }} {{ $barang->satuan }}</td>
                    <td>{{ (float) $barang->stok_minimum }} {{ $barang->satuan }}</td>
                    <td>
                        {{ (float) $barang->stok_tersedia <= (float) $barang->stok_minimum ? 'Perlu Beli' : 'Aman' }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada data stok.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>