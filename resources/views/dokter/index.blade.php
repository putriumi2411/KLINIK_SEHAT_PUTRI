@extends('layout')@section('title','Antrian Pasien')@section('content')
<div class="hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div>
    <div class="small opacity-75 mb-1"><i class="bi bi-person-badge-fill"></i> {{ $dokter->spesialisasi }}</div>
    <h3 class="fw-bold mb-1">{{ $dokter->nama_dokter }}</h3>
    <div class="opacity-90">Ada <b>{{ $antrian->count() }}</b> pasien menunggu untuk diperiksa.</div>
  </div>
  <div class="text-center bg-white bg-opacity-25 rounded-4 px-4 py-2"><div class="display-6 fw-bold lh-1">{{ $antrian->count() }}</div><div class="small">Antrian</div></div>
</div>

<div class="row g-3">
@forelse($antrian as $k)
  <div class="col-md-6 col-xl-4"><div class="card stat h-100"><div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div class="d-flex align-items-center gap-3">
        <div class="mini-av" style="width:48px;height:48px;font-size:1.05rem">{{ strtoupper(mb_substr($k->pasien->nama,0,1)) }}</div>
        <div class="lh-sm"><div class="fw-bold" style="color:var(--ink)">{{ $k->pasien->nama }}</div><div class="small text-muted">{{ $k->nomor_kunjungan }}</div></div>
      </div>
      @if($k->status=='DIPINDAHKAN')<span class="badge bg-warning-subtle text-warning-emphasis">Pasien pindahan</span>@else<span class="badge bg-primary-subtle text-primary-emphasis">Menunggu</span>@endif
    </div>
    <div class="small text-muted mb-1"><i class="bi bi-clock me-1"></i>Jadwal {{ substr($k->jadwal->jam_mulai,0,5) }}–{{ substr($k->jadwal->jam_selesai,0,5) }}</div>
    <div class="small text-muted mb-3"><i class="bi bi-geo-alt me-1"></i>{{ $k->pasien->alamat ?: '-' }}</div>
    <a class="btn btn-primary w-100" href="/dokter/periksa/{{ $k->id }}"><i class="bi bi-clipboard2-pulse"></i> Pemeriksaan &amp; Diagnosis</a>
  </div></div></div>
@empty
  <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5"><i class="bi bi-emoji-smile fs-1 d-block mb-2"></i>Tidak ada antrian saat ini. Semua pasien sudah diperiksa.</div></div></div>
@endforelse
</div>
@endsection