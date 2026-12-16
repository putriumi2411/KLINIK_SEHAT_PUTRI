<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DetailTindakan extends Model {
  protected $table = 'detail_tindakan';
  protected $guarded = [];
  public function tindakan() { return $this->belongsTo(Tindakan::class, 'tindakan_id'); }
}
