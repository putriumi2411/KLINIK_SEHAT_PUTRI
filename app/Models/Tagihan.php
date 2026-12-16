<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Tagihan extends Model {
  protected $table = 'tagihan'; protected $guarded = [];
  public function kunjungan() { return $this->belongsTo(Kunjungan::class, 'kunjungan_id'); }
  public function details() { return $this->hasMany(DetailTagihan::class, 'tagihan_id'); }
  public function pembayaran() { return $this->hasMany(Pembayaran::class, 'tagihan_id'); }
  /** Membagi nominal yang disetujui asuransi ke tiap komponen biaya secara berurutan. Sisa = tanggungan pasien (BELUM_LUNAS). */
  public function catatDitanggungAsuransi(float $nominal): void {
    $sisa = $nominal;
    foreach ($this->details()->get() as $d) {
      $a = min($sisa, (float) $d->subtotal); $sisa -= $a; $p = $d->subtotal - $a;
      $d->update(['nominal_asuransi' => $a, 'nominal_pasien' => $p, 'status_pembayaran' => $p <= 0 ? 'LUNAS' : 'BELUM_LUNAS']);
    }
    $this->refreshStatus();
  }
  /** Klaim ditolak seluruhnya: semua komponen jadi BELUM_LUNAS */
  public function tetapkanBelumLunas(): void { $this->catatDitanggungAsuransi(0); }
  public function bayarTunai(?int $kasir): Pembayaran {
    $jumlah = 0;
    foreach ($this->details()->where('status_pembayaran', '!=', 'LUNAS')->get() as $d) { $jumlah += $d->nominal_pasien; $d->update(['status_pembayaran' => 'LUNAS']); }
    $p = $this->pembayaran()->create(['metode' => 'TUNAI', 'jumlah_dibayar' => $jumlah, 'status_pembayaran' => 'LUNAS', 'kasir_id' => $kasir]);
    $this->refreshStatus(); return $p;
  }
  public function refreshStatus(): void {
    $d = $this->details()->get();
    $this->update(['ditanggung_asuransi' => $d->sum('nominal_asuransi'), 'ditanggung_pasien' => $d->sum('nominal_pasien'),
      'status_tagihan' => $d->every(fn ($x) => $x->status_pembayaran === 'LUNAS') ? 'LUNAS' : 'BELUM_LUNAS']);
  }
  /** Transaksi hanya boleh ditutup jika semua komponen punya status pembayaran yang jelas */
  public function bisaDitutup(): bool {
    return $this->details()->exists() && !$this->details()->whereIn('status_pembayaran', ['BELUM_DIBAYAR', 'MENUNGGU_KLAIM'])->exists();
  }
  public function tutup(): void { $this->update(['status_tagihan' => 'DITUTUP']); }
}
