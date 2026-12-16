<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
  public function up(): void {
    Schema::table('users', function (Blueprint $t) { $t->string('role')->default('admin'); $t->unsignedBigInteger('dokter_id')->nullable(); });
    Schema::create('pasien', function (Blueprint $t) { $t->id(); $t->string('nomor_identitas')->unique(); $t->string('nama'); $t->date('tanggal_lahir')->nullable(); $t->string('alamat')->nullable(); $t->string('no_telepon')->nullable(); $t->timestamps(); });
    Schema::create('dokter', function (Blueprint $t) { $t->id(); $t->string('nama_dokter'); $t->string('spesialisasi'); $t->string('no_telepon')->nullable(); $t->decimal('tarif_pemeriksaan', 12, 2)->default(0); $t->timestamps(); });
    Schema::create('jadwal_praktik', function (Blueprint $t) { $t->id(); $t->foreignId('dokter_id')->constrained('dokter'); $t->date('tanggal'); $t->time('jam_mulai'); $t->time('jam_selesai'); $t->timestamps(); });
    Schema::create('kehadiran_dokter', function (Blueprint $t) { $t->id(); $t->foreignId('jadwal_id')->unique()->constrained('jadwal_praktik'); $t->string('status')->default('HADIR'); $t->string('keterangan')->nullable(); $t->unsignedBigInteger('petugas_id')->nullable(); $t->timestamps(); });
    Schema::create('kunjungan', function (Blueprint $t) { $t->id(); $t->string('nomor_kunjungan')->unique(); $t->foreignId('pasien_id')->constrained('pasien'); $t->foreignId('jadwal_id')->constrained('jadwal_praktik'); $t->decimal('biaya_pendaftaran', 12, 2)->default(0); $t->string('status')->default('TERDAFTAR'); $t->text('keluhan')->nullable(); $t->text('hasil_pemeriksaan')->nullable(); $t->text('catatan_tambahan')->nullable(); $t->timestamps(); });
    Schema::create('pemindahan_kunjungan', function (Blueprint $t) { $t->id(); $t->foreignId('kunjungan_id')->constrained('kunjungan'); $t->foreignId('jadwal_asal_id')->constrained('jadwal_praktik'); $t->foreignId('jadwal_tujuan_id')->constrained('jadwal_praktik'); $t->string('alasan'); $t->unsignedBigInteger('petugas_id')->nullable(); $t->timestamps(); });
    Schema::create('pembatalan_kunjungan', function (Blueprint $t) { $t->id(); $t->foreignId('kunjungan_id')->constrained('kunjungan'); $t->string('alasan'); $t->unsignedBigInteger('petugas_id')->nullable(); $t->timestamps(); });
    Schema::create('diagnosis', function (Blueprint $t) { $t->id(); $t->string('kode_diagnosis'); $t->string('nama_diagnosis'); $t->timestamps(); });
    Schema::create('detail_diagnosis', function (Blueprint $t) { $t->id(); $t->foreignId('kunjungan_id')->constrained('kunjungan'); $t->foreignId('diagnosis_id')->constrained('diagnosis'); $t->string('status_diagnosis')->default('AKTIF'); $t->string('alasan_revisi')->nullable(); $t->timestamps(); });
    Schema::create('tindakan', function (Blueprint $t) { $t->id(); $t->string('nama_tindakan'); $t->decimal('biaya_standar', 12, 2); $t->timestamps(); });
    Schema::create('detail_tindakan', function (Blueprint $t) { $t->id(); $t->foreignId('kunjungan_id')->constrained('kunjungan'); $t->foreignId('tindakan_id')->constrained('tindakan'); $t->unsignedInteger('jumlah')->default(1); $t->decimal('biaya_saat_dilakukan', 12, 2); $t->timestamps(); });
    Schema::create('obat', function (Blueprint $t) { $t->id(); $t->string('nama_obat'); $t->string('satuan'); $t->decimal('harga_satuan', 12, 2); $t->timestamps(); });
    Schema::create('stok_obat', function (Blueprint $t) { $t->id(); $t->foreignId('obat_id')->unique()->constrained('obat'); $t->integer('jumlah_stok')->default(0); $t->timestamps(); });
    Schema::create('resep', function (Blueprint $t) { $t->id(); $t->foreignId('kunjungan_id')->constrained('kunjungan'); $t->string('status_resep')->default('BELUM_DITEBUS'); $t->timestamps(); });
    Schema::create('detail_resep', function (Blueprint $t) { $t->id(); $t->foreignId('resep_id')->constrained('resep'); $t->foreignId('obat_id')->constrained('obat'); $t->unsignedInteger('jumlah'); $t->string('aturan_penggunaan'); $t->decimal('harga_saat_diresepkan', 12, 2); $t->boolean('stok_tersedia')->default(true); $t->string('status_penebusan')->default('BELUM_DITEBUS'); $t->timestamps(); });
    Schema::create('asuransi', function (Blueprint $t) { $t->id(); $t->string('nama_perusahaan'); $t->string('jenis_asuransi'); $t->decimal('persentase_tanggungan', 5, 2)->default(0); $t->timestamps(); });
    Schema::create('asuransi_pasien', function (Blueprint $t) { $t->id(); $t->foreignId('pasien_id')->constrained('pasien'); $t->foreignId('asuransi_id')->constrained('asuransi'); $t->string('nomor_polis'); $t->string('status_polis')->default('AKTIF'); $t->timestamps(); });
    Schema::create('tagihan', function (Blueprint $t) { $t->id(); $t->foreignId('kunjungan_id')->unique()->constrained('kunjungan'); $t->decimal('total_biaya', 12, 2)->default(0); $t->decimal('ditanggung_asuransi', 12, 2)->default(0); $t->decimal('ditanggung_pasien', 12, 2)->default(0); $t->string('status_tagihan')->default('DRAFT'); $t->timestamps(); });
    Schema::create('detail_tagihan', function (Blueprint $t) { $t->id(); $t->foreignId('tagihan_id')->constrained('tagihan'); $t->string('jenis_biaya'); $t->string('deskripsi'); $t->unsignedInteger('jumlah')->default(1); $t->decimal('harga_satuan', 12, 2); $t->decimal('subtotal', 12, 2); $t->decimal('nominal_asuransi', 12, 2)->default(0); $t->decimal('nominal_pasien', 12, 2)->default(0); $t->string('status_pembayaran')->default('BELUM_DIBAYAR'); $t->timestamps(); });
    Schema::create('pembayaran', function (Blueprint $t) { $t->id(); $t->foreignId('tagihan_id')->constrained('tagihan'); $t->string('metode'); $t->decimal('jumlah_dibayar', 12, 2)->default(0); $t->string('status_pembayaran'); $t->unsignedBigInteger('kasir_id')->nullable(); $t->timestamps(); });
    Schema::create('klaim_asuransi', function (Blueprint $t) { $t->id(); $t->foreignId('pembayaran_id')->constrained('pembayaran'); $t->foreignId('asuransi_pasien_id')->constrained('asuransi_pasien'); $t->decimal('nominal_diajukan', 12, 2); $t->decimal('nominal_disetujui', 12, 2)->default(0); $t->string('status_klaim')->default('DIAJUKAN'); $t->timestamps(); });
  }
  public function down(): void {
    foreach (['klaim_asuransi','pembayaran','detail_tagihan','tagihan','asuransi_pasien','asuransi','detail_resep','resep','stok_obat','obat','detail_tindakan','tindakan','detail_diagnosis','diagnosis','pembatalan_kunjungan','pemindahan_kunjungan','kunjungan','kehadiran_dokter','jadwal_praktik','dokter','pasien'] as $n) Schema::dropIfExists($n);
    Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'dokter_id']));
  }
};
