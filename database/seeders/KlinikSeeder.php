<?php

namespace Database\Seeders;

use App\Models\Asuransi;
use App\Models\AsuransiPasien;
use App\Models\Diagnosis;
use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\KehadiranDokter;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\StokObat;
use App\Models\Tindakan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KlinikSeeder extends Seeder
{
    public function run(): void
    {
        $d1 = Dokter::create(['nama_dokter' => 'dr. Andi Pratama', 'spesialisasi' => 'Umum', 'tarif_pemeriksaan' => 50000]);
        $d2 = Dokter::create(['nama_dokter' => 'dr. Sari Lestari', 'spesialisasi' => 'Umum', 'tarif_pemeriksaan' => 60000]);
        foreach ([$d1, $d2] as $d) {
            $j = JadwalPraktik::create(['dokter_id' => $d->id, 'tanggal' => today(), 'jam_mulai' => '08:00', 'jam_selesai' => '14:00']);
            KehadiranDokter::create(['jadwal_id' => $j->id, 'status' => 'HADIR']);
        }
        foreach ([['Petugas Admin', 'admin@klinik.test', 'admin', null], ['Petugas Kasir', 'kasir@klinik.test', 'kasir', null], ['dr. Andi Pratama', 'dokter1@klinik.test', 'dokter', $d1->id], ['dr. Sari Lestari', 'dokter2@klinik.test', 'dokter', $d2->id]] as [$n, $e, $r, $did]) {
            User::forceCreate(['name' => $n, 'email' => $e, 'password' => Hash::make('password'), 'role' => $r, 'dokter_id' => $did]);
        }
        foreach ([
            ['J00', 'Nasofaringitis akut (selesma)'],
            ['K29', 'Gastritis'],
            ['I10', 'Hipertensi esensial'],
            ['R50', 'Demam'],
            ['A09', 'Gastroenteritis dan kolitis infeksi'],
            ['J06.9', 'Infeksi saluran napas atas akutk'],
            ['J02.9', 'Faringitis akut'],
            ['R05', 'Batuk'],
            ['R51', 'Sakit kepala'],
            ['M54.5', 'Nyeri punggung bawah'],
            ['E11.9', 'Diabetes melitus tipe 2 tanpa komplikasi'],
            ['K21.9', 'Penyakit refluks gastroesofagus'],
            ['N39.0', 'Infeksi saluran kemih'],
            ['L30.9', 'Dermatitis'],
            ['J45.9', 'Asma'],
            ['R19.7', 'Diare'],
        ] as [$k, $n]) {
            Diagnosis::firstOrCreate(['kode_diagnosis' => $k], ['nama_diagnosis' => $n]);
        }
        foreach ([
            ['Injeksi', 75000],
            ['Jahit luka', 150000],
            ['Nebulizer', 100000],
            ['Perawatan luka', 50000],
            ['Pemeriksaan gula darah', 25000],
        ] as [$n, $b]) {
            Tindakan::firstOrCreate(['nama_tindakan' => $n], ['biaya_standar' => $b]);
        }
        foreach ([
            ['Paracetamol 500mg', 'tablet', 2000, 100],
            ['Amoxicillin 500mg', 'kapsul', 5000, 0],
            ['Antasida', 'tablet', 1500, 50],
            ['Amlodipine 5mg', 'tablet', 4000, 30],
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
        ] as [$n, $s, $h, $st]) {
            $o = Obat::firstOrCreate(['nama_obat' => $n], ['satuan' => $s, 'harga_satuan' => $h]);
            StokObat::firstOrCreate(['obat_id' => $o->id], ['jumlah_stok' => $st]);
        }
        $a1 = Asuransi::updateOrCreate(
            ['nama_perusahaan' => 'Asuransi Sehat'],
            ['jenis_asuransi' => 'Kesehatan', 'persentase_tanggungan' => 100]
        );
        Asuransi::updateOrCreate(
            ['nama_perusahaan' => 'Asuransi Prima'],
            ['jenis_asuransi' => 'Swasta', 'persentase_tanggungan' => 50]
        );
        $p = Pasien::create(['nomor_identitas' => '3571000000000001', 'nama' => 'Budi Santoso', 'alamat' => 'Kediri']);
        AsuransiPasien::create(['pasien_id' => $p->id, 'asuransi_id' => $a1->id, 'nomor_polis' => 'SEH-001']);
    }
}
