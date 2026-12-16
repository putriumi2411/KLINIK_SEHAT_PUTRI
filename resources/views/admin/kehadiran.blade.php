@extends('layout')@section('title','Kehadiran Dokter')@section('content')
<div class="row g-3">
@forelse($jadwal as $j)
@php
  $st = optional($j->kehadiran)->status ?? 'HADIR'; $off = $st != 'HADIR';
  $antri = $menunggu[$j->id] ?? collect();
  $tujuan = $jadwal->filter(fn ($t) => $t->id != $j->id && (optional($t->kehadiran)->status ?? 'HADIR') == 'HADIR');
@endphp
<div class="col-xl-6"><div class="card h-100" style="border-left:5px solid {{ $off ? '#dc3545' : '#22a06b' }}"><div class="card-body p-4">
  <div class="d-flex align-items-center gap-3 mb-3">
    <div class="mini-av" style="width:48px;height:48px"><i class="bi bi-person-fill fs-4"></i></div>
    <div class="flex-grow-1"><div class="fw-bold" style="color:var(--ink)">{{ $j->dokter->nama_dokter }}</div><div class="small text-muted">{{ substr($j->jam_mulai,0,5) }}–{{ substr($j->jam_selesai,0,5) }} · {{ $antri->count() }} antrian</div></div>
    <span class="badge bg-{{ $off ? 'danger' : 'success' }}-subtle text-{{ $off ? 'danger' : 'success' }}-emphasis">{{ str_replace('_',' ',$st) }}</span>
  </div>
  <form method="post" action="/admin/kehadiran/{{ $j->id }}" class="row g-2 mb-3">@csrf
    <div class="col-sm-4"><select name="status" class="form-select form-select-sm"><option value="HADIR" @selected(!$off)>Hadir</option><option value="TIDAK_HADIR" @selected($off)>Tidak hadir</option></select></div>
    <div class="col-sm-5"><input name="keterangan" class="form-control form-control-sm" value="{{ optional($j->kehadiran)->keterangan }}" placeholder="Keterangan"></div>
    <div class="col-sm-3"><button class="btn btn-sm btn-primary w-100">Simpan</button></div>
  </form>

  <div class="small fw-semibold text-uppercase text-muted mb-2">Pasien menunggu</div>
  @if($off && $antri->count() && $tujuan->isEmpty())<div class="alert alert-danger py-2 small">Tidak ada dokter lain yang hadir hari ini.</div>@endif
  @forelse($antri as $k)
    <form method="post" action="/admin/pindah/{{ $k->id }}" class="p-2 rounded-3 mb-2" style="background:#f3f9fe;border:1px solid var(--line)">@csrf
      <div class="fw-medium mb-1">{{ $k->pasien->nama }} <span class="small text-muted">· {{ $k->nomor_kunjungan }}</span></div>
      <div class="row g-1">
        <div class="col-sm-4"><select name="jadwal_tujuan_id" class="form-select form-select-sm" required>@foreach($tujuan as $t)<option value="{{ $t->id }}">{{ $t->dokter->nama_dokter }}</option>@endforeach</select></div>
        <div class="col-sm-5"><input name="alasan" class="form-control form-control-sm" value="{{ $off ? 'Dokter tidak hadir' : '' }}" placeholder="Alasan" required></div>
        <div class="col-sm-3"><button class="btn btn-sm btn-warning w-100" {{ $tujuan->isEmpty() ? 'disabled' : '' }}>Pindahkan</button></div>
      </div>
    </form>
  @empty<div class="text-muted small">Tidak ada pasien menunggu.</div>@endforelse
</div></div></div>
@empty
<div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5"><i class="bi bi-calendar-x fs-1 d-block mb-2"></i>Tidak ada jadwal praktik hari ini.</div></div></div>
@endforelse
</div>
@endsection