@extends('layout')
@section('title', 'Pendaftaran Pasien')

@section('content')
@php
  $warna = ['TERDAFTAR' => 'primary', 'DIPINDAHKAN' => 'warning', 'SELESAI' => 'success', 'DIBATALKAN' => 'secondary'];
@endphp

<div class="row g-3">
  <!-- Kolom Kiri: Cari Pasien Lama, Profil & Polis, Form Daftar Kunjungan -->
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="section-title m-0"><i class="bi bi-search text-primary me-1"></i> Cari Pasien Lama</h6>
          <a href="/admin/pasien/baru" class="btn btn-sm btn-primary">
            <i class="bi bi-person-plus me-1"></i> Pasien Baru
          </a>
        </div>

        <form method="get" action="/admin/pendaftaran" class="input-group mb-2">
          <input class="form-control" name="nik" value="{{ $nik }}" placeholder="Ketik NIK atau nama pasien...">
          @if($nik)
            <a href="/admin/pendaftaran" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
          @endif
          <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
        </form>

        @if(!$nik && $pasienTerbaru->count())
          <div class="small text-muted fw-semibold mt-3 mb-2">Klik cepat pasien terdaftar:</div>
          <div class="d-flex flex-wrap gap-1">
            @foreach($pasienTerbaru as $pt)
              <a href="/admin/pendaftaran?nik={{ $pt->nomor_identitas }}" class="badge bg-light text-dark border text-decoration-none py-2 px-3">
                {{ $pt->nama }} <span class="text-muted fw-normal">({{ $pt->nomor_identitas }})</span>
              </a>
            @endforeach
          </div>
        @endif

        @if($nik && !$pasien && $hasilCari->count())
          <div class="mt-3 pt-3 border-top">
            <div class="small fw-semibold text-muted mb-2">Hasil pencarian "{{ $nik }}":</div>
            @foreach($hasilCari as $hc)
              <a href="/admin/pendaftaran?nik={{ $hc->nomor_identitas }}" class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 mb-1 text-decoration-none" style="background:#f8fbfe;border:1px solid var(--line);color:var(--ink)">
                <div>
                  <div class="fw-semibold small">{{ $hc->nama }}</div>
                  <div class="small text-muted">NIK {{ $hc->nomor_identitas }}</div>
                </div>
                <span class="badge bg-primary-subtle text-primary-emphasis">Pilih &rarr;</span>
              </a>
            @endforeach
          </div>
        @elseif($nik && !$pasien)
          <div class="alert alert-warning small mt-3 mb-0 py-2 d-flex justify-content-between align-items-center">
            <span>Pasien "<b>{{ $nik }}</b>" tidak ditemukan.</span>
            <a href="/admin/pasien/baru" class="btn btn-sm btn-primary py-1 px-2">+ Daftarkan Baru</a>
          </div>
        @endif
      </div>
    </div>

    @if($pasien)
      <!-- Kartu Profil & Asuransi Pasien Terpilih -->
      <div class="card mb-3">
        <div class="card-body p-4">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="mini-av" style="width:46px;height:46px;font-size:1.1rem">{{ strtoupper(mb_substr($pasien->nama, 0, 1)) }}</div>
            <div class="flex-grow-1">
              <div class="fw-bold" style="color:var(--ink)">{{ $pasien->nama }}</div>
              <div class="small text-muted">NIK: {{ $pasien->nomor_identitas }} · {{ $pasien->no_telepon ?: '-' }}</div>
            </div>
            <a href="/admin/pendaftaran" class="btn btn-sm btn-outline-secondary" title="Ganti Pasien">Ganti</a>
          </div>

          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small fw-bold text-uppercase text-muted">Kepesertaan Asuransi</span>
            <span class="small text-muted">{{ $pasien->polis->where('status_polis', 'AKTIF')->count() }}/2 Polis Aktif</span>
          </div>

          @forelse($pasien->polis as $p)
            <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 mb-2" style="background:#f3f9fe;border:1px solid var(--line)">
              <div>
                <div class="fw-semibold small" style="color:var(--ink)">
                  <i class="bi bi-shield-check text-primary me-1"></i>{{ $p->asuransi->nama_perusahaan }}
                </div>
                <div class="small text-muted">No. Polis: {{ $p->nomor_polis }} ({{ number_format($p->asuransi->persentase_tanggungan, 0) }}%)</div>
              </div>
              <form method="post" action="/admin/polis/{{ $p->id }}/toggle">
                @csrf
                <button class="btn btn-sm {{ $p->status_polis === 'AKTIF' ? 'btn-success' : 'btn-outline-secondary' }}">
                  {{ $p->status_polis }}
                </button>
              </form>
            </div>
          @empty
            <div class="small text-muted mb-2 fst-italic">Pasien umum (belum memiliki polis asuransi).</div>
          @endforelse

          @if($pasien->polis->where('status_polis', 'AKTIF')->count() < 2)
            <form method="post" action="/admin/pasien/{{ $pasien->id }}/polis" class="row g-2 mt-2 pt-2 border-top">
              @csrf
              <div class="col-5">
                <select name="asuransi_id" class="form-select form-select-sm" required>
                  @foreach($asuransi as $a)
                    <option value="{{ $a->id }}">{{ $a->nama_perusahaan }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-5">
                <input name="nomor_polis" class="form-control form-control-sm" placeholder="No. Polis Baru" required>
              </div>
              <div class="col-2">
                <button class="btn btn-sm btn-outline-primary w-100" title="Tambah Polis"><i class="bi bi-plus-lg"></i></button>
              </div>
            </form>
          @endif
        </div>
      </div>
    @endif

    <!-- Form Pendaftaran Kunjungan (Tanpa Dropdown Dobel) -->
    <div class="card">
      <div class="card-body p-4">
        <h6 class="section-title mb-3"><i class="bi bi-calendar-plus text-primary me-1"></i> Form Pendaftaran Kunjungan</h6>
        <form method="post" action="/admin/daftar">
          @csrf

          @if($pasien)
            <input type="hidden" name="pasien_id" value="{{ $pasien->id }}">
            <div class="p-2 px-3 rounded-3 mb-3 small fw-semibold d-flex justify-content-between align-items-center" style="background:#eef7ff;border:1px solid #cbe4ff;color:var(--ink)">
              <span><i class="bi bi-person-check-fill text-primary me-1"></i> {{ $pasien->nama }} (NIK {{ $pasien->nomor_identitas }})</span>
              <span class="badge bg-primary">Terpilih</span>
            </div>
          @else
            <div class="p-2 px-3 rounded-3 mb-3 small text-muted" style="background:#f8fbfe;border:1px dashed var(--line)">
              <i class="bi bi-info-circle text-primary me-1"></i> Silakan cari dan klik <b>Pilih</b> pada pasien di atas, atau klik <b>+ Pasien Baru</b>.
            </div>
          @endif

          <label class="form-label small fw-semibold">Pilih Jadwal Dokter Hari Ini</label>
          @php $sudahPilih = false; @endphp
          @forelse($jadwal as $j)
            @php
              $st = optional($j->kehadiran)->status ?? 'HADIR';
              $off = $st !== 'HADIR' || !$pasien;
              $checked = ($st === 'HADIR') && $pasien && !$sudahPilih;
              if ($checked) $sudahPilih = true;
            @endphp
            <input type="radio" class="btn-check" name="jadwal_id" id="jd{{ $j->id }}" value="{{ $j->id }}" {{ $off ? 'disabled' : '' }} {{ $checked ? 'checked' : '' }} required>
            <label for="jd{{ $j->id }}" class="btn btn-outline-primary w-100 text-start mb-2 p-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-bold">{{ $j->dokter->nama_dokter }}</div>
                <div class="small opacity-75">
                  {{ $j->dokter->spesialisasi }} · {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }}
                </div>
              </div>
              <span class="badge bg-{{ $st !== 'HADIR' ? 'danger' : 'success' }}">{{ str_replace('_', ' ', $st) }}</span>
            </label>
          @empty
            <div class="alert alert-warning small mb-3">
              Belum ada jadwal praktik dokter hari ini. Tambahkan di menu <b>Dokter &amp; Jadwal</b>.
            </div>
          @endforelse

          <button class="btn btn-primary w-100 py-2 mt-2" {{ (!$pasien || $jadwal->isEmpty()) ? 'disabled' : '' }}>
            <i class="bi bi-check2-circle me-1"></i> Daftarkan Kunjungan
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Kolom Kanan: Daftar Kunjungan Hari Ini -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="section-title m-0"><i class="bi bi-journal-medical text-primary me-1"></i> Daftar Kunjungan Hari Ini</h6>
          <span class="badge bg-primary-subtle text-primary-emphasis">{{ $kunjungan->count() }} Kunjungan</span>
        </div>

        <div class="table-responsive">
          <table class="table align-middle m-0">
            <thead>
              <tr>
                <th>Pasien</th>
                <th>Dokter Tujuan</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse($kunjungan as $k)
                <tr>
                  <td>
                    <div class="fw-semibold" style="color:var(--ink)">{{ $k->pasien->nama }}</div>
                    <div class="small text-muted">{{ $k->nomor_kunjungan }} · NIK {{ $k->pasien->nomor_identitas }}</div>
                  </td>
                  <td>
                    <div class="fw-medium">{{ $k->jadwal->dokter->nama_dokter }}</div>
                    <div class="small text-muted">{{ substr($k->jadwal->jam_mulai, 0, 5) }}–{{ substr($k->jadwal->jam_selesai, 0, 5) }}</div>
                  </td>
                  <td>
                    <span class="badge bg-{{ $warna[$k->status] ?? 'secondary' }}-subtle text-{{ $warna[$k->status] ?? 'secondary' }}-emphasis">
                      {{ $k->status }}
                    </span>
                  </td>
                  <td class="text-end">
                    @if(in_array($k->status, ['TERDAFTAR', 'DIPINDAHKAN']))
                      <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalBatal{{ $k->id }}">
                        <i class="bi bi-x-circle me-1"></i>Batalkan
                      </button>

                      <!-- Modal Konfirmasi Pembatalan -->
                      <div class="modal fade" id="modalBatal{{ $k->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                          <form method="post" action="/admin/batal/{{ $k->id }}" class="modal-content text-start">
                            @csrf
                            <div class="modal-header">
                              <h6 class="modal-title fw-bold">Batalkan Kunjungan {{ $k->nomor_kunjungan }}</h6>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                              <p class="small text-muted mb-2">Pasien: <b>{{ $k->pasien->nama }}</b> ({{ $k->jadwal->dokter->nama_dokter }})</p>
                              <label class="form-label small fw-semibold">Alasan Pembatalan</label>
                              <input name="alasan" class="form-control" placeholder="Contoh: Pasien berhalangan hadir / mengundurkan diri" required>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                              <button type="submit" class="btn btn-danger">Konfirmasi Batalkan</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    @else
                      <span class="small text-muted">—</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center text-muted py-5">
                    <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                    Belum ada kunjungan pasien hari ini.
                  </td>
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