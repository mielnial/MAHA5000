<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\role\pegawaibelakang\BarangStok;
use App\Models\role\pegawaibelakang\PenerimaanStok;
use App\Models\role\pegawaibelakang\PengeluaranStok;
use App\Models\role\pegawaidepan\Pesanan;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnerDashboardController extends Controller
{
    private const META_MARKER = "\n---META---\n";

    public function index(Request $request): View
    {
        [$awal, $akhir] = $this->resolveDateRange($request);

        $pesananPeriode = Pesanan::query()
            ->whereBetween('tanggal_masuk', [$awal, $akhir])
            ->get(['status_pembayaran', 'total', 'catatan']);

        $pesananTerbaru = Pesanan::query()
            ->with(['pemesan', 'kategoriPesanan', 'detailPesanan.kategoriPesanan'])
            ->whereBetween('tanggal_masuk', [$awal, $akhir])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_pesanan')
            ->limit(5)
            ->get();

        $pesananTerbaru->each(function (Pesanan $pesanan): void {
            $pesanan->setAttribute(
                'jumlah_dibayar_owner',
                $this->jumlahDibayar($pesanan)
            );
        });

        $uangMasuk = $pesananPeriode->sum(
            fn (Pesanan $pesanan): float => $this->jumlahDibayar($pesanan)
        );

        $uangKeluar = (float) PenerimaanStok::query()
            ->whereBetween('tanggal', [
                $awal->toDateString(),
                $akhir->toDateString(),
            ])
            ->sum('total_biaya');

        $pembelianTerbaru = PenerimaanStok::query()
            ->with('barangs')
            ->whereBetween('tanggal', [
                $awal->toDateString(),
                $akhir->toDateString(),
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_penerimaan')
            ->limit(5)
            ->get();

        return view('owner.dashboard', [
            'tanggal_mulai' => $awal->toDateString(),
            'tanggal_akhir' => $akhir->toDateString(),
            'uangMasuk' => $uangMasuk,
            'uangKeluar' => $uangKeluar,
            'selisih' => $uangMasuk - $uangKeluar,
            'pesananTerbaru' => $pesananTerbaru,
            'pembelianTerbaru' => $pembelianTerbaru,
        ]);
    }

    public function transactions(Request $request): View
    {
        [$awal, $akhir, $statusPembayaran] = $this->resolveTransactionFilter($request);

        $pesanan = $this->buildTransactionsQuery($awal, $akhir, $statusPembayaran)
            ->limit(100)
            ->get();

        $pesanan->each(function (Pesanan $item): void {
            $item->setAttribute(
                'jumlah_dibayar_owner',
                $this->jumlahDibayar($item)
            );
        });

        return view('owner.transaksi', [
            'pesanan' => $pesanan,
            'tanggal_mulai' => $awal->toDateString(),
            'tanggal_akhir' => $akhir->toDateString(),
            'status_pembayaran' => $statusPembayaran,
        ]);
    }

    public function exportTransactions(Request $request): StreamedResponse
    {
        [$awal, $akhir, $statusPembayaran] = $this->resolveTransactionFilter($request);

        $pesanan = $this->buildTransactionsQuery($awal, $akhir, $statusPembayaran)->get();

        return response()->streamDownload(function () use ($pesanan): void {
            $file = fopen('php://output', 'w');

            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Tanggal',
                'ID Pesanan',
                'Pelanggan',
                'Layanan',
                'Status Pesanan',
                'Status Pembayaran',
                'Sudah Dibayar',
                'Total',
            ]);

            foreach ($pesanan as $item) {
                $layanan = $item->detailPesanan->isNotEmpty()
                    ? $item->detailPesanan
                        ->map(function ($detail): string {
                            $nama = $detail->kategoriPesanan?->nama_kategori ?? 'Layanan';

                            return $nama . ' (' . $detail->jumlah . ' ' . $detail->satuan . ')';
                        })
                        ->implode('; ')
                    : ($item->kategoriPesanan?->nama_kategori ?? '-');

                fputcsv($file, [
                    $item->tanggal_masuk?->format('Y-m-d H:i:s') ?? '',
                    $item->id_pesanan,
                    $item->pemesan?->nama ?? '',
                    $layanan,
                    $item->status_pesanan ?? '',
                    $item->status_pembayaran ?? '',
                    $this->jumlahDibayar($item),
                    (float) $item->total,
                ]);
            }

            fclose($file);
        }, 'transaksi-owner-' . now()->format('Ymd-His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function reports(Request $request): View
    {
        [$awal, $akhir] = $this->resolveDateRange($request);

        $pesanan = Pesanan::query()
            ->with(['pemesan', 'kategoriPesanan', 'detailPesanan.kategoriPesanan'])
            ->whereBetween('tanggal_masuk', [$awal, $akhir])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_pesanan')
            ->get();

        $pesanan->each(function (Pesanan $item): void {
            $sudahDibayar = $this->jumlahDibayar($item);

            $item->setAttribute('jumlah_dibayar_owner', $sudahDibayar);
            $item->setAttribute(
                'sisa_pembayaran_owner',
                max((float) $item->total - $sudahDibayar, 0)
            );
        });

        $totalTagihan = (float) $pesanan->sum(
            fn (Pesanan $item): float => (float) $item->total
        );

        $totalDibayar = (float) $pesanan->sum(
            fn (Pesanan $item): float => (float) $item->jumlah_dibayar_owner
        );

        return view('owner.laporan', [
            'pesanan' => $pesanan,
            'tanggal_mulai' => $awal->toDateString(),
            'tanggal_akhir' => $akhir->toDateString(),
            'totalTagihan' => $totalTagihan,
            'totalDibayar' => $totalDibayar,
            'sisaPembayaran' => max($totalTagihan - $totalDibayar, 0),
        ]);
    }

        public function expenses(Request $request): View
    {
        [$awal, $akhir] = $this->resolveDateRange($request);
        $rentangTanggal = [$awal->toDateString(), $akhir->toDateString()];

        $penerimaan = PenerimaanStok::query()
            ->with(['pegawai', 'barangs'])
            ->whereBetween('tanggal', $rentangTanggal)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_penerimaan')
            ->get();

        $pengeluaranStok = PengeluaranStok::query()
            ->with(['pegawai', 'barangs'])
            ->whereBetween('tanggal', $rentangTanggal)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_pengeluaran')
            ->get();

        $daftarStok = BarangStok::query()
            ->orderBy('nama_barang')
            ->get(['id_barang', 'kode_barang', 'nama_barang', 'satuan', 'stok_tersedia', 'stok_minimum']);

        $mutasiMasuk = $penerimaan->flatMap(function (PenerimaanStok $header) {
            return $header->barangs->map(function (BarangStok $barang) use ($header): array {
                $jumlah = (float) $barang->pivot->jumlah_beli;
                $harga = (float) $barang->pivot->harga_per_unit;

                return [
                    'tanggal' => $header->tanggal,
                    'tanggal_sort' => $header->tanggal?->format('Y-m-d') ?? '',
                    'id_transaksi' => $header->id_penerimaan,
                    'jenis' => 'Masuk',
                    'kode_barang' => $barang->kode_barang,
                    'nama_barang' => $barang->nama_barang,
                    'jumlah' => $jumlah,
                    'satuan' => $barang->satuan,
                    'pegawai' => $header->pegawai?->nama ?? '-',
                    'nilai' => round($jumlah * $harga, 2),
                ];
            });
        });

        $mutasiKeluar = $pengeluaranStok->flatMap(function (PengeluaranStok $header) {
            return $header->barangs->map(function (BarangStok $barang) use ($header): array {
                return [
                    'tanggal' => $header->tanggal,
                    'tanggal_sort' => $header->tanggal?->format('Y-m-d') ?? '',
                    'id_transaksi' => $header->id_pengeluaran,
                    'jenis' => 'Keluar',
                    'kode_barang' => $barang->kode_barang,
                    'nama_barang' => $barang->nama_barang,
                    'jumlah' => (float) $barang->pivot->jumlah_pengambilan,
                    'satuan' => $barang->satuan,
                    'pegawai' => $header->pegawai?->nama ?? '-',
                    'nilai' => null,
                ];
            });
        });

        $mutasiStok = $mutasiMasuk
            ->concat($mutasiKeluar)
            ->sortByDesc(fn (array $item): string => $item['tanggal_sort'] . '-' . $item['id_transaksi'])
            ->values();

        $jumlahStokMenipis = $daftarStok->filter(
            fn (BarangStok $barang): bool => (float) $barang->stok_tersedia <= (float) $barang->stok_minimum
        )->count();

        return view('owner.pengeluaran', [
            'penerimaan' => $penerimaan,
            'pengeluaranStok' => $pengeluaranStok,
            'mutasiStok' => $mutasiStok,
            'daftarStok' => $daftarStok,
            'totalBiayaPembelian' => (float) $penerimaan->sum('total_biaya'),
            'jumlahBarangMasuk' => $mutasiMasuk->count(),
            'jumlahBarangKeluar' => $mutasiKeluar->count(),
            'jumlahStokMenipis' => $jumlahStokMenipis,
            'tanggal_mulai' => $awal->toDateString(),
            'tanggal_akhir' => $akhir->toDateString(),
        ]);
    }

    public function staff(): View
    {
        $pegawaiList = Pegawai::query()
            ->where('peran', 'pegawai')
            ->orderByDesc('status_aktif')
            ->orderBy('nama')
            ->get(['id_pegawai', 'nama', 'username', 'peran', 'status_aktif']);

        return view('owner.pegawai', [
            'pegawaiList' => $pegawaiList,
            'inviteCode' => $this->currentInviteCode(),
            'totalPegawai' => $pegawaiList->count(),
            'pegawaiAktif' => $pegawaiList->where('status_aktif', true)->count(),
        ]);
    }
    
    public function toggleStaffStatus(int $id): RedirectResponse
    {
        $pegawai = Pegawai::query()
            ->where('peran', 'pegawai')
            ->whereKey($id)
            ->firstOrFail();

        if ((int) $pegawai->id_pegawai === (int) Auth::id()) {
            return back()->withErrors([
                'staff' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan.',
            ]);
        }

        $pegawai->status_aktif = ! $pegawai->status_aktif;
        $pegawai->save();

        if (! $pegawai->status_aktif && config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $pegawai->id_pegawai)->delete();
        }

        $pesan = $pegawai->status_aktif
            ? "Akun {$pegawai->nama} berhasil diaktifkan kembali."
            : "Akun {$pegawai->nama} berhasil dinonaktifkan dan tidak bisa masuk.";

        return redirect()
            ->route('owner.staff')
            ->with('status', $pesan);
    }

    private function currentInviteCode(): string
    {
        $seed = 'larisma-' . intdiv(now()->timestamp, 60);
        $hash = 2166136261;

        foreach (str_split($seed) as $character) {
            $hash = (($hash ^ ord($character)) * 16777619) & 0xFFFFFFFF;
        }

        return str_pad((string) ($hash % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveDateRange(Request $request): array
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'required_with:tanggal_akhir', 'date'],
            'tanggal_akhir' => ['nullable', 'required_with:tanggal_mulai', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'tanggal_mulai.required_with' => 'Tanggal mulai harus diisi jika tanggal akhir dipilih.',
            'tanggal_akhir.required_with' => 'Tanggal akhir harus diisi jika tanggal mulai dipilih.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $awal = isset($validated['tanggal_mulai'])
            ? Carbon::parse($validated['tanggal_mulai'])->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $akhir = isset($validated['tanggal_akhir'])
            ? Carbon::parse($validated['tanggal_akhir'])->endOfDay()
            : now()->endOfDay();

        return [$awal, $akhir];
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: ?string}
     */
    private function resolveTransactionFilter(Request $request): array
    {
        [$awal, $akhir] = $this->resolveDateRange($request);

        $validated = $request->validate([
            'status_pembayaran' => ['nullable', 'in:Lunas,DP,Belum lunas,Belum Dibayar'],
        ], [
            'status_pembayaran.in' => 'Status pembayaran yang dipilih tidak valid.',
        ]);

        $status = $validated['status_pembayaran'] ?? null;
        if ($status === 'Belum Dibayar') {
            $status = 'Belum lunas';
        }

        return [$awal, $akhir, $status];
    }

    private function buildTransactionsQuery(Carbon $awal, Carbon $akhir, ?string $statusPembayaran): Builder
    {
        $query = Pesanan::query()
            ->with(['pemesan', 'kategoriPesanan', 'detailPesanan.kategoriPesanan'])
            ->whereBetween('tanggal_masuk', [$awal, $akhir]);

        if (! empty($statusPembayaran)) {
            if ($statusPembayaran === 'Belum lunas') {
                $query->whereIn('status_pembayaran', ['Belum lunas', 'Belum Dibayar']);
            } else {
                $query->where('status_pembayaran', $statusPembayaran);
            }
        }

        return $query
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_pesanan');
    }

    private function jumlahDibayar(Pesanan $pesanan): float
    {
        $status = strtolower(trim((string) ($pesanan->status_pembayaran ?? '')));
        $total = max((float) $pesanan->total, 0.0);

        if ($status === 'lunas') {
            return $total;
        }

        if ($status !== 'dp') {
            return 0.0;
        }

        $catatan = (string) ($pesanan->catatan ?? '');
        $posisiMarker = strrpos($catatan, self::META_MARKER);

        if ($posisiMarker === false) {
            return 0.0;
        }

        $json = substr($catatan, $posisiMarker + strlen(self::META_MARKER));
        $metadata = json_decode($json, true);
        $dibayar = is_array($metadata) ? ($metadata['paid'] ?? 0) : 0;

        if (! is_numeric($dibayar)) {
            return 0.0;
        }

        return min(max(round((float) $dibayar, 2), 0.0), $total);
    }
}