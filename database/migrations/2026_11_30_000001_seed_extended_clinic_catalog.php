<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $diagnosis = [
            ['J00', 'Nasofaringitis akut (selesma)'],
            ['K29', 'Gastritis, tidak spesifik'],
            ['I10', 'Hipertensi esensial'],
            ['R50', 'Demam'],
            ['A09', 'Gastroenteritis dan kolitis infeksi'],
            ['J06.9', 'Infeksi saluran napas atas akut, tidak spesifik'],
            ['J02.9', 'Faringitis akut, tidak spesifik'],
            ['R05', 'Batuk'],
            ['R51', 'Sakit kepala'],
            ['M54.5', 'Nyeri punggung bawah'],
            ['E11.9', 'Diabetes melitus tipe 2 tanpa komplikasi'],
            ['K21.9', 'Penyakit refluks gastroesofagus'],
            ['N39.0', 'Infeksi saluran kemih, lokasi tidak spesifik'],
            ['L30.9', 'Dermatitis, tidak spesifik'],
            ['J45.9', 'Asma, tidak spesifik'],
            ['R19.7', 'Diare, tidak spesifik'],
        ];

        foreach ($diagnosis as [$kode, $nama]) {
            $existing = DB::table('diagnosis')->where('kode_diagnosis', $kode)->first();

            if ($existing) {
                DB::table('diagnosis')->where('kode_diagnosis', $kode)->update([
                    'nama_diagnosis' => $nama,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('diagnosis')->insert([
                    'kode_diagnosis' => $kode,
                    'nama_diagnosis' => $nama,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach ([
            ['Perawatan luka', 50000],
            ['Pemeriksaan gula darah', 25000],
        ] as [$nama, $biaya]) {
            if (!DB::table('tindakan')->where('nama_tindakan', $nama)->exists()) {
                DB::table('tindakan')->insert([
                    'nama_tindakan' => $nama,
                    'biaya_standar' => $biaya,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach ([
            ['Omeprazole 20mg', 'kapsul', 3500, 40],
            ['Cetirizine 10mg', 'tablet', 2500, 30],
            ['Ibuprofen 400mg', 'tablet', 3000, 40],
            ['Oralit', 'sachet', 2500, 25],
            ['Metformin 500mg', 'tablet', 2500, 50],
            ['Salbutamol 2mg', 'tablet', 2500, 20],
            ['Vitamin C 500mg', 'tablet', 1500, 60],
            ['Povidone iodine 10%', 'botol', 15000, 12],
            ['Chlorpheniramine 4mg', 'tablet', 1000, 50],
            ['Zinc 20mg', 'tablet', 2000, 40],
        ] as [$nama, $satuan, $harga, $stokAwal]) {
            $obatId = DB::table('obat')->where('nama_obat', $nama)->value('id');

            if (!$obatId) {
                $obatId = DB::table('obat')->insertGetId([
                    'nama_obat' => $nama,
                    'satuan' => $satuan,
                    'harga_satuan' => $harga,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (!DB::table('stok_obat')->where('obat_id', $obatId)->exists()) {
                DB::table('stok_obat')->insert([
                    'obat_id' => $obatId,
                    'jumlah_stok' => $stokAwal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep catalog entries that may already be referenced by clinical records.
    }
};
