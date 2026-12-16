<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DetailDiagnosis extends Model {
  protected $table = 'detail_diagnosis';
  protected $guarded = [];

  public function diagnosis() { return $this->belongsTo(Diagnosis::class, 'diagnosis_id'); }
  public function kunjungan() { return $this->belongsTo(Kunjungan::class, 'kunjungan_id'); }

  /** Diagnosis lama ditandai DIREVISI (tetap tersimpan sebagai riwayat), lalu dibuat diagnosis baru yang AKTIF. */
  public function revisi(int $diagnosisBaruId, string $alasan): self {
    $this->update(['status_diagnosis' => 'DIREVISI', 'alasan_revisi' => $alasan]);
    return static::create(['kunjungan_id' => $this->kunjungan_id, 'diagnosis_id' => $diagnosisBaruId]);
  }
}