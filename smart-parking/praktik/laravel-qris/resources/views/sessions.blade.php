@extends('layout')
@section('title', 'Sesi parkir | Sandbox')
@section('content')
<h1>Sesi parkir</h1>
<p>ESP32 membuat sesi saat tombol masuk ditekan. Pilih sesi yang sama dengan ID pada Serial Monitor.</p>
@if ($sessions->isEmpty())
    <section class="empty"><h2>Belum ada sesi</h2><p>Jalankan uji API pada tahap 5 tutorial, atau nyalakan simulator ESP32 lalu tekan tombol masuk.</p></section>
@else
    <table>
        <caption>30 sesi terbaru atau seluruh sesi jika jumlahnya lebih sedikit</caption>
        <thead><tr><th>Sesi dan perangkat</th><th>Status sesi</th><th>Tagihan</th><th>Pembayaran</th></tr></thead>
        <tbody>
        @foreach ($sessions as $session)
            <tr>
                <td data-label="Sesi"><div><a href="/p/{{ $session->id }}">Sesi #{{ $session->id }}</a><br><small>{{ $session->device_id }}</small></div></td>
                <td data-label="Status sesi"><span>{{ ['pending'=>'Menunggu pembayaran', 'paid'=>'Lunas', 'closed'=>'Selesai', 'expired'=>'Tagihan berakhir'][$session->status] ?? $session->status }}</span></td>
                <td data-label="Tagihan"><span>Rp{{ number_format($session->expected_amount, 0, ',', '.') }}</span></td>
                <td data-label="Midtrans"><span>{{ ['not_created'=>'Belum dibuat', 'pending'=>'Menunggu pembayaran', 'settlement'=>'Lunas', 'expire'=>'Kedaluwarsa', 'cancel'=>'Dibatalkan', 'deny'=>'Ditolak', 'failure'=>'Gagal'][$session->payment_status] ?? $session->payment_status }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
<p><a href="/">Muat ulang daftar sesi</a></p>
@endsection
