<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_stok', function (Blueprint $table) {
            $table->string('id_barang', 12)->primary();
            $table->string('nama_barang', 100);
            $table->decimal('stok_minimum', 12, 2);
            $table->decimal('stok_tersedia', 12, 2);
            $table->string('satuan', 20);
            $table->string('kode_barang', 20);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_stok');
    }
};
