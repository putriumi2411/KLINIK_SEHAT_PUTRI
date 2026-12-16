<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pembayaran extends Model {
  protected $table = 'pembayaran';
  protected $guarded = [];
  public function klaim() { return $this->hasMany(KlaimAsuransi::class, 'pembayaran_id'); }
}
