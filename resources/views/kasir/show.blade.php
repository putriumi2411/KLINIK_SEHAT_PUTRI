@extends('layout')@section('title','Detail Tagihan')@section('content')
@php
  $rp = fn ($x) => 'Rp ' . number_format($x, 0, ',', '.');
  $wb = ['BELUM_DIBAYAR'=>'secondary','MENUNGGU_KLAIM'=>'info','BELUM_LUNAS'=>'danger','LUNAS'=>'success'];
  $wk = ['DIAJUKAN'=>'info','DISETUJUI_PENUH'=>'success','DISETUJUI_SEBAGIAN'=>'warning','DITOLAK'=>'danger'];
  $tutup = $t->status_tagihan == 'DITUTUP'; $resep = $t->kunjungan->resep; $pasien = $t->kunjungan->pasien;
  $bolehSerahkanObat = $t->status_tagihan === 'DRAFT' && $t->pembayaran->isEmpty();
@endphp
<div class="card mb-3"><div class="card-body p-4 d-flex flex-wrap align-items-center gap-3">
  <div class="mini-av" style="width:56px;height:56px;font-size:1.3rem">{{ strtoupper(mb_substr($pasien->nama,0,1)) }}</div>
  <div class="flex-grow-1"><h5 class="fw-bold mb-0" style="color:var(--ink)">{{ $pasien->nama }}</h5><div class="small text-muted">{{ $t->kunjungan->nomor_kunjungan }} · NIK {{ $pasien->nomor_identitas }}</div></div>
  <span class="badge fs-6 bg-primary-subtle text-primary-emphasis">{{ str_replace('_',' ',$t->status_tagihan) }}</span>
  @if(in_array($t->status_tagihan, ['LUNAS', 'DITUTUP']))
    <a href="{{ route('kasir.struk', $t) }}" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i> Cetak Struk</a>
  @endif
  <a href="/kasir" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
</div></div>

<div class="row g-3 mb-3">
@foreach([['Total biaya',$t->total_biaya,'bi-cash-stack','blue'],['Ditanggung asuransi',$t->ditanggung_asuransi,'bi-shield-check','green'],['Ditanggung pasien',$t->ditanggung_pasien,'bi-person-fill','amber']] as [$l,$v,$i,$tone])
  <div class="col-md-4"><div class="card stat h-100 tone-{{ $tone }}"><div class="card-body d-flex align-items-center gap-3">
    <div class="stat-ico"><i class="bi {{ $i }}"></i></div><div><div class="fs-4 fw-bold lh-1 mb-1" style="color:var(--ink)">{{ $rp($v) }}</div><div class="small text-muted">{{ $l }}</div></div>
  </div></div></div>
@endforeach
</div>

<div class="card mb-3"><div class="card-body p-4">
  <h6 class="fw-bold mb-3" style="color:var(--ink)">Rincian biaya</h6>
  <div class="table-responsive"><table class="table align-middle m-0"><tr><th>Jenis</th><th>Deskripsi</th><th class="text-end">Subtotal</th><th class="text-end">Asuransi</th><th class="text-end">Pasien</th><th>Status</th></tr>
  @foreach($t->details as $d)<tr>
    <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ $d->jenis_biaya }}</span></td>
    <td>{{ $d->deskripsi }} <span class="text-muted">× {{ $d->jumlah }}</span></td>
    <td class="text-end">{{ $rp($d->subtotal) }}</td><td class="text-end">{{ $rp($d->nominal_asuransi) }}</td><td class="text-end">{{ $rp($d->nominal_pasien) }}</td>
    <td><span class="badge bg-{{ $wb[$d->status_pembayaran] ?? 'secondary' }}-subtle text-{{ $wb[$d->status_pembayaran] ?? 'secondary' }}-emphasis">{{ str_replace('_',' ',$d->status_pembayaran) }}</span></td></tr>@endforeach
  <tr><td colspan="2" class="fw-bold">Total</td><td class="text-end fw-bold">{{ $rp($t->total_biaya) }}</td><td class="text-end fw-bold">{{ $rp($t->ditanggung_asuransi) }}</td><td class="text-end fw-bold">{{ $rp($t->ditanggung_pasien) }}</td><td></td></tr>
  </table></div>
</div></div>

