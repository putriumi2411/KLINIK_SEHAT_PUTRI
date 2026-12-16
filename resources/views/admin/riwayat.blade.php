@extends('layout')
@section('title', 'Riwayat Klinik')

@section('content')
@php
  $warna = ['TERDAFTAR' => 'primary', 'DIPINDAHKAN' => 'warning', 'SELESAI' => 'success', 'DIBATALKAN' => 'secondary'];
@endphp

<div class="card">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h6 class="section-title m-0"><i class="bi bi-journal-medical text-primary me-1"></i> Riwayat Kunjungan Klinik</h6>
        <div class="small text-muted mt-1">Cari kunjungan pasien beserta dokter, diagnosis, dan status tagihan.</div>
      </div>
      <span class="badge bg-primary-subtle text-primary-emphasis">{{ $kunjungan->total() }} kunjungan</span>
    </div>

    <form method="get" action="/admin/riwayat" class="row g-2 mb-3">
      <div class="col-lg-4">
        <label class="visually-hidden" for="riwayat-q">Cari pasien atau nomor kunjungan</label>
        <input id="riwayat-q" name="q" value="{{ $kataKunci }}" class="form-control" placeholder="Nomor kunjungan, nama pasien, atau NIK">
      </div>
      <div class="col-sm-6 col-lg-2">
        <label class="visually-hidden" for="riwayat-status">Filter status</label>
        <select id="riwayat-status" name="status" class="form-select">
          <option value="">Semua status</option>
          @foreach(['TERDAFTAR', 'DIPINDAHKAN', 'SELESAI', 'DIBATALKAN'] as $status)
            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str_replace('_', ' ', $status) }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-sm-6 col-lg-2">
        <label class="visually-hidden" for="riwayat-mulai">Tanggal mulai</label>
        <input id="riwayat-mulai" type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] ?? '' }}" class="form-control">
      </div>
      <div class="col-sm-6 col-lg-2">
        <label class="visually-hidden" for="riwayat-akhir">Tanggal akhir</label>
        <input id="riwayat-akhir" type="date" name="tanggal_akhir" value="{{ $filters['tanggal_akhir'] ?? '' }}" class="form-control">
      </div>
      <div class="col-sm-6 col-lg-2 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1"><i class="bi bi-search"></i> Cari</button>
        <a href="/admin/riwayat" class="btn btn-outline-secondary">Reset</a>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table align-middle m-0">
        <thead>
          <tr>
            <th>No. Kunjungan</th>
            <th>Pasien</th>
            <th>Dokter &amp; tanggal</th>
            <th>Diagnosis</th>
            <th>Status kunjungan</th>
            <th class="text-end">Tagihan</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($kunjungan as $k)
            @php
              $diagnosisAktif = $k->diagnosis->where('status_diagnosis', 'AKTIF');
              $diagnosisDirevisi = $k->diagnosis->where('status_diagnosis', '!=', 'AKTIF')->count();
            @endphp
            <tr>
              <td class="fw-semibold text-primary">{{ $k->nomor_kunjungan }}</td>
              <td>
                <div class="fw-semibold" style="color:var(--ink)">{{ $k->pasien->nama }}</div>
                <div class="small text-muted">NIK {{ $k->pasien->nomor_identitas }}</div>
              </td>
              <td>
                <div class="fw-medium">{{ $k->jadwal->dokter->nama_dokter }}</div>
                <div class="small text-muted">{{ $k->created_at?->format('d/m/Y H:i') }}</div>
              </td>
              <td>
                @forelse($diagnosisAktif as $detail)
                  <span class="badge bg-primary-subtle text-primary-emphasis mb-1">{{ $detail->diagnosis->kode_diagnosis }} · {{ $detail->diagnosis->nama_diagnosis }}</span>
                @empty
                  <span class="small text-muted">Belum ada diagnosis</span>
                @endforelse
                @if($diagnosisDirevisi > 0)
                  <div class="small text-muted">{{ $diagnosisDirevisi }} diagnosis direvisi</div>
                @endif
              </td>
              <td>
                <span class="badge bg-{{ $warna[$k->status] ?? 'secondary' }}-subtle text-{{ $warna[$k->status] ?? 'secondary' }}-emphasis">{{ str_replace('_', ' ', $k->status) }}</span>
              </td>
              <td class="text-end">
                @if($k->tagihan)
                  <div class="fw-semibold">Rp {{ number_format($k->tagihan->total_biaya, 0, ',', '.') }}</div>
                  <div class="small text-muted">{{ str_replace('_', ' ', $k->tagihan->status_tagihan) }}</div>
                @else
                  <span class="small text-muted">Belum ada</span>
                @endif
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailKunjungan{{ $k->id }}">
                  <i class="bi bi-eye me-1"></i> Detail
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-5">
                <i class="bi bi-journal-x fs-2 d-block mb-1"></i>
                Belum ada riwayat kunjungan yang sesuai.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt-3">{{ $kunjungan->links('pagination::bootstrap-5') }}</div>
  </div>
