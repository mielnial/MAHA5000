<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pesanan Owner</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
    <link rel="stylesheet" href="{{ asset('roles/owner/owner.css') }}">
</head>
<body>
    <main class="content">
        <header class="page-head">
            <p>Ruang Owner</p>
            <h1>Laporan Pesanan</h1>
            <p>Ringkasan tagihan dan pembayaran pesanan dalam periode pilihan.</p>
            <a class="btn soft" href="{{ route('owner.dashboard') }}">Kembali ke ringkasan</a>
        </header>

        <section aria-labelledby="periode-title">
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

            <form class="range-controls" action="{{ route('owner.reports') }}" method="GET">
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
                <a class="btn soft" href="{{ route('owner.reports') }}">Reset</a>
            </form>
            <a
                class="btn soft"
                href="{{ route('owner.transactions.export', ['tanggal_mulai' => $tanggal_mulai, 'tanggal_akhir' => $tanggal_akhir]) }}"
            >
                Unduh rincian CSV
            </a>
        </section>

        <section aria-labelledby="ringkasan-title">
            <h2 id="ringkasan-title">Ringkasan Pembayaran</h2>

            <div class="grid stats">
                <article class="stat">
                    <p class="stat-label">Total tagihan</p>
                    <p class="stat-value">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</p>
                </article>

                <article class="stat">
                    <p class="stat-label">Sudah dibayar</p>
                    <p class="stat-value">Rp {{ number_format($totalDibayar, 0, ',', '.') }}</p>
                </article>

                <article class="stat">
                    <p class="stat-label">Sisa pembayaran</p>
                    <p class="stat-value">Rp {{ number_format($sisaPembayaran, 0, ',', '.') }}</p>
                </article>
            </div>
        </section>

        <section aria-labelledby="pesanan-title">
            <h2 id="pesanan-title">Rincian Pesanan</h2>

            @if ($pesanan->isEmpty())
                <p>Tidak ada pesanan pada periode ini.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>ID Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Status Pembayaran</th>
                                <th>Sudah Dibayar</th>
                                <th>Sisa Pembayaran</th>
                                <th>Total Tagihan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pesanan as $item)
                                <tr>
                                    <td>{{ $item->tanggal_masuk?->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $item->id_pesanan }}</td>
                                    <td>{{ $item->pemesan?->nama ?? '-' }}</td>
                                    <td>{{ $item->status_pembayaran ?? '-' }}</td>
                                    <td>Rp {{ number_format((float) $item->jumlah_dibayar_owner, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format((float) $item->sisa_pembayaran_owner, 0, ',', '.') }}</td>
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