<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pemesan')) {
            return;
        }

        Schema::create('pemesan', function (Blueprint $table) {
            $table->string('id_pemesan', 8)->primary();
            $table->string('nama', 100)->nullable();
            $table->string('no_hp', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemesan');
    }
};
