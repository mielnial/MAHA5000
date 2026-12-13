<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kategori_pesanan')) {
            return;
        }

        Schema::create('kategori_pesanan', function (Blueprint $table) {
            $table->string('id_kategori', 8)->primary();
            $table->decimal('tarif', 14, 2)->nullable();
            $table->string('nama_kategori', 100)->nullable();
            $table->string('satuan', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_pesanan');
    }
};