<div class="row g-3 mb-3">
<div class="col-lg-7">
@if(!$tutup)
  <div class="card mb-3"><div class="card-body p-4">
    <h6 class="fw-bold mb-1" style="color:var(--ink)"><i class="bi bi-shield-check text-primary me-1"></i> Pembayaran asuransi</h6>
    <div class="small text-muted mb-3">Centang polis yang dipakai (maksimal 2). Nominal tanggungan dihitung otomatis dari persentase polis.</div>
    <form method="post" action="/kasir/{{ $t->id }}/asuransi">@csrf
    @forelse($pasien->polis->where('status_polis', 'AKTIF') as $p)
      <div class="polis p-3 rounded-3 mb-2" style="background:#f3f9fe;border:1px solid var(--line)"><div class="row g-2 align-items-center">
        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="pl{{ $p->id }}" name="polis[{{ $p->id }}][pakai]" value="1">
          <label class="form-check-label" for="pl{{ $p->id }}"><b>{{ $p->asuransi->nama_perusahaan }}</b><br><span class="small text-muted">Polis {{ $p->nomor_polis }}</span></label></div></div>
        <div class="col-md-8">
          <span class="badge bg-success-subtle text-success-emphasis">
            Menanggung otomatis {{ number_format($p->asuransi->persentase_tanggungan, 0) }}%
          </span>
        </div>
      </div></div>
    @empty<div class="text-muted text-center py-3"><i class="bi bi-shield-x fs-2 d-block mb-1"></i>Pasien tidak punya polis asuransi.</div>@endforelse
    @if($pasien->polis->where('status_polis', 'AKTIF')->isNotEmpty())<button class="btn btn-primary mt-2"><i class="bi bi-check2-circle"></i> Catat hasil klaim</button>@endif
    </form>
  </div></div>
@endif
@if($resep)
  <div class="card"><div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center mb-3"><h6 class="fw-bold m-0" style="color:var(--ink)"><i class="bi bi-capsule text-primary me-1"></i> Resep obat</h6>
      <span class="badge bg-{{ $resep->status_resep=='DITEBUS'?'success':'warning' }}-subtle text-{{ $resep->status_resep=='DITEBUS'?'success':'warning' }}-emphasis">{{ str_replace('_',' ',$resep->status_resep) }}</span></div>
    <div class="small text-muted mb-3">Resep tetap tercatat; obat hanya masuk tagihan dan stok berkurang jika benar-benar diserahkan.</div>
    @php $adaStokTersedia = $resep->detail->contains(fn ($d) => $d->jumlah_ditebus < $d->jumlah && (optional($d->obat->stok)->jumlah_stok ?? 0) > 0); @endphp
    <form method="post" action="/kasir/penebusan/{{ $resep->id }}/serahkan">@csrf
      <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Obat &amp; aturan pakai</th><th>Diresepkan</th><th>Diserahkan</th><th>Sisa</th><th>Stok</th><th>Jumlah diserahkan sekarang</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($resep->detail as $d)
          @php $sisa = max(0, $d->jumlah - $d->jumlah_ditebus); $stok = (int) (optional($d->obat->stok)->jumlah_stok ?? 0); @endphp
          <tr>
            <td><div class="fw-medium">{{ $d->obat->nama_obat }}</div><div class="small text-muted">{{ $d->aturan_penggunaan }}</div></td>
            <td>{{ $d->jumlah }} {{ $d->obat->satuan }}</td>
            <td>{{ $d->jumlah_ditebus }} {{ $d->obat->satuan }}</td>
            <td>{{ $sisa }} {{ $d->obat->satuan }}</td>
            <td>{{ $stok }} {{ $d->obat->satuan }}</td>
            <td style="min-width:145px">
              @if($sisa > 0 && $stok > 0 && $bolehSerahkanObat)
                <input type="number" name="jumlah_diserahkan[{{ $d->id }}]" min="0" max="{{ min($sisa, $stok) }}" value="0" class="form-control form-control-sm" aria-label="Jumlah {{ $d->obat->nama_obat }} yang diserahkan">
              @else
                <input type="hidden" name="jumlah_diserahkan[{{ $d->id }}]" value="0">
                <span class="small text-muted">
                  {{ !$bolehSerahkanObat && $sisa > 0 ? 'Tagihan sudah diproses' : ($sisa === 0 ? 'Sudah lengkap' : 'Stok kosong') }}
                </span>
              @endif
            </td>
            <td><span class="badge bg-{{ $d->status_penebusan === 'DITEBUS' ? 'success' : ($d->status_penebusan === 'SEBAGIAN_DITEBUS' ? 'warning' : 'secondary') }}-subtle text-{{ $d->status_penebusan === 'DITEBUS' ? 'success' : ($d->status_penebusan === 'SEBAGIAN_DITEBUS' ? 'warning' : 'secondary') }}-emphasis">{{ str_replace('_', ' ', $d->status_penebusan) }}</span></td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
      <button class="btn btn-outline-primary" {{ $adaStokTersedia && $bolehSerahkanObat ? '' : 'disabled' }}><i class="bi bi-bag-check"></i> Catat Penyerahan Obat</button>
      @if(!$bolehSerahkanObat)
        <span class="small text-muted ms-2">Pembayaran sudah dimulai; penyerahan obat dikunci agar tagihan tidak berubah.</span>
      @elseif(!$adaStokTersedia && $resep->status_resep !== 'DITEBUS')
        <span class="small text-muted ms-2">Tidak ada stok yang dapat diserahkan saat ini.</span>
      @endif
    </form>
  </div></div>
