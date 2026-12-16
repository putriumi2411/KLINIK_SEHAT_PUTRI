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
        Schema::table('detail_resep', function (Blueprint $table) {
            $table->unsignedInteger('jumlah_ditebus')->default(0)->after('jumlah');
        });

        DB::table('detail_resep')
            ->where('status_penebusan', 'DITEBUS')
            ->update(['jumlah_ditebus' => DB::raw('jumlah')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detail_resep', function (Blueprint $table) {
            $table->dropColumn('jumlah_ditebus');
        });
    }
};
