<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pegawai')) {
            return;
        }

        Schema::create('pegawai', function (Blueprint $table) {
            $table->bigInteger('id_pegawai')->primary();
            $table->string('nama', 100);
            $table->string('username', 50);
            $table->string('password_hash', 255);
            $table->string('peran', 20);
            $table->boolean('status_aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
