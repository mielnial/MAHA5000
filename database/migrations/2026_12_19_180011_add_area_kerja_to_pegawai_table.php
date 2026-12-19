<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pegawai')) {
            return;
        }

        if (! Schema::hasColumn('pegawai', 'area_kerja')) {
            Schema::table('pegawai', function (Blueprint $table): void {
                $table->string('area_kerja', 10)->nullable()->after('peran');
            });
        }

        DB::table('pegawai')
            ->where('peran', 'pegawai')
            ->whereNull('area_kerja')
            ->update(['area_kerja' => 'front']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pegawai') && Schema::hasColumn('pegawai', 'area_kerja')) {
            Schema::table('pegawai', function (Blueprint $table): void {
                $table->dropColumn('area_kerja');
            });
        }
    }
};
