@extends('layout')
@section('title', 'Penebusan Obat')

@section('content')
<div class="hero mb-4">
  <h4 class="fw-bold mb-1">Penebusan Resep Obat</h4>
  <p class="mb-0 opacity-90 small">Cari berdasarkan nomor kunjungan, nama/NIK pasien, atau nama obat. Catat hanya jumlah yang benar-benar diserahkan.</p>
</div>

<div class="card">
  <div class="card-body p-4">
    <form method="get" action="/kasir/penebusan" class="input-group mb-4">
      <label class="visually-hidden" for="resep-search">Cari resep</label>
      <input id="resep-search" name="q" value="{{ $kataKunci }}" class="form-control" placeholder="Nomor kunjungan, nama/NIK pasien, atau nama obat">
      <button class="btn btn-primary"><i class="bi bi-search"></i> Cari resep</button>
      @if($kataKunci)<a href="/kasir/penebusan" class="btn btn-outline-secondary">Reset</a>@endif
    </form>

    @forelse($resep as $r)
      <div class="card mb-3">
        <div class="card-body p-3 p-md-4">
          @php
            $tagihanSudahDiproses = $r->kunjungan->tagihan
              && ($r->kunjungan->tagihan->status_tagihan !== 'DRAFT' || $r->kunjungan->tagihan->pembayaran->isNotEmpty());
            $adaObatUntukDiserahkan = $r->detail->contains(fn ($detail) =>
              $detail->jumlah_ditebus < $detail->jumlah
              && (int) (optional($detail->obat->stok)->jumlah_stok ?? 0) > 0
            );
          @endphp
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
              <div class="fw-bold" style="color:var(--ink)">{{ $r->kunjungan->pasien->nama }}</div>
              <div class="small text-muted">
                Kunjungan {{ $r->kunjungan->nomor_kunjungan }}
                · NIK {{ $r->kunjungan->pasien->nomor_identitas }}
                · {{ $r->kunjungan->jadwal->dokter->nama_dokter }}
              </div>
            </div>
            <span class="badge bg-{{ $r->status_resep === 'DITEBUS' ? 'success' : 'warning' }}-subtle text-{{ $r->status_resep === 'DITEBUS' ? 'success' : 'warning' }}-emphasis">{{ str_replace('_', ' ', $r->status_resep) }}</span>
          </div>

          <form method="post" action="/kasir/penebusan/{{ $r->id }}/serahkan">
            @csrf
            <div class="table-responsive">
              <table class="table align-middle mb-2">
                <thead>
                  <tr><th>Obat &amp; aturan pakai</th><th>Diresepkan</th><th>Sudah diserahkan</th><th>Sisa resep</th><th>Stok sekarang</th><th>Diserahkan sekarang</th><th>Status</th></tr>
                </thead>
                <tbody>
                @foreach($r->detail as $d)
                  @php
                    $sisa = max(0, $d->jumlah - $d->jumlah_ditebus);
                    $stok = (int) (optional($d->obat->stok)->jumlah_stok ?? 0);
                    $maksimal = min($sisa, $stok);
                  @endphp
                  <tr>
                    <td><div class="fw-semibold">{{ $d->obat->nama_obat }}</div><div class="small text-muted">{{ $d->aturan_penggunaan }}</div></td>
                    <td>{{ $d->jumlah }} {{ $d->obat->satuan }}</td>
                    <td>{{ $d->jumlah_ditebus }} {{ $d->obat->satuan }}</td>
                    <td>{{ $sisa }} {{ $d->obat->satuan }}</td>
                    <td>
                      {{ $stok }} {{ $d->obat->satuan }}
                      @if(!$d->stok_tersedia)<div class="small text-warning">Stok kurang saat resep dibuat</div>@endif
                    </td>
                    <td style="min-width:145px">
                      @if($sisa > 0 && $stok > 0 && !$tagihanSudahDiproses)
                        <input type="number" name="jumlah_diserahkan[{{ $d->id }}]" min="0" max="{{ $maksimal }}" value="0" class="form-control form-control-sm" aria-label="Jumlah {{ $d->obat->nama_obat }} yang diserahkan">
                      @else
                        <input type="hidden" name="jumlah_diserahkan[{{ $d->id }}]" value="0">
                        <span class="small text-muted">
                          {{ $tagihanSudahDiproses && $sisa > 0 ? 'Tagihan sudah diproses' : ($sisa === 0 ? 'Sudah lengkap' : 'Stok kosong') }}
                        </span>
                      @endif
                    </td>
                    <td><span class="badge bg-{{ $d->status_penebusan === 'DITEBUS' ? 'success' : ($d->status_penebusan === 'SEBAGIAN_DITEBUS' ? 'warning' : 'secondary') }}-subtle text-{{ $d->status_penebusan === 'DITEBUS' ? 'success' : ($d->status_penebusan === 'SEBAGIAN_DITEBUS' ? 'warning' : 'secondary') }}-emphasis">{{ str_replace('_', ' ', $d->status_penebusan) }}</span></td>
                  </tr>
                @endforeach
                </tbody>
              </table>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
              <span class="small text-muted">
                @if($tagihanSudahDiproses)
                  Pembayaran sudah dimulai; penyerahan obat dikunci agar tagihan tidak berubah.
                @else
                  Obat hanya ditagihkan saat diserahkan. Penyerahan sebagian dapat dilanjutkan nanti.
                @endif
              </span>
              <button class="btn btn-primary" {{ $tagihanSudahDiproses || !$adaObatUntukDiserahkan ? 'disabled' : '' }}><i class="bi bi-bag-check"></i> Catat Penyerahan</button>
            </div>
          </form>
        </div>
      </div>
    @empty
      <div class="text-center text-muted py-5">
        <i class="bi bi-capsule fs-1 d-block mb-2"></i>
        Tidak ada resep yang menunggu penebusan{{ $kataKunci ? ' untuk pencarian ini' : '' }}.
      </div>
    @endforelse
    <div>{{ $resep->links('pagination::bootstrap-5') }}</div>
  </div>
</div>
@endsection
