<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('asuransi')
            ->where('nama_perusahaan', 'Asuransi Sehat')
            ->update(['persentase_tanggungan' => 100, 'updated_at' => now()]);

        DB::table('asuransi')
            ->where('nama_perusahaan', 'Asuransi Prima')
            ->update(['persentase_tanggungan' => 50, 'updated_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('asuransi')
            ->whereIn('nama_perusahaan', ['Asuransi Sehat', 'Asuransi Prima'])
            ->update(['persentase_tanggungan' => 0, 'updated_at' => now()]);
    }
};
