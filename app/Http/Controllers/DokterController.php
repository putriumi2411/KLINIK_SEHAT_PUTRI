<?php

namespace App\Http\Controllers;

use App\Models\DetailDiagnosis;
use App\Models\Diagnosis;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Tindakan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DokterController extends Controller
{
    private function milik(Kunjungan $k)
    {
        abort_unless($k->jadwal->dokter_id == auth()->user()->dokter_id, 403);
    }

    public function index()
    {
        return view('dokter.index', [
            'dokter' => Dokter::find(auth()->user()->dokter_id),
            'antrian' => Kunjungan::with('pasien', 'jadwal')
                ->whereIn('status', ['TERDAFTAR', 'DIPINDAHKAN'])
                ->whereHas('jadwal', fn ($q) => $q->where('dokter_id', auth()->user()->dokter_id))
                ->get(),
        ]);
    }

    public function periksa(Kunjungan $kunjungan)
    {
        $this->milik($kunjungan);
        abort_unless(in_array($kunjungan->status, ['TERDAFTAR', 'DIPINDAHKAN']), 403);

        return view('dokter.periksa', [
            'k' => $kunjungan->load('pasien'),
            'diagnosis' => Diagnosis::orderBy('kode_diagnosis')->get(),
            'diagnosisTerpilih' => $kunjungan->diagnosis()
                ->where('status_diagnosis', 'AKTIF')
                ->pluck('diagnosis_id')
                ->all(),
            'tindakan' => Tindakan::orderBy('nama_tindakan')->get(),
            'obat' => Obat::with('stok')->orderBy('nama_obat')->get(),
        ]);
    }

    public function tambahDiagnosis(Request $r, Kunjungan $kunjungan)
    {
        $this->milik($kunjungan);
        abort_unless(in_array($kunjungan->status, ['TERDAFTAR', 'DIPINDAHKAN']), 403);

        $data = $r->validate([
            'kode_diagnosis' => ['required', 'string', 'max:10', 'regex:/^[A-Z][A-Z0-9]{2}(?:\.[A-Z0-9]{1,4})?$/i'],
            'nama_diagnosis' => 'required|string|max:255',
        ]);

        $ditambahkan = DB::transaction(function () use ($data, $kunjungan) {
            $kunjungan = Kunjungan::whereKey($kunjungan->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($kunjungan->status, ['TERDAFTAR', 'DIPINDAHKAN']), 403);
            abort_if($kunjungan->tagihan()->exists(), 403);

            $diagnosis = Diagnosis::firstOrCreate(
                ['kode_diagnosis' => strtoupper($data['kode_diagnosis'])],
                ['nama_diagnosis' => $data['nama_diagnosis']]
            );

            $sudahTercatat = $kunjungan->diagnosis()
                ->where('diagnosis_id', $diagnosis->id)
                ->where('status_diagnosis', 'AKTIF')
                ->exists();

            if ($sudahTercatat) {
                return false;
            }

            $kunjungan->diagnosis()->create(['diagnosis_id' => $diagnosis->id]);

            return true;
        });

        return $ditambahkan
            ? back()->with('ok', 'Diagnosis ditambahkan ke katalog dan kunjungan.')
            : back()->with('warn', 'Diagnosis ini sudah tercatat pada kunjungan.');
    }

    public function simpan(Request $r, Kunjungan $kunjungan)
    {
        $this->milik($kunjungan);
        abort_unless(in_array($kunjungan->status, ['TERDAFTAR', 'DIPINDAHKAN']), 403);

        $data = $r->validate([
            'keluhan' => 'nullable|string|max:5000',
            'hasil_pemeriksaan' => 'nullable|string|max:5000',
            'catatan_tambahan' => 'nullable|string|max:5000',
            'diagnosis' => 'nullable|array|max:20',
            'diagnosis.*' => 'required|integer|distinct|exists:diagnosis,id',
            'tindakan' => 'nullable|array|max:100',
            'tindakan.*' => 'required|integer|min:0|max:1000',
            'resep' => 'nullable|array|max:100',
            'resep.*' => 'array',
            'resep.*.obat_id' => 'nullable|integer|exists:obat,id',
            'resep.*.jumlah' => 'nullable|integer|min:1|max:1000',
            'resep.*.aturan' => 'nullable|string|max:255',
        ]);

        foreach ($data['resep'] ?? [] as $index => $baris) {
            if (! empty($baris['obat_id']) && empty($baris['jumlah'])) {
                throw ValidationException::withMessages([
                    "resep.{$index}.jumlah" => 'Jumlah obat wajib diisi untuk setiap obat yang dipilih.',
                ]);
            }
        }

        $tindakanIds = array_keys($data['tindakan'] ?? []);
        if (Tindakan::whereIn('id', $tindakanIds)->count() !== count($tindakanIds)) {
            throw ValidationException::withMessages([
                'tindakan' => 'Pilih tindakan yang tersedia pada katalog.',
            ]);
        }

        $peringatan = [];

        DB::transaction(function () use ($data, $kunjungan, &$peringatan) {
            $kunjungan = Kunjungan::whereKey($kunjungan->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($kunjungan->status, ['TERDAFTAR', 'DIPINDAHKAN']), 403);
            abort_if($kunjungan->tagihan()->exists(), 403);

            $kunjungan->update([
                'keluhan' => $data['keluhan'] ?? null,
                'hasil_pemeriksaan' => $data['hasil_pemeriksaan'] ?? null,
                'catatan_tambahan' => $data['catatan_tambahan'] ?? null,
            ]);

            foreach ($data['diagnosis'] ?? [] as $id) {
                $sudahTercatat = $kunjungan->diagnosis()
                    ->where('diagnosis_id', $id)
                    ->where('status_diagnosis', 'AKTIF')
                    ->exists();

                if (! $sudahTercatat) {
                    $kunjungan->diagnosis()->create(['diagnosis_id' => $id]);
                }
            }

            foreach ($data['tindakan'] ?? [] as $id => $qty) {
                if ((int) $qty > 0) {
                    $tindakan = Tindakan::findOrFail($id);
                    $kunjungan->tindakan()->create([
                        'tindakan_id' => $id,
                        'jumlah' => $qty,
                        'biaya_saat_dilakukan' => $tindakan->biaya_standar,
                    ]);
                }
            }

            $baris = collect($data['resep'] ?? [])->filter(
                fn ($x) => ! empty($x['obat_id']) && (int) ($x['jumlah'] ?? 0) > 0
            );

            if ($baris->isNotEmpty()) {
                $resep = $kunjungan->resep()->create([]);
                foreach ($baris as $x) {
                    $o = Obat::with('stok')->findOrFail($x['obat_id']);
                    $ada = optional($o->stok)->jumlah_stok >= (int) $x['jumlah'];
                    if (! $ada) {
                        $peringatan[] = $o->nama_obat;
                    }
                    $resep->detail()->create([
                        'obat_id' => $o->id,
                        'jumlah' => $x['jumlah'],
                        'aturan_penggunaan' => $x['aturan'] ?: '-',
                        'harga_saat_diresepkan' => $o->harga_satuan,
                        'stok_tersedia' => $ada,
                    ]);
                }
            }

            $kunjungan->update(['status' => 'SELESAI']);
            $kunjungan->fresh()->hitungBiaya();
        });

        $res = redirect('/dokter')->with('ok', 'Pemeriksaan tersimpan, biaya sudah dihitung.');

        return $peringatan
            ? $res->with('warn', 'Stok tidak tersedia: '.implode(', ', $peringatan).'. Resep tetap tersimpan.')
            : $res;
    }

    public function riwayat(Request $r)
    {
        $tanggal = $r->tanggal;

        return view('dokter.riwayat', [
            'tanggal' => $tanggal,
            'diagnosis' => Diagnosis::all(),
            'riwayat' => Kunjungan::with([
                'pasien',
                'jadwal',
                'diagnosis.diagnosis',
                'tindakan.tindakan',
                'resep.detail.obat',
                'tagihan',
            ])
                ->where('status', 'SELESAI')
                ->whereHas('jadwal', fn ($q) => $q->where('dokter_id', auth()->user()->dokter_id))
                ->when($tanggal, fn ($q) => $q->whereDate('created_at', $tanggal))
                ->latest()
                ->get(),
        ]);
    }

    public function revisi(Request $r, DetailDiagnosis $detail)
    {
        $this->milik($detail->kunjungan);
        abort_if($detail->status_diagnosis !== 'AKTIF', 403);

        $v = $r->validate([
            'diagnosis_id' => 'required|exists:diagnosis,id',
            'alasan' => 'required',
        ]);

        $detail->revisi((int) $v['diagnosis_id'], $v['alasan']);
        $msg = 'Diagnosis direvisi. Diagnosis lama tetap tersimpan sebagai riwayat.';

        return back()->with(
            'ok',
            $detail->kunjungan->tagihan ? $msg.' Tagihan sudah dibuat sebelumnya dan tidak berubah.' : $msg
        );
    }
}
