@extends('layout')
@section('title', 'Tambah Pasien Baru')

@section('content')
<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
          <div>
            <h6 class="section-title mb-1"><i class="bi bi-person-plus-fill text-primary me-1"></i> Registrasi Pasien Baru</h6>
            <div class="small text-muted">Setelah disimpan, Anda akan langsung diarahkan untuk memilih polis asuransi &amp; jadwal dokter.</div>
          </div>
          <a href="/admin/pendaftaran" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
          </a>
        </div>

        <form method="post" action="/admin/pasien" class="row g-3">
          @csrf
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Nomor Identitas (NIK) <span class="text-danger">*</span></label>
            <input class="form-control @error('nomor_identitas') is-invalid @enderror" name="nomor_identitas" value="{{ old('nomor_identitas') }}" placeholder="16 digit NIK sesuai KTP" required>
            @error('nomor_identitas')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input class="form-control @error('nama') is-invalid @enderror" name="nama" value="{{ old('nama') }}" placeholder="Nama lengkap pasien" required>
            @error('nama')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tanggal Lahir</label>
            <input type="date" class="form-control" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">No. Telepon</label>
            <input class="form-control" name="no_telepon" value="{{ old('no_telepon') }}" placeholder="08xxxxxxxxxx">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Alamat Lengkap</label>
            <textarea class="form-control" name="alamat" rows="2" placeholder="Alamat domisili pasien">{{ old('alamat') }}</textarea>
          </div>
          <div class="col-12 pt-2 d-flex justify-content-end gap-2">
            <a href="/admin/pendaftaran" class="btn btn-light">Batal</a>
            <button type="submit" class="btn btn-primary px-4">
              <i class="bi bi-save me-1"></i> Simpan &amp; Lanjut Pilih Jadwal
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection