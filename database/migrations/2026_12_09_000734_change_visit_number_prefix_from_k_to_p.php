<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->replacePrefix('K', 'P');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->replacePrefix('P', 'K');
    }

    private function replacePrefix(string $from, string $to): void
    {
        DB::table('kunjungan')
            ->where('nomor_kunjungan', 'like', $from.'%')
            ->chunkById(500, function (Collection $visits) use ($to): void {
                foreach ($visits as $visit) {
                    DB::table('kunjungan')
                        ->where('id', $visit->id)
                        ->update(['nomor_kunjungan' => $to.substr($visit->nomor_kunjungan, 1)]);
                }
            });
    }
};
