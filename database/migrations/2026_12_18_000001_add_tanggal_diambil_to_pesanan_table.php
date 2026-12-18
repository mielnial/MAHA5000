<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pesanan')) {
            return;
        }

        if (! Schema::hasColumn('pesanan', 'tanggal_diambil')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                $table->date('tanggal_diambil')->nullable()->after('tanggal_masuk');
            });
        }

        $marker = "\n---META---\n";

        DB::table('pesanan')
            ->whereNotNull('catatan')
            ->orderBy('id_pesanan')
            ->get(['id_pesanan as order_key', 'catatan as note_text'])
            ->each(function ($order) use ($marker): void {
                $note = (string) $order->note_text;
                $position = strpos($note, $marker);

                if ($position === false) {
                    return;
                }

                $userNote = trim(substr($note, 0, $position));
                $metadataJson = substr($note, $position + strlen($marker));
                $metadata = json_decode($metadataJson, true);

                if (! is_array($metadata)) {
                    return;
                }

                $pickedUp = $metadata['pickedUpISO'] ?? null;
                unset($metadata['pickedUpISO']);

                $cleanNote = $userNote;
                if ($metadata !== []) {
                    $cleanNote .= $marker.(json_encode($metadata, JSON_UNESCAPED_UNICODE) ?: '{}');
                }

                $updates = ['catatan' => $cleanNote !== '' ? $cleanNote : null];
                if (is_string($pickedUp) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $pickedUp, $dateParts) === 1
                    && checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
                    $updates['tanggal_diambil'] = $pickedUp;
                }

                DB::table('pesanan')->where('id_pesanan', $order->order_key)->update($updates);
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('pesanan') && Schema::hasColumn('pesanan', 'tanggal_diambil')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                $table->dropColumn('tanggal_diambil');
            });
        }
    }
};
