<?php

namespace App\Http\Controllers;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Barryvdh\DomPDF\Facade\Pdf;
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
        [$awal, $akhir, $statusPembayaran] =
            $this->resolveTransactionFilter($request);

        $pesanan = $this->buildTransactionsQuery(
            $awal,
            $akhir,
            $statusPembayaran
        )->get();

        return response()->streamDownload(function () use ($pesanan): void {
            $spreadsheet = new Spreadsheet();

            $tulisBaris = static function (
                Worksheet $sheet,
                int $nomorBaris,
                array $nilai
            ): void {
                foreach ($nilai as $index => $value) {
                    $alamat = Coordinate::stringFromColumnIndex($index + 1)
                        . $nomorBaris;

                    if (is_int($value) || is_float($value)) {
                        $sheet->setCellValueExplicit(
                            $alamat,
                            $value,
                            DataType::TYPE_NUMERIC
                        );
                    } else {
                        $sheet->setCellValueExplicit(
                            $alamat,
                            (string) ($value ?? ''),
                            DataType::TYPE_STRING
                        );
                    }
                }
            };

            $rapikanSheet = static function (
                Worksheet $sheet,
                string $kolomAkhir,
                int $barisAkhir,
                array $lebarKolom
            ): void {
                $rentang = "A1:{$kolomAkhir}{$barisAkhir}";

                $sheet->getStyle("A1:{$kolomAkhir}1")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '123F82'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);

                $sheet->getStyle($rentang)
                    ->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);

                $sheet->getDefaultRowDimension()->setRowHeight(21);
                $sheet->getRowDimension(1)->setRowHeight(32);
                $sheet->freezePane('A2');
                $sheet->setAutoFilter($rentang);

                foreach ($lebarKolom as $kolom => $lebar) {
                    $sheet->getColumnDimension($kolom)->setWidth($lebar);
                }
            };

            // Sheet pertama: satu baris untuk setiap pesanan.
            $sheetPesanan = $spreadsheet->getActiveSheet();
            $sheetPesanan->setTitle('Pesanan');

            $tulisBaris($sheetPesanan, 1, [
                'Tanggal',
                'ID Pesanan',
                'ID Pemesan',
                'Nama Pelanggan',
                'Status Pesanan',
                'Metode Bayar',
                'Status Pembayaran',
                'Sudah Dibayar',
                'Sisa Pembayaran',
                'Total Pesanan',
            ]);

            $barisPesanan = 2;

            foreach ($pesanan as $item) {
                $sudahDibayar = $this->jumlahDibayar($item);
                $total = (float) $item->total;

                $tulisBaris($sheetPesanan, $barisPesanan, [
                    $item->tanggal_masuk?->format('d/m/Y H:i') ?? '',
                    (string) $item->id_pesanan,
                    (string) $item->id_pemesan,
                    $item->pemesan?->nama ?? '',
                    $item->status_pesanan ?? '',
                    $item->metode_bayar ?? '',
                    $item->status_pembayaran ?? '',
                    $sudahDibayar,
                    max($total - $sudahDibayar, 0),
                    $total,
                ]);

                $barisPesanan++;
            }

            $barisAkhirPesanan = max($barisPesanan - 1, 1);

            $rapikanSheet(
                $sheetPesanan,
                'J',
                $barisAkhirPesanan,
                [
                    'A' => 20,
                    'B' => 16,
                    'C' => 16,
                    'D' => 26,
                    'E' => 21,
                    'F' => 18,
                    'G' => 22,
                    'H' => 18,
                    'I' => 18,
                    'J' => 18,
                ]
            );

            if ($barisAkhirPesanan >= 2) {
                $sheetPesanan
                    ->getStyle("H2:J{$barisAkhirPesanan}")
                    ->getNumberFormat()
                    ->setFormatCode('"Rp" #,##0');
            }

            // Sheet kedua: satu baris untuk setiap rincian layanan pesanan.
            $sheetRincian = $spreadsheet->createSheet();
            $sheetRincian->setTitle('Rincian Layanan');

            $tulisBaris($sheetRincian, 1, [
                'Tanggal Pesanan',
                'ID Pesanan',
                'ID Detail',
                'ID Kategori',
                'Nama Layanan',
                'Jumlah / Berat',
                'Satuan',
                'Tarif Saat Pesan',
                'Subtotal',
            ]);

            $barisRincian = 2;

            foreach ($pesanan as $item) {
                foreach ($item->detailPesanan as $detail) {
                    $tulisBaris($sheetRincian, $barisRincian, [
                        $item->tanggal_masuk?->format('d/m/Y H:i') ?? '',
                        (string) $item->id_pesanan,
                        (string) $detail->id_detail,
                        (string) $detail->id_kategori,
                        $detail->kategoriPesanan?->nama_kategori ?? 'Layanan',
                        (float) $detail->jumlah,
                        $detail->satuan ?? '',
                        (float) $detail->tarif_saat_pesan,
                        (float) $detail->subtotal,
                    ]);

                    $barisRincian++;
                }
            }

            $barisAkhirRincian = max($barisRincian - 1, 1);

            $rapikanSheet(
                $sheetRincian,
                'I',
                $barisAkhirRincian,
                [
                    'A' => 20,
                    'B' => 16,
                    'C' => 14,
                    'D' => 15,
                    'E' => 30,
                    'F' => 16,
                    'G' => 14,
                    'H' => 20,
                    'I' => 18,
                ]
            );

            if ($barisAkhirRincian >= 2) {
                $sheetRincian
                    ->getStyle("H2:I{$barisAkhirRincian}")
                    ->getNumberFormat()
                    ->setFormatCode('"Rp" #,##0');
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'transaksi-owner-' . now()->format('Ymd-His') . '.xlsx', [
            'Content-Type' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportTransactionsPdf(Request $request)
    {
        [$awal, $akhir, $statusPembayaran] =
            $this->resolveTransactionFilter($request);

        $pesanan = $this->buildTransactionsQuery(
            $awal,
            $akhir,
            $statusPembayaran
        )->get();

        $pesanan->each(function (Pesanan $item): void {
            $item->setAttribute(
                'jumlah_dibayar_owner',
                $this->jumlahDibayar($item)
            );
        });

        $pdf = Pdf::loadView('owner.export-pdf', [
            'pesanan' => $pesanan,
            'tanggal_mulai' => $awal->toDateString(),
            'tanggal_akhir' => $akhir->toDateString(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download(
            'transaksi-owner-' . now()->format('Ymd-His') . '.pdf'
        );
    }

    public function exportReportPdf(Request $request)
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

        $pdf = Pdf::loadView('owner.laporan-pdf', [
            'pesanan' => $pesanan,
            'tanggal_mulai' => $awal->toDateString(),
            'tanggal_akhir' => $akhir->toDateString(),
            'totalTagihan' => $totalTagihan,
            'totalDibayar' => $totalDibayar,
            'sisaPembayaran' => max($totalTagihan - $totalDibayar, 0),
        ])->setPaper('a4', 'landscape');

        return $pdf->download(
            'laporan-owner-' . now()->format('Ymd-His') . '.pdf'
        );
    }

    public function exportReportExcel(Request $request): StreamedResponse
    {
        [$awal, $akhir] = $this->resolveDateRange($request);

        $pesanan = Pesanan::query()
            ->with(['pemesan'])
            ->whereBetween('tanggal_masuk', [$awal, $akhir])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_pesanan')
            ->get();

        $totalTagihan = (float) $pesanan->sum(
            fn (Pesanan $item): float => (float) $item->total
        );

        $totalDibayar = (float) $pesanan->sum(
        fn (Pesanan $item): float => $this->jumlahDibayar($item)
        );

        $sisaPembayaran = max($totalTagihan - $totalDibayar, 0);

        return response()->streamDownload(function () use (
            $pesanan,
            $awal,
            $akhir,
            $totalTagihan,
            $totalDibayar,
            $sisaPembayaran
        ): void {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Laporan Pembayaran');

            $sheet->setCellValue('A1', 'Laporan Pembayaran Pesanan');
            $sheet->setCellValue(
                'A2',
                'Periode: ' . $awal->format('d/m/Y') . ' sampai ' . $akhir->format('d/m/Y')
            );

            $sheet->setCellValue('A3', 'Total Tagihan');
            $sheet->setCellValue('B3', $totalTagihan);
            $sheet->setCellValue('C3', 'Sudah Dibayar');
            $sheet->setCellValue('D3', $totalDibayar);
            $sheet->setCellValue('E3', 'Sisa Pembayaran');
            $sheet->setCellValue('F3', $sisaPembayaran);

            $sheet->fromArray([
                [
                    'Tanggal',
                    'Pelanggan',
                    'ID Pesanan',
                    'Status Pembayaran',
                    'Sudah Dibayar',
                    'Sisa Pembayaran',
                    'Total Tagihan',
                ],
            ], null, 'A5');

            $baris = 6;

            foreach ($pesanan as $item) {
                $dibayar = $this->jumlahDibayar($item);

                $sheet->fromArray([[
                    $item->tanggal_masuk?->format('d/m/Y H:i') ?? '-',
                    $item->pemesan?->nama ?? '-',
                    (string) $item->id_pesanan,
                    $item->status_pembayaran ?? '-',
                    $dibayar,
                    max((float) $item->total - $dibayar, 0),
                    (float) $item->total,
                ]], null, 'A' . $baris);

                $baris++;
            }

            $sheet->getStyle('A5:G5')->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '123F82'],
                ],
            ]);

            if ($baris > 6) {
                $sheet->getStyle('E6:G' . ($baris - 1))
                    ->getNumberFormat()
                    ->setFormatCode('"Rp" #,##0');
            }

            foreach ([
                'A' => 20,
                'B' => 26,
                'C' => 18,
                'D' => 22,
                'E' => 18,
                'F' => 18,
                'G' => 18,
            ] as $kolom => $lebar) {
                $sheet->getColumnDimension($kolom)->setWidth($lebar);
            }

            $sheet->freezePane('A6');
            $sheet->setAutoFilter('A5:G' . max($baris - 1, 5));

            (new Xlsx($spreadsheet))->save('php://output');
        }, 'laporan-owner-' . now()->format('Ymd-His') . '.xlsx', [
            'Content-Type' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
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

    public function exportExpensesExcel(Request $request): StreamedResponse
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
            ->get([
                'id_barang',
                'kode_barang',
                'nama_barang',
                'satuan',
                'stok_tersedia',
                'stok_minimum',
            ]);

        return response()->streamDownload(function () use (
            $awal,
            $akhir,
            $penerimaan,
            $pengeluaranStok,
            $daftarStok
        ): void {
            $spreadsheet = new Spreadsheet();
            $sheetPertama = true;

            $buatSheet = static function (
                string $namaSheet,
                array $header,
                array $baris,
                array $lebarKolom,
                array $kolomRupiah = []
            ) use ($spreadsheet, &$sheetPertama, $awal, $akhir): void {
                $sheet = $sheetPertama
                    ? $spreadsheet->getActiveSheet()
                    : $spreadsheet->createSheet();

                $sheetPertama = false;
                $sheet->setTitle($namaSheet);

                $sheet->setCellValue('A1', $namaSheet);
                $sheet->setCellValue(
                    'A2',
                    'Periode: ' . $awal->format('d/m/Y') .
                    ' sampai ' . $akhir->format('d/m/Y')
                );

                $sheet->fromArray([$header], null, 'A4');

                if ($baris !== []) {
                    $sheet->fromArray($baris, null, 'A5');
                }

                $kolomTerakhir = Coordinate::stringFromColumnIndex(count($header));
                $barisTerakhir = max(count($baris) + 4, 4);

                $sheet->getStyle("A4:{$kolomTerakhir}4")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '123F82'],
                    ],
                ]);

                foreach ($lebarKolom as $nomorKolom => $lebar) {
                    $kolom = Coordinate::stringFromColumnIndex($nomorKolom + 1);
                    $sheet->getColumnDimension($kolom)->setWidth($lebar);
                }

                foreach ($kolomRupiah as $nomorKolom) {
                    if ($baris !== []) {
                        $kolom = Coordinate::stringFromColumnIndex($nomorKolom);
                        $sheet->getStyle("{$kolom}5:{$kolom}{$barisTerakhir}")
                            ->getNumberFormat()
                            ->setFormatCode('"Rp" #,##0');
                    }
                }

                $sheet->freezePane('A5');
                $sheet->setAutoFilter("A4:{$kolomTerakhir}{$barisTerakhir}");
            };

            $barisPembelian = $penerimaan->map(function (PenerimaanStok $item): array {
                $daftarBarang = $item->barangs
                    ->map(function (BarangStok $barang): string {
                        return $barang->nama_barang .
                            ' (' . (float) $barang->pivot->jumlah_beli .
                            ' ' . $barang->satuan . ')';
                    })
                    ->implode('; ');

                return [
                    $item->tanggal?->format('d/m/Y') ?? '-',
                    (string) $item->id_penerimaan,
                    $item->pegawai?->nama ?? '-',
                    $daftarBarang,
                    (float) $item->total_biaya,
                ];
            })->all();

            $buatSheet(
                'Pembelian',
                ['Tanggal', 'ID Pembelian', 'Dicatat oleh', 'Barang dibeli', 'Total biaya'],
                $barisPembelian,
                [15, 28, 24, 60, 20],
                [5]
            );

            $barisPemakaian = $pengeluaranStok->map(function (PengeluaranStok $item): array {
                $daftarBarang = $item->barangs
                    ->map(function (BarangStok $barang): string {
                        return $barang->nama_barang .
                            ' (' . (float) $barang->pivot->jumlah_pengambilan .
                            ' ' . $barang->satuan . ')';
                    })
                    ->implode('; ');

                return [
                    $item->tanggal?->format('d/m/Y') ?? '-',
                    (string) $item->id_pengeluaran,
                    $item->pegawai?->nama ?? '-',
                    $daftarBarang,
                ];
            })->all();

            $buatSheet(
                'Pemakaian',
                ['Tanggal', 'ID Pemakaian', 'Dicatat oleh', 'Barang dipakai'],
                $barisPemakaian,
                [15, 28, 24, 60]
            );

            $barisMutasi = [];

            foreach ($penerimaan as $item) {
                foreach ($item->barangs as $barang) {
                    $jumlah = (float) $barang->pivot->jumlah_beli;
                    $harga = (float) $barang->pivot->harga_per_unit;

                    $barisMutasi[] = [
                        $item->tanggal?->format('d/m/Y') ?? '-',
                        (string) $item->id_penerimaan,
                        'Masuk',
                        $barang->kode_barang,
                        $barang->nama_barang,
                        $jumlah,
                        $barang->satuan,
                        $item->pegawai?->nama ?? '-',
                        round($jumlah * $harga, 2),
                    ];
                }
            }

            foreach ($pengeluaranStok as $item) {
                foreach ($item->barangs as $barang) {
                    $barisMutasi[] = [
                        $item->tanggal?->format('d/m/Y') ?? '-',
                        (string) $item->id_pengeluaran,
                        'Keluar',
                        $barang->kode_barang,
                        $barang->nama_barang,
                        (float) $barang->pivot->jumlah_pengambilan,
                        $barang->satuan,
                        $item->pegawai?->nama ?? '-',
                        null,
                    ];
                }
            }

            $buatSheet(
                'Mutasi Stok',
                [
                    'Tanggal',
                    'ID Transaksi',
                    'Pergerakan',
                    'Kode Barang',
                    'Nama Barang',
                    'Jumlah',
                    'Satuan',
                    'Dicatat oleh',
                    'Nilai pembelian',
                ],
                $barisMutasi,
                [15, 28, 16, 18, 30, 14, 14, 24, 20],
                [9]
            );

            $barisKondisi = $daftarStok->map(function (BarangStok $barang): array {
                return [
                    $barang->kode_barang,
                    $barang->nama_barang,
                    (float) $barang->stok_tersedia,
                    $barang->satuan,
                    (float) $barang->stok_minimum,
                    (float) $barang->stok_tersedia <= (float) $barang->stok_minimum
                        ? 'Perlu Beli'
                        : 'Aman',
                ];
            })->all();

            $buatSheet(
                'Kondisi Stok',
                [
                    'Kode Barang',
                    'Nama Barang',
                    'Stok Tersedia',
                    'Satuan',
                    'Stok Minimum',
                    'Status',
                ],
                $barisKondisi,
                [18, 32, 18, 14, 18, 18]
            );

            (new Xlsx($spreadsheet))->save('php://output');
        }, 'pengeluaran-owner-' . now()->format('Ymd-His') . '.xlsx', [
            'Content-Type' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function expenses(Request $request): View
    {
         return view('owner.pengeluaran', $this->expenseReportData($request));
    }
    private function expenseReportData(Request $request): array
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
            ->sortByDesc(fn (array $item): string => $item['tanggal_sort'].'-'.$item['id_transaksi'])
            ->values();

        $jumlahStokMenipis = $daftarStok->filter(
            fn (BarangStok $barang): bool => (float) $barang->stok_tersedia <= (float) $barang->stok_minimum
        )->count();

        return [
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
        ];
    }
    public function exportExpensesPdf(Request $request)
    {
        $pdf = Pdf::loadView(
            'owner.pengeluaran-pdf',
            $this->expenseReportData($request)
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'pengeluaran-owner-' . now()->format('Ymd-His') . '.pdf'
        );
    }

    public function staff(): View
    {
        $pegawaiList = Pegawai::query()
            ->where('peran', 'pegawai')
            ->orderByDesc('status_aktif')
            ->orderBy('nama')
            ->get(['id_pegawai', 'nama', 'username', 'peran', 'area_kerja', 'status_aktif']);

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
        $seed = 'larisma-'.intdiv(now()->timestamp, 60);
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
