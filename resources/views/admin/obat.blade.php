@extends('layout')
@section('title', 'Kelola Data Obat')

@section('content')
<div class="card mb-3">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h6 class="section-title m-0"><i class="bi bi-capsule text-primary me-1"></i> Tambah Obat</h6>
        <div class="small text-muted mt-1">Catat obat, satuan, harga, dan stok awal.</div>
      </div>
    </div>
    <form method="post" action="/admin/obat" class="row g-2 align-items-end">
      @csrf
      <div class="col-md-4">
        <label for="nama-obat" class="form-label small fw-semibold">Nama obat</label>
        <input id="nama-obat" name="nama_obat" value="{{ old('nama_obat') }}" class="form-control" placeholder="Contoh: Paracetamol 500mg" required>
      </div>
      <div class="col-sm-4 col-md-2">
        <label for="satuan-obat" class="form-label small fw-semibold">Satuan</label>
        <input id="satuan-obat" name="satuan" value="{{ old('satuan') }}" class="form-control" placeholder="Tablet" required>
      </div>
      <div class="col-sm-4 col-md-2">
        <label for="harga-obat" class="form-label small fw-semibold">Harga satuan (Rp)</label>
        <input id="harga-obat" type="number" name="harga_satuan" value="{{ old('harga_satuan') }}" min="0" step="0.01" class="form-control" required>
      </div>
      <div class="col-sm-4 col-md-2">
        <label for="stok-obat" class="form-label small fw-semibold">Stok awal</label>
        <input id="stok-obat" type="number" name="jumlah_stok" value="{{ old('jumlah_stok', 0) }}" min="0" step="1" class="form-control" required>
      </div>
      <div class="col-md-2">
        <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Simpan Obat</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h6 class="section-title m-0">Daftar Obat &amp; Stok</h6>
        <div class="small text-muted mt-1">Obat yang sudah digunakan pada resep tidak dapat dihapus agar riwayat klinik tetap utuh.</div>
      </div>
      <span class="badge bg-primary-subtle text-primary-emphasis">{{ $obat->total() }} obat</span>
    </div>

    <form method="get" action="/admin/obat" class="input-group mb-3">
      <label class="visually-hidden" for="obat-q">Cari nama obat</label>
      <input id="obat-q" name="q" value="{{ $kataKunci }}" class="form-control" placeholder="Cari nama obat...">
      <button class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
      @if($kataKunci)
        <a href="/admin/obat" class="btn btn-outline-secondary">Reset</a>
      @endif
    </form>

    <div class="table-responsive">
      <table class="table align-middle m-0">
        <thead>
          <tr>
            <th>Nama obat</th>
            <th>Satuan</th>
            <th class="text-end">Harga satuan</th>
            <th class="text-end">Stok tersedia</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($obat as $item)
            @php $jumlahStok = (int) (optional($item->stok)->jumlah_stok ?? 0); @endphp
            <tr>
              <td class="fw-semibold" style="color:var(--ink)">{{ $item->nama_obat }}</td>
              <td>{{ $item->satuan }}</td>
              <td class="text-end">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
              <td class="text-end">
                <span class="badge bg-{{ $jumlahStok > 0 ? 'success' : 'danger' }}-subtle text-{{ $jumlahStok > 0 ? 'success' : 'danger' }}-emphasis">
                  {{ number_format($jumlahStok, 0, ',', '.') }} {{ $item->satuan }}
                </span>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editObat{{ $item->id }}">
                    <i class="bi bi-pencil"></i> Ubah
                  </button>
                  <form method="post" action="/admin/obat/{{ $item->id }}" onsubmit="return confirm('Hapus obat {{ $item->nama_obat }}?')">
                    @csrf
                    @method('delete')
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-muted py-5">
                <i class="bi bi-capsule fs-2 d-block mb-1"></i>
                Belum ada obat yang sesuai.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt-3">{{ $obat->links('pagination::bootstrap-5') }}</div>
  </div>
</div>

@foreach($obat as $item)
  @php $jumlahStok = (int) (optional($item->stok)->jumlah_stok ?? 0); @endphp
  <div class="modal fade" id="editObat{{ $item->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="post" action="/admin/obat/{{ $item->id }}" class="modal-content">
        @csrf
        @method('put')
        <div class="modal-header">
          <h6 class="modal-title fw-bold">Ubah Data Obat</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body d-grid gap-3">
          <div>
            <label for="nama-obat-{{ $item->id }}" class="form-label small fw-semibold">Nama obat</label>
            <input id="nama-obat-{{ $item->id }}" name="nama_obat" value="{{ $item->nama_obat }}" class="form-control" required>
          </div>
          <div>
            <label for="satuan-obat-{{ $item->id }}" class="form-label small fw-semibold">Satuan</label>
            <input id="satuan-obat-{{ $item->id }}" name="satuan" value="{{ $item->satuan }}" class="form-control" required>
          </div>
          <div>
            <label for="harga-obat-{{ $item->id }}" class="form-label small fw-semibold">Harga satuan (Rp)</label>
            <input id="harga-obat-{{ $item->id }}" type="number" name="harga_satuan" value="{{ $item->harga_satuan }}" min="0" step="0.01" class="form-control" required>
          </div>
          <div>
            <label for="stok-obat-{{ $item->id }}" class="form-label small fw-semibold">Stok tersedia</label>
            <input id="stok-obat-{{ $item->id }}" type="number" name="jumlah_stok" value="{{ $jumlahStok }}" min="0" step="1" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
@endforeach
@endsection
