<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\role\pegawaidepan\DetailPesanan;
use App\Models\role\pegawaidepan\KategoriPesanan;
use App\Models\role\pegawaidepan\Pemesan;
use App\Models\role\pegawaidepan\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    private const META_MARKER = "\n---META---\n";

    private const ALLOWED_METHODS = ['Tunai', 'QRIS', 'Transfer', 'Belum bayar'];

    private const FRONT_ALLOWED_STATUSES = ['Siap Diambil', 'Sudah Diambil'];

    private const MIN_KG = 2.0;

    private const WORK_START_HOUR = 7;

    private const WORK_END_HOUR = 20;

    public function data(Request $request): JsonResponse
    {
        $categories = KategoriPesanan::query()
            ->orderBy('id_kategori')
            ->get(['id_kategori', 'nama_kategori', 'tarif', 'satuan'])
            ->map(fn (KategoriPesanan $item): array => [
                'id' => (string) $item->id_kategori,
                'name' => (string) $item->nama_kategori,
                'rate' => (float) $item->tarif,
                'unit' => (string) $item->satuan,
                'group' => strtolower((string) $item->satuan) === 'kg' ? 'Kiloan' : 'Satuan',
                'durationHours' => $this->resolveCategoryHours((string) $item->nama_kategori, (string) $item->satuan),
            ])
            ->values();

        $customers = Pemesan::query()
            ->orderBy('nama')
            ->get(['id_pemesan', 'nama', 'no_hp'])
            ->map(fn (Pemesan $customer): array => [
                'id' => (string) $customer->id_pemesan,
                'name' => (string) $customer->nama,
                'phone' => (string) ($customer->no_hp ?? ''),
            ])
            ->values();

        $orders = Pesanan::query()
            ->with([
                'pemesan:id_pemesan,nama,no_hp',
                'kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
                'pegawai:id_pegawai,nama',
                'detailPesanan.kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
            ])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_pesanan')
            ->get()
            ->map(fn (Pesanan $order): array => $this->formatOrder($order))
            ->values();

        /** @var Pegawai|null $loggedIn */
        $loggedIn = $request->user();

        return response()->json([
            'categories' => $categories,
            'customers' => $customers,
            'orders' => $orders,
            'employeeId' => $loggedIn ? (int) $loggedIn->id_pegawai : null,
            'workHours' => [
                'start' => self::WORK_START_HOUR,
                'end' => self::WORK_END_HOUR,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Pegawai|null $loggedIn */
        $loggedIn = $request->user();
        if (! $loggedIn) {
            throw ValidationException::withMessages([
                'id_pegawai' => 'Sesi login pegawai tidak ditemukan. Silakan masuk ulang.',
            ]);
        }

        $validated = $request->validate([
            'pemesan.id_pemesan' => ['nullable', 'string', 'max:8', Rule::exists('pemesan', 'id_pemesan')],
            'pemesan.nama' => ['required_without:pemesan.id_pemesan', 'nullable', 'string', 'max:100'],
            'pemesan.no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]*$/'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_kategori' => ['required', 'string', Rule::exists('kategori_pesanan', 'id_kategori')],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'metode_bayar' => ['required', 'string', Rule::in(self::ALLOWED_METHODS)],
            'jumlah_bayar' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'pemesan.nama.required_without' => 'Nama pelanggan wajib diisi.',
            'pemesan.no_hp.regex' => 'Format nomor HP tidak valid.',
            'items.required' => 'Tambahkan minimal satu item cucian.',
            'items.*.qty.gt' => 'Jumlah item harus lebih dari 0.',
            'metode_bayar.in' => 'Metode pembayaran tidak valid.',
        ]);

        $employeeId = (int) $loggedIn->id_pegawai;

        $result = DB::transaction(function () use ($validated, $employeeId): array {
            $this->ensureActiveEmployee($employeeId);

            $categoryMap = KategoriPesanan::query()
                ->whereIn('id_kategori', collect($validated['items'])->pluck('id_kategori')->unique()->all())
                ->get(['id_kategori', 'nama_kategori', 'tarif', 'satuan'])
                ->keyBy('id_kategori');

            $resolvedItems = [];
            $total = 0.0;

            foreach ($validated['items'] as $index => $row) {
                /** @var KategoriPesanan|null $category */
                $category = $categoryMap->get($row['id_kategori']);
                if (! $category) {
                    throw ValidationException::withMessages([
                        "items.{$index}.id_kategori" => 'Kategori layanan tidak ditemukan.',
                    ]);
                }

                $qty = round((float) $row['qty'], 2);
                $unit = (string) $category->satuan;

                if (strtolower($unit) === 'kg' && $qty < self::MIN_KG) {
                    throw ValidationException::withMessages([
                        "items.{$index}.qty" => 'Laundry kiloan minimal '.self::MIN_KG.' kg.',
                    ]);
                }

                $rate = (float) $category->tarif;
                $subtotal = round($qty * $rate, 2);
                $total = round($total + $subtotal, 2);

                $resolvedItems[] = [
                    'categoryId' => (string) $category->id_kategori,
                    'service' => (string) $category->nama_kategori,
                    'unit' => $unit,
                    'qty' => $qty,
                    'rate' => $rate,
                    'subtotal' => $subtotal,
                ];
            }

            $method = (string) $validated['metode_bayar'];
            $paid = $this->resolvePaidAmount($method, $validated['jumlah_bayar'] ?? null, $total);
            $paymentStatus = $this->resolvePaymentStatus($method, $paid, $total);

            $customer = $this->resolveCustomer($validated['pemesan']);
            $orderId = $this->generateOrderId();

            $userNote = trim((string) ($validated['catatan'] ?? ''));
            $meta = $paymentStatus === 'DP' ? ['paid' => $paid] : [];
            $storedNote = $this->encodeNote($userNote, $meta);

            /** @var Pesanan $order */
            $order = Pesanan::query()->create([
                'id_pesanan' => $orderId,
                'id_pemesan' => $customer->id_pemesan,
                'id_pegawai' => $employeeId,
                'id_kategori' => $resolvedItems[0]['categoryId'],
                'metode_bayar' => $method,
                'status_pembayaran' => $paymentStatus,
                'tanggal_masuk' => Carbon::now(),
                'status_pesanan' => 'Baru Masuk',
                'catatan' => $storedNote,
                'total' => $total,
            ]);

            $nextDetailId = ((int) DetailPesanan::query()->lockForUpdate()->max('id_detail')) + 1;

            foreach ($resolvedItems as $item) {
                DetailPesanan::query()->create([
                    'id_detail' => $nextDetailId++,
                    'id_pesanan' => $orderId,
                    'id_kategori' => $item['categoryId'],
                    'jumlah' => $item['qty'],
                    'satuan' => $item['unit'],
                    'tarif_saat_pesan' => $item['rate'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            $order->load([
                'pemesan:id_pemesan,nama,no_hp',
                'kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
                'pegawai:id_pegawai,nama',
                'detailPesanan.kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
            ]);

            return [
                'order' => $this->formatOrder($order),
                'customer' => [
                    'id' => (string) $customer->id_pemesan,
                    'name' => (string) $customer->nama,
                    'phone' => (string) ($customer->no_hp ?? ''),
                ],
            ];
        });

        return response()->json([
            'message' => 'Pesanan berhasil disimpan ke database.',
            'order' => $result['order'],
            'customer' => $result['customer'],
        ], 201);
    }

    public function updatePayment(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'metode_bayar' => ['required', 'string', Rule::in(self::ALLOWED_METHODS)],
            'jumlah_bayar' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
        ], [
            'metode_bayar.in' => 'Metode pembayaran tidak valid.',
            'jumlah_bayar.min' => 'Jumlah pembayaran tidak boleh negatif.',
        ]);

        /** @var Pesanan $order */
        $order = Pesanan::query()
            ->with([
                'pemesan:id_pemesan,nama,no_hp',
                'kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
                'pegawai:id_pegawai,nama',
                'detailPesanan.kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
            ])
            ->whereKey($id)
            ->firstOrFail();

        $total = (float) $order->total;
        $method = (string) $validated['metode_bayar'];
        $paid = $this->resolvePaidAmount($method, $validated['jumlah_bayar'] ?? null, $total);
        $paymentStatus = $this->resolvePaymentStatus($method, $paid, $total);

        [$userNote, $meta] = $this->decodeNote($order->catatan);
        if ($paymentStatus === 'DP') {
            $meta['paid'] = $paid;
        } else {
            unset($meta['paid']);
        }

        $order->metode_bayar = $method;
        $order->status_pembayaran = $paymentStatus;
        $order->catatan = $this->encodeNote($userNote, $meta);
        $order->save();

        return response()->json([
            'message' => 'Status pembayaran berhasil diperbarui.',
            'order' => $this->formatOrder($order),
        ]);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status_pesanan' => ['required', 'string', Rule::in(self::FRONT_ALLOWED_STATUSES)],
        ], [
            'status_pesanan.in' => 'Pegawai depan hanya dapat mengubah status pengambilan (Siap Diambil / Sudah Diambil).',
        ]);

        /** @var Pesanan $order */
        $order = Pesanan::query()
            ->with([
                'pemesan:id_pemesan,nama,no_hp',
                'kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
                'pegawai:id_pegawai,nama',
                'detailPesanan.kategoriPesanan:id_kategori,nama_kategori,tarif,satuan',
            ])
            ->whereKey($id)
            ->firstOrFail();

        $currentStatus = (string) ($order->status_pesanan ?? 'Baru Masuk');
        $targetStatus = (string) $validated['status_pesanan'];
        if ($targetStatus === 'Sudah Diambil' && $order->status_pesanan !== 'Siap Diambil') {
            throw ValidationException::withMessages([
                'status_pesanan' => 'Pesanan harus berstatus Siap Diambil sebelum ditandai sudah diambil.',
            ]);
        }

        if ($order->status_pesanan === 'Sudah Diambil' && $targetStatus === 'Siap Diambil') {
            throw ValidationException::withMessages([
                'status_pesanan' => 'Status pesanan yang sudah diambil tidak bisa dikembalikan ke tahap sebelumnya.',
            ]);
        }

        [$userNote, $meta] = $this->decodeNote($order->catatan);

        if ($targetStatus === 'Sudah Diambil') {
            if ($currentStatus !== 'Siap Diambil') {
                throw ValidationException::withMessages([
                    'status_pesanan' => 'Pesanan hanya bisa ditandai Sudah Diambil jika statusnya sudah Siap Diambil.',
                ]);
            }

            $paid = $this->extractPaid($order, $meta);
            if ($paid < (float) $order->total) {
                throw ValidationException::withMessages([
                    'status_pesanan' => 'Pesanan belum lunas. Selesaikan pembayaran sebelum ditandai Sudah Diambil.',
                ]);
            }
            $order->tanggal_diambil = Carbon::now()->toDateString();
        } else {
            if ($currentStatus !== 'Sudah Diambil') {
                throw ValidationException::withMessages([
                    'status_pesanan' => 'Pegawai depan hanya dapat mengembalikan status ke Siap Diambil dari Sudah Diambil.',
                ]);
            }
            $order->tanggal_diambil = null;
        }

        $order->status_pesanan = $targetStatus;
        unset($meta['pickedUpISO']);
        $order->catatan = $this->encodeNote($userNote, $meta);
        $order->save();

        return response()->json([
            'message' => $targetStatus === 'Sudah Diambil'
                ? 'Pesanan ditandai sudah diambil pelanggan.'
                : 'Status pesanan dikembalikan ke Siap Diambil.',
            'order' => $this->formatOrder($order),
        ]);
    }

    private function ensureActiveEmployee(int $employeeId): void
    {
        $isActiveStaff = Pegawai::query()
            ->whereKey($employeeId)
            ->where('status_aktif', true)
            ->where('peran', 'pegawai')
            ->exists();

        if (! $isActiveStaff) {
            throw ValidationException::withMessages([
                'id_pegawai' => 'Hanya akun pegawai aktif yang dapat mencatat pesanan.',
            ]);
        }
    }

    /**
     * @param  array{id_pemesan?: ?string, nama?: ?string, no_hp?: ?string}  $customerInput
     */
    private function resolveCustomer(array $customerInput): Pemesan
    {
        $existingId = trim((string) ($customerInput['id_pemesan'] ?? ''));
        $name = trim((string) ($customerInput['nama'] ?? ''));
        $phone = trim((string) ($customerInput['no_hp'] ?? ''));

        if ($existingId !== '') {
            /** @var Pemesan $customer */
            $customer = Pemesan::query()->whereKey($existingId)->firstOrFail();
            if ($phone !== '' && (string) ($customer->no_hp ?? '') === '') {
                $customer->no_hp = $phone;
                $customer->save();
            }

            return $customer;
        }

        /** @var Pemesan|null $matched */
        $matched = Pemesan::query()
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($name)])
            ->when($phone !== '', fn ($q) => $q->where('no_hp', $phone))
            ->first();

        if ($matched) {
            return $matched;
        }

        /** @var Pemesan $created */
        $created = Pemesan::query()->create([
            'id_pemesan' => $this->generateCustomerId(),
            'nama' => $name,
            'no_hp' => $phone !== '' ? $phone : null,
        ]);

        return $created;
    }

    private function generateCustomerId(): string
    {
        $lastId = Pemesan::query()
            ->where('id_pemesan', 'like', 'PM%')
            ->orderByDesc('id_pemesan')
            ->lockForUpdate()
            ->value('id_pemesan');

        $nextNumber = $lastId ? ((int) substr((string) $lastId, 2) + 1) : 1;

        return 'PM'.str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
    }

    private function generateOrderId(): string
    {
        $prefix = 'LR'.Carbon::now()->format('ymd');
        $lastId = Pesanan::query()
            ->where('id_pesanan', 'like', $prefix.'%')
            ->orderByDesc('id_pesanan')
            ->lockForUpdate()
            ->value('id_pesanan');

        $nextNumber = $lastId ? ((int) substr((string) $lastId, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function resolvePaidAmount(string $method, mixed $rawPaid, float $total): float
    {
        if ($method === 'Belum bayar') {
            return 0.0;
        }

        if ($rawPaid === null || $rawPaid === '') {
            return $total;
        }

        $paid = round((float) $rawPaid, 2);

        if ($paid <= 0) {
            throw ValidationException::withMessages([
                'jumlah_bayar' => 'Jumlah bayar harus lebih dari 0 untuk metode '.$method.'.',
            ]);
        }

        if ($paid > $total) {
            throw ValidationException::withMessages([
                'jumlah_bayar' => 'Jumlah bayar tidak boleh melebihi total tagihan (Rp'.number_format($total, 0, ',', '.').').',
            ]);
        }

        return $paid;
    }

    private function resolvePaymentStatus(string $method, float $paid, float $total): string
    {
        if ($method === 'Belum bayar' || $paid <= 0) {
            return 'Belum lunas';
        }

        if ($paid < $total) {
            return 'DP';
        }

        return 'Lunas';
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function encodeNote(string $userNote, array $meta): ?string
    {
        if ($meta === []) {
            return $userNote !== '' ? $userNote : null;
        }

        $encodedMeta = json_encode($meta, JSON_UNESCAPED_UNICODE);

        return $userNote.self::META_MARKER.($encodedMeta ?: '{}');
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function decodeNote(?string $raw): array
    {
        $text = (string) ($raw ?? '');
        $pos = strpos($text, self::META_MARKER);

        if ($pos === false) {
            return [trim($text), []];
        }

        $userNote = trim(substr($text, 0, $pos));
        $metaJson = substr($text, $pos + strlen(self::META_MARKER));
        $decoded = json_decode($metaJson, true);

        return [$userNote, is_array($decoded) ? $decoded : []];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function extractPaid(Pesanan $order, array $meta): float
    {
        if (isset($meta['paid']) && is_numeric($meta['paid'])) {
            return round((float) $meta['paid'], 2);
        }

        return strtolower((string) $order->status_pembayaran) === 'lunas'
            ? (float) $order->total
            : 0.0;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOrder(Pesanan $order): array
    {
        [$userNote, $meta] = $this->decodeNote($order->catatan);
        $total = (float) $order->total;
        $paid = $this->extractPaid($order, $meta);

        $items = [];
        if ($order->relationLoaded('detailPesanan') && $order->detailPesanan->isNotEmpty()) {
            $items = $order->detailPesanan
                ->map(fn (DetailPesanan $detail): array => [
                    'categoryId' => (string) $detail->id_kategori,
                    'service' => (string) ($detail->kategoriPesanan?->nama_kategori ?? 'Layanan'),
                    'unit' => (string) $detail->satuan,
                    'qty' => (float) $detail->jumlah,
                    'rate' => (float) $detail->tarif_saat_pesan,
                    'subtotal' => (float) $detail->subtotal,
                ])
                ->all();
        } elseif (isset($meta['items']) && is_array($meta['items']) && count($meta['items']) > 0) {
            $items = $meta['items'];
        } elseif ($order->kategoriPesanan) {
            $rate = (float) $order->kategoriPesanan->tarif;
            $qty = $rate > 0 ? round($total / $rate, 2) : 1;
            $items = [[
                'categoryId' => (string) $order->kategoriPesanan->id_kategori,
                'service' => (string) $order->kategoriPesanan->nama_kategori,
                'unit' => (string) $order->kategoriPesanan->satuan,
                'qty' => $qty,
                'rate' => $rate,
                'subtotal' => $total,
            ]];
        }

        $weight = round(collect($items)
            ->filter(fn (array $item): bool => strtolower((string) ($item['unit'] ?? '')) === 'kg')
            ->sum(fn (array $item): float => (float) ($item['qty'] ?? 0)), 2);

        $enteredAt = $order->tanggal_masuk instanceof Carbon
            ? $order->tanggal_masuk
            : ($order->tanggal_masuk ? Carbon::parse($order->tanggal_masuk) : Carbon::now());

        $latestItemEstimatedAt = null;

        $items = array_map(function (array $item) use ($enteredAt, &$latestItemEstimatedAt): array {
            $itemHours = $this->resolveCategoryHours(
                (string) ($item['service'] ?? ''),
                (string) ($item['unit'] ?? ''),
            );
            $itemEstimatedAt = self::calculateEstimatedDone($enteredAt, $itemHours);
            if ($latestItemEstimatedAt === null || $itemEstimatedAt->greaterThan($latestItemEstimatedAt)) {
                $latestItemEstimatedAt = $itemEstimatedAt->copy();
            }

            return [
                ...$item,
                'estimatedHours' => $itemHours,
                'estimatedLabel' => $this->formatDurationLabel($itemHours),
                'estimatedDoneISO' => $itemEstimatedAt->toDateString(),
                'estimatedDone' => $itemEstimatedAt->locale('id')->translatedFormat('d M Y · H.i'),
                'estimatedDoneShort' => $itemEstimatedAt->locale('id')->translatedFormat('d M · H.i'),
            ];
        }, $items);

        $estimatedHours = $this->resolveEstimatedHours($items);
        $estimatedAt = $latestItemEstimatedAt ?? self::calculateEstimatedDone($enteredAt, $estimatedHours);
        $distinctHours = array_values(array_unique(array_map(
            fn (array $item): int => (int) ($item['estimatedHours'] ?? 48),
            $items,
        )));

        return [
            'id' => (string) $order->id_pesanan,
            'customerId' => (string) ($order->id_pemesan ?? ''),
            'name' => (string) ($order->pemesan?->nama ?? 'Pelanggan'),
            'phone' => (string) ($order->pemesan?->no_hp ?? ''),
            'employeeId' => $order->id_pegawai !== null ? (int) $order->id_pegawai : null,
            'employeeName' => (string) ($order->pegawai?->nama ?? $order->pegawai?->NAMA ?? ''),
            'categoryId' => (string) ($order->id_kategori ?? ''),
            'items' => $items,
            'service' => collect($items)->pluck('service')->implode(', '),
            'weight' => $weight,
            'total' => $total,
            'paid' => $paid,
            'method' => (string) ($order->metode_bayar ?? 'Belum bayar'),
            'paymentStatus' => (string) ($order->status_pembayaran ?? ($paid >= $total ? 'Lunas' : 'Belum lunas')),
            'status' => (string) ($order->status_pesanan ?? 'Baru Masuk'),
            'note' => $userNote,
            'dateISO' => $enteredAt->toDateString(),
            'date' => $enteredAt->locale('id')->translatedFormat('d M · H.i'),
            'estimatedHours' => $estimatedHours,
            'estimatedLabel' => $this->formatDurationLabel($estimatedHours),
            'estimatedDoneISO' => $estimatedAt->toDateString(),
            'estimatedDone' => $estimatedAt->locale('id')->translatedFormat('d M Y · H.i'),
            'hasMixedEstimates' => count($distinctHours) > 1,
            'pickedUpISO' => $order->tanggal_diambil?->toDateString()
                ?? (isset($meta['pickedUpISO']) ? (string) $meta['pickedUpISO'] : null),
        ];
    }

    public static function calculateEstimatedDone(Carbon $enteredAt, int $hours): Carbon
    {
        $startMinute = self::WORK_START_HOUR * 60;
        $endMinute = self::WORK_END_HOUR * 60;

        $cursor = $enteredAt->copy()->setSecond(0);
        $minuteOfDay = ($cursor->hour * 60) + $cursor->minute;

        if ($minuteOfDay < $startMinute) {
            $cursor->setTime(self::WORK_START_HOUR, 0, 0);
        } elseif ($minuteOfDay > $endMinute) {
            $cursor->addDay()->setTime(self::WORK_START_HOUR, 0, 0);
        }

        $safeHours = max(0, $hours);
        $days = intdiv($safeHours, 24);
        $remainingMinutes = ($safeHours % 24) * 60;

        if ($days > 0) {
            $cursor->addDays($days);
        }

        while ($remainingMinutes > 0) {
            $minuteOfDay = ($cursor->hour * 60) + $cursor->minute;

            if ($minuteOfDay < $startMinute) {
                $cursor->setTime(self::WORK_START_HOUR, 0, 0);
                $minuteOfDay = $startMinute;
            } elseif ($minuteOfDay >= $endMinute) {
                $cursor->addDay()->setTime(self::WORK_START_HOUR, 0, 0);
                $minuteOfDay = $startMinute;
            }

            $availableMinutes = $endMinute - $minuteOfDay;

            if ($remainingMinutes <= $availableMinutes) {
                $cursor->addMinutes($remainingMinutes);
                $remainingMinutes = 0;
            } else {
                $remainingMinutes -= $availableMinutes;
                $cursor->addDay()->setTime(self::WORK_START_HOUR, 0, 0);
            }
        }

        return $cursor;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function resolveEstimatedHours(array $items): int
    {
        $maxHours = 0;

        foreach ($items as $item) {
            $hours = $this->resolveCategoryHours(
                (string) ($item['service'] ?? ''),
                (string) ($item['unit'] ?? ''),
            );
            if ($hours > $maxHours) {
                $maxHours = $hours;
            }
        }

        return $maxHours > 0 ? $maxHours : 48;
    }

    private function resolveCategoryHours(string $serviceName, string $unit): int
    {
        $name = mb_strtolower($serviceName);

        if (preg_match('/(\d+)\s*jam/u', $name, $matches) === 1) {
            return max(1, (int) $matches[1]);
        }

        if (preg_match('/(\d+)\s*[-–]\s*(\d+)\s*hari/u', $name, $matches) === 1) {
            return max(1, (int) $matches[2]) * 24;
        }

        if (preg_match('/(\d+)\s*hari/u', $name, $matches) === 1) {
            return max(1, (int) $matches[1]) * 24;
        }

        if (str_contains($name, 'express')) {
            return 24;
        }

        if (strtolower($unit) === 'pcs') {
            return 72;
        }

        return 48;
    }

    private function formatDurationLabel(int $hours): string
    {
        if ($hours < 24) {
            return $hours.' jam';
        }

        $days = (int) ceil($hours / 24);

        return $days.' hari';
    }
}
