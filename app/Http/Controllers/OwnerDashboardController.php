<?php

namespace App\Http\Controllers;

use App\Models\role\pegawaidepan\Pesanan;
use App\Models\role\pegawaibelakang\PenerimaanStok;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OwnerDashboardController extends Controller
{
    private const META_MARKER = "\n---META---\n";

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tanggal_mulai' => [
                'nullable',
                'required_with:tanggal_akhir',
                'date',
            ],
            'tanggal_akhir' => [
                'nullable',
                'required_with:tanggal_mulai',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
        ]);

        $awal = isset($validated['tanggal_mulai'])
            ? Carbon::parse($validated['tanggal_mulai'])->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $akhir = isset($validated['tanggal_akhir'])
            ? Carbon::parse($validated['tanggal_akhir'])->endOfDay()
            : now()->endOfDay();

        $pesananPeriode = Pesanan::query()
            ->whereBetween('tanggal_masuk', [$awal, $akhir])
            ->get(['status_pembayaran', 'total', 'catatan']);

        $pesananTerbaru = Pesanan::query()
            ->with(['pemesan', 'kategoriPesanan'])
            ->whereBetween('tanggal_masuk', [$awal, $akhir])
            ->orderByDesc('tanggal_masuk')
            ->limit(5)
            ->get();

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
            ->limit(5)
            ->get();

        return view('owner.dashboard',[
            'tanggal_mulai' => $awal->toDateString(),
            'tanggal_akhir' => $akhir->toDateString(),
            'uangMasuk' => $uangMasuk,
            'uangKeluar' => $uangKeluar,
            'selisih' => $uangMasuk - $uangKeluar,
            'pesananTerbaru' => $pesananTerbaru,
            'pembelianTerbaru' => $pembelianTerbaru,
        ]);
    }

    public function transactions():view
    {
        $pesanan = Pesanan::query()
            ->with(['pemesan', 'detailPesanan.kategoriPesanan'])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_pesanan')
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
        ]);
    }

    private function jumlahDibayar(Pesanan $pesanan): float
    {
        if ($pesanan->status_pembayaran === 'Lunas') {
            return (float) $pesanan->total;
        }

        if ($pesanan->status_pembayaran !== 'DP') {
            return 0.0;
        }

        $catatan = (string) ($pesanan->catatan ?? '');
        $posisiMarker = strrpos($catatan, self::META_MARKER);

        if ($posisiMarker === false) {
            return 0.0;
        }

        $json = substr(
            $catatan,
            $posisiMarker + strlen(self::META_MARKER)
        );

        $metadata = json_decode($json, true);
        $dibayar = is_array($metadata) ? ($metadata['paid'] ?? 0) : 0;

        return is_numeric($dibayar) ? (float) $dibayar : 0.0;
    }
}
