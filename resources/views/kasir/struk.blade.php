@extends('layout')
@section('title', 'Struk Pembayaran')

@section('content')
@php
  $kunjungan = $t->kunjungan;
  $pasien = $kunjungan->pasien;
  $rp = fn ($nominal) => 'Rp ' . number_format($nominal, 0, ',', '.');
@endphp

<style>
  @media print {
    @page { size: 80mm auto; margin: 5mm; }
    body { background: #fff !important; color: #000 !important; font-size: 11px !important; }
    #sb, .topbar, .no-print { display: none !important; }
    .content { margin: 0 !important; min-height: 0 !important; }
    .content > .p-3 { padding: 0 !important; }
    .receipt-page { max-width: none !important; border: 0 !important; box-shadow: none !important; }
    .receipt-page .card-body { padding: 0 !important; }
    .receipt-page .table th, .receipt-page .table td { padding: 4px 2px !important; font-size: 10px !important; }
  }
</style>

<div class="d-flex justify-content-end gap-2 mb-3 no-print">
  <a href="/kasir/{{ $t->id }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Kembali ke Tagihan</a>
  <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak Struk</button>
</div>

<div class="card receipt-page mx-auto" style="max-width:720px">
  <div class="card-body p-4 p-md-5">
    <div class="text-center border-bottom pb-3 mb-3">
      <h4 class="fw-bold mb-1" style="color:var(--ink)">Klinik Sehat Bersama</h4>
      <div class="small text-muted">Bukti pembayaran layanan klinik</div>
    </div>

    <div class="row g-2 small mb-3">
      <div class="col-6"><span class="text-muted">No. Kunjungan</span><div class="fw-semibold">{{ $kunjungan->nomor_kunjungan }}</div></div>
      <div class="col-6 text-end"><span class="text-muted">Tanggal</span><div class="fw-semibold">{{ $t->updated_at?->format('d/m/Y H:i') }}</div></div>
      <div class="col-6"><span class="text-muted">Pasien</span><div class="fw-semibold">{{ $pasien->nama }}</div></div>
      <div class="col-6 text-end"><span class="text-muted">NIK</span><div class="fw-semibold">{{ $pasien->nomor_identitas }}</div></div>
      <div class="col-6"><span class="text-muted">Dokter</span><div class="fw-semibold">{{ $kunjungan->jadwal->dokter->nama_dokter }}</div></div>
      <div class="col-6 text-end"><span class="text-muted">Status</span><div class="fw-semibold">{{ str_replace('_', ' ', $t->status_tagihan) }}</div></div>
    </div>

    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Rincian</th>
            <th class="text-end">Jumlah</th>
            <th class="text-end">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          @foreach($t->details as $detail)
            <tr>
              <td>{{ $detail->deskripsi }}<div class="small text-muted">{{ $detail->jenis_biaya }} · {{ $rp($detail->harga_satuan) }}/unit</div></td>
              <td class="text-end">{{ $detail->jumlah }}</td>
              <td class="text-end">{{ $rp($detail->subtotal) }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr><td colspan="2" class="fw-semibold">Total biaya</td><td class="text-end fw-semibold">{{ $rp($t->total_biaya) }}</td></tr>
          <tr><td colspan="2">Ditanggung asuransi</td><td class="text-end">{{ $rp($t->ditanggung_asuransi) }}</td></tr>
          <tr><td colspan="2">Dibayar pasien</td><td class="text-end">{{ $rp($t->ditanggung_pasien) }}</td></tr>
        </tfoot>
      </table>
    </div>

    <div class="border-top pt-3">
      <div class="fw-semibold mb-2">Pembayaran</div>
      @foreach($t->pembayaran as $pembayaran)
        <div class="d-flex justify-content-between small mb-1">
          <span>{{ $pembayaran->metode }} · {{ $pembayaran->created_at?->format('d/m/Y H:i') }}</span>
          <span>{{ $rp($pembayaran->jumlah_dibayar) }}</span>
        </div>
      @endforeach
    </div>

    <div class="text-center border-top mt-3 pt-3 small">
      Terima kasih telah berkunjung.<br>
      Semoga lekas sehat kembali.
    </div>
  </div>
</div>
@endsection
