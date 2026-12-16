@extends('layout')@section('title','Pemeriksaan Pasien')@section('content')
<div class="card mb-3"><div class="card-body p-4 d-flex flex-wrap align-items-center gap-3">
  <div class="mini-av" style="width:56px;height:56px;font-size:1.3rem">{{ strtoupper(mb_substr($k->pasien->nama,0,1)) }}</div>
  <div class="flex-grow-1">
    <h5 class="fw-bold mb-0" style="color:var(--ink)">{{ $k->pasien->nama }}</h5>
    <div class="small text-muted">{{ $k->nomor_kunjungan }} · NIK {{ $k->pasien->nomor_identitas }}</div>
  </div>
  <div class="small text-muted"><i class="bi bi-calendar3"></i> Lahir: {{ $k->pasien->tanggal_lahir ?: '-' }}<br><i class="bi bi-geo-alt"></i> {{ $k->pasien->alamat ?: '-' }}</div>
  <a href="/dokter" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
</div></div>

<form method="post">@csrf
<div class="card mb-3"><div class="card-body p-4">
  <h6 class="fw-bold mb-3" style="color:var(--ink)"><i class="bi bi-1-circle-fill text-primary me-1"></i> Keluhan &amp; hasil pemeriksaan</h6>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label small fw-semibold">Keluhan</label><textarea name="keluhan" rows="3" class="form-control" placeholder="Keluhan pasien..."></textarea></div>
    <div class="col-md-6"><label class="form-label small fw-semibold">Hasil pemeriksaan</label><textarea name="hasil_pemeriksaan" rows="3" class="form-control" placeholder="Tekanan darah, suhu, dll..."></textarea></div>
  </div>
</div></div>

<div class="card mb-3"><div class="card-body p-4">
  <h6 class="fw-bold mb-1" style="color:var(--ink)"><i class="bi bi-2-circle-fill text-primary me-1"></i> Diagnosis</h6>
  <div class="small text-muted mb-3">Pilih satu atau beberapa diagnosis yang sesuai.</div>
  <div class="dropdown">
    <button class="btn btn-outline-primary dropdown-toggle w-100 text-start" type="button" id="diagnosis-dropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
    <span id="diagnosis-selection-label">Pilih diagnosis</span>
    </button>
    <div class="dropdown-menu w-100 p-2" aria-labelledby="diagnosis-dropdown">
    <label for="diagnosis-search" class="visually-hidden">Cari nama diagnosis</label>
    <input type="search" id="diagnosis-search" class="form-control mb-2" placeholder="Cari nama diagnosis...">
    <div class="diagnosis-options">
    @foreach($diagnosis as $d)
      <label class="dropdown-item d-flex align-items-center gap-2 diagnosis-option" data-diagnosis="{{ mb_strtolower($d->nama_diagnosis) }}">
        <input type="checkbox" class="form-check-input m-0 diagnosis-checkbox" id="dg{{ $d->id }}" name="diagnosis[]" value="{{ $d->id }}" @checked(in_array($d->id, $diagnosisTerpilih))>
        <span>{{ $d->nama_diagnosis }}</span>
      </label>
    @endforeach
    @if($diagnosis->isEmpty())<div class="small text-muted p-2">Katalog diagnosis belum memiliki data.</div>@endif
    </div>
    </div>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top mt-3 pt-3">
    <div>
      <div class="fw-semibold" style="color:var(--ink)">Diagnosis tidak ada di daftar?</div>
      <div class="small text-muted">Tambahkan diagnosis baru ke katalog dan kunjungan ini.</div>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalTambahDiagnosis">
      <i class="bi bi-plus-lg me-1"></i> Tambah diagnosis
    </button>
  </div>
</div></div>

<div class="card mb-3"><div class="card-body p-4">
  <h6 class="fw-bold mb-1" style="color:var(--ink)"><i class="bi bi-3-circle-fill text-primary me-1"></i> Tindakan</h6>
  <div class="small text-muted mb-3">Isi jumlah untuk tindakan yang dilakukan, biarkan 0 jika tidak.</div>
  <div class="row g-2">
  @foreach($tindakan as $t)
    <div class="col-md-6 col-xl-4"><div class="d-flex align-items-center justify-content-between gap-2 p-3 rounded-3" style="background:#f3f9fe;border:1px solid var(--line)">
      <div class="lh-sm"><div class="fw-semibold" style="color:var(--ink)">{{ $t->nama_tindakan }}</div><div class="small text-muted">Rp {{ number_format($t->biaya_standar,0,',','.') }}</div></div>
      <input type="number" min="0" value="0" name="tindakan[{{ $t->id }}]" class="form-control form-control-sm text-center" style="width:72px">
    </div></div>
  @endforeach
  </div>
</div></div>

