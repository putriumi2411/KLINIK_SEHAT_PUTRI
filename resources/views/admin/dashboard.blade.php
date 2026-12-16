@extends('layout')
@section('title', 'Dashboard Administrasi')

@section('content')
@php
  $warna = ['TERDAFTAR' => 'primary', 'DIPINDAHKAN' => 'warning', 'SELESAI' => 'success', 'DIBATALKAN' => 'secondary'];
@endphp

<div class="hero mb-4">
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
      <span class="badge bg-white text-primary mb-2">Panel Petugas Administrasi</span>
      <h4 class="fw-bold mb-1">Halo, {{ auth()->user()->name }}</h4>
      <p class="mb-0 opacity-90 small">Kelola pendaftaran pasien, polis asuransi, kehadiran dokter, dan jadwal praktik hari ini.</p>
    </div>
    <div>
      <a href="/admin/pendaftaran" class="btn btn-light text-primary fw-semibold">
        <i class="bi bi-person-plus-fill me-1"></i> Pendaftaran Baru
      </a>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-2">
    <div class="card stat h-100">
      <div class="card-body d-flex align-items-center gap-3 p-3">
        <div class="stat-ico tone-blue"><i class="bi bi-clipboard2-check-fill"></i></div>
        <div>
          <div class="small text-muted">Kunjungan Hari Ini</div>
          <div class="fs-4 fw-bold" style="color:var(--ink)">{{ $kunjungan->count() }}</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="card stat h-100">
      <div class="card-body d-flex align-items-center gap-3 p-3">
        <div class="stat-ico tone-amber"><i class="bi bi-hourglass-split"></i></div>
        <div>
          <div class="small text-muted">Pasien Menunggu</div>
          <div class="fs-4 fw-bold" style="color:var(--ink)">{{ $menunggu }}</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="card stat h-100">
      <div class="card-body d-flex align-items-center gap-3 p-3">
        <div class="stat-ico tone-green"><i class="bi bi-check-circle-fill"></i></div>
        <div>
          <div class="small text-muted">Kunjungan Selesai</div>
          <div class="fs-4 fw-bold" style="color:var(--ink)">{{ $selesai }}</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="card stat h-100">
      <div class="card-body d-flex align-items-center gap-3 p-3">
        <div class="stat-ico tone-indigo"><i class="bi bi-x-circle-fill"></i></div>
        <div>
          <div class="small text-muted">Kunjungan Dibatalkan</div>
          <div class="fs-4 fw-bold" style="color:var(--ink)">{{ $dibatalkan }}</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="card stat h-100">
      <div class="card-body d-flex align-items-center gap-3 p-3">
        <div class="stat-ico tone-green"><i class="bi bi-person-badge-fill"></i></div>
        <div>
          <div class="small text-muted">Dokter Hadir</div>
          <div class="fs-4 fw-bold" style="color:var(--ink)">{{ $dokterHadir }} <span class="fs-6 fw-normal text-muted">/ {{ $jadwal->count() }}</span></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="card stat h-100">
      <div class="card-body d-flex align-items-center gap-3 p-3">
        <div class="stat-ico tone-indigo"><i class="bi bi-people-fill"></i></div>
        <div>
          <div class="small text-muted">Total Pasien Terdaftar</div>
          <div class="fs-4 fw-bold" style="color:var(--ink)">{{ $totalPasien }}</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="section-title m-0"><i class="bi bi-clock text-primary me-1"></i> Jadwal Dokter Hari Ini</h6>
          <a href="/admin/kehadiran" class="small text-decoration-none fw-semibold">Kelola Kehadiran &rarr;</a>
        </div>

        @forelse($jadwal as $j)
          @php $st = optional($j->kehadiran)->status ?? 'HADIR'; $off = $st !== 'HADIR'; @endphp
          <div class="d-flex align-items-center justify-content-between p-3 rounded-3 mb-2" style="background:#f8fbfe;border:1px solid var(--line)">
            <div>
              <div class="fw-semibold" style="color:var(--ink)">{{ $j->dokter->nama_dokter }}</div>
              <div class="small text-muted">{{ $j->dokter->spesialisasi }} · {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }}</div>
              <div class="small text-muted mt-1">Antrean: {{ $j->jumlah_antrean }} · Selesai: {{ $j->jumlah_selesai }}</div>
            </div>
            <span class="badge bg-{{ $off ? 'danger' : 'success' }}-subtle text-{{ $off ? 'danger' : 'success' }}-emphasis">
              {{ str_replace('_', ' ', $st) }}
            </span>
          </div>
        @empty
          <div class="text-center text-muted py-4">
            <i class="bi bi-calendar-x fs-2 d-block mb-1"></i>
            Belum ada jadwal praktik hari ini.
          </div>
        @endforelse
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="section-title m-0"><i class="bi bi-list-ul text-primary me-1"></i> Antrean Kunjungan Hari Ini</h6>
          <a href="/admin/pendaftaran" class="small text-decoration-none fw-semibold">Lihat Semua &rarr;</a>
        </div>

        <div class="table-responsive">
          <table class="table align-middle m-0">
            <thead>
              <tr>
                <th>No. Kunjungan</th>
                <th>Pasien</th>
                <th>Dokter Tujuan</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse($kunjungan->take(6) as $k)
                <tr>
                  <td class="fw-semibold text-primary">{{ $k->nomor_kunjungan }}</td>
                  <td>
                    <div class="fw-medium">{{ $k->pasien->nama }}</div>
                    <div class="small text-muted">NIK {{ $k->pasien->nomor_identitas }}</div>
                  </td>
                  <td>{{ $k->jadwal->dokter->nama_dokter }}</td>
                  <td>
                    <span class="badge bg-{{ $warna[$k->status] ?? 'secondary' }}-subtle text-{{ $warna[$k->status] ?? 'secondary' }}-emphasis">
                      {{ $k->status }}
                    </span>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center text-muted py-4">Belum ada kunjungan tercatat hari ini.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection