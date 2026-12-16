<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan Klinik</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
    h1 { font-size: 18px; margin: 0 0 4px; }
    .periode { color: #64748b; margin-bottom: 16px; }
    .summary { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    .summary td { width: 16.66%; border: 1px solid #dbe5ec; padding: 8px; }
    .summary strong { display: block; font-size: 13px; }
    table.detail { width: 100%; border-collapse: collapse; }
    table.detail th { background: #edf6fc; color: #475569; text-transform: uppercase; font-size: 9px; }
    table.detail th, table.detail td { border: 1px solid #dbe5ec; padding: 6px; }
    .right { text-align: right; }
  </style>
</head>
<body>
  <h1>Laporan Klinik Sehat Bersama</h1>
  <div class="periode">Periode {{ $filters['tanggal_mulai'] }} s/d {{ $filters['tanggal_akhir'] }}</div>

  <table class="summary">
    <tr>
      <td>Total kunjungan<strong>{{ $ringkasan['totalKunjungan'] }}</strong></td>
      <td>Selesai<strong>{{ $ringkasan['selesai'] }}</strong></td>
      <td>Menunggu<strong>{{ $ringkasan['menunggu'] }}</strong></td>
      <td>Dibatalkan<strong>{{ $ringkasan['dibatalkan'] }}</strong></td>
      <td>Total tagihan<strong>Rp {{ number_format($ringkasan['totalTagihan'], 0, ',', '.') }}</strong></td>
      <td>Pembayaran lunas<strong>Rp {{ number_format($ringkasan['totalDibayar'], 0, ',', '.') }}</strong></td>
    </tr>
  </table>

  <table class="detail">
    <thead>
      <tr>
        <th>Tanggal</th>
        <th>No. Kunjungan</th>
        <th>Pasien</th>
        <th>Dokter</th>
        <th>Status</th>
        <th class="right">Tagihan</th>
      </tr>
    </thead>
    <tbody>
      @forelse($kunjungan as $item)
        <tr>
          <td>{{ $item->created_at?->format('d/m/Y') }}</td>
          <td>{{ $item->nomor_kunjungan }}</td>
          <td>{{ $item->pasien->nama }}</td>
          <td>{{ $item->jadwal->dokter->nama_dokter }}</td>
          <td>{{ str_replace('_', ' ', $item->status) }}</td>
          <td class="right">Rp {{ number_format($item->tagihan?->total_biaya ?? 0, 0, ',', '.') }}</td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center">Tidak ada kunjungan pada periode ini.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
