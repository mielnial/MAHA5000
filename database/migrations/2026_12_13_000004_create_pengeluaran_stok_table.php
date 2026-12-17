<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengeluaran_stok')) {
            return;
        }

        Schema::create('pengeluaran_stok', function (Blueprint $table) {
            $table->string('id_pengeluaran', 32)->primary();
            $table->bigInteger('id_pegawai');
            $table->date('tanggal');

            $table->foreign('id_pegawai')
                ->references('id_pegawai')
                ->on('pegawai')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluaran_stok');
    }
};