<div class="card mb-3"><div class="card-body p-4">
  <h6 class="fw-bold mb-1" style="color:var(--ink)"><i class="bi bi-4-circle-fill text-primary me-1"></i> Resep obat</h6>
  <div class="small text-muted mb-3">Tambahkan obat sesuai kebutuhan. Jika stok tidak cukup, resep tetap tersimpan dan kasir akan melihat peringatannya.</div>
  <div id="prescription-rows">
  @for($i=0;$i<3;$i++)
  <div class="row g-2 mb-2 prescription-row">
    <div class="col-md-4"><select name="resep[{{ $i }}][obat_id]" class="form-select"><option value="">— Pilih obat —</option>
      @foreach($obat as $o)@php $stok=optional($o->stok)->jumlah_stok ?? 0; @endphp<option value="{{ $o->id }}">{{ $o->nama_obat }} — {{ $stok>0 ? 'stok '.$stok : 'STOK HABIS' }}</option>@endforeach</select></div>
    <div class="col-md-2"><input type="number" min="1" name="resep[{{ $i }}][jumlah]" class="form-control" placeholder="Jumlah"></div>
    <div class="col-md-5"><input name="resep[{{ $i }}][aturan]" class="form-control" placeholder="Aturan pakai sesuai instruksi dokter"></div>
    <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-prescription" title="Hapus baris"><i class="bi bi-x-lg"></i></button></div>
  </div>
  @endfor
  </div>
  <button type="button" id="add-prescription" class="btn btn-sm btn-outline-primary mt-2"><i class="bi bi-plus-lg"></i> Tambah obat</button>
  <template id="prescription-template">
    <div class="row g-2 mb-2 prescription-row">
      <div class="col-md-4"><select name="resep[__INDEX__][obat_id]" class="form-select"><option value="">— Pilih obat —</option>
        @foreach($obat as $o)@php $stok=optional($o->stok)->jumlah_stok ?? 0; @endphp<option value="{{ $o->id }}">{{ $o->nama_obat }} — {{ $stok>0 ? 'stok '.$stok : 'STOK HABIS' }}</option>@endforeach</select></div>
      <div class="col-md-2"><input type="number" min="1" name="resep[__INDEX__][jumlah]" class="form-control" placeholder="Jumlah"></div>
      <div class="col-md-5"><input name="resep[__INDEX__][aturan]" class="form-control" placeholder="Aturan pakai sesuai instruksi dokter"></div>
      <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-prescription" title="Hapus baris"><i class="bi bi-x-lg"></i></button></div>
    </div>
  </template>
</div></div>

<div class="card mb-4"><div class="card-body p-4">
  <h6 class="fw-bold mb-3" style="color:var(--ink)"><i class="bi bi-5-circle-fill text-primary me-1"></i> Catatan tambahan</h6>
  <textarea name="catatan_tambahan" rows="2" class="form-control" placeholder="Catatan untuk pasien atau petugas..."></textarea>
</div></div>

<div class="d-flex justify-content-end gap-2">
  <a href="/dokter" class="btn btn-outline-primary px-4">Batal</a>
  <button class="btn btn-primary px-4"><i class="bi bi-check2-circle"></i> Simpan &amp; hitung biaya</button>
</div>
</form>

<div class="modal fade" id="modalTambahDiagnosis" tabindex="-1" aria-labelledby="modalTambahDiagnosisLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="/dokter/periksa/{{ $k->id }}/diagnosis" class="modal-content">
      @csrf
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="modalTambahDiagnosisLabel">Tambah Diagnosis Baru</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted">Diagnosis akan disimpan ke katalog dan langsung dipilih untuk kunjungan ini.</p>
        <div class="mb-3">
          <label for="kode-diagnosis-baru" class="form-label small fw-semibold">Kode diagnosis</label>
          <input id="kode-diagnosis-baru" name="kode_diagnosis" value="{{ old('kode_diagnosis') }}" class="form-control" maxlength="10" placeholder="Contoh: J11.1" required>
        </div>
        <div>
          <label for="nama-diagnosis-baru" class="form-label small fw-semibold">Nama diagnosis</label>
          <input id="nama-diagnosis-baru" name="nama_diagnosis" value="{{ old('nama_diagnosis') }}" class="form-control" maxlength="255" placeholder="Nama diagnosis" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Simpan Diagnosis</button>
      </div>
    </form>
  </div>
</div>

<script>
  const diagnosisSearch = document.getElementById('diagnosis-search');
  const diagnosisCheckboxes = document.querySelectorAll('.diagnosis-checkbox');
  const diagnosisSelectionLabel = document.getElementById('diagnosis-selection-label');

  diagnosisSearch?.addEventListener('input', () => {
    const query = diagnosisSearch.value.trim().toLocaleLowerCase();
    document.querySelectorAll('.diagnosis-option').forEach((option) => {
      option.hidden = !option.dataset.diagnosis.includes(query);
    });
  });

  const updateDiagnosisSelectionLabel = () => {
    const selectedCount = document.querySelectorAll('.diagnosis-checkbox:checked').length;
    diagnosisSelectionLabel.textContent = selectedCount
      ? `${selectedCount} diagnosis dipilih`
      : 'Pilih diagnosis';
  };

  diagnosisCheckboxes.forEach((checkbox) => {
    checkbox.addEventListener('change', updateDiagnosisSelectionLabel);
  });
  updateDiagnosisSelectionLabel();

  let nextPrescriptionIndex = 3;
  document.getElementById('add-prescription')?.addEventListener('click', () => {
    const template = document.getElementById('prescription-template').innerHTML;
    document.getElementById('prescription-rows').insertAdjacentHTML(
      'beforeend',
      template.replaceAll('__INDEX__', nextPrescriptionIndex++)
    );
  });

  document.getElementById('prescription-rows')?.addEventListener('click', (event) => {
    const button = event.target.closest('.remove-prescription');
    if (button && document.querySelectorAll('.prescription-row').length > 1) {
      button.closest('.prescription-row').remove();
    }
  });
</script>
@endsection