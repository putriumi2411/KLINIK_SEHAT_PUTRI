<?php

namespace App\Http\Controllers;

use App\Models\Asuransi;
use App\Models\AsuransiPasien;
use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\KehadiranDokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AdminController extends Controller
{
    private function jadwalHariIni()
    {
        return JadwalPraktik::with('dokter', 'kehadiran')
            ->whereDate('tanggal', today())
            ->orderBy('jam_mulai')
            ->get();
    }

    public function dashboard()
    {
        $jadwal = $this->jadwalHariIni();
        $kunjungan = Kunjungan::with('pasien', 'jadwal.dokter')
            ->whereHas('jadwal', fn ($q) => $q->whereDate('tanggal', today()))
            ->latest()
            ->get();

        $jadwal->each(function ($item) use ($kunjungan) {
            $kunjunganDokter = $kunjungan->where('jadwal_id', $item->id);
            $item->setAttribute(
                'jumlah_antrean',
                $kunjunganDokter->whereIn('status', ['TERDAFTAR', 'DIPINDAHKAN'])->count()
            );
            $item->setAttribute('jumlah_selesai', $kunjunganDokter->where('status', 'SELESAI')->count());
        });

        return view('admin.dashboard', [
            'jadwal' => $jadwal,
            'kunjungan' => $kunjungan,
            'totalPasien' => Pasien::count(),
            'menunggu' => $kunjungan->whereIn('status', ['TERDAFTAR', 'DIPINDAHKAN'])->count(),
            'selesai' => $kunjungan->where('status', 'SELESAI')->count(),
            'dibatalkan' => $kunjungan->where('status', 'DIBATALKAN')->count(),
            'dokterHadir' => $jadwal->filter(fn ($j) => (optional($j->kehadiran)->status ?? 'HADIR') === 'HADIR')->count(),
        ]);
    }

    public function laporan(Request $request): View
    {
        $data = $this->dataLaporan($request);

        return view('admin.laporan', [
            'filters' => $data['filters'],
            'ringkasan' => $data['ringkasan'],
            'kunjungan' => $data['kunjungan']->paginate(15)->withQueryString(),
        ]);
    }

    private function dataLaporan(Request $request): array
    {
        $request->merge([
            'tanggal_mulai' => $request->input('tanggal_mulai') ?: today()->startOfMonth()->toDateString(),
            'tanggal_akhir' => $request->input('tanggal_akhir') ?: today()->toDateString(),
        ]);
        $filters = $request->validate([
            'tanggal_mulai' => 'required|date_format:Y-m-d',
            'tanggal_akhir' => 'required|date_format:Y-m-d|after_or_equal:tanggal_mulai',
        ]);

        $kunjunganQuery = Kunjungan::with(['pasien', 'jadwal.dokter', 'tagihan'])
            ->whereDate('created_at', '>=', $filters['tanggal_mulai'])
            ->whereDate('created_at', '<=', $filters['tanggal_akhir']);

        $ringkasan = [
            'totalKunjungan' => (clone $kunjunganQuery)->count(),
            'selesai' => (clone $kunjunganQuery)->where('status', 'SELESAI')->count(),
            'menunggu' => (clone $kunjunganQuery)->whereIn('status', ['TERDAFTAR', 'DIPINDAHKAN'])->count(),
            'dibatalkan' => (clone $kunjunganQuery)->where('status', 'DIBATALKAN')->count(),
            'totalTagihan' => Tagihan::whereHas('kunjungan', fn ($query) => $query
                ->whereDate('created_at', '>=', $filters['tanggal_mulai'])
                ->whereDate('created_at', '<=', $filters['tanggal_akhir']))
                ->sum('total_biaya'),
            'totalDibayar' => Pembayaran::query()
                ->join('tagihan', 'pembayaran.tagihan_id', '=', 'tagihan.id')
                ->join('kunjungan', 'tagihan.kunjungan_id', '=', 'kunjungan.id')
                ->where('pembayaran.status_pembayaran', 'LUNAS')
                ->whereDate('kunjungan.created_at', '>=', $filters['tanggal_mulai'])
                ->whereDate('kunjungan.created_at', '<=', $filters['tanggal_akhir'])
                ->sum('pembayaran.jumlah_dibayar'),
        ];

        return [
            'filters' => $filters,
            'ringkasan' => $ringkasan,
            'kunjungan' => $kunjunganQuery->latest(),
        ];
    }

    public function laporanPdf(Request $request)
    {
        $data = $this->dataLaporan($request);
        $data['kunjungan'] = $data['kunjungan']->get();
        $pdf = Pdf::loadView('admin.laporan-pdf', $data)->setPaper('A4', 'landscape');

        return $pdf->download(
            'laporan-klinik-'.$data['filters']['tanggal_mulai'].'-'.$data['filters']['tanggal_akhir'].'.pdf'
        );
    }

    public function laporanExcel(Request $request)
    {
        $data = $this->dataLaporan($request);
        $kunjungan = $data['kunjungan']->get();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Klinik');
        $sheet->setCellValue('A1', 'Laporan Klinik');
        $sheet->setCellValue('A2', 'Periode');
        $sheet->setCellValue('B2', $data['filters']['tanggal_mulai'].' s/d '.$data['filters']['tanggal_akhir']);
        $sheet->fromArray([
            ['Tanggal', 'No. Kunjungan', 'Pasien', 'Dokter', 'Status', 'Tagihan'],
        ], null, 'A4');

        $row = 5;
        foreach ($kunjungan as $item) {
            $sheet->fromArray([
                $item->created_at?->format('d/m/Y'),
                $item->nomor_kunjungan,
                $item->pasien->nama,
                $item->jadwal->dokter->nama_dokter,
                str_replace('_', ' ', $item->status),
                (float) ($item->tagihan?->total_biaya ?? 0),
            ], null, "A{$row}");
            $row++;
        }

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A4:F4')->getFont()->setBold(true);
        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = 'laporan-klinik-'.$data['filters']['tanggal_mulai'].'-'.$data['filters']['tanggal_akhir'].'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function riwayat(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:TERDAFTAR,DIPINDAHKAN,SELESAI,DIBATALKAN',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_akhir' => 'nullable|date|after_or_equal:tanggal_mulai',
        ]);
        $kataKunci = trim($filters['q'] ?? '');

        $kunjungan = Kunjungan::with([
            'pasien',
            'jadwal.dokter',
            'diagnosis.diagnosis',
            'tindakan.tindakan',
            'resep.detail.obat',
            'tagihan',
            'tagihan.details',
        ])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['tanggal_mulai'] ?? null, fn ($query, string $tanggal) => $query->whereDate('created_at', '>=', $tanggal))
            ->when($filters['tanggal_akhir'] ?? null, fn ($query, string $tanggal) => $query->whereDate('created_at', '<=', $tanggal))
            ->when($kataKunci !== '', function ($query) use ($kataKunci): void {
                $query->where(function ($query) use ($kataKunci): void {
                    $query->where('nomor_kunjungan', 'like', "%{$kataKunci}%")
                        ->orWhereHas('pasien', function ($pasien) use ($kataKunci): void {
                            $pasien->where('nama', 'like', "%{$kataKunci}%")
                                ->orWhere('nomor_identitas', 'like', "%{$kataKunci}%");
                        });
                });
            })
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.riwayat', [
            'filters' => $filters,
            'kataKunci' => $kataKunci,
            'kunjungan' => $kunjungan,
        ]);
    }

    public function obat(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
        ]);
        $kataKunci = trim($filters['q'] ?? '');

        return view('admin.obat', [
            'kataKunci' => $kataKunci,
            'obat' => Obat::with('stok')
                ->when($kataKunci !== '', fn ($query) => $query->where('nama_obat', 'like', "%{$kataKunci}%"))
                ->orderBy('nama_obat')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function simpanObat(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_obat' => 'required|string|max:255',
            'satuan' => 'required|string|max:255',
            'harga_satuan' => 'required|numeric|min:0|max:999999999.99',
            'jumlah_stok' => 'required|integer|min:0|max:2147483647',
        ]);

        DB::transaction(function () use ($data): void {
            $obat = Obat::create([
                'nama_obat' => $data['nama_obat'],
                'satuan' => $data['satuan'],
                'harga_satuan' => $data['harga_satuan'],
            ]);
            $obat->stok()->create(['jumlah_stok' => $data['jumlah_stok']]);
        });

        return back()->with('ok', 'Obat baru berhasil ditambahkan.');
    }

    public function ubahObat(Request $request, Obat $obat): RedirectResponse
    {
        $data = $request->validate([
            'nama_obat' => 'required|string|max:255',
            'satuan' => 'required|string|max:255',
            'harga_satuan' => 'required|numeric|min:0|max:999999999.99',
            'jumlah_stok' => 'required|integer|min:0|max:2147483647',
        ]);

        DB::transaction(function () use ($data, $obat): void {
            $obat->update([
                'nama_obat' => $data['nama_obat'],
                'satuan' => $data['satuan'],
                'harga_satuan' => $data['harga_satuan'],
            ]);
            $obat->stok()->updateOrCreate([], ['jumlah_stok' => $data['jumlah_stok']]);
        });

        return back()->with('ok', 'Data obat dan stok berhasil diperbarui.');
    }

    public function hapusObat(Obat $obat): RedirectResponse
    {
        if ($obat->detailResep()->exists()) {
            return back()->with('warn', 'Obat tidak dapat dihapus karena sudah tercatat pada resep.');
        }

        DB::transaction(function () use ($obat): void {
            $obat->stok()->delete();
            $obat->delete();
        });

        return back()->with('ok', 'Obat berhasil dihapus.');
    }

    public function pendaftaran(Request $r)
    {
        $kataKunci = trim((string) ($r->nik ?? ''));
        $pasien = null;
        $hasilCari = collect();

        if ($kataKunci !== '') {
            $pasien = Pasien::with('polis.asuransi')
                ->where('nomor_identitas', $kataKunci)
                ->first();

            if (! $pasien) {
                $hasilCari = Pasien::where('nama', 'like', "%{$kataKunci}%")
                    ->orWhere('nomor_identitas', 'like', "%{$kataKunci}%")
                    ->limit(8)
                    ->get();
            }
        }

        return view('admin.pendaftaran', [
            'nik' => $kataKunci,
            'pasien' => $pasien,
            'hasilCari' => $hasilCari,
            'semuaPasien' => Pasien::orderBy('nama')->get(),
            'pasienTerbaru' => Pasien::latest()->limit(5)->get(),
            'asuransi' => Asuransi::orderBy('nama_perusahaan')->get(),
            'jadwal' => $this->jadwalHariIni(),
            'kunjungan' => Kunjungan::with('pasien', 'jadwal.dokter')
                ->whereHas('jadwal', fn ($q) => $q->whereDate('tanggal', today()))
                ->latest()
                ->get(),
        ]);
    }

    public function formPasien()
    {
        return view('admin.pasien_baru');
    }

    public function simpanPasien(Request $r)
    {
        $data = $r->validate([
            'nomor_identitas' => 'required|unique:pasien,nomor_identitas',
            'nama' => 'required|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'alamat' => 'nullable|string|max:255',
            'no_telepon' => 'nullable|string|max:30',
        ]);

        $p = Pasien::create($data);

        return redirect('/admin/pendaftaran?nik='.urlencode($p->nomor_identitas))
            ->with('ok', 'Data pasien baru berhasil disimpan. Silakan pilih jadwal kunjungan.');
    }

    public function tambahPolis(Request $r, Pasien $pasien)
    {
        $v = $r->validate([
            'asuransi_id' => 'required|exists:asuransi,id',
            'nomor_polis' => 'required|string|max:100',
        ]);

        $jumlahAktif = $pasien->polis()->where('status_polis', 'AKTIF')->count();
        if ($jumlahAktif >= 2) {
            return back()->with('warn', 'Setiap pasien maksimal hanya dapat memiliki 2 polis asuransi aktif.');
        }

        $pasien->polis()->create([
            'asuransi_id' => $v['asuransi_id'],
            'nomor_polis' => $v['nomor_polis'],
            'status_polis' => 'AKTIF',
        ]);

        return back()->with('ok', 'Polis asuransi berhasil ditambahkan.');
    }

    public function togglePolis(AsuransiPasien $polis)
    {
        if ($polis->status_polis !== 'AKTIF') {
            $jumlahAktif = AsuransiPasien::where('pasien_id', $polis->pasien_id)
                ->where('status_polis', 'AKTIF')
                ->count();

            if ($jumlahAktif >= 2) {
                return back()->with('warn', 'Tidak dapat mengaktifkan karena pasien sudah memiliki 2 polis aktif.');
            }
            $polis->status_polis = 'AKTIF';
        } else {
            $polis->status_polis = 'NONAKTIF';
        }

        $polis->save();

        return back()->with('ok', 'Status polis asuransi diperbarui menjadi '.$polis->status_polis.'.');
    }

    public function daftar(Request $r)
    {
        $r->validate([
            'pasien_id' => 'required|exists:pasien,id',
            'jadwal_id' => 'required|exists:jadwal_praktik,id',
        ]);

        $j = JadwalPraktik::with('kehadiran')->findOrFail($r->jadwal_id);
        if (optional($j->kehadiran)->status === 'TIDAK_HADIR') {
            return back()->with('warn', 'Dokter pada jadwal tersebut tidak hadir, silakan pilih dokter lain.');
        }

        $k = Kunjungan::daftar((int) $r->pasien_id, $j);

        return redirect('/admin/pendaftaran')
            ->with('ok', 'Pendaftaran berhasil! Nomor kunjungan: '.$k->nomor_kunjungan);
    }

    public function batal(Request $r, Kunjungan $kunjungan)
    {
        abort_unless(in_array($kunjungan->status, ['TERDAFTAR', 'DIPINDAHKAN']), 403);

        $v = $r->validate(['alasan' => 'required|string|max:255']);
        $kunjungan->batalkan($v['alasan'], auth()->id());

        return back()->with('ok', 'Kunjungan '.$kunjungan->nomor_kunjungan.' berhasil dibatalkan.');
    }

    public function kehadiran()
    {
        return view('admin.kehadiran', [
            'jadwal' => $this->jadwalHariIni(),
            'menunggu' => Kunjungan::with('pasien')
                ->whereIn('status', ['TERDAFTAR', 'DIPINDAHKAN'])
                ->get()
                ->groupBy('jadwal_id'),
        ]);
    }

    public function ubahKehadiran(Request $r, JadwalPraktik $jadwal)
    {
        $r->validate([
            'status' => 'required|in:HADIR,TIDAK_HADIR',
            'keterangan' => 'nullable|string|max:255',
        ]);

        KehadiranDokter::updateOrCreate(
            ['jadwal_id' => $jadwal->id],
            [
                'status' => $r->status,
                'keterangan' => $r->keterangan,
                'petugas_id' => auth()->id(),
            ]
        );

        return back()->with(
            $r->status === 'TIDAK_HADIR' ? 'warn' : 'ok',
            $r->status === 'TIDAK_HADIR'
                ? 'Dokter ditandai TIDAK HADIR. Silakan pindahkan pasien yang menunggu ke dokter lain.'
                : 'Status kehadiran dokter diperbarui.'
        );
    }

    public function pindah(Request $r, Kunjungan $kunjungan)
    {
        $v = $r->validate([
            'jadwal_tujuan_id' => 'required|exists:jadwal_praktik,id',
            'alasan' => 'required|string|max:255',
        ]);

        $kunjungan->pindahkan(
            JadwalPraktik::findOrFail($v['jadwal_tujuan_id']),
            $v['alasan'],
            auth()->id()
        );

        return back()->with('ok', 'Pasien berhasil dipindahkan dan riwayat pemindahan tercatat.');
    }

    public function jadwal(Request $r)
    {
        $tanggal = $r->tanggal ?: today()->toDateString();

        return view('admin.jadwal', [
            'tanggal' => $tanggal,
            'dokter' => Dokter::orderBy('nama_dokter')->get(),
            'akunDokter' => User::where('role', 'dokter')->get()->keyBy('dokter_id'),
            'jadwalList' => JadwalPraktik::with('dokter', 'kehadiran')
                ->whereDate('tanggal', $tanggal)
                ->orderBy('jam_mulai')
                ->get(),
            'jumlahKunjungan' => Kunjungan::selectRaw('jadwal_id, count(*) as total')
                ->groupBy('jadwal_id')
                ->pluck('total', 'jadwal_id'),
        ]);
    }

    public function simpanDokter(Request $r)
    {
        $v = $r->validate([
            'nama_dokter' => 'required|string|max:255',
            'spesialisasi' => 'required|string|max:255',
            'no_telepon' => 'nullable|string|max:30',
            'tarif_pemeriksaan' => 'required|numeric|min:0',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $user = DB::transaction(function () use ($v) {
            $dokter = Dokter::create([
                'nama_dokter' => $v['nama_dokter'],
                'spesialisasi' => $v['spesialisasi'],
                'no_telepon' => $v['no_telepon'] ?? null,
                'tarif_pemeriksaan' => $v['tarif_pemeriksaan'],
            ]);

            $user = new User([
                'name' => $dokter->nama_dokter,
                'email' => $v['email'],
                'password' => Hash::make($v['password']),
            ]);
            $user->role = 'dokter';
            $user->dokter_id = $dokter->id;
            $user->save();

            return $user;
        });

        return back()->with('ok', 'Dokter baru dan akun login ('.$user->email.') berhasil dibuat.');
    }

    public function simpanJadwal(Request $r)
    {
        $v = $r->validate([
            'dokter_id' => 'required|exists:dokter,id',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);

        $bentrok = JadwalPraktik::where('dokter_id', $v['dokter_id'])
            ->whereDate('tanggal', $v['tanggal'])
            ->where('jam_mulai', '<', $v['jam_selesai'])
            ->where('jam_selesai', '>', $v['jam_mulai'])
            ->exists();

        if ($bentrok) {
            return back()->withInput()->with('warn', 'Jadwal dokter bertabrakan dengan jadwal lain pada tanggal tersebut.');
        }

        JadwalPraktik::create($v);

        return redirect('/admin/jadwal?tanggal='.$v['tanggal'])
            ->with('ok', 'Jadwal praktik dokter berhasil ditambahkan.');
    }

    public function hapusJadwal(JadwalPraktik $jadwal)
    {
        $terpakai = Kunjungan::where('jadwal_id', $jadwal->id)->exists();
        if ($terpakai) {
            return back()->with('warn', 'Jadwal tidak dapat dihapus karena sudah memiliki data kunjungan pasien.');
        }

        KehadiranDokter::where('jadwal_id', $jadwal->id)->delete();
        $jadwal->delete();

        return back()->with('ok', 'Jadwal praktik berhasil dihapus.');
    }
}
