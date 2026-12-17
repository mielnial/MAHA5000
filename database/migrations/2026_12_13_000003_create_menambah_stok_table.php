<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('menambah_stok')) {
            return;
        }

        Schema::create('menambah_stok', function (Blueprint $table) {
            $table->string('id_penerimaan', 32);
            $table->string('id_barang', 12);
            $table->decimal('harga_per_unit', 14, 2);
            $table->decimal('jumlah_beli', 12, 2);

            $table->primary(['id_penerimaan', 'id_barang']);

            $table->foreign('id_penerimaan')
                ->references('id_penerimaan')
                ->on('penerimaan_stok')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign('id_barang')
                ->references('id_barang')
                ->on('barang_stok')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menambah_stok');
    }
};
