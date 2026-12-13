<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pesanan')) {
            return;
        }

        Schema::create('pesanan', function (Blueprint $table) {
            $table->string('id_pesanan', 12)->primary();
            $table->string('id_pemesan', 8)->nullable();
            $table->bigInteger('id_pegawai')->nullable();
            $table->string('id_kategori', 8)->nullable();
            $table->string('metode_bayar', 20)->nullable();
            $table->string('status_pembayaran', 20)->nullable();
            $table->timestamp('tanggal_masuk')->nullable();
            $table->string('status_pesanan', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->decimal('total', 14, 2)->nullable();

            $table->foreign('id_pemesan', 'FK_PESANAN_REFERENCE_PEMESAN')
                ->references('id_pemesan')
                ->on('pemesan')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign('id_pegawai', 'FK_PESANAN_REFERENCE_PEGAWAI')
                ->references('id_pegawai')
                ->on('pegawai')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign('id_kategori', 'FK_PESANAN_REFERENCE_KATEGORI')
                ->references('id_kategori')
                ->on('kategori_pesanan')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
