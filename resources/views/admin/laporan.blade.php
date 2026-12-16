@extends('layout')
@section('title', 'Laporan Klinik')

@section('content')
@php
  $warna = ['TERDAFTAR' => 'primary', 'DIPINDAHKAN' => 'warning', 'SELESAI' => 'success', 'DIBATALKAN' => 'secondary'];
@endphp

<div class="card mb-3">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <h6 class="section-title m-0"><i class="bi bi-bar-chart-line-fill text-primary me-1"></i> Laporan Klinik</h6>
        <div class="small text-muted mt-1">Ringkasan kunjungan, nilai tagihan, dan pembayaran lunas.</div>
      </div>
      <form method="get" action="/admin/laporan" class="row g-2 align-items-end">
        <div class="col-auto">
          <label for="tanggal-mulai" class="form-label small fw-semibold mb-1">Dari tanggal</label>
          <input id="tanggal-mulai" type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-auto">
          <label for="tanggal-akhir" class="form-label small fw-semibold mb-1">Sampai tanggal</label>
          <input id="tanggal-akhir" type="date" name="tanggal_akhir" value="{{ $filters['tanggal_akhir'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-auto d-flex gap-2">
          <button class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i> Tampilkan</button>
          <a href="/admin/laporan" class="btn btn-outline-secondary btn-sm">Bulan ini</a>
          <a href="/admin/laporan/pdf?tanggal_mulai={{ $filters['tanggal_mulai'] }}&tanggal_akhir={{ $filters['tanggal_akhir'] }}" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
          <a href="/admin/laporan/excel?tanggal_mulai={{ $filters['tanggal_mulai'] }}&tanggal_akhir={{ $filters['tanggal_akhir'] }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3">
    <div class="card stat h-100"><div class="card-body d-flex align-items-center gap-3 p-3">
      <div class="stat-ico tone-blue"><i class="bi bi-clipboard2-check-fill"></i></div>
      <div><div class="small text-muted">Total Kunjungan</div><div class="fs-4 fw-bold" style="color:var(--ink)">{{ number_format($ringkasan['totalKunjungan']) }}</div></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat h-100"><div class="card-body d-flex align-items-center gap-3 p-3">
      <div class="stat-ico tone-green"><i class="bi bi-check-circle-fill"></i></div>
      <div><div class="small text-muted">Pemeriksaan Selesai</div><div class="fs-4 fw-bold" style="color:var(--ink)">{{ number_format($ringkasan['selesai']) }}</div></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat h-100"><div class="card-body d-flex align-items-center gap-3 p-3">
      <div class="stat-ico tone-amber"><i class="bi bi-hourglass-split"></i></div>
      <div><div class="small text-muted">Pasien Menunggu</div><div class="fs-4 fw-bold" style="color:var(--ink)">{{ number_format($ringkasan['menunggu']) }}</div></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat h-100"><div class="card-body d-flex align-items-center gap-3 p-3">
      <div class="stat-ico tone-violet"><i class="bi bi-x-circle-fill"></i></div>
      <div><div class="small text-muted">Kunjungan Dibatalkan</div><div class="fs-4 fw-bold" style="color:var(--ink)">{{ number_format($ringkasan['dibatalkan']) }}</div></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat h-100"><div class="card-body d-flex align-items-center gap-3 p-3">
      <div class="stat-ico tone-indigo"><i class="bi bi-cash-stack"></i></div>
      <div><div class="small text-muted">Total Nilai Tagihan</div><div class="fw-bold" style="color:var(--ink)">Rp {{ number_format($ringkasan['totalTagihan'], 0, ',', '.') }}</div></div>
    </div></div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat h-100"><div class="card-body d-flex align-items-center gap-3 p-3">
      <div class="stat-ico tone-cyan"><i class="bi bi-wallet2"></i></div>
      <div><div class="small text-muted">Pembayaran Lunas</div><div class="fw-bold" style="color:var(--ink)">Rp {{ number_format($ringkasan['totalDibayar'], 0, ',', '.') }}</div></div>
    </div></div>
  </div>
</div>

<div class="card">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h6 class="section-title m-0">Rincian Kunjungan</h6>
        <div class="small text-muted mt-1">{{ $filters['tanggal_mulai'] }} sampai {{ $filters['tanggal_akhir'] }}</div>
      </div>
      <span class="badge bg-primary-subtle text-primary-emphasis">{{ $kunjungan->total() }} kunjungan</span>
    </div>

    <div class="table-responsive">
      <table class="table align-middle m-0">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>No. Kunjungan</th>
            <th>Pasien</th>
            <th>Dokter</th>
            <th>Status</th>
            <th class="text-end">Tagihan</th>
          </tr>
        </thead>
        <tbody>
          @forelse($kunjungan as $item)
            <tr>
              <td>{{ $item->created_at?->format('d/m/Y') }}</td>
              <td class="fw-semibold text-primary">{{ $item->nomor_kunjungan }}</td>
              <td>{{ $item->pasien->nama }}</td>
              <td>{{ $item->jadwal->dokter->nama_dokter }}</td>
              <td><span class="badge bg-{{ $warna[$item->status] ?? 'secondary' }}-subtle text-{{ $warna[$item->status] ?? 'secondary' }}-emphasis">{{ str_replace('_', ' ', $item->status) }}</span></td>
              <td class="text-end">{{ $item->tagihan ? 'Rp '.number_format($item->tagihan->total_biaya, 0, ',', '.') : '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-bar-chart fs-2 d-block mb-1"></i>Belum ada kunjungan pada rentang tanggal ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt-3">{{ $kunjungan->links('pagination::bootstrap-5') }}</div>
  </div>
</div>
@endsection