@endif
</div>

<div class="col-lg-5">
@if(!$tutup)
  <div class="card mb-3"><div class="card-body p-4">
    <h6 class="fw-bold mb-1" style="color:var(--ink)"><i class="bi bi-cash-coin text-primary me-1"></i> Bayar tunai</h6>
    <div class="small text-muted mb-3">Melunasi semua komponen yang belum lunas (sisa tanggungan pasien).</div>
    <form method="post" action="/kasir/{{ $t->id }}/tunai">@csrf<button class="btn btn-primary w-100"><i class="bi bi-cash"></i> Bayar tunai</button></form>
  </div></div>
  <div class="card"><div class="card-body p-4">
    <h6 class="fw-bold mb-2" style="color:var(--ink)"><i class="bi bi-lock text-primary me-1"></i> Tutup transaksi</h6>
    @if($t->bisaDitutup())<div class="small text-success mb-3"><i class="bi bi-check-circle-fill"></i> Semua biaya sudah punya status pembayaran yang jelas.</div>
    @else<div class="small text-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> Masih ada biaya yang belum punya status jelas.</div>@endif
    <form method="post" action="/kasir/{{ $t->id }}/tutup">@csrf<button class="btn btn-dark w-100" {{ $t->bisaDitutup() ? '' : 'disabled' }}>Tutup transaksi</button></form>
  </div></div>
@else
  <div class="card"><div class="card-body p-4 text-center text-muted"><i class="bi bi-lock-fill fs-1 d-block mb-2"></i>Transaksi ini sudah ditutup.</div></div>
@endif
</div>
</div>

@if($t->pembayaran->count())
<div class="card"><div class="card-body p-4">
  <h6 class="fw-bold mb-3" style="color:var(--ink)">Riwayat pembayaran</h6>
  @foreach($t->pembayaran as $p)
    <div class="p-3 rounded-3 mb-2" style="border:1px solid var(--line)">
      <div class="d-flex justify-content-between align-items-center"><div class="fw-semibold">{{ $p->metode }} <span class="text-muted fw-normal">· {{ $rp($p->jumlah_dibayar) }}</span></div>
        <span class="badge bg-{{ $wb[$p->status_pembayaran] ?? 'secondary' }}-subtle text-{{ $wb[$p->status_pembayaran] ?? 'secondary' }}-emphasis">{{ str_replace('_',' ',$p->status_pembayaran) }}</span></div>
      @foreach($p->klaim as $kl)<div class="small text-muted mt-1">Klaim: <span class="badge bg-{{ $wk[$kl->status_klaim] ?? 'secondary' }}-subtle text-{{ $wk[$kl->status_klaim] ?? 'secondary' }}-emphasis">{{ str_replace('_',' ',$kl->status_klaim) }}</span> · disetujui {{ $rp($kl->nominal_disetujui) }}</div>@endforeach
    </div>
  @endforeach
</div></div>
@endif
@endsection