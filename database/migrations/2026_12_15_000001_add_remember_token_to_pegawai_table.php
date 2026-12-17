<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pegawai') && ! Schema::hasColumn('pegawai', 'remember_token')) {
            Schema::table('pegawai', function (Blueprint $table): void {
                $table->rememberToken();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pegawai') && Schema::hasColumn('pegawai', 'remember_token')) {
            Schema::table('pegawai', function (Blueprint $table): void {
                $table->dropRememberToken();
            });
        }
    }
};
