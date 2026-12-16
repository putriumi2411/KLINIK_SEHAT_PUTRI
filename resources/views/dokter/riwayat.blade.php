@extends('layout')
@section('title', 'Riwayat Pemeriksaan')

@section('content')
<div class="card">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h6 class="section-title m-0">
        <i class="bi bi-file-earmark-medical text-primary me-1"></i> Riwayat Pemeriksaan Pasien
      </h6>
      <form method="get" action="/dokter/riwayat" class="d-flex gap-2">
        <input type="date" name="tanggal" value="{{ $tanggal ?? '' }}" class="form-control form-control-sm">
        <button class="btn btn-sm btn-primary">Filter</button>
        @if(!empty($tanggal))
          <a href="/dokter/riwayat" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
      </form>
    </div>

    <div class="table-responsive">
      <table class="table align-middle m-0">
        <thead>
          <tr>
            <th>No. Kunjungan</th>
            <th>Pasien</th>
            <th>Tanggal & Jam</th>
            <th>Diagnosis Aktif</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($riwayat as $k)
            @php
              $diagAktif = $k->diagnosis->where('status_diagnosis', 'AKTIF');
              $diagRiwayat = $k->diagnosis->where('status_diagnosis', '!=', 'AKTIF');
            @endphp
            <tr>
              <td class="fw-semibold">{{ $k->nomor_kunjungan }}</td>
              <td>
                <div class="fw-semibold" style="color:var(--ink)">{{ $k->pasien->nama }}</div>
                <div class="small text-muted">NIK {{ $k->pasien->nomor_identitas }}</div>
              </td>
              <td class="small text-muted">
                <div>{{ $k->created_at?->format('d/m/Y') }}</div>
                <div>{{ substr($k->jadwal->jam_mulai, 0, 5) }}–{{ substr($k->jadwal->jam_selesai, 0, 5) }}</div>
              </td>
              <td>
                @forelse($diagAktif as $d)
                  <span class="badge bg-primary-subtle text-primary-emphasis mb-1">
                    {{ $d->diagnosis->kode_diagnosis ?? $d->diagnosis->kode ?? '' }}
                    {{ $d->diagnosis->nama_diagnosis ?? $d->diagnosis->nama ?? '-' }}
                  </span>
                @empty
                  <span class="text-muted small">-</span>
                @endforelse
                @if($diagRiwayat->isNotEmpty())
                  <div class="small text-muted">{{ $diagRiwayat->count() }} riwayat perubahan</div>
                @endif
              </td>
              <td>
                <span class="badge bg-success-subtle text-success-emphasis">SELESAI</span>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDetail{{ $k->id }}">
                    Detail
                  </button>
                  @if($diagAktif->isNotEmpty())
                    <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalUbah{{ $k->id }}">
                      Ubah Diagnosis
                    </button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-muted py-5">
                Belum ada riwayat pemeriksaan pada tanggal ini.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

