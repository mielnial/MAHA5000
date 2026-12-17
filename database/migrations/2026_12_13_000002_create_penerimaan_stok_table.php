<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penerimaan_stok')) {
            return;
        }

        Schema::create('penerimaan_stok', function (Blueprint $table) {
            $table->string('id_penerimaan', 32)->primary();
            $table->bigInteger('id_pegawai');
            $table->date('tanggal');
            $table->decimal('total_biaya', 14, 2);

            $table->foreign('id_pegawai')
                ->references('id_pegawai')
                ->on('pegawai')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_stok');
    }
};
