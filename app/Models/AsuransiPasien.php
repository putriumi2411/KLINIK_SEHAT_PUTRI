<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AsuransiPasien extends Model {
  protected $table = 'asuransi_pasien';
  protected $guarded = [];
  public function asuransi() { return $this->belongsTo(Asuransi::class, 'asuransi_id'); }
}
