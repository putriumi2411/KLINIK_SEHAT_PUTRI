<?php

namespace Tests\Feature;

use App\Models\AsuransiPasien;
use App\Models\DetailResep;
use App\Models\Diagnosis;
use App\Models\JadwalPraktik;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Resep;
use App\Models\User;
use Database\Seeders\KlinikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KlinikWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_can_choose_a_catalog_diagnosis_and_save_a_long_prescription(): void
    {
        $this->seed(KlinikSeeder::class);
        $doctor = User::where('role', 'dokter')->firstOrFail();
        $jadwal = JadwalPraktik::where('dokter_id', $doctor->dokter_id)->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, $jadwal);
        $obat = Obat::orderBy('id')->take(4)->get();

        $this->actingAs($doctor)
            ->get("/dokter/periksa/{$kunjungan->id}")
            ->assertOk()
            ->assertSee('Diagnosis')
            ->assertSee('Nasofaringitis akut')
            ->assertSee('Tambah obat');

        $resep = [];
        foreach ($obat as $index => $item) {
            $resep[$index] = [
                'obat_id' => $item->id,
                'jumlah' => 1,
                'aturan' => 'Sesuai instruksi dokter',
            ];
        }

        $this->post("/dokter/periksa/{$kunjungan->id}", [
            'diagnosis' => [$this->diagnosisId('J00')],
            'resep' => $resep,
        ])->assertRedirect('/dokter');

        $this->assertDatabaseCount('detail_resep', 4);
        $this->assertDatabaseHas('detail_diagnosis', [
            'kunjungan_id' => $kunjungan->id,
            'diagnosis_id' => $this->diagnosisId('J00'),
        ]);
        $this->assertDatabaseHas('kunjungan', ['id' => $kunjungan->id, 'status' => 'SELESAI']);
        $tagihan = $kunjungan->tagihan()->firstOrFail();
        $this->assertDatabaseMissing('detail_tagihan', [
            'tagihan_id' => $tagihan->id,
            'jenis_biaya' => 'OBAT',
        ]);
    }

    public function test_doctor_sees_catalog_diagnoses_in_a_name_only_dropdown(): void
    {
        $this->seed(KlinikSeeder::class);
        $doctor = User::where('role', 'dokter')->firstOrFail();
        $jadwal = JadwalPraktik::where('dokter_id', $doctor->dokter_id)->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, $jadwal);

        $this->actingAs($doctor)
            ->get("/dokter/periksa/{$kunjungan->id}")
            ->assertOk()
            ->assertSee('dropdown-menu')
            ->assertSee('Pilih diagnosis')
            ->assertSee('Nasofaringitis akut')
            ->assertSee('Tambah diagnosis')
            ->assertSee('Kode diagnosis')
            ->assertDontSee('J00')
            ->assertDontSee('Kode ICD-10')
            ->assertSee('Simpan Diagnosis');
    }

    public function test_doctor_can_add_a_diagnosis_to_the_catalog_and_current_visit(): void
    {
        $this->seed(KlinikSeeder::class);
        $doctor = User::where('role', 'dokter')->firstOrFail();
        $jadwal = JadwalPraktik::where('dokter_id', $doctor->dokter_id)->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, $jadwal);
        $this->actingAs($doctor);

        $this->post("/dokter/periksa/{$kunjungan->id}/diagnosis", [
            'kode_diagnosis' => 'J11.1',
            'nama_diagnosis' => 'Influenza dengan manifestasi pernapasan',
        ])->assertRedirect()->assertSessionHas('ok', 'Diagnosis ditambahkan ke katalog dan kunjungan.');

        $diagnosis = Diagnosis::where('kode_diagnosis', 'J11.1')->firstOrFail();
        $this->assertDatabaseHas('detail_diagnosis', [
            'kunjungan_id' => $kunjungan->id,
            'diagnosis_id' => $diagnosis->id,
            'status_diagnosis' => 'AKTIF',
        ]);
        $this->get("/dokter/periksa/{$kunjungan->id}")
            ->assertOk()
            ->assertViewHas('diagnosisTerpilih', fn (array $ids): bool => in_array($diagnosis->id, $ids));

        $this->post("/dokter/periksa/{$kunjungan->id}/diagnosis", [
            'kode_diagnosis' => 'J11.1',
            'nama_diagnosis' => 'Nama yang berbeda tidak menimpa katalog',
        ])->assertSessionHas('warn', 'Diagnosis ini sudah tercatat pada kunjungan.');

        $this->post("/dokter/periksa/{$kunjungan->id}", [
            'diagnosis' => [$diagnosis->id],
        ])->assertRedirect('/dokter');

        $this->assertSame(1, Diagnosis::where('kode_diagnosis', 'J11.1')->count());
        $this->assertDatabaseCount('detail_diagnosis', 1);
        $this->assertDatabaseHas('diagnosis', [
            'id' => $diagnosis->id,
            'nama_diagnosis' => 'Influenza dengan manifestasi pernapasan',
        ]);
    }

    public function test_doctor_cannot_add_a_diagnosis_to_another_doctors_visit(): void
    {
        $this->seed(KlinikSeeder::class);
        $doctor = User::where('role', 'dokter')->firstOrFail();
        $jadwalDokterLain = JadwalPraktik::where('dokter_id', '!=', $doctor->dokter_id)->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, $jadwalDokterLain);

        $this->actingAs($doctor)
            ->post("/dokter/periksa/{$kunjungan->id}/diagnosis", [
                'kode_diagnosis' => 'J11.1',
                'nama_diagnosis' => 'Influenza',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('diagnosis', ['kode_diagnosis' => 'J11.1']);
    }

    public function test_doctor_reuses_an_existing_diagnosis_code_without_overwriting_its_name(): void
    {
        $this->seed(KlinikSeeder::class);
        $doctor = User::where('role', 'dokter')->firstOrFail();
        $jadwal = JadwalPraktik::where('dokter_id', $doctor->dokter_id)->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, $jadwal);
        $diagnosis = Diagnosis::where('kode_diagnosis', 'J00')->firstOrFail();

        $response = $this->actingAs($doctor)->post("/dokter/periksa/{$kunjungan->id}/diagnosis", [
            'kode_diagnosis' => 'j00',
            'nama_diagnosis' => 'Nama baru yang tidak boleh mengganti katalog',
        ]);

        $response->assertRedirect()->assertSessionHas('ok');
        $this->assertSame(1, Diagnosis::where('kode_diagnosis', 'J00')->count());
        $this->assertDatabaseHas('diagnosis', [
            'id' => $diagnosis->id,
            'nama_diagnosis' => 'Nasofaringitis akut (selesma)',
        ]);
        $this->assertDatabaseHas('detail_diagnosis', [
            'kunjungan_id' => $kunjungan->id,
            'diagnosis_id' => $diagnosis->id,
        ]);
    }

    public function test_doctor_cannot_add_a_diagnosis_to_a_completed_visit(): void
    {
        $this->seed(KlinikSeeder::class);
        $doctor = User::where('role', 'dokter')->firstOrFail();
        $jadwal = JadwalPraktik::where('dokter_id', $doctor->dokter_id)->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, $jadwal);
        $kunjungan->update(['status' => 'SELESAI']);

        $this->actingAs($doctor)
            ->post("/dokter/periksa/{$kunjungan->id}/diagnosis", [
                'kode_diagnosis' => 'J11.1',
                'nama_diagnosis' => 'Influenza',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('diagnosis', ['kode_diagnosis' => 'J11.1']);
    }

    public function test_cashier_has_separate_billing_redemption_and_transaction_history_menus(): void
    {
        $this->seed(KlinikSeeder::class);
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, JadwalPraktik::firstOrFail());
        $obat = Obat::where('nama_obat', 'Paracetamol 500mg')->firstOrFail();
        $resep = Resep::create(['kunjungan_id' => $kunjungan->id]);
        DetailResep::create([
            'resep_id' => $resep->id,
            'obat_id' => $obat->id,
            'jumlah' => 1,
            'aturan_penggunaan' => 'Sesuai instruksi dokter',
            'harga_saat_diresepkan' => $obat->harga_satuan,
            'stok_tersedia' => true,
        ]);
        $tagihan = $kunjungan->hitungBiaya();

        $this->actingAs($kasir)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('Daftar Tagihan')
            ->assertSee('Penebusan Obat')
            ->assertSee('Riwayat Transaksi');

        $this->get('/kasir/penebusan')
            ->assertOk()
            ->assertSee($kunjungan->nomor_kunjungan)
            ->assertSee('Obat hanya ditagihkan saat diserahkan.');
        $this->get('/kasir/riwayat')->assertOk();
        $this->get("/kasir/{$tagihan->id}")->assertOk();
    }

    public function test_cashier_can_record_partial_then_complete_medicine_handover(): void
    {
        $this->seed(KlinikSeeder::class);
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, JadwalPraktik::firstOrFail());
        $obat = Obat::where('nama_obat', 'Paracetamol 500mg')->firstOrFail();
        $resep = Resep::create(['kunjungan_id' => $kunjungan->id]);
        $detail = DetailResep::create([
            'resep_id' => $resep->id,
            'obat_id' => $obat->id,
            'jumlah' => 2,
            'aturan_penggunaan' => 'Sesuai instruksi dokter',
            'harga_saat_diresepkan' => $obat->harga_satuan,
            'stok_tersedia' => true,
        ]);
        $tagihan = $kunjungan->hitungBiaya();
        $totalTanpaObat = (float) $tagihan->total_biaya;

        $this->actingAs($kasir);
        $url = "/kasir/penebusan/{$resep->id}/serahkan";

        $this->post($url, ['jumlah_diserahkan' => [$detail->id => 3]])
            ->assertSessionHasErrors("jumlah_diserahkan.{$detail->id}");

        $this->assertDatabaseHas('stok_obat', ['obat_id' => $obat->id, 'jumlah_stok' => 100]);
        $this->assertDatabaseHas('detail_resep', ['id' => $detail->id, 'jumlah_ditebus' => 0]);

        $this->post($url, ['jumlah_diserahkan' => [$detail->id => 1]])->assertRedirect();
        $this->assertDatabaseHas('stok_obat', ['obat_id' => $obat->id, 'jumlah_stok' => 99]);
        $this->assertDatabaseHas('detail_resep', [
            'id' => $detail->id,
            'jumlah_ditebus' => 1,
            'status_penebusan' => 'SEBAGIAN_DITEBUS',
        ]);
        $this->assertDatabaseHas('resep', ['id' => $resep->id, 'status_resep' => 'SEBAGIAN_DITEBUS']);
        $this->assertDatabaseHas('detail_tagihan', [
            'tagihan_id' => $tagihan->id,
            'jenis_biaya' => 'OBAT',
            'deskripsi' => $obat->nama_obat,
            'jumlah' => 1,
        ]);
        $this->assertSame($totalTanpaObat + (float) $obat->harga_satuan, (float) $tagihan->fresh()->total_biaya);

        $this->post($url, ['jumlah_diserahkan' => [$detail->id => 1]])->assertRedirect();
        $this->assertDatabaseHas('stok_obat', ['obat_id' => $obat->id, 'jumlah_stok' => 98]);
        $this->assertDatabaseHas('detail_resep', [
            'id' => $detail->id,
            'jumlah_ditebus' => 2,
            'status_penebusan' => 'DITEBUS',
        ]);
        $this->assertDatabaseHas('resep', ['id' => $resep->id, 'status_resep' => 'DITEBUS']);
        $this->assertDatabaseHas('detail_tagihan', [
            'tagihan_id' => $tagihan->id,
            'jenis_biaya' => 'OBAT',
            'deskripsi' => $obat->nama_obat,
            'jumlah' => 2,
        ]);
        $this->assertSame($totalTanpaObat + (2 * (float) $obat->harga_satuan), (float) $tagihan->fresh()->total_biaya);
    }

    public function test_cashier_cannot_dispense_medicine_after_payment_has_started(): void
    {
        $this->seed(KlinikSeeder::class);
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, JadwalPraktik::firstOrFail());
        $obat = Obat::where('nama_obat', 'Paracetamol 500mg')->firstOrFail();
        $resep = Resep::create(['kunjungan_id' => $kunjungan->id]);
        $detail = DetailResep::create([
            'resep_id' => $resep->id,
            'obat_id' => $obat->id,
            'jumlah' => 1,
            'aturan_penggunaan' => 'Sesuai instruksi dokter',
            'harga_saat_diresepkan' => $obat->harga_satuan,
            'stok_tersedia' => true,
        ]);
        $tagihan = $kunjungan->hitungBiaya();
        $stokAwal = (int) $obat->stok->jumlah_stok;

        $this->actingAs($kasir)
            ->post("/kasir/{$tagihan->id}/tunai")
            ->assertRedirect();

        $this->assertDatabaseHas('tagihan', ['id' => $tagihan->id, 'status_tagihan' => 'LUNAS']);
        $this->get("/kasir/{$tagihan->id}")
            ->assertOk()
            ->assertSee('Pembayaran sudah dimulai; penyerahan obat dikunci agar tagihan tidak berubah.');

        $this->post("/kasir/penebusan/{$resep->id}/serahkan", [
            'jumlah_diserahkan' => [$detail->id => 1],
        ])->assertSessionHasErrors('jumlah_diserahkan');

        $this->assertDatabaseHas('detail_resep', ['id' => $detail->id, 'jumlah_ditebus' => 0]);
        $this->assertDatabaseHas('stok_obat', ['obat_id' => $obat->id, 'jumlah_stok' => $stokAwal]);
        $this->assertDatabaseMissing('detail_tagihan', [
            'tagihan_id' => $tagihan->id,
            'jenis_biaya' => 'OBAT',
        ]);
    }

    public function test_cashier_cannot_dispense_more_than_available_stock(): void
    {
        $this->seed(KlinikSeeder::class);
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, JadwalPraktik::firstOrFail());
        $obat = Obat::where('nama_obat', 'Amoxicillin 500mg')->firstOrFail();
        $resep = Resep::create(['kunjungan_id' => $kunjungan->id]);
        $detail = DetailResep::create([
            'resep_id' => $resep->id,
            'obat_id' => $obat->id,
            'jumlah' => 2,
            'aturan_penggunaan' => 'Sesuai instruksi dokter',
            'harga_saat_diresepkan' => $obat->harga_satuan,
            'stok_tersedia' => false,
        ]);

        $response = $this->actingAs($kasir)->post(
            "/kasir/penebusan/{$resep->id}/serahkan",
            ['jumlah_diserahkan' => [$detail->id => 1]]
        );

        $response->assertSessionHasErrors("jumlah_diserahkan.{$detail->id}");
        $this->assertDatabaseHas('detail_resep', ['id' => $detail->id, 'jumlah_ditebus' => 0]);
        $this->assertDatabaseHas('stok_obat', ['obat_id' => $obat->id, 'jumlah_stok' => 0]);
    }

    public function test_cashier_cannot_record_the_same_insurance_claim_twice(): void
    {
        $this->seed(KlinikSeeder::class);
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, JadwalPraktik::firstOrFail());
        $tagihan = $kunjungan->hitungBiaya();
        $polis = AsuransiPasien::where('pasien_id', $kunjungan->pasien_id)
            ->where('status_polis', 'AKTIF')
            ->firstOrFail();

        $this->actingAs($kasir);
        $payload = [
            'polis' => [
                $polis->id => [
                    'pakai' => '1',
                ],
            ],
        ];

        $this->post("/kasir/{$tagihan->id}/asuransi", $payload)->assertRedirect();
        $this->post("/kasir/{$tagihan->id}/asuransi", $payload)
            ->assertSessionHas('warn', 'Hasil klaim untuk tagihan ini sudah pernah dicatat.');

        $this->assertDatabaseCount('pembayaran', 1);
    }

    public function test_insurance_claim_uses_automatic_percentage_coverage(): void
    {
        $this->seed(KlinikSeeder::class);
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, JadwalPraktik::firstOrFail());
        $tagihan = $kunjungan->hitungBiaya();
        $polis = AsuransiPasien::where('pasien_id', $kunjungan->pasien_id)
            ->where('status_polis', 'AKTIF')
            ->with('asuransi')
            ->firstOrFail();

        $this->actingAs($kasir)->post("/kasir/{$tagihan->id}/asuransi", [
            'polis' => [
                $polis->id => ['pakai' => '1'],
            ],
        ])->assertRedirect();

        $persentase = (float) $polis->asuransi->persentase_tanggungan;
        $nominal = round((float) $tagihan->total_biaya * $persentase / 100, 2);

        $this->assertDatabaseHas('klaim_asuransi', [
            'asuransi_pasien_id' => $polis->id,
            'nominal_disetujui' => $nominal,
            'status_klaim' => $persentase >= 100 ? 'DISETUJUI_PENUH' : 'DISETUJUI_SEBAGIAN',
        ]);
        $this->assertDatabaseHas('tagihan', [
            'id' => $tagihan->id,
            'ditanggung_asuransi' => $nominal,
            'ditanggung_pasien' => (float) $tagihan->total_biaya - $nominal,
        ]);
    }

    public function test_admin_dashboard_shows_visit_status_counts_and_schedule_details(): void
    {
        $this->seed(KlinikSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $pasien = Pasien::firstOrFail();
        $jadwal = JadwalPraktik::firstOrFail();

        foreach (['TERDAFTAR', 'DIPINDAHKAN', 'SELESAI', 'DIBATALKAN'] as $status) {
            $kunjungan = Kunjungan::daftar($pasien->id, $jadwal);
            $kunjungan->update(['status' => $status]);
        }

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk()
            ->assertSee('Kunjungan Hari Ini')
            ->assertSee('Pasien Menunggu')
            ->assertSee('Kunjungan Selesai')
            ->assertSee('Kunjungan Dibatalkan')
            ->assertSeeInOrder(['Kelola Obat', 'Laporan', 'Riwayat Klinik']);
        $response->assertViewHas('menunggu', 2)
            ->assertViewHas('selesai', 1)
            ->assertViewHas('dibatalkan', 1)
            ->assertViewHas('jadwal', function ($jadwalDashboard) use ($jadwal): bool {
                $jadwalHariIni = $jadwalDashboard->firstWhere('id', $jadwal->id);

                return $jadwalHariIni->jumlah_antrean === 2
                    && $jadwalHariIni->jumlah_selesai === 1;
            });
    }

    public function test_admin_can_search_clinic_visit_history_by_patient_and_status(): void
    {
        $this->seed(KlinikSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, JadwalPraktik::firstOrFail());
        $kunjungan->update(['status' => 'SELESAI']);
        $kunjungan->diagnosis()->create(['diagnosis_id' => $this->diagnosisId('J00')]);

        $response = $this->actingAs($admin)->get('/admin/riwayat?q=Budi&status=SELESAI');

        $response->assertOk()
            ->assertSee('Riwayat Kunjungan Klinik')
            ->assertSee($kunjungan->nomor_kunjungan)
            ->assertSee('Nasofaringitis akut (selesma)')
            ->assertViewHas('kunjungan', fn ($kunjunganList): bool => $kunjunganList->total() === 1);
    }

    public function test_admin_can_view_a_clinic_report_filtered_by_visit_dates(): void
    {
        $this->seed(KlinikSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $pasien = Pasien::firstOrFail();
        $jadwal = JadwalPraktik::firstOrFail();

        $tanggalLaporan = today()->subDay();
        $kunjunganDalamRentang = Kunjungan::daftar($pasien->id, $jadwal);
        $kunjunganDalamRentang->update([
            'status' => 'SELESAI',
            'created_at' => $tanggalLaporan,
        ]);
        $tagihan = $kunjunganDalamRentang->hitungBiaya();
        $tagihan->pembayaran()->create([
            'metode' => 'TUNAI',
            'jumlah_dibayar' => $tagihan->total_biaya,
            'status_pembayaran' => 'LUNAS',
        ]);

        $kunjunganDiLuarRentang = Kunjungan::daftar($pasien->id, $jadwal);

        $tanggalLaporan = $tanggalLaporan->toDateString();
        $response = $this->actingAs($admin)->get(
            "/admin/laporan?tanggal_mulai={$tanggalLaporan}&tanggal_akhir={$tanggalLaporan}"
        );

        $response->assertOk()
            ->assertSee('Laporan Klinik')
            ->assertSee($kunjunganDalamRentang->nomor_kunjungan)
            ->assertDontSee($kunjunganDiLuarRentang->nomor_kunjungan)
            ->assertSee('Rp '.number_format($tagihan->total_biaya, 0, ',', '.'))
            ->assertSee('/admin/laporan/pdf')
            ->assertSee('/admin/laporan/excel')
            ->assertViewHas('ringkasan', fn (array $ringkasan): bool => $ringkasan['totalKunjungan'] === 1
                && $ringkasan['selesai'] === 1
                && (float) $ringkasan['totalTagihan'] === (float) $tagihan->total_biaya
                && (float) $ringkasan['totalDibayar'] === (float) $tagihan->total_biaya);

        $this->actingAs($admin)
            ->get("/admin/laporan/pdf?tanggal_mulai={$tanggalLaporan}&tanggal_akhir={$tanggalLaporan}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get("/admin/laporan/excel?tanggal_mulai={$tanggalLaporan}&tanggal_akhir={$tanggalLaporan}")
            ->assertOk()
            ->assertDownload('laporan-klinik-'.$tanggalLaporan.'-'.$tanggalLaporan.'.xlsx');
    }

    public function test_admin_report_rejects_an_end_date_before_the_start_date(): void
    {
        $this->seed(KlinikSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $tanggalMulai = today()->toDateString();
        $tanggalAkhir = today()->subDay()->toDateString();

        $this->actingAs($admin)
            ->get("/admin/laporan?tanggal_mulai={$tanggalMulai}&tanggal_akhir={$tanggalAkhir}")
            ->assertSessionHasErrors('tanggal_akhir');
    }

    public function test_clinic_seeder_configures_demo_insurance_coverage_percentages(): void
    {
        $this->seed(KlinikSeeder::class);

        $this->assertDatabaseCount('asuransi', 2);
        $this->assertDatabaseCount('asuransi_pasien', 1);
        $this->assertDatabaseHas('asuransi', ['nama_perusahaan' => 'Asuransi Sehat']);
        $this->assertDatabaseHas('asuransi', [
            'nama_perusahaan' => 'Asuransi Prima',
            'persentase_tanggungan' => 50,
        ]);
        $this->assertDatabaseHas('asuransi', [
            'nama_perusahaan' => 'Asuransi Sehat',
            'persentase_tanggungan' => 100,
        ]);
    }

    public function test_admin_can_create_update_and_delete_medicine_inventory(): void
    {
        $this->seed(KlinikSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/obat')
            ->assertOk()
            ->assertSee('Tambah Obat')
            ->assertSee('Paracetamol 500mg');

        $this->post('/admin/obat', [
            'nama_obat' => 'Stok Tidak Valid',
            'satuan' => 'tablet',
            'harga_satuan' => 1000,
            'jumlah_stok' => -1,
        ])->assertSessionHasErrors('jumlah_stok');
        $this->assertDatabaseMissing('obat', ['nama_obat' => 'Stok Tidak Valid']);

        $this->post('/admin/obat', [
            'nama_obat' => 'Obat Uji Klinik',
            'satuan' => 'botol',
            'harga_satuan' => 12000,
            'jumlah_stok' => 18,
        ])->assertRedirect();

        $obat = Obat::where('nama_obat', 'Obat Uji Klinik')->firstOrFail();
        $this->assertDatabaseHas('stok_obat', ['obat_id' => $obat->id, 'jumlah_stok' => 18]);

        $this->put("/admin/obat/{$obat->id}", [
            'nama_obat' => 'Obat Uji Klinik Baru',
            'satuan' => 'tablet',
            'harga_satuan' => 1500,
            'jumlah_stok' => 25,
        ])->assertRedirect();

        $this->assertDatabaseHas('obat', [
            'id' => $obat->id,
            'nama_obat' => 'Obat Uji Klinik Baru',
            'satuan' => 'tablet',
            'harga_satuan' => 1500,
        ]);
        $this->assertDatabaseHas('stok_obat', ['obat_id' => $obat->id, 'jumlah_stok' => 25]);

        $this->delete("/admin/obat/{$obat->id}")->assertRedirect();

        $this->assertDatabaseMissing('obat', ['id' => $obat->id]);
        $this->assertDatabaseMissing('stok_obat', ['obat_id' => $obat->id]);
    }

    public function test_admin_cannot_delete_medicine_that_is_referenced_by_a_prescription(): void
    {
        $this->seed(KlinikSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, JadwalPraktik::firstOrFail());
        $obat = Obat::where('nama_obat', 'Paracetamol 500mg')->firstOrFail();
        $resep = Resep::create(['kunjungan_id' => $kunjungan->id]);
        DetailResep::create([
            'resep_id' => $resep->id,
            'obat_id' => $obat->id,
            'jumlah' => 1,
            'aturan_penggunaan' => 'Sesuai instruksi dokter',
            'harga_saat_diresepkan' => $obat->harga_satuan,
            'stok_tersedia' => true,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/obat/{$obat->id}")
            ->assertRedirect()
            ->assertSessionHas('warn', 'Obat tidak dapat dihapus karena sudah tercatat pada resep.');

        $this->assertModelExists($obat);
    }

    public function test_only_admin_can_manage_clinic_history_and_medicine_data(): void
    {
        $this->seed(KlinikSeeder::class);
        $doctor = User::where('role', 'dokter')->firstOrFail();

        $this->actingAs($doctor)->get('/admin/riwayat')->assertForbidden();
        $this->get('/admin/obat')->assertForbidden();
        $this->get('/admin/laporan')->assertForbidden();
    }

    public function test_cashier_is_redirected_to_receipt_after_cash_payment_and_unpaid_receipts_are_forbidden(): void
    {
        $this->seed(KlinikSeeder::class);
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $kunjungan = Kunjungan::daftar(Pasien::firstOrFail()->id, JadwalPraktik::firstOrFail());
        $tagihan = $kunjungan->hitungBiaya();
        $this->actingAs($kasir);

        $this->get("/kasir/{$tagihan->id}/struk")->assertForbidden();

        $this->post("/kasir/{$tagihan->id}/tunai")
            ->assertRedirect(route('kasir.struk', $tagihan));

        $this->assertDatabaseHas('tagihan', [
            'id' => $tagihan->id,
            'status_tagihan' => 'LUNAS',
        ]);
        $this->assertDatabaseHas('pembayaran', [
            'tagihan_id' => $tagihan->id,
            'metode' => 'TUNAI',
            'status_pembayaran' => 'LUNAS',
        ]);

        $this->get(route('kasir.struk', $tagihan))
            ->assertOk()
            ->assertSee('Cetak Struk')
            ->assertSee($kunjungan->nomor_kunjungan)
            ->assertSee('Budi Santoso');
    }

    public function test_login_page_has_an_accessible_password_visibility_toggle(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('type="password"', false)
            ->assertSee('Tampilkan password')
            ->assertSee('Sembunyikan password');
    }

    public function test_password_change_is_unavailable_for_every_role(): void
    {
        $this->seed(KlinikSeeder::class);

        foreach (User::whereIn('role', ['admin', 'dokter', 'kasir'])->get() as $user) {
            $this->actingAs($user)
                ->followingRedirects()
                ->get('/')
                ->assertOk()
                ->assertDontSee('Ganti Password');

            $this->get('/password')->assertNotFound();
        }
    }

    public function test_each_visit_number_is_unique_and_independent_from_patient_identity_number(): void
    {
        $this->seed(KlinikSeeder::class);
        $this->travelTo(now()->setDate(2025, 1, 15)->setTime(8, 30));
        $pasien = Pasien::firstOrFail();
        $jadwal = JadwalPraktik::firstOrFail();
        $kunjunganPertama = Kunjungan::daftar($pasien->id, $jadwal);
        $kunjunganKedua = Kunjungan::daftar($pasien->id, $jadwal);

        $this->assertSame(
            'P250115-'.str_pad((string) $kunjunganPertama->id, 8, '0', STR_PAD_LEFT),
            $kunjunganPertama->nomor_kunjungan
        );
        $this->assertSame(
            'P250115-'.str_pad((string) $kunjunganKedua->id, 8, '0', STR_PAD_LEFT),
            $kunjunganKedua->nomor_kunjungan
        );
        $this->assertNotSame($kunjunganPertama->nomor_kunjungan, $kunjunganKedua->nomor_kunjungan);
        $this->assertNotSame($pasien->nomor_identitas, $kunjunganPertama->nomor_kunjungan);
    }

    public function test_existing_visit_numbers_are_migrated_from_k_to_p_prefix(): void
    {
        $this->seed(KlinikSeeder::class);
        $kunjungan = Kunjungan::daftar(
            Pasien::firstOrFail()->id,
            JadwalPraktik::firstOrFail()
        );
        $nomorLama = 'K'.substr($kunjungan->nomor_kunjungan, 1);
        $kunjungan->update(['nomor_kunjungan' => $nomorLama]);

        $migration = require database_path('migrations/2026_12_09_000734_change_visit_number_prefix_from_k_to_p.php');
        $migration->up();

        $this->assertDatabaseHas('kunjungan', [
            'id' => $kunjungan->id,
            'nomor_kunjungan' => 'P'.substr($nomorLama, 1),
        ]);
    }

    private function diagnosisId(string $kode): int
    {
        return (int) Diagnosis::where('kode_diagnosis', $kode)->value('id');
    }
}
