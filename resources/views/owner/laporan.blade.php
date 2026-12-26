@extends('owner.layout.owner')

@section('title', 'Laporan')

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">Larisma · Ruang Pemilik</div>
            <h1>Laporan pesanan</h1>
            <p>Ringkasan tagihan dan pembayaran pesanan dalam periode pilihan.</p>
        </div>

        <div class="head-actions">
            <form class="range-controls" action="{{ route('owner.reports') }}" method="GET">
                <label>
                    Dari
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ $tanggal_mulai }}">
                </label>
                <label>
                    Sampai
                    <input id="tanggal_akhir" name="tanggal_akhir" type="date" value="{{ $tanggal_akhir }}">
                </label>
                <button class="btn soft" type="submit">Tampilkan</button>
                <a class="btn soft" href="{{ route('owner.reports') }}">Bulan ini</a>
            </form>
        </div>
    </div>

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
                <span class="stat-label">Total tagihan</span>
                <span class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M6 3.5h9l3 3V21H6z"/><path d="M14.5 3.5V7H18M9 11h6m-6 3h6m-6 3h4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <div class="stat-value">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</div>
            <div class="stat-foot">Nilai seluruh pesanan pada periode</div>
        </article>

        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Sudah dibayar</span>
                <span class="stat-icon green" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3.5" y="8" width="17" height="11" rx="2"/><circle cx="12" cy="13.5" r="2.5"/><path d="M6.5 11h.01M17.5 16h.01" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="stat-value">Rp {{ number_format($totalDibayar, 0, ',', '.') }}</div>
            <div class="stat-foot">Pembayaran lunas dan DP tercatat</div>
        </article>

        <article class="card stat {{ $sisaPembayaran > 0 ? 'cash-deficit' : 'cash-positive' }}">
            <div class="stat-top">
                <span class="stat-label">Sisa pembayaran</span>
                <span class="stat-icon {{ $sisaPembayaran > 0 ? 'red' : 'green' }}" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <div class="stat-value">Rp {{ number_format($sisaPembayaran, 0, ',', '.') }}</div>
            <div class="stat-foot">Belum dibayar oleh pelanggan</div>
        </article>
    </div>

    <div class="notice" style="margin:0 0 14px">
        Perhitungan ini berdasarkan pesanan dan pembayaran yang tercatat pada periode {{ $tanggal_mulai }} sampai {{ $tanggal_akhir }}.
    </div>

    <article class="card panel">
        <div class="panel-head">
            <div>
                <h3>Rincian pesanan</h3>
                <p>{{ $tanggal_mulai }} sampai {{ $tanggal_akhir }}</p>
            </div>
            <button
                class="btn soft"
                type="button"
                onclick="document.getElementById('pilih-format-laporan').showModal()"
            >
                Unduh laporan
            </button>
        </div>

       <dialog id="pilih-format-laporan" class="owner-download-dialog">
            <div class="download-dialog-header">
                LARISMA LAUNDRY
            </div>

            <div class="download-dialog-body">
                <h3>Pilih format unduhan</h3>
                <p>Pilih format laporan pesanan yang ingin diunduh.</p>

                <div class="download-dialog-options">
                    <a href="{{ route('owner.reports.export.excel', [
                        'tanggal_mulai' => $tanggal_mulai,
                        'tanggal_akhir' => $tanggal_akhir
                    ]) }}">Excel</a>

                    <a href="{{ route('owner.reports.export.pdf', [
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

        @if ($pesanan->isEmpty())
            <p class="empty">Tidak ada pesanan pada periode ini.</p>
        @else
            <div class="table-wrap">
                <table class="table">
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
                        @foreach ($pesanan as $item)
                            <tr>
                                <td data-label="Tanggal">{{ $item->tanggal_masuk?->format('Y-m-d') ?? '-' }}</td>
                                <td data-label="Pelanggan / ID">
                                    <strong>{{ $item->pemesan?->nama ?? '-' }}</strong><br>
                                    <span class="tiny muted">{{ $item->id_pesanan }}</span>
                                </td>
                                <td data-label="Status Pembayaran">{{ $item->status_pembayaran ?? '-' }}</td>
                                <td data-label="Sudah Dibayar">Rp {{ number_format((float) $item->jumlah_dibayar_owner, 0, ',', '.') }}</td>
                                <td data-label="Sisa Pembayaran">Rp {{ number_format((float) $item->sisa_pembayaran_owner, 0, ',', '.') }}</td>
                                <td data-label="Total Tagihan">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </article>
@endsection