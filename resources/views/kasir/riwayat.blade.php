@extends('layout')
@section('title', 'Riwayat Transaksi')

@section('content')
<div class="card">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h6 class="section-title m-0"><i class="bi bi-clock-history text-primary me-1"></i> Riwayat Transaksi Selesai</h6>
        <div class="small text-muted mt-1">Tagihan lunas atau transaksi yang sudah ditutup.</div>
      </div>
      <span class="badge bg-primary-subtle text-primary-emphasis">{{ $tagihan->total() }} transaksi</span>
    </div>
    <form method="get" action="/kasir/riwayat" class="input-group mb-3">
      <label class="visually-hidden" for="riwayat-q">Cari transaksi</label>
      <input id="riwayat-q" name="q" value="{{ $kataKunci }}" class="form-control" placeholder="Nomor kunjungan, nama pasien, atau NIK">
      <button class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
      @if($kataKunci)<a href="/kasir/riwayat" class="btn btn-outline-secondary">Reset</a>@endif
    </form>

    <div class="table-responsive">
      <table class="table align-middle m-0">
        <thead><tr><th>No. Kunjungan</th><th>Pasien</th><th>Metode pembayaran</th><th>Total</th><th>Dibayar</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($tagihan as $t)
          <tr>
            <td class="fw-semibold text-primary">{{ $t->kunjungan->nomor_kunjungan }}</td>
            <td>{{ $t->kunjungan->pasien->nama }}</td>
            <td>{{ $t->pembayaran->pluck('metode')->unique()->implode(', ') ?: '—' }}</td>
            <td>Rp {{ number_format($t->total_biaya, 0, ',', '.') }}</td>
            <td>Rp {{ number_format($t->pembayaran->sum('jumlah_dibayar'), 0, ',', '.') }}</td>
            <td><span class="badge bg-success-subtle text-success-emphasis">{{ str_replace('_', ' ', $t->status_tagihan) }}</span></td>
            <td class="text-end"><div class="d-inline-flex gap-1"><a href="/kasir/{{ $t->id }}" class="btn btn-sm btn-outline-primary">Rincian</a><a href="{{ route('kasir.struk', $t) }}" class="btn btn-sm btn-primary"><i class="bi bi-printer"></i><span class="visually-hidden">Cetak struk</span></a></div></td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-clock-history fs-2 d-block mb-1"></i>Belum ada transaksi selesai.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt-3">{{ $tagihan->links('pagination::bootstrap-5') }}</div>
  </div>
</div>
@endsection
