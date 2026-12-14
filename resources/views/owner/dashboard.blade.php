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
                    <p class="stat-value">Belum dihitung</p>
                    <p class="stat-foot">Pembayaran pesanan</p>
                </article>

                <article class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Uang Keluar dari pembelian</span>
                        <span class="stat-icon red" aria-hidden="true">Rp</span>
                    </div>
                    <p class="stat-value">Belum dihitung</p>
                    <p class="stat-foot">Pembelian yang dicatat</p>
                </article>

                <article class="stat cash-positive">
                    <div class="stat-top">
                        <span class="stat-label">Selisih</span>
                        <span class="stat-icon green" aria-hidden="true">=</span>
                    </div>
                    <p class="stat-value">Belum dihitung</p>
                    <p class="stat-foot">Selisih ini bukan laba bersih</p>
                </article>
            </div>
        </section>

        <section aria-labelledby="pesanan-title">
            <h2 id="pesanan-title">Pesanan Terbaru</h2>
            <p>Data pesanan belum dihubungkan</p>
        </section>

        <section aria-labelledby="pembelian-title">
            <h2 id="pembelian-title">Pembelian Terbaru</h2>
            <p>Data pembelian belum dihubungkan</p>
        </section>
    </main>
</body>
</html>