<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Resep extends Model
{
    protected $table = 'resep';

    protected $guarded = [];

    public function detail()
    {
        return $this->hasMany(DetailResep::class, 'resep_id');
    }

    public function kunjungan()
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }

    /**
     * Record the quantities handed to the patient and deduct only those units from inventory.
     *
     * @param  array<int|string, int>  $quantities
     */
    public function serahkanObat(array $quantities): void
    {
        DB::transaction(function () use ($quantities): void {
            $resep = self::query()->lockForUpdate()->findOrFail($this->id);
            $details = $resep->detail()->orderBy('id')->lockForUpdate()->get();
            $kunjungan = $resep->kunjungan()->lockForUpdate()->firstOrFail();
            $tagihan = $kunjungan->tagihan()->lockForUpdate()->first();

            if ($tagihan && ($tagihan->status_tagihan !== 'DRAFT' || $tagihan->pembayaran()->exists())) {
                throw ValidationException::withMessages([
                    'jumlah_diserahkan' => 'Obat tidak dapat diserahkan karena pembayaran tagihan sudah dimulai.',
                ]);
            }

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'jumlah_diserahkan' => 'Resep ini belum memiliki rincian obat.',
                ]);
            }

            $detailIds = $details->modelKeys();
            $requestedIds = array_map('intval', array_keys($quantities));
            $unknownIds = array_diff($requestedIds, $detailIds);

            if ($unknownIds !== []) {
                throw ValidationException::withMessages([
                    'jumlah_diserahkan' => 'Rincian obat yang dipilih tidak sesuai dengan resep.',
                ]);
            }

            $quantities = array_map('intval', $quantities);
            if (! collect($quantities)->contains(fn (int $quantity): bool => $quantity > 0)) {
                throw ValidationException::withMessages([
                    'jumlah_diserahkan' => 'Masukkan jumlah obat yang akan diserahkan.',
                ]);
            }

            $selectedDetails = $details
                ->filter(fn (DetailResep $detail): bool => ($quantities[$detail->id] ?? 0) > 0);

            foreach ($selectedDetails as $detail) {
                $remaining = $detail->jumlah - $detail->jumlah_ditebus;
                $quantity = $quantities[$detail->id];

                if ($quantity > $remaining) {
                    throw ValidationException::withMessages([
                        "jumlah_diserahkan.{$detail->id}" => "Jumlah penyerahan melebihi sisa resep ({$remaining}).",
                    ]);
                }
            }

            $stocks = StokObat::query()
                ->whereIn('obat_id', $selectedDetails->pluck('obat_id')->unique())
                ->orderBy('obat_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('obat_id');

            foreach ($selectedDetails as $detail) {
                $quantity = $quantities[$detail->id];
                $stock = $stocks->get($detail->obat_id);
                $available = (int) ($stock?->jumlah_stok ?? 0);

                if ($quantity > $available) {
                    throw ValidationException::withMessages([
                        "jumlah_diserahkan.{$detail->id}" => "Stok tersedia {$available}; kurangi jumlah penyerahan.",
                    ]);
                }

                if ($stock) {
                    $stock->decrement('jumlah_stok', $quantity);
                }

                $jumlahDitebus = $detail->jumlah_ditebus + $quantity;
                $detail->update([
                    'jumlah_ditebus' => $jumlahDitebus,
                    'status_penebusan' => $jumlahDitebus === $detail->jumlah
                        ? 'DITEBUS'
                        : 'SEBAGIAN_DITEBUS',
                ]);
            }

            $totalDetail = $details->count();
            $detailSelesai = $resep->detail()->where('status_penebusan', 'DITEBUS')->count();
            $jumlahDitebus = $resep->detail()->sum('jumlah_ditebus');

            $resep->update([
                'status_resep' => $detailSelesai === $totalDetail
                    ? 'DITEBUS'
                    : ($jumlahDitebus > 0 ? 'SEBAGIAN_DITEBUS' : 'BELUM_DITEBUS'),
            ]);

            if ($tagihan) {
                $kunjungan->hitungBiaya();
            }
        });
    }
}
