<?php

namespace App\Http\Controllers;

use App\Models\AsuransiPasien;
use App\Models\Resep;
use App\Models\Tagihan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => 'nullable|in:DRAFT,BELUM_LUNAS,LUNAS,DITUTUP',
            'q' => 'nullable|string|max:100',
        ]);
        $kataKunci = trim($filters['q'] ?? '');

        return view('kasir.index', [
            'status' => $filters['status'] ?? '',
            'kataKunci' => $kataKunci,
            'tagihan' => Tagihan::with('kunjungan.pasien')
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status_tagihan', $status))
                ->when($kataKunci !== '', function (Builder $query) use ($kataKunci): void {
                    $query->whereHas('kunjungan', function (Builder $kunjungan) use ($kataKunci): void {
                        $kunjungan->where('nomor_kunjungan', 'like', "%{$kataKunci}%")
                            ->orWhereHas('pasien', function (Builder $pasien) use ($kataKunci): void {
                                $pasien->where('nama', 'like', "%{$kataKunci}%")
                                    ->orWhere('nomor_identitas', 'like', "%{$kataKunci}%");
                            });
                    });
                })
                ->latest()
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function penebusan(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
        ]);
        $kataKunci = trim($filters['q'] ?? '');

        return view('kasir.penebusan', [
            'kataKunci' => $kataKunci,
            'resep' => Resep::with([
                'detail.obat.stok',
                'kunjungan.pasien',
                'kunjungan.jadwal.dokter',
                'kunjungan.tagihan.pembayaran',
            ])
                ->whereHas('detail', fn (Builder $query) => $query->whereColumn('jumlah_ditebus', '<', 'jumlah'))
                ->when($kataKunci !== '', function (Builder $query) use ($kataKunci): void {
                    $query->where(function (Builder $query) use ($kataKunci): void {
                        $query->whereHas('kunjungan', function (Builder $kunjungan) use ($kataKunci): void {
                            $kunjungan->where('nomor_kunjungan', 'like', "%{$kataKunci}%")
                                ->orWhereHas('pasien', function (Builder $pasien) use ($kataKunci): void {
                                    $pasien->where('nama', 'like', "%{$kataKunci}%")
                                        ->orWhere('nomor_identitas', 'like', "%{$kataKunci}%");
                                });
                        })->orWhereHas('detail.obat', fn (Builder $obat) => $obat->where('nama_obat', 'like', "%{$kataKunci}%"));
                    });
                })
                ->latest()
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function riwayat(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
        ]);
        $kataKunci = trim($filters['q'] ?? '');

        return view('kasir.riwayat', [
            'kataKunci' => $kataKunci,
            'tagihan' => Tagihan::with('kunjungan.pasien', 'pembayaran')
                ->whereIn('status_tagihan', ['LUNAS', 'DITUTUP'])
                ->when($kataKunci !== '', function (Builder $query) use ($kataKunci): void {
                    $query->whereHas('kunjungan', function (Builder $kunjungan) use ($kataKunci): void {
                        $kunjungan->where('nomor_kunjungan', 'like', "%{$kataKunci}%")
                            ->orWhereHas('pasien', function (Builder $pasien) use ($kataKunci): void {
                                $pasien->where('nama', 'like', "%{$kataKunci}%")
                                    ->orWhere('nomor_identitas', 'like', "%{$kataKunci}%");
                            });
                    });
                })
                ->latest()
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function show(Tagihan $tagihan)
    {
        $tagihan->load(
            'details',
            'kunjungan.pasien.polis.asuransi',
            'kunjungan.resep.detail.obat.stok',
            'pembayaran.klaim'
        );

        return view('kasir.show', ['t' => $tagihan]);
    }

    public function struk(Tagihan $tagihan)
    {
        abort_unless(in_array($tagihan->status_tagihan, ['LUNAS', 'DITUTUP']), 403);

        $tagihan->load(
            'details',
            'kunjungan.pasien',
            'kunjungan.jadwal.dokter',
            'pembayaran.klaim'
        );

        return view('kasir.struk', ['t' => $tagihan]);
    }

    public function asuransi(Request $r, Tagihan $tagihan)
    {
        $data = $r->validate([
            'polis' => 'required|array|max:2',
            'polis.*' => 'required|array',
            'polis.*.pakai' => 'nullable|boolean',
        ]);
        $dipilih = collect($data['polis'])
            ->filter(fn ($polis) => ! empty($polis['pakai']))
            ->all();

        if (! $dipilih) {
            return back()->with('warn', 'Pilih minimal satu polis asuransi.');
        }

        $polisAktif = AsuransiPasien::whereIn('id', array_keys($dipilih))
            ->where('pasien_id', $tagihan->kunjungan->pasien_id)
            ->where('status_polis', 'AKTIF')
            ->pluck('id')
            ->all();

        if (count($polisAktif) !== count($dipilih)) {
            return back()->with('warn', 'Polis yang dipilih tidak aktif atau bukan milik pasien pada tagihan ini.');
        }

        $dicatat = DB::transaction(function () use ($dipilih, $tagihan) {
            $terkunci = Tagihan::whereKey($tagihan->id)->lockForUpdate()->firstOrFail();
            abort_if($terkunci->status_tagihan === 'DITUTUP', 403);

            if ($terkunci->pembayaran()->where('metode', 'ASURANSI')->exists()) {
                return false;
            }

            $pembayaran = $terkunci->pembayaran()->create([
                'metode' => 'ASURANSI',
                'status_pembayaran' => 'MENUNGGU_KLAIM',
                'kasir_id' => auth()->id(),
            ]);
            $total = (float) $terkunci->total_biaya;
            $disetujui = 0.0;

            foreach ($dipilih as $id => $klaim) {
                $polis = AsuransiPasien::with('asuransi')->findOrFail($id);
                $sisa = max(0, $total - $disetujui);
                $persentase = min(100, max(0, (float) $polis->asuransi->persentase_tanggungan));
                $nominal = round(min($sisa, $sisa * $persentase / 100), 2);
                $status = $nominal >= $sisa && $nominal > 0
                    ? 'DISETUJUI_PENUH'
                    : ($nominal > 0 ? 'DISETUJUI_SEBAGIAN' : 'DITOLAK');

                $pembayaran->klaim()->create([
                    'asuransi_pasien_id' => $id,
                    'nominal_diajukan' => $sisa,
                    'nominal_disetujui' => $nominal,
                    'status_klaim' => $status,
                ]);
                $disetujui += $nominal;
            }

            $disetujui > 0
                ? $terkunci->catatDitanggungAsuransi($disetujui)
                : $terkunci->tetapkanBelumLunas();

            $pembayaran->update([
                'jumlah_dibayar' => $disetujui,
                'status_pembayaran' => $disetujui > 0 ? 'LUNAS' : 'BELUM_LUNAS',
            ]);

            return true;
        });

        if (! $dicatat) {
            return back()->with('warn', 'Hasil klaim untuk tagihan ini sudah pernah dicatat.');
        }

        return back()->with('ok', 'Hasil klaim asuransi berhasil dicatat.');
    }

    public function tunai(Tagihan $tagihan)
    {
        $dibayar = DB::transaction(function () use ($tagihan) {
            $terkunci = Tagihan::whereKey($tagihan->id)->lockForUpdate()->firstOrFail();
            abort_if($terkunci->status_tagihan === 'DITUTUP', 403);

            if (! $terkunci->details()->where('status_pembayaran', '!=', 'LUNAS')->exists()) {
                return false;
            }

            $terkunci->bayarTunai(auth()->id());

            return true;
        });

        return $dibayar
            ? redirect()->route('kasir.struk', $tagihan)
            : back()->with('warn', 'Semua komponen sudah lunas.');
    }

    public function serahkan(Request $request, Resep $resep)
    {
        $data = $request->validate([
            'jumlah_diserahkan' => 'required|array|min:1|max:100',
            'jumlah_diserahkan.*' => 'required|integer|min:0|max:1000000',
        ]);

        $resep->serahkanObat($data['jumlah_diserahkan']);

        return back()->with('ok', 'Penyerahan obat tersimpan dan stok diperbarui sesuai jumlah yang diberikan.');
    }

    public function tutup(Tagihan $tagihan)
    {
        $ditutup = DB::transaction(function () use ($tagihan) {
            $terkunci = Tagihan::whereKey($tagihan->id)->lockForUpdate()->firstOrFail();

            if (! $terkunci->bisaDitutup()) {
                return false;
            }

            $terkunci->tutup();

            return true;
        });

        return $ditutup
            ? redirect('/kasir')->with('ok', 'Transaksi ditutup.')
            : back()->with('warn', 'Belum bisa ditutup: masih ada biaya tanpa status pembayaran yang jelas.');
    }
}
