@extends('layout')
@section('title', 'Daftar Tagihan')

@section('content')
<div class="card">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h6 class="section-title m-0"><i class="bi bi-receipt-cutoff text-primary me-1"></i> Tagihan &amp; Pembayaran</h6>
        <div class="small text-muted mt-1">Cari tagihan pasien, proses pembayaran, dan buka rincian transaksi.</div>
      </div>
      <span class="badge bg-primary-subtle text-primary-emphasis">{{ $tagihan->total() }} tagihan</span>
    </div>
    <form method="get" action="/kasir" class="row g-2 mb-3">
      <div class="col-md-5"><label class="visually-hidden" for="tagihan-q">Cari pasien atau nomor kunjungan</label><input id="tagihan-q" name="q" value="{{ $kataKunci }}" class="form-control" placeholder="Nomor kunjungan, nama pasien, atau NIK"></div>
      <div class="col-md-4"><label class="visually-hidden" for="tagihan-status">Filter status</label><select id="tagihan-status" name="status" class="form-select"><option value="">Semua status</option>@foreach(['DRAFT','BELUM_LUNAS','LUNAS','DITUTUP'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ str_replace('_', ' ', $s) }}</option>@endforeach</select></div>
      <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1"><i class="bi bi-search"></i> Cari</button><a href="/kasir" class="btn btn-outline-secondary">Reset</a></div>
    </form>
    <div class="table-responsive">
      <table class="table align-middle m-0">
        <thead><tr><th>No. Kunjungan</th><th>Pasien</th><th>Total</th><th>Asuransi</th><th>Tanggungan pasien</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($tagihan as $t)
          <tr>
            <td class="fw-semibold text-primary">{{ $t->kunjungan->nomor_kunjungan }}</td>
            <td>{{ $t->kunjungan->pasien->nama }}</td>
            <td>Rp {{ number_format($t->total_biaya, 0, ',', '.') }}</td>
            <td>Rp {{ number_format($t->ditanggung_asuransi, 0, ',', '.') }}</td>
            <td>Rp {{ number_format($t->ditanggung_pasien, 0, ',', '.') }}</td>
            <td><span class="badge bg-{{ $t->status_tagihan === 'LUNAS' || $t->status_tagihan === 'DITUTUP' ? 'success' : 'warning' }}-subtle text-{{ $t->status_tagihan === 'LUNAS' || $t->status_tagihan === 'DITUTUP' ? 'success' : 'warning' }}-emphasis">{{ str_replace('_', ' ', $t->status_tagihan) }}</span></td>
            <td class="text-end"><a class="btn btn-sm btn-primary" href="/kasir/{{ $t->id }}">Buka</a></td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-inbox fs-2 d-block mb-1"></i>Belum ada tagihan untuk diproses.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt-3">{{ $tagihan->links('pagination::bootstrap-5') }}</div>
  </div>
</div>
@endsection
