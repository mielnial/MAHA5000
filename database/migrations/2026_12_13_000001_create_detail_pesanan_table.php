<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->bigIncrements('id_detail');
            $table->string('id_pesanan', 12);
            $table->string('id_kategori', 8);
            $table->decimal('jumlah', 12, 2);
            $table->string('satuan', 20);
            $table->decimal('tarif_saat_pesan', 14, 2);
            $table->decimal('subtotal', 14, 2);
            $table->charset = 'utf8mb4';
$table->collation = 'utf8mb4_general_ci';

            $table->foreign('id_pesanan')
                ->references('id_pesanan')
                ->on('pesanan');

            $table->foreign('id_kategori')
                ->references('id_kategori')
                ->on('kategori_pesanan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan');
    }
};