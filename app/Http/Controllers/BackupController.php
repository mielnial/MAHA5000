<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BackupController extends Controller
{
    /** @var array<string, array{columns: list<string>, keys: list<string>}> */
    private const TABLES = [
        'kategori_pesanan' => [
            'columns' => ['id_kategori', 'tarif', 'nama_kategori', 'satuan'],
            'keys' => ['id_kategori'],
        ],
        'pemesan' => [
            'columns' => ['id_pemesan', 'nama', 'no_hp'],
            'keys' => ['id_pemesan'],
        ],
        'pesanan' => [
            'columns' => ['id_pesanan', 'id_pemesan', 'id_pegawai', 'id_kategori', 'metode_bayar', 'status_pembayaran', 'tanggal_masuk', 'tanggal_diambil', 'status_pesanan', 'catatan', 'total'],
            'keys' => ['id_pesanan'],
        ],
        'detail_pesanan' => [
            'columns' => ['id_detail', 'id_pesanan', 'id_kategori', 'jumlah', 'satuan', 'tarif_saat_pesan', 'subtotal'],
            'keys' => ['id_detail'],
        ],
        'barang_stok' => [
            'columns' => ['id_barang', 'nama_barang', 'stok_minimum', 'stok_tersedia', 'satuan', 'kode_barang'],
            'keys' => ['id_barang'],
        ],
        'penerimaan_stok' => [
            'columns' => ['id_penerimaan', 'id_pegawai', 'tanggal', 'total_biaya'],
            'keys' => ['id_penerimaan'],
        ],
        'menambah_stok' => [
            'columns' => ['id_penerimaan', 'id_barang', 'harga_per_unit', 'jumlah_beli'],
            'keys' => ['id_penerimaan', 'id_barang'],
        ],
        'pengeluaran_stok' => [
            'columns' => ['id_pengeluaran', 'id_pegawai', 'tanggal'],
            'keys' => ['id_pengeluaran'],
        ],
        'mengurangi_stok' => [
            'columns' => ['id_pengeluaran', 'id_barang', 'jumlah_pengambilan'],
            'keys' => ['id_pengeluaran', 'id_barang'],
        ],
    ];

    private const ROLE_TABLES = [
        'front' => ['kategori_pesanan', 'pemesan', 'pesanan', 'detail_pesanan'],
        'back' => ['barang_stok', 'penerimaan_stok', 'menambah_stok', 'pengeluaran_stok', 'mengurangi_stok'],
        'owner' => ['kategori_pesanan', 'pemesan', 'pesanan', 'detail_pesanan', 'barang_stok', 'penerimaan_stok', 'menambah_stok', 'pengeluaran_stok', 'mengurangi_stok'],
    ];

    public function export(Request $request)
    {
        $role = $this->currentRole($request);
        $tables = [];

        foreach (self::ROLE_TABLES[$role] as $table) {
            $tables[$table] = DB::table($table)->get()->map(
                fn ($row) => array_change_key_case((array) $row, CASE_LOWER),
            )->all();
        }

        $backup = [
            'format' => 'larisma-laundry-laravel-backup',
            'version' => 1,
            'sourceRole' => $role,
            'sourceLabel' => $role === 'back' ? 'Pegawai bagian belakang' : ($role === 'front' ? 'Pegawai bagian depan' : 'Owner'),
            'exportedAt' => now()->toIso8601String(),
            'tables' => $tables,
        ];

        return response()->streamDownload(
            fn () => print json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'larisma-backup-'.$role.'-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json; charset=UTF-8'],
        );
    }

    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'backup' => ['required', 'file', 'mimes:json,txt', 'max:10240'],
        ]);

        try {
            $backup = json_decode($request->file('backup')->get(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages(['backup' => 'Isi file bukan JSON backup yang valid.']);
        }

        if (! is_array($backup)
            || ($backup['format'] ?? null) !== 'larisma-laundry-laravel-backup'
            || ($backup['version'] ?? null) !== 1
            || ! in_array($backup['sourceRole'] ?? null, ['front', 'back', 'owner'], true)
            || ! is_array($backup['tables'] ?? null)) {
            throw ValidationException::withMessages(['backup' => 'Format backup tidak dikenali. Pilih backup Laravel Larisma.']);
        }

        $sourceRole = $backup['sourceRole'];
        $targetRole = $this->currentRole($request);
        if ($targetRole !== 'owner' && $sourceRole !== $targetRole) {
            throw ValidationException::withMessages(['backup' => 'Backup hanya dapat diimpor oleh role yang sama atau owner.']);
        }

        $allowedTables = self::ROLE_TABLES[$sourceRole];
        $tables = $backup['tables'];
        if (array_diff(array_keys($tables), $allowedTables) !== []) {
            throw ValidationException::withMessages(['backup' => 'Backup memuat tabel yang tidak sesuai dengan role sumbernya.']);
        }

        foreach ($tables as $table => $rows) {
            if (! is_array($rows)) {
                throw ValidationException::withMessages(['backup' => "Data tabel {$table} tidak valid."]);
            }

            // Backups created before the pickup-date column was added remain importable.
            if ($table === 'pesanan') {
                foreach ($rows as &$row) {
                    if (is_array($row) && ! array_key_exists('tanggal_diambil', $row)) {
                        $row['tanggal_diambil'] = null;
                    }
                }
                unset($row);
                $tables[$table] = $rows;
            }

            $columns = self::TABLES[$table]['columns'];
            foreach ($rows as $row) {
                if (! is_array($row)
                    || array_diff(array_keys($row), $columns) !== []
                    || array_diff($columns, array_keys($row)) !== []) {
                    throw ValidationException::withMessages(['backup' => "Kolom pada tabel {$table} tidak sesuai."]);
                }
            }
        }

        try {
            DB::transaction(function () use ($tables): void {
                foreach (['kategori_pesanan', 'pemesan', 'barang_stok', 'penerimaan_stok', 'menambah_stok', 'pengeluaran_stok', 'mengurangi_stok', 'pesanan', 'detail_pesanan'] as $table) {
                    if (! array_key_exists($table, $tables) || $tables[$table] === []) {
                        continue;
                    }

                    $definition = self::TABLES[$table];
                    DB::table($table)->upsert(
                        $tables[$table],
                        $definition['keys'],
                        array_values(array_diff($definition['columns'], $definition['keys'])),
                    );
                }
            });
        } catch (QueryException $exception) {
            $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
            if ($sqlState === '23000') {
                throw ValidationException::withMessages([
                    'backup' => 'Impor backup gagal karena ada referensi data (foreign key) yang belum tersedia di database, misalnya akun pegawai, kategori layanan, atau barang stok terkait.',
                ]);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Backup berhasil diimpor. Data dengan ID yang sama diperbarui; data lain tetap ada.',
        ]);
    }

    private function currentRole(Request $request): string
    {
        if (Auth::user()->peran === 'owner') {
            return 'owner';
        }

        return $request->session()->get('work_area') === 'back' ? 'back' : 'front';
    }
}
