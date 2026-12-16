<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class KehadiranDokter extends Model {
  protected $table = 'kehadiran_dokter';
  protected $guarded = [];
  public function jadwal() { return $this->belongsTo(JadwalPraktik::class, 'jadwal_id'); }
}
