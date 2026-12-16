<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PemindahanKunjungan extends Model {
  protected $table = 'pemindahan_kunjungan';
  protected $guarded = [];
  public function asal() { return $this->belongsTo(JadwalPraktik::class, 'jadwal_asal_id'); }
  public function tujuan() { return $this->belongsTo(JadwalPraktik::class, 'jadwal_tujuan_id'); }
}
