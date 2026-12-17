<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('detail_pesanan')) {
            return;
        }

        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->bigIncrements('id_detail');
            $table->string('id_pesanan', 12);
            $table->string('id_kategori', 8);
            $table->decimal('jumlah', 12, 2);
            $table->string('satuan', 20);
            $table->decimal('tarif_saat_pesan', 14, 2);
            $table->decimal('subtotal', 14, 2);

            $table->foreign('id_pesanan', 'FK_DETAIL_PESANAN_PESANAN')
                ->references('id_pesanan')
                ->on('pesanan')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign('id_kategori', 'FK_DETAIL_PESANAN_KATEGORI')
                ->references('id_kategori')
                ->on('kategori_pesanan')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan');
    }
};
