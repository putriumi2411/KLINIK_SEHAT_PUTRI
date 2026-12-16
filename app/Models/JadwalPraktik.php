<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class JadwalPraktik extends Model {
  protected $table = 'jadwal_praktik';
  protected $guarded = [];
  public function dokter() { return $this->belongsTo(Dokter::class, 'dokter_id'); }
  public function kehadiran() { return $this->hasOne(KehadiranDokter::class, 'jadwal_id'); }
  public function kunjungan() { return $this->hasMany(Kunjungan::class, 'jadwal_id'); }
}
