<?php

namespace App\Http\Controllers;

use App\Models\role\pegawaidepan\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperasionalController extends Controller
{
    private const META_MARKER = "\n---META---\n";

    private const STATUS_ORDER = [
        'Baru Masuk' => 0,
        'Diproses' => 1,
        'Siap Diambil' => 2,
    ];

    public function orders(): JsonResponse
    {
        $orders = Pesanan::query()
            ->with([
                'pemesan:id_pemesan,nama,no_hp',
                'kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
                'detailPesanan.kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
            ])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_pesanan')
            ->get()
            ->map(function (Pesanan $order): array {
                [$meta] = $this->decodeOrderMetadata($order->catatan);
                $total = (float) $order->total;

                $items = $order->detailPesanan
                    ->map(fn ($detail): array => [
                        'categoryId' => (string) $detail->id_kategori,
                        'service' => (string) ($detail->kategoriPesanan?->nama_kategori ?? 'Layanan'),
                        'unit' => (string) $detail->satuan,
                        'qty' => (float) $detail->jumlah,
                        'rate' => (float) $detail->tarif_saat_pesan,
                        'subtotal' => (float) $detail->subtotal,
                    ])
                    ->values()
                    ->all();

                // Support older orders that saved item details in note metadata.
                if ($items === [] && isset($meta['items']) && is_array($meta['items'])) {
                    $items = array_values(array_filter($meta['items'], 'is_array'));
                }

                // Legacy one-service orders may only have pesanan.id_kategori.
                if ($items === [] && $order->kategoriPesanan) {
                    $category = $order->kategoriPesanan;
                    $rate = (float) $category->tarif;
                    $qty = $rate > 0 ? round($total / $rate, 2) : 0;
                    $items = [[
                        'categoryId' => (string) $category->id_kategori,
                        'service' => (string) $category->nama_kategori,
                        'unit' => (string) $category->satuan,
                        'qty' => $qty,
                        'rate' => $rate,
                        'subtotal' => $total,
                    ]];
                }

                $paymentStatus = mb_strtolower((string) $order->status_pembayaran);
                $paid = isset($meta['paid']) && is_numeric($meta['paid'])
                    ? (float) $meta['paid']
                    : (str_contains($paymentStatus, 'lunas') && ! str_contains($paymentStatus, 'belum') ? $total : 0);

                $enteredAt = $order->tanggal_masuk;

                return [
                    'id' => (string) $order->id_pesanan,
                    'name' => (string) ($order->pemesan?->nama ?? 'Pelanggan'),
                    'phone' => (string) ($order->pemesan?->no_hp ?? ''),
                    'service' => collect($items)->pluck('service')->filter()->implode(', '),
                    'items' => $items,
                    'weight' => round(collect($items)->filter(fn (array $item): bool => strtolower((string) ($item['unit'] ?? '')) === 'kg')->sum(fn (array $item): float => (float) ($item['qty'] ?? 0)), 2),
                    'total' => $total,
                    'paid' => $paid,
                    'method' => trim((string) $order->metode_bayar) ?: 'Belum bayar',
                    'status' => (string) ($order->status_pesanan ?: 'Baru Masuk'),
                    'dateISO' => $enteredAt?->toDateString() ?? '',
                    'date' => $enteredAt?->toDateTimeString() ?? '',
                ];
            })
            ->values();

        return response()->json(['orders' => $orders]);
    }

    /** @return array{0: array<string, mixed>} */
    private function decodeOrderMetadata(?string $note): array
    {
        $text = (string) ($note ?? '');
        $position = strpos($text, self::META_MARKER);

        if ($position === false) {
            return [[]];
        }

        $metadata = json_decode(substr($text, $position + strlen(self::META_MARKER)), true);

        return [is_array($metadata) ? $metadata : []];
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['Baru Masuk', 'Diproses', 'Siap Diambil'])],
        ]);

        $status = (string) $validated['status'];
        $order = DB::transaction(function () use ($id, $status): ?object {
            $order = DB::table('pesanan')
                ->where('id_pesanan', $id)
                ->lockForUpdate()
                ->first(['id_pesanan', 'status_pesanan']);

            if ($order === null) {
                return null;
            }

            $currentStatus = (string) ($order->status_pesanan ?: 'Baru Masuk');
            if (self::STATUS_ORDER[$status] < (self::STATUS_ORDER[$currentStatus] ?? 0)) {
                throw ValidationException::withMessages([
                    'status' => 'Status cucian tidak bisa dimundurkan ke tahap sebelumnya.',
                ]);
            }

            DB::table('pesanan')
                ->where('id_pesanan', $id)
                ->update(['status_pesanan' => $status]);

            return $order;
        });

        if ($order === null) {
            throw ValidationException::withMessages(['pesanan' => 'Pesanan tidak ditemukan. Muat ulang antrean lalu coba lagi.']);
        }

        return response()->json([
            'message' => 'Status pesanan berhasil diperbarui.',
            'status' => $status,
        ]);
    }
}