</div>

@foreach($kunjungan as $k)
  <div class="modal fade" id="detailKunjungan{{ $k->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h6 class="modal-title fw-bold">Detail Kunjungan — {{ $k->nomor_kunjungan }}</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2 small mb-3">
            <div class="col-md-6"><span class="text-muted">Pasien:</span> <span class="fw-semibold">{{ $k->pasien->nama }} ({{ $k->pasien->nomor_identitas }})</span></div>
            <div class="col-md-6"><span class="text-muted">Dokter:</span> <span class="fw-semibold">{{ $k->jadwal->dokter->nama_dokter }}</span></div>
            <div class="col-md-6"><span class="text-muted">Tanggal:</span> <span class="fw-semibold">{{ $k->created_at?->format('d/m/Y H:i') }}</span></div>
            <div class="col-md-6"><span class="text-muted">Status:</span> <span class="fw-semibold">{{ str_replace('_', ' ', $k->status) }}</span></div>
          </div>

          <div class="mb-3">
            <div class="fw-semibold small text-muted mb-1">Catatan pemeriksaan</div>
            <div class="border rounded p-3 bg-light small">
              <div class="mb-1"><strong>Keluhan:</strong> {{ $k->keluhan ?: '-' }}</div>
              <div class="mb-1"><strong>Hasil pemeriksaan:</strong> {{ $k->hasil_pemeriksaan ?: '-' }}</div>
              <div><strong>Catatan tambahan:</strong> {{ $k->catatan_tambahan ?: '-' }}</div>
            </div>
          </div>

          <div class="mb-3">
            <div class="fw-semibold small text-muted mb-1">Diagnosis</div>
            <ul class="list-group list-group-flush border rounded small">
              @forelse($k->diagnosis as $detail)
                <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="fw-semibold">{{ $detail->diagnosis->kode_diagnosis }} · {{ $detail->diagnosis->nama_diagnosis }}</div>
                    @if($detail->alasan_revisi)
                      <div class="text-muted">Alasan revisi: {{ $detail->alasan_revisi }}</div>
                    @endif
                  </div>
                  <span class="badge {{ $detail->status_diagnosis === 'AKTIF' ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">{{ $detail->status_diagnosis }}</span>
                </li>
              @empty
                <li class="list-group-item text-muted">Tidak ada diagnosis tercatat.</li>
              @endforelse
            </ul>
          </div>

          <div class="mb-3">
            <div class="fw-semibold small text-muted mb-1">Tindakan</div>
            <ul class="list-group list-group-flush border rounded small">
              @forelse($k->tindakan as $detail)
                <li class="list-group-item d-flex justify-content-between">
                  <span>{{ $detail->tindakan->nama_tindakan }} × {{ $detail->jumlah }}</span>
                  <span>Rp {{ number_format($detail->biaya_saat_dilakukan * $detail->jumlah, 0, ',', '.') }}</span>
                </li>
              @empty
                <li class="list-group-item text-muted">Tidak ada tindakan tercatat.</li>
              @endforelse
            </ul>
          </div>

          <div class="mb-3">
            <div class="fw-semibold small text-muted mb-1">Resep obat</div>
            <ul class="list-group list-group-flush border rounded small">
              @forelse($k->resep?->detail ?? collect() as $detail)
                <li class="list-group-item">
                  <div class="fw-semibold">{{ $detail->obat->nama_obat }} × {{ $detail->jumlah }} {{ $detail->obat->satuan }}</div>
                  <div class="text-muted">{{ $detail->aturan_penggunaan }} · {{ str_replace('_', ' ', $detail->status_penebusan) }}</div>
                </li>
              @empty
                <li class="list-group-item text-muted">Tidak ada resep obat.</li>
              @endforelse
            </ul>
          </div>

          @if($k->tagihan)
            <div>
              <div class="fw-semibold small text-muted mb-1">Tagihan · {{ str_replace('_', ' ', $k->tagihan->status_tagihan) }}</div>
              <ul class="list-group list-group-flush border rounded small">
                @foreach($k->tagihan->details as $detail)
                  <li class="list-group-item d-flex justify-content-between">
                    <span>{{ $detail->deskripsi }} × {{ $detail->jumlah }}</span>
                    <span>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                  </li>
                @endforeach
                <li class="list-group-item d-flex justify-content-between fw-semibold">
                  <span>Total</span>
                  <span>Rp {{ number_format($k->tagihan->total_biaya, 0, ',', '.') }}</span>
                </li>
              </ul>
            </div>
          @endif
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
@endforeach
@endsection
