@extends('layout')
@section('title', 'Kelola Dokter & Jadwal Praktik')

@section('content')
<div class="row g-3">
  <!-- Kolom Kiri: Form Tambah Jadwal & Tambah Dokter -->
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-body p-4">
        <h6 class="section-title mb-3"><i class="bi bi-calendar-plus text-primary me-1"></i> Tambah Jadwal Praktik</h6>
        <form method="post" action="/admin/jadwal" class="row g-3">
          @csrf
          <div class="col-12">
            <label class="form-label small fw-semibold">Pilih Dokter</label>
            <select name="dokter_id" class="form-select" required>
              @foreach($dokter as $d)
                <option value="{{ $d->id }}">{{ $d->nama_dokter }} — {{ $d->spesialisasi }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Tanggal Praktik</label>
            <input type="date" name="tanggal" class="form-control" value="{{ $tanggal }}" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Jam Mulai</label>
            <input type="time" name="jam_mulai" class="form-control" value="08:00" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Jam Selesai</label>
            <input type="time" name="jam_selesai" class="form-control" value="12:00" required>
          </div>
          <div class="col-12">
            <button class="btn btn-primary w-100">
              <i class="bi bi-plus-circle me-1"></i> Simpan Jadwal Praktik
            </button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-body p-4">
        <h6 class="section-title mb-3"><i class="bi bi-person-plus-fill text-primary me-1"></i> Tambah Dokter Baru</h6>
        <form method="post" action="/admin/dokter" class="row g-3">
          @csrf
          <div class="col-12">
            <label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar</label>
            <input name="nama_dokter" class="form-control" placeholder="dr. Budi Santoso, Sp.PD" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Spesialisasi</label>
            <input name="spesialisasi" class="form-control" placeholder="Umum / Penyakit Dalam" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tarif Pemeriksaan (Rp)</label>
            <input type="number" name="tarif_pemeriksaan" class="form-control" value="75000" min="0" required>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">No. Telepon</label>
            <input name="no_telepon" class="form-control" placeholder="08xxxxxxxxxx">
          </div>
          <div class="col-md-7">
            <label class="form-label small fw-semibold">Email Login Dokter</label>
            <input type="email" name="email" class="form-control" placeholder="dokter3@klinik.test" required>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Password Awal</label>
            <input type="text" name="password" class="form-control" value="password" required>
          </div>
          <div class="col-12">
            <button class="btn btn-outline-primary w-100">
              <i class="bi bi-person-check me-1"></i> Simpan Dokter &amp; Akun
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Kolom Kanan: Tabel Jadwal Praktik & Daftar Dokter -->
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <h6 class="section-title m-0"><i class="bi bi-calendar2-week text-primary me-1"></i> Jadwal Praktik</h6>
          <form method="get" action="/admin/jadwal" class="d-flex gap-2">
            <input type="date" name="tanggal" class="form-control form-control-sm" value="{{ $tanggal }}">
            <button class="btn btn-sm btn-primary">Filter</button>
          </form>
        </div>

        <div class="table-responsive">
          <table class="table align-middle m-0">
            <thead>
              <tr>
                <th>Dokter</th>
                <th>Jam Praktik</th>
                <th>Pasien</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse($jadwalList as $jl)
                @php
                  $st = optional($jl->kehadiran)->status ?? 'HADIR';
                  $jml = $jumlahKunjungan[$jl->id] ?? 0;
                @endphp
                <tr>
                  <td>
                    <div class="fw-semibold" style="color:var(--ink)">{{ $jl->dokter->nama_dokter }}</div>
                    <div class="small text-muted">{{ $jl->dokter->spesialisasi }}</div>
                  </td>
                  <td>{{ substr($jl->jam_mulai, 0, 5) }} – {{ substr($jl->jam_selesai, 0, 5) }}</td>
                  <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ $jml }} pasien</span></td>
                  <td>
                    <span class="badge bg-{{ $st === 'HADIR' ? 'success' : 'danger' }}-subtle text-{{ $st === 'HADIR' ? 'success' : 'danger' }}-emphasis">
                      {{ str_replace('_', ' ', $st) }}
                    </span>
                  </td>
                  <td class="text-end">
                    @if($jml === 0)
                      <form method="post" action="/admin/jadwal/{{ $jl->id }}" onsubmit="return confirm('Hapus jadwal praktik ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" title="Hapus Jadwal"><i class="bi bi-trash"></i></button>
                      </form>
                    @else
                      <span class="small text-muted" title="Sudah ada kunjungan">Terkunci</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">Tidak ada jadwal praktik pada tanggal {{ $tanggal }}.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body p-4">
        <h6 class="section-title mb-3"><i class="bi bi-people text-primary me-1"></i> Daftar Dokter Terdaftar ({{ $dokter->count() }})</h6>
        <div class="table-responsive">
          <table class="table align-middle m-0">
            <thead>
              <tr>
                <th>Nama Dokter</th>
                <th>Spesialisasi</th>
                <th>Tarif Periksa</th>
                <th>Akun Login</th>
              </tr>
            </thead>
            <tbody>
              @foreach($dokter as $d)
                <tr>
                  <td class="fw-semibold" style="color:var(--ink)">{{ $d->nama_dokter }}</td>
                  <td>{{ $d->spesialisasi }}</td>
                  <td>Rp {{ number_format($d->tarif_pemeriksaan, 0, ',', '.') }}</td>
                  <td class="small text-muted">{{ optional($akunDokter->get($d->id))->email ?? 'Belum ada akun' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection