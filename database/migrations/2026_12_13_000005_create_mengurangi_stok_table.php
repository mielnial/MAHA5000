<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mengurangi_stok')) {
            return;
        }

        Schema::create('mengurangi_stok', function (Blueprint $table) {
            $table->string('id_pengeluaran', 32);
            $table->string('id_barang', 12);
            $table->decimal('jumlah_pengambilan', 12, 2);

            $table->primary(['id_pengeluaran', 'id_barang']);

            $table->foreign('id_pengeluaran')
                ->references('id_pengeluaran')
                ->on('pengeluaran_stok')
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
        Schema::dropIfExists('mengurangi_stok');
    }
};
