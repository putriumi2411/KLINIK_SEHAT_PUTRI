<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Obat extends Model
{
    protected $table = 'obat';

    protected $guarded = [];

    public function stok()
    {
        return $this->hasOne(StokObat::class, 'obat_id');
    }

    public function detailResep()
    {
        return $this->hasMany(DetailResep::class, 'obat_id');
    }
}
