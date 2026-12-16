<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DetailResep extends Model {
  protected $table = 'detail_resep';
  protected $guarded = [];
  public function obat() { return $this->belongsTo(Obat::class, 'obat_id'); }
}
