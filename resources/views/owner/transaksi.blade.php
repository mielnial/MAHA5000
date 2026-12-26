@extends('owner.layout.owner')

@section('title', 'Transaksi')

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">Larisma · Ruang Pemilik</div>
            <h1>Transaksi</h1>
            <p>Pembayaran pesanan yang tercatat pada tanggal pilihan.</p>
        </div>

        <div class="head-actions">
            <form class="range-controls" action="{{ route('owner.transactions') }}" method="GET">
                <label>
                    Dari
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ $tanggal_mulai }}">
                </label>
                <label>
                    Sampai
                    <input id="tanggal_akhir" name="tanggal_akhir" type="date" value="{{ $tanggal_akhir }}">
                </label>
                <label>
                    Status bayar
                    <select id="status_pembayaran" name="status_pembayaran" class="select">
                        <option value="">Semua status</option>
                        <option value="Lunas" @selected($status_pembayaran === 'Lunas')>Lunas</option>
                        <option value="DP" @selected($status_pembayaran === 'DP')>DP</option>
                        <option value="Belum lunas" @selected($status_pembayaran === 'Belum lunas')>Belum Lunas</option>
                    </select>
                </label>
                <button class="btn soft" type="submit">Tampilkan</button>
                <a class="btn soft" href="{{ route('owner.transactions') }}">Bulan ini</a>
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

    @php
        $totalMasukTransaksi = (float) $pesanan->sum('jumlah_dibayar_owner');
    @endphp

    <div class="grid stats">
        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Uang masuk</span>
                <span class="stat-icon green" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3.5" y="8" width="17" height="11" rx="2"/><circle cx="12" cy="13.5" r="2.5"/><path d="M6.5 11h.01M17.5 16h.01" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="stat-value">Rp {{ number_format($totalMasukTransaksi, 0, ',', '.') }}</div>
            <div class="stat-foot">Dari pembayaran pesanan</div>
        </article>

        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Jumlah transaksi</span>
                <span class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M6 3.5h9l3 3V21H6z"/><path d="M14.5 3.5V7H18M9 11h6m-6 3h6m-6 3h4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <div class="stat-value">{{ $pesanan->count() }}</div>
            <div class="stat-foot">Dalam rentang tanggal</div>
        </article>
    </div>

    <article class="card panel">
        <div class="panel-head">
            <div>
                <h3>Daftar transaksi pesanan</h3>
                <p>Menampilkan detail layanan, status, dan nominal pembayaran.</p>
            </div>
            <button
                class="btn soft"
                type="button"
                onclick="document.getElementById('pilih-format-unduhan').showModal()"
            >
                Unduh transaksi
            </button>
        </div>

        <dialog id="pilih-format-unduhan" class="owner-download-dialog">
            <div class="download-dialog-header">
                LARISMA LAUNDRY
            </div>

            <div class="download-dialog-body">
                <h3>Pilih format unduhan</h3>
                <p>Pilih format file transaksi yang ingin diunduh.</p>

                <div class="download-dialog-options">
                    <a href="{{ route('owner.transactions.export', [
                        'tanggal_mulai' => $tanggal_mulai,
                        'tanggal_akhir' => $tanggal_akhir,
                        'status_pembayaran' => $status_pembayaran
                    ]) }}">Excel</a>

                    <a href="{{ route('owner.transactions.export.pdf', [
                        'tanggal_mulai' => $tanggal_mulai,
                        'tanggal_akhir' => $tanggal_akhir,
                        'status_pembayaran' => $status_pembayaran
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
            <p class="empty">Belum ada transaksi pada rentang ini.</p>
        @else
            <div class="table-wrap">
                <table class="table">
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
                        @foreach ($pesanan as $item)
                            <tr>
                                <td data-label="Tanggal">{{ $item->tanggal_masuk?->format('Y-m-d H:i') ?? '-' }}</td>
                                <td data-label="Pelanggan / ID">
                                    <strong>{{ $item->pemesan?->nama ?? '-' }}</strong><br>
                                    <span class="tiny muted">{{ $item->id_pesanan }}</span>
                                </td>
                                <td data-label="Layanan">
                                    @if ($item->detailPesanan->isNotEmpty())
                                        @foreach ($item->detailPesanan as $detail)
                                            {{ $detail->kategoriPesanan?->nama_kategori ?? 'Layanan' }} · {{ (float) $detail->jumlah }} {{ $detail->satuan }}@if (!$loop->last)<br>@endif
                                        @endforeach
                                    @else
                                        {{ $item->kategoriPesanan?->nama_kategori ?? '-' }}
                                    @endif
                                </td>
                                <td data-label="Status Pesanan">{{ $item->status_pesanan ?? '-' }}</td>
                                <td data-label="Status Bayar">{{ $item->status_pembayaran ?? '-' }}</td>
                                <td data-label="Uang Masuk">Rp {{ number_format($item->jumlah_dibayar_owner, 0, ',', '.') }}</td>
                                <td data-label="Total">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </article>
@endsection