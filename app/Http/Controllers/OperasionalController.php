<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperasionalController extends Controller
{
    public function orders(): JsonResponse
    {
        $rows = DB::table('pesanan as p')
            ->leftJoin('pemesan as c', 'c.id_pemesan', '=', 'p.id_pemesan')
            ->leftJoin('kategori_pesanan as k', 'k.id_kategori', '=', 'p.id_kategori')
            ->orderByDesc('p.tanggal_masuk')
            ->orderByDesc('p.id_pesanan')
            ->get([
                'p.id_pesanan as order_id',
                'p.metode_bayar',
                'p.status_pembayaran',
                'p.tanggal_masuk',
                'p.status_pesanan',
                'p.total',
                'c.nama as customer_name',
                'c.no_hp as customer_phone',
                'k.nama_kategori as service_name',
                'k.satuan as service_unit',
                'k.tarif as service_rate',
            ]);

        $orders = $rows->map(function (object $row): array {
            $total = (float) $row->total;
            $rate = (float) ($row->service_rate ?? 0);
            $quantity = $rate > 0 ? round($total / $rate, 2) : 0;
            $statusPembayaran = mb_strtolower((string) $row->status_pembayaran);
            $method = trim((string) $row->metode_bayar) ?: 'Belum bayar';
            $paid = str_contains($statusPembayaran, 'lunas') && ! str_contains($statusPembayaran, 'belum')
                ? $total
                : 0;

            return [
                'id' => (string) $row->order_id,
                'name' => (string) ($row->customer_name ?? 'Pelanggan'),
                'phone' => (string) ($row->customer_phone ?? ''),
                'service' => (string) ($row->service_name ?? 'Layanan'),
                'items' => [[
                    'service' => (string) ($row->service_name ?? 'Layanan'),
                    'unit' => (string) ($row->service_unit ?? 'pcs'),
                    'qty' => $quantity,
                    'rate' => $rate,
                    'subtotal' => $total,
                ]],
                'weight' => $quantity,
                'total' => $total,
                'paid' => $paid,
                'method' => $method,
                'status' => (string) ($row->status_pesanan ?: 'Baru Masuk'),
                'dateISO' => substr((string) $row->tanggal_masuk, 0, 10),
                'date' => (string) $row->tanggal_masuk,
            ];
        });

        return response()->json(['orders' => $orders]);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['Baru Masuk', 'Diproses', 'Siap Diambil', 'Sudah Diambil'])],
        ]);

        $updated = DB::table('pesanan')
            ->where('id_pesanan', $id)
            ->update(['status_pesanan' => $validated['status']]);

        if ($updated === 0 && ! DB::table('pesanan')->where('id_pesanan', $id)->exists()) {
            throw ValidationException::withMessages(['pesanan' => 'Pesanan tidak ditemukan. Muat ulang antrean lalu coba lagi.']);
        }

        return response()->json([
            'message' => 'Status pesanan berhasil diperbarui.',
            'status' => $validated['status'],
        ]);
    }
}