{{-- Modal ditempatkan di luar tabel agar tag <form> tidak terpotong --}}
@foreach($riwayat as $k)
  @php
    $diagAktif = $k->diagnosis->where('status_diagnosis', 'AKTIF');
    $daftarResep = $k->resep instanceof \Illuminate\Database\Eloquent\Collection
      ? $k->resep
      : collect([$k->resep])->filter();
  @endphp

  {{-- Modal Detail Pemeriksaan --}}
  <div class="modal fade" id="modalDetail{{ $k->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h6 class="modal-title fw-bold">Detail Pemeriksaan — {{ $k->nomor_kunjungan }}</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2 mb-3 small">
            <div class="col-md-6">
              <span class="text-muted">Pasien:</span>
              <span class="fw-semibold">{{ $k->pasien->nama }} ({{ $k->pasien->nomor_identitas }})</span>
            </div>
            <div class="col-md-6">
              <span class="text-muted">Waktu:</span>
              <span class="fw-semibold">{{ $k->created_at?->format('d/m/Y H:i') }}</span>
            </div>
          </div>

          <div class="mb-3">
            <div class="fw-semibold small text-muted mb-1">Catatan Pemeriksaan</div>
            <div class="border rounded p-3 bg-light small">
              <div class="mb-1"><strong>Keluhan:</strong> {{ $k->keluhan ?: '-' }}</div>
              <div class="mb-1"><strong>Hasil Pemeriksaan:</strong> {{ $k->hasil_pemeriksaan ?: '-' }}</div>
              <div><strong>Catatan Tambahan:</strong> {{ $k->catatan_tambahan ?: '-' }}</div>
            </div>
          </div>

          <div class="mb-3">
            <div class="fw-semibold small text-muted mb-1">Diagnosis</div>
            <ul class="list-group list-group-flush border rounded small">
              @forelse($k->diagnosis as $d)
                <li class="list-group-item d-flex justify-content-between align-items-start">
                  <div>
                    <div class="fw-semibold">
                      {{ $d->diagnosis->kode_diagnosis ?? $d->diagnosis->kode ?? '' }}
                      {{ $d->diagnosis->nama_diagnosis ?? $d->diagnosis->nama ?? '-' }}
                    </div>
                    @if(!empty($d->alasan_revisi ?? $d->alasan))
                      <div class="text-muted">Alasan perubahan: {{ $d->alasan_revisi ?? $d->alasan }}</div>
                    @endif
                  </div>
                  <span class="badge {{ $d->status_diagnosis === 'AKTIF' ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                    {{ $d->status_diagnosis }}
                  </span>
                </li>
              @empty
                <li class="list-group-item text-muted">Tidak ada diagnosis.</li>
              @endforelse
            </ul>
          </div>

          <div class="mb-3">
            <div class="fw-semibold small text-muted mb-1">Tindakan Medis</div>
            <ul class="list-group list-group-flush border rounded small">
              @forelse($k->tindakan as $t)
                <li class="list-group-item d-flex justify-content-between">
                  <span>{{ $t->tindakan->nama_tindakan ?? $t->tindakan->nama ?? '-' }} ({{ $t->jumlah }}x)</span>
                  <span>Rp {{ number_format($t->biaya_saat_dilakukan * $t->jumlah, 0, ',', '.') }}</span>
                </li>
              @empty
                <li class="list-group-item text-muted">Tidak ada tindakan.</li>
              @endforelse
            </ul>
          </div>

          <div>
            <div class="fw-semibold small text-muted mb-1">Resep Obat</div>
            <ul class="list-group list-group-flush border rounded small">
              @php $adaObat = false; @endphp
              @foreach($daftarResep as $resep)
                @foreach($resep->detail as $item)
                  @php $adaObat = true; @endphp
                  <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                      <div class="fw-semibold">{{ $item->obat->nama_obat ?? '-' }} ({{ $item->jumlah }})</div>
                      <div class="text-muted">Aturan: {{ $item->aturan_penggunaan }}</div>
                    </div>
                    <span class="badge {{ $item->stok_tersedia ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">
                      {{ $item->stok_tersedia ? 'Stok Tersedia' : 'Stok Kosong' }}
                    </span>
                  </li>
                @endforeach
              @endforeach
              @if(!$adaObat)
                <li class="list-group-item text-muted">Tidak ada resep obat.</li>
              @endif
            </ul>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Modal Ubah Diagnosis --}}
  <div class="modal fade" id="modalUbah{{ $k->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h6 class="modal-title fw-bold">Ubah Diagnosis — {{ $k->pasien->nama }}</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          @foreach($diagAktif as $d)
            <form method="post" action="{{ url('/dokter/diagnosis/' . $d->id . '/revisi') }}" class="border rounded p-3 {{ !$loop->last ? 'mb-3' : '' }}">
              @csrf
              <div class="small text-muted">Diagnosis Saat Ini:</div>
              <div class="fw-semibold mb-2">
                {{ $d->diagnosis->kode_diagnosis ?? $d->diagnosis->kode ?? '' }}
                {{ $d->diagnosis->nama_diagnosis ?? $d->diagnosis->nama ?? '-' }}
              </div>
              <div class="mb-2">
                <label class="form-label small fw-semibold">Diagnosis Baru</label>
                <select name="diagnosis_id" class="form-select form-select-sm" required>
                  <option value="">-- Pilih Diagnosis --</option>
                  @foreach($diagnosis as $diag)
                    <option value="{{ $diag->id }}" @selected($diag->id == $d->diagnosis_id)>
                      {{ $diag->kode_diagnosis ?? $diag->kode ?? '' }} - {{ $diag->nama_diagnosis ?? $diag->nama ?? '' }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Alasan Perubahan</label>
                <textarea name="alasan" rows="2" class="form-control form-control-sm" placeholder="Tuliskan alasan perubahan diagnosis..." required></textarea>
              </div>
              <button type="submit" class="btn btn-sm btn-warning">Simpan Perubahan</button>
            </form>
          @endforeach
        </div>
      </div>
    </div>
  </div>
@endforeach
@endsection