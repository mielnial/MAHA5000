<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\role\pegawaibelakang\BarangStok;
use App\Models\role\pegawaibelakang\PenerimaanStok;
use App\Models\role\pegawaibelakang\PengeluaranStok;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StokController extends Controller
{
    public function index(): View
    {
        return view('larisma');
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

        $barangDenganRiwayat = DB::table('menambah_stok')
            ->select('id_barang')
            ->union(DB::table('mengurangi_stok')->select('id_barang'))
            ->pluck('id_barang')
            ->flip();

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

        $stock = $barang->map(function (BarangStok $item) use ($batchPerBarang, $barangDenganRiwayat): array {
            return [
                'id' => (string) $item->id_barang,
                'code' => (string) $item->kode_barang,
                'name' => (string) $item->nama_barang,
                'unit' => (string) $item->satuan,
                'qty' => (float) $item->stok_tersedia,
                'min' => (float) $item->stok_minimum,
                'batches' => $batchPerBarang[(string) $item->id_barang] ?? [],
                'hasTransactions' => $barangDenganRiwayat->has((string) $item->id_barang),
            ];
        });

        return response()->json([
            'stock' => $stock,
            'expenses' => array_reverse($pengeluaranTerakhir),
        ]);
    }

    public function stockHistory(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in(['masuk', 'keluar'])],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $incoming = DB::table('menambah_stok as detail')
            ->join('penerimaan_stok as header', 'header.id_penerimaan', '=', 'detail.id_penerimaan')
            ->join('barang_stok as barang', 'barang.id_barang', '=', 'detail.id_barang')
            ->join('pegawai', 'pegawai.id_pegawai', '=', 'header.id_pegawai')
            ->select([
                DB::raw("'masuk' as jenis"),
                'header.id_penerimaan as id_transaksi',
                'header.tanggal as tanggal',
                'barang.kode_barang as kode_barang',
                'barang.nama_barang as nama_barang',
                'barang.satuan as satuan',
                'detail.jumlah_beli as jumlah',
                'detail.harga_per_unit as harga_per_unit',
                'pegawai.nama as nama_pegawai',
            ]);

        $outgoing = DB::table('mengurangi_stok as detail')
            ->join('pengeluaran_stok as header', 'header.id_pengeluaran', '=', 'detail.id_pengeluaran')
            ->join('barang_stok as barang', 'barang.id_barang', '=', 'detail.id_barang')
            ->join('pegawai', 'pegawai.id_pegawai', '=', 'header.id_pegawai')
            ->select([
                DB::raw("'keluar' as jenis"),
                'header.id_pengeluaran as id_transaksi',
                'header.tanggal as tanggal',
                'barang.kode_barang as kode_barang',
                'barang.nama_barang as nama_barang',
                'barang.satuan as satuan',
                'detail.jumlah_pengambilan as jumlah',
                DB::raw('NULL as harga_per_unit'),
                'pegawai.nama as nama_pegawai',
            ]);

        foreach ([['masuk', $incoming], ['keluar', $outgoing]] as [$jenis, $query]) {
            if (($filters['jenis'] ?? null) && $filters['jenis'] !== $jenis) {
                $query->whereRaw('1 = 0');

                continue;
            }

            if (! empty($filters['dari'])) {
                $query->whereDate('header.tanggal', '>=', $filters['dari']);
            }

            if (! empty($filters['sampai'])) {
                $query->whereDate('header.tanggal', '<=', $filters['sampai']);
            }

            if (! empty($filters['q'])) {
                $term = '%'.$filters['q'].'%';
                $query->where(function ($builder) use ($term, $jenis): void {
                    $builder->where('barang.nama_barang', 'like', $term)
                        ->orWhere('barang.kode_barang', 'like', $term)
                        ->orWhere('pegawai.nama', 'like', $term)
                        ->orWhere('header.'.($jenis === 'masuk' ? 'id_penerimaan' : 'id_pengeluaran'), 'like', $term);
                });
            }
        }

        $history = DB::query()
            ->fromSub($incoming->unionAll($outgoing), 'riwayat_stok')
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->orderBy('nama_barang')
            ->paginate(25);

        return response()->json([
            'data' => $history->items(),
            'currentPage' => $history->currentPage(),
            'lastPage' => $history->lastPage(),
            'total' => $history->total(),
        ]);
    }

    public function storeItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_barang' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('barang_stok', 'kode_barang')],
            'nama_barang' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:20'],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        $barang = BarangStok::query()->create([
            ...$validated,
            'id_barang' => $validated['kode_barang'],
            'stok_tersedia' => 0,
        ]);

        return response()->json([
            'message' => 'Barang baru berhasil ditambahkan. Stok awal 0; catat pembelian untuk menambah stok.',
            'id' => $barang->id_barang,
        ], 201);
    }

    public function updateItem(Request $request, BarangStok $barang): JsonResponse
    {
        $validated = $request->validate([
            'kode_barang' => [
                'required',
                'string',
                'max:12',
                'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('barang_stok', 'kode_barang')->ignore($barang->getKey(), 'id_barang'),
            ],
            'nama_barang' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:20'],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        DB::transaction(function () use ($barang, $validated): void {
            $lockedBarang = BarangStok::query()
                ->whereKey($barang->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($validated['kode_barang'] !== $lockedBarang->kode_barang && (
                $lockedBarang->penerimaanStok()->exists() || $lockedBarang->pengeluaranStok()->exists()
            )) {
                throw ValidationException::withMessages([
                    'kode_barang' => 'Kode tidak bisa diubah karena barang sudah memiliki riwayat transaksi.',
                ]);
            }

            $lockedBarang->id_barang = $validated['kode_barang'];
            $lockedBarang->kode_barang = $validated['kode_barang'];
            $lockedBarang->nama_barang = $validated['nama_barang'];
            $lockedBarang->satuan = $validated['satuan'];
            $lockedBarang->stok_minimum = $validated['stok_minimum'];
            $lockedBarang->save();
        });

        return response()->json(['message' => 'Data katalog berhasil diperbarui.']);
    }

    public function destroyItem(BarangStok $barang): JsonResponse
    {
        $deleted = DB::transaction(function () use ($barang): bool {
            $lockedBarang = BarangStok::query()
                ->whereKey($barang->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((float) $lockedBarang->stok_tersedia > 0 || $lockedBarang->penerimaanStok()->exists() || $lockedBarang->pengeluaranStok()->exists()) {
                return false;
            }

            $lockedBarang->delete();

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'Barang tidak dapat dihapus karena stoknya masih ada atau sudah memiliki riwayat transaksi.',
            ], 409);
        }

        return response()->json(['message' => 'Barang berhasil dihapus dari katalog.']);
    }

    public function storeIncoming(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'penerimaan.tanggal' => ['required', 'date'],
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
        $employeeId = (int) $request->user()->getAuthIdentifier();

        DB::transaction(function () use ($data, $idPenerimaan, $employeeId): void {
            $this->ensureActiveEmployee($employeeId, 'penerimaan');

            $penerimaan = PenerimaanStok::query()->create([
                'id_penerimaan' => $idPenerimaan,
                'id_pegawai' => $employeeId,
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
        $employeeId = (int) $request->user()->getAuthIdentifier();

        DB::transaction(function () use ($data, $idPengeluaran, $employeeId): void {
            $this->ensureActiveEmployee($employeeId, 'pengeluaran');

            $pengeluaran = PengeluaranStok::query()->create([
                'id_pengeluaran' => $idPengeluaran,
                'id_pegawai' => $employeeId,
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
