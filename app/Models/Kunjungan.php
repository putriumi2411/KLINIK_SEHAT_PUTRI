<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Kunjungan extends Model
{
    const BIAYA_PENDAFTARAN = 25000;

    protected $table = 'kunjungan';

    protected $guarded = [];

    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }

    public function jadwal()
    {
        return $this->belongsTo(JadwalPraktik::class, 'jadwal_id');
    }

    public function diagnosis()
    {
        return $this->hasMany(DetailDiagnosis::class, 'kunjungan_id');
    }

    public function tindakan()
    {
        return $this->hasMany(DetailTindakan::class, 'kunjungan_id');
    }

    public function resep()
    {
        return $this->hasOne(Resep::class, 'kunjungan_id');
    }

    public function tagihan()
    {
        return $this->hasOne(Tagihan::class, 'kunjungan_id');
    }

    public function pemindahan()
    {
        return $this->hasMany(PemindahanKunjungan::class, 'kunjungan_id');
    }

    public static function daftar(int $pasienId, JadwalPraktik $j): self
    {
        $tanggalDaftar = now()->format('ymd');

        return DB::transaction(function () use ($pasienId, $j, $tanggalDaftar): self {
            $kunjungan = static::create([
                'pasien_id' => $pasienId,
                'jadwal_id' => $j->id,
                'nomor_kunjungan' => (string) Str::uuid(),
                'biaya_pendaftaran' => self::BIAYA_PENDAFTARAN,
            ]);

            $kunjungan->update([
                'nomor_kunjungan' => 'P'.$tanggalDaftar.'-'.str_pad((string) $kunjungan->id, 8, '0', STR_PAD_LEFT),
            ]);

            return $kunjungan;
        });
    }

    public function pindahkan(JadwalPraktik $tujuan, string $alasan, ?int $petugas): void
    {
        PemindahanKunjungan::create(['kunjungan_id' => $this->id, 'jadwal_asal_id' => $this->jadwal_id, 'jadwal_tujuan_id' => $tujuan->id, 'alasan' => $alasan, 'petugas_id' => $petugas]);
        $this->update(['jadwal_id' => $tujuan->id, 'status' => 'DIPINDAHKAN']);
    }

    public function batalkan(string $alasan, ?int $petugas): void
    {
        PembatalanKunjungan::create(['kunjungan_id' => $this->id, 'alasan' => $alasan, 'petugas_id' => $petugas]);
        $this->update(['status' => 'DIBATALKAN']);
    }

    /** Menghitung biaya pendaftaran, pemeriksaan, tindakan, dan obat yang sudah diserahkan. */
    public function hitungBiaya(): Tagihan
    {
        $t = $this->tagihan ?? $this->tagihan()->create([]);
        $t->details()->delete();
        $d = $this->jadwal->dokter;
        $rows = [['PENDAFTARAN', 'Biaya pendaftaran', 1, $this->biaya_pendaftaran], ['PEMERIKSAAN', 'Pemeriksaan '.$d->nama_dokter, 1, $d->tarif_pemeriksaan]];
        foreach ($this->tindakan()->with('tindakan')->get() as $x) {
            $rows[] = ['TINDAKAN', $x->tindakan->nama_tindakan, $x->jumlah, $x->biaya_saat_dilakukan];
        }
        if ($this->resep) {
            foreach ($this->resep->detail()->with('obat')->where('jumlah_ditebus', '>', 0)->get() as $x) {
                $rows[] = ['OBAT', $x->obat->nama_obat, $x->jumlah_ditebus, $x->harga_saat_diresepkan];
            }
        }
        foreach ($rows as [$j, $ds, $q, $h]) {
            $t->details()->create(['jenis_biaya' => $j, 'deskripsi' => $ds, 'jumlah' => $q, 'harga_satuan' => $h, 'subtotal' => $q * $h, 'nominal_pasien' => $q * $h]);
        }
        $total = $t->details()->sum('subtotal');
        $t->update(['total_biaya' => $total, 'ditanggung_asuransi' => 0, 'ditanggung_pasien' => $total, 'status_tagihan' => 'DRAFT']);

        return $t;
    }
}
