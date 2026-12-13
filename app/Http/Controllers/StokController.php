<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\role\pegawaibelakang\BarangStok;
use App\Models\role\pegawaibelakang\PenerimaanStok;
use App\Models\role\pegawaibelakang\PengeluaranStok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StokController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $lowStockOnly = $request->query('stok') === 'menipis';
        $stockColumns = [
            'id_barang',
            'nama_barang',
            'stok_minimum',
            'stok_tersedia',
            'satuan',
            'kode_barang',
        ];

        $barangQuery = BarangStok::query()
            ->select($stockColumns)
            ->orderBy('nama_barang');

        if ($search !== '') {
            $barangQuery->where(function ($query) use ($search): void {
                $query->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%");
            });
        }

        if ($lowStockOnly) {
            $barangQuery->whereColumn('stok_tersedia', '<=', 'stok_minimum');
        }

        return view('stok', [
            'barang' => $barangQuery->paginate(12)->withQueryString(),
            'barangPilihan' => BarangStok::query()
                ->select($stockColumns)
                ->orderBy('nama_barang')
                ->get(),
            'jumlahBarang' => BarangStok::query()->count(),
            'jumlahMenipis' => BarangStok::query()
                ->whereColumn('stok_tersedia', '<=', 'stok_minimum')
                ->count(),
            'pegawai' => Pegawai::query()
                ->where('status_aktif', true)
                ->orderBy('nama')
                ->get(['id_pegawai', 'nama']),
            'search' => $search,
            'lowStockOnly' => $lowStockOnly,
        ]);
    }

    public function stockData(): JsonResponse
    {
        $barang = BarangStok::query()
            ->select([
                'id_barang',
                'nama_barang',
                'kode_barang',
                'satuan',
                'stok_minimum',
                'stok_tersedia',
            ])
            ->orderBy('nama_barang')
            ->get();

        $penerimaan = DB::table('menambah_stok as detail')
            ->join('penerimaan_stok as header', 'header.id_penerimaan', '=', 'detail.id_penerimaan')
            ->join('barang_stok as barang', 'barang.id_barang', '=', 'detail.id_barang')
            ->orderBy('header.tanggal')
            ->orderBy('header.id_penerimaan')
            ->get([
                'detail.id_penerimaan as id_transaksi',
                'detail.id_barang as id_barang',
                'header.tanggal as tanggal',
                'detail.jumlah_beli as jumlah',
                'detail.harga_per_unit as harga_per_unit',
                'barang.kode_barang as kode_barang',
                'barang.nama_barang as nama_barang',
                'barang.satuan as satuan',
            ]);

        $batchPerBarang = [];
        $pengeluaranTerakhir = [];

        foreach ($penerimaan as $baris) {
            $idBarang = (string) $baris->id_barang;
            $jumlah = (float) $baris->jumlah;
            $harga = (float) $baris->harga_per_unit;

            $batchPerBarang[$idBarang][] = [
                'id' => $baris->id_transaksi.'-'.$idBarang,
                'boughtISO' => substr((string) $baris->tanggal, 0, 10),
                'qty' => $jumlah,
                'remaining' => $jumlah,
                'unitPrice' => $harga,
            ];

            $pengeluaranTerakhir[] = [
                'dateISO' => substr((string) $baris->tanggal, 0, 10),
                'code' => $baris->kode_barang,
                'item' => $baris->nama_barang,
                'qty' => $jumlah.' '.$baris->satuan,
                'unitPrice' => $harga,
                'total' => round($jumlah * $harga, 2),
            ];
        }

        $pemakaian = DB::table('mengurangi_stok as detail')
            ->join('pengeluaran_stok as header', 'header.id_pengeluaran', '=', 'detail.id_pengeluaran')
            ->orderBy('header.tanggal')
            ->orderBy('header.id_pengeluaran')
            ->get([
                'detail.id_barang as id_barang',
                'detail.jumlah_pengambilan as jumlah',
            ]);

        foreach ($pemakaian as $baris) {
            $sisaPemakaian = (float) $baris->jumlah;
            $idBarang = (string) $baris->id_barang;

            if (! isset($batchPerBarang[$idBarang])) {
                continue;
            }

            foreach ($batchPerBarang[$idBarang] as $index => $batch) {
                if ($sisaPemakaian <= 0) {
                    break;
                }

                $diambil = min($sisaPemakaian, (float) $batch['remaining']);
                $batchPerBarang[$idBarang][$index]['remaining'] = round((float) $batch['remaining'] - $diambil, 2);
                $sisaPemakaian = round($sisaPemakaian - $diambil, 2);
            }
        }

        $stock = $barang->map(function (BarangStok $item) use ($batchPerBarang): array {
            return [
                'id' => (string) $item->id_barang,
                'code' => (string) $item->kode_barang,
                'name' => (string) $item->nama_barang,
                'unit' => (string) $item->satuan,
                'qty' => (float) $item->stok_tersedia,
                'min' => (float) $item->stok_minimum,
                'batches' => $batchPerBarang[(string) $item->id_barang] ?? [],
            ];
        });

        return response()->json([
            'stock' => $stock,
            'expenses' => array_reverse($pengeluaranTerakhir),
            'employeeId' => Pegawai::query()
                ->where('status_aktif', true)
                ->orderBy('id_pegawai')
                ->value('id_pegawai'),
        ]);
    }

    public function storeIncoming(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'penerimaan.tanggal' => ['required', 'date'],
            'penerimaan.id_pegawai' => ['required', 'integer', Rule::exists('pegawai', 'id_pegawai')],
            'penerimaan.items' => ['required', 'array', 'min:1'],
            'penerimaan.items.*.id_barang' => [
                'required',
                'string',
                'distinct',
                Rule::exists('barang_stok', 'id_barang'),
            ],
            'penerimaan.items.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'penerimaan.items.*.harga_per_unit' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999999.99',
            ],
        ]);

        $data = $validated['penerimaan'];
        $idPenerimaan = str_replace('-', '', (string) Str::uuid());

        DB::transaction(function () use ($data, $idPenerimaan): void {
            $this->ensureActiveEmployee((int) $data['id_pegawai'], 'penerimaan.id_pegawai');

            $penerimaan = PenerimaanStok::query()->create([
                'id_penerimaan' => $idPenerimaan,
                'id_pegawai' => $data['id_pegawai'],
                'tanggal' => $data['tanggal'],
                'total_biaya' => 0,
            ]);

            $totalBiaya = 0;

            foreach ($data['items'] as $item) {
                $barang = BarangStok::query()
                    ->select(['id_barang', 'nama_barang', 'stok_tersedia', 'satuan'])
                    ->whereKey($item['id_barang'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $jumlah = round((float) $item['jumlah'], 2);
                $hargaPerUnit = round((float) $item['harga_per_unit'], 2);

                $penerimaan->barangs()->attach($barang->getKey(), [
                    'harga_per_unit' => $hargaPerUnit,
                    'jumlah_beli' => $jumlah,
                ]);

                $barang->stok_tersedia = round((float) $barang->stok_tersedia + $jumlah, 2);
                $barang->save();

                $totalBiaya += round($jumlah * $hargaPerUnit, 2);
            }

            $penerimaan->total_biaya = round($totalBiaya, 2);
            $penerimaan->save();
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Barang masuk berhasil dicatat.']);
        }

        return to_route('belakang.stok.index')
            ->with('success', 'Barang masuk berhasil dicatat. Stok dan total biaya sudah diperbarui.');
    }

    public function storeOutgoing(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'pengeluaran.tanggal' => ['required', 'date'],
            'pengeluaran.id_pegawai' => ['required', 'integer', Rule::exists('pegawai', 'id_pegawai')],
            'pengeluaran.items' => ['required', 'array', 'min:1'],
            'pengeluaran.items.*.id_barang' => [
                'required',
                'string',
                'distinct',
                Rule::exists('barang_stok', 'id_barang'),
            ],
            'pengeluaran.items.*.jumlah_pengambilan' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999.99',
            ],
        ]);

        $data = $validated['pengeluaran'];
        $idPengeluaran = str_replace('-', '', (string) Str::uuid());

        DB::transaction(function () use ($data, $idPengeluaran): void {
            $this->ensureActiveEmployee((int) $data['id_pegawai'], 'pengeluaran.id_pegawai');

            $pengeluaran = PengeluaranStok::query()->create([
                'id_pengeluaran' => $idPengeluaran,
                'id_pegawai' => $data['id_pegawai'],
                'tanggal' => $data['tanggal'],
            ]);

            foreach ($data['items'] as $item) {
                $barang = BarangStok::query()
                    ->select(['id_barang', 'nama_barang', 'stok_tersedia', 'satuan'])
                    ->whereKey($item['id_barang'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $jumlah = round((float) $item['jumlah_pengambilan'], 2);
                $stokTersedia = (float) $barang->stok_tersedia;

                if ($jumlah > $stokTersedia) {
                    throw ValidationException::withMessages([
                        'pengeluaran.items' => "Stok {$barang->nama_barang} hanya {$stokTersedia} {$barang->satuan}; jumlah pemakaian melebihi stok.",
                    ]);
                }

                $pengeluaran->barangs()->attach($barang->getKey(), [
                    'jumlah_pengambilan' => $jumlah,
                ]);

                $barang->stok_tersedia = round($stokTersedia - $jumlah, 2);
                $barang->save();
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Pemakaian barang berhasil dicatat.']);
        }

        return to_route('belakang.stok.index')
            ->with('success', 'Pemakaian barang berhasil dicatat dan stok sudah dikurangi.');
    }

    private function ensureActiveEmployee(int $employeeId, string $field): void
    {
        $isActive = Pegawai::query()
            ->whereKey($employeeId)
            ->where('status_aktif', true)
            ->exists();

        if (! $isActive) {
            throw ValidationException::withMessages([
                $field => 'Pilih pegawai yang masih aktif.',
            ]);
        }
    }
}
