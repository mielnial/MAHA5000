@extends('owner.layout.owner')

@section('title', 'Ringkasan Usaha')

@section('content')

    <section class="owner-washer-banner" aria-label="Ilustrasi Larisma Laundry">
        <div class="owner-washer-copy">
            <div class="eyebrow">Larisma · Ruang Pemilik</div>
            <h2>Usaha rapi,<br>terpantau pasti.</h2>
            <p>Pantau pemasukan dan pengeluaran laundry.</p>
        </div>

        <div class="owner-washer-stage">
            <div
                class="owner-washer"
                data-owner-washer-toggle
                role="button"
                tabindex="0"
                aria-pressed="false"
                aria-label="Ketuk untuk memutar cucian"
            >
                <div class="owner-washer-controls">
                    <span class="owner-washer-screen">40°</span>
                    <i class="owner-washer-dial"></i>
                </div>

                <div class="owner-washer-door">
                    <div class="owner-washer-glass">
                        <div class="owner-washer-load">
                            <i class="owner-garment owner-garment-blue"></i>
                            <i class="owner-garment owner-garment-cream"></i>
                            <i class="owner-garment owner-garment-rose"></i>
                        </div>
                        <i class="owner-wash-bubble owner-bubble-one"></i>
                        <i class="owner-wash-bubble owner-bubble-two"></i>
                        <i class="owner-wash-bubble owner-bubble-three"></i>
                    </div>
                </div>

                <div class="owner-washer-base"></div>
            </div>

            <span class="owner-washer-tag">LARISMA / SARIJADI</span>
        </div>
    </section>

    <div class="page-head">
        <div>
            <div class="eyebrow">Larisma · Ruang Pemilik</div>
            <h1>Ringkasan uang</h1>
            <p>Pemasukan dari pesanan dan pengeluaran yang dicatat pegawai.</p>
        </div>

        <div class="head-actions">
            <form class="range-controls" action="{{ route('owner.dashboard') }}" method="GET">
                <label>
                    Dari
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ $tanggal_mulai }}">
                </label>
                <label>
                    Sampai
                    <input id="tanggal_akhir" name="tanggal_akhir" type="date" value="{{ $tanggal_akhir }}">
                </label>
                <button class="btn soft" type="submit">Tampilkan</button>
                <a class="btn soft" href="{{ route('owner.dashboard') }}">Bulan ini</a>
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
        $isDeficit = $selisih < 0;
        $isPositive = $selisih > 0;
        $balanceClass = $isDeficit ? 'cash-deficit' : ($isPositive ? 'cash-positive' : 'cash-balanced');
        $balanceIconClass = $isDeficit ? 'red' : ($isPositive ? 'green' : 'gold');
        $balanceLabel = $isDeficit ? 'Defisit kas tercatat' : ($isPositive ? 'Surplus kas tercatat' : 'Kas tercatat seimbang');
        $balanceFoot = $isDeficit ? 'Pengeluaran lebih besar dari pemasukan.' : ($isPositive ? 'Pemasukan lebih besar dari pengeluaran.' : 'Pemasukan dan pengeluaran sama.');
    @endphp

    <div class="grid stats">
        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Uang masuk</span>
                <span class="stat-icon green" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3.5" y="8" width="17" height="11" rx="2"/><circle cx="12" cy="13.5" r="2.5"/><path d="M6.5 11h.01M17.5 16h.01" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="stat-value">Rp {{ number_format($uangMasuk, 0, ',', '.') }}</div>
            <div class="stat-foot">Pembayaran pesanan</div>
        </article>

        <article class="card stat">
            <div class="stat-top">
                <span class="stat-label">Uang keluar</span>
                <span class="stat-icon red" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3.5" y="8" width="17" height="11" rx="2"/><circle cx="12" cy="13.5" r="2.5"/><path d="M6.5 11h.01M17.5 16h.01" stroke-linecap="round"/></svg>
                </span>
            </div>
            <div class="stat-value">Rp {{ number_format($uangKeluar, 0, ',', '.') }}</div>
            <div class="stat-foot">Pembelian yang dicatat</div>
        </article>

        <article class="card stat {{ $balanceClass }}">
            <div class="stat-top">
                <span class="stat-label">{{ $balanceLabel }}</span>
                <span class="stat-icon {{ $balanceIconClass }}" aria-hidden="true">
                    @if ($isDeficit)
                        <svg viewBox="0 0 24 24"><path d="M12 3 22 20H2L12 3Z" stroke-linejoin="round"/><path d="M12 9v5m0 3h.01" stroke-linecap="round"/></svg>
                    @elseif ($isPositive)
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v8m-4-4h8" stroke-linecap="round"/></svg>
                    @else
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 10h8M8 14h8" stroke-linecap="round"/></svg>
                    @endif
                </span>
            </div>
            <div class="stat-value">Rp {{ number_format(abs($selisih), 0, ',', '.') }}</div>
            <div class="stat-foot">{{ $balanceFoot }}</div>
        </article>
    </div>

    @if ($isDeficit)
        <div class="cash-alert-banner" role="status">
            <span class="cash-alert-symbol">!</span>
            <div>
                <strong>Perhatian: pengeluaran tercatat lebih besar</strong>
                <p>Pengeluaran melebihi pemasukan sebesar Rp {{ number_format(abs($selisih), 0, ',', '.') }} pada periode yang dipilih.</p>
            </div>
        </div>
    @endif

    <div class="notice" style="margin:0 0 14px">
        Ringkasan ini belum menghitung biaya seperti listrik, gaji, atau sewa.
    </div>

    <article class="card panel" style="margin-bottom:14px">
        <div class="panel-head">
            <div>
                <h3>Pesanan terbaru</h3>
                <p>Owner melihat nominal dan tanggal; pengelolaan status ada di akun pegawai.</p>
            </div>
            <a class="text-btn" href="{{ route('owner.transactions') }}" style="text-decoration:none;">Semua transaksi</a>
        </div>

        @if ($pesananTerbaru->isEmpty())
            <p class="empty">Belum ada pesanan pada periode ini.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Pelanggan / ID</th>
                            <th>Layanan</th>
                            <th>Status pesanan</th>
                            <th>Status bayar</th>
                            <th>Sudah dibayar</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesananTerbaru as $pesanan)
                            <tr>
                                <td data-label="Tanggal">{{ $pesanan->tanggal_masuk?->format('Y-m-d') ?? '-' }}</td>
                                <td data-label="Pelanggan / ID">
                                    <strong>{{ $pesanan->pemesan?->nama ?? 'Pelanggan' }}</strong><br>
                                    <span class="tiny muted">{{ $pesanan->id_pesanan }}</span>
                                </td>
                                <td data-label="Layanan">
                                    @if ($pesanan->detailPesanan->isNotEmpty())
                                        @foreach ($pesanan->detailPesanan as $detail)
                                            {{ $detail->kategoriPesanan?->nama_kategori ?? 'Layanan' }} · {{ (float) $detail->jumlah }} {{ $detail->satuan }}@if (!$loop->last)<br>@endif
                                        @endforeach
                                    @else
                                        {{ $pesanan->kategoriPesanan?->nama_kategori ?? '-' }}
                                    @endif
                                </td>
                                <td data-label="Status pesanan">{{ $pesanan->status_pesanan ?? '-' }}</td>
                                <td data-label="Status bayar">{{ $pesanan->status_pembayaran ?? '-' }}</td>
                                <td data-label="Sudah dibayar">
                                    Rp {{ number_format((float) $pesanan->jumlah_dibayar_owner, 0, ',', '.') }}
                                </td>
                                <td data-label="Total">
                                    Rp {{ number_format((float) $pesanan->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </article>

    <article class="card panel">
        <div class="panel-head">
            <div>
                <h3>Pembelian terbaru</h3>
                <p>Pembelian kebutuhan operasional yang dicatat pegawai.</p>
            </div>
            <a class="text-btn" href="{{ route('owner.expenses') }}" style="text-decoration:none;">Semua pengeluaran</a>
        </div>

        @if ($pembelianTerbaru->isEmpty())
            <p class="empty">Belum ada pembelian pada periode ini.</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>ID Pembelian</th>
                            <th>Barang</th>
                            <th>Total biaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pembelianTerbaru as $pembelian)
                            <tr>
                                <td data-label="Tanggal">{{ $pembelian->tanggal?->format('Y-m-d') ?? '-' }}</td>
                                <td data-label="ID Pembelian">{{ $pembelian->id_penerimaan }}</td>
                                <td data-label="Barang">
                                    @forelse ($pembelian->barangs as $barang)
                                        {{ $barang->nama_barang }} ({{ (float) $barang->pivot->jumlah_beli }} {{ $barang->satuan }})@if (!$loop->last)<br>@endif
                                    @empty
                                        -
                                    @endforelse
                                </td>
                                <td data-label="Total biaya">Rp {{ number_format((float) $pembelian->total_biaya, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </article>
@endsection