<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pasien extends Model {
  protected $table = 'pasien';
  protected $guarded = [];
  public function kunjungan() { return $this->hasMany(Kunjungan::class, 'pasien_id'); }
  public function polis() { return $this->hasMany(AsuransiPasien::class, 'pasien_id'); }
}
