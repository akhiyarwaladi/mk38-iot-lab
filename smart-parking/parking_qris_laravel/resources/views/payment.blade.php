@extends('layout')
@section('title', 'Pembayaran sesi #'.$session->id.' | Sandbox')
@section('content')
<p><a href="/">Daftar sesi</a></p>
<h1>Pembayaran sesi #{{ $session->id }}</h1>
<div class="payment">
    <section aria-label="QRIS tagihan">
        <p class="price">Rp{{ number_format($session->expected_amount, 0, ',', '.') }}</p>
        @if ($session->qr_url && $session->status === 'pending')
            <div class="qr-visual"><img id="qris-image" class="qris" src="{{ $session->qr_url }}" width="320" height="320" alt="QRIS Sandbox untuk tagihan sesi {{ $session->id }} senilai {{ $session->expected_amount }} rupiah"></div>
            <p id="qris-image-state" role="status">Memuat gambar QRIS…</p>
            <p>Salin URL gambar ini ke simulator QRIS resmi.</p>
            <label for="qr-url">URL gambar QRIS</label>
            <textarea id="qr-url" rows="4" readonly>{{ $session->qr_url }}</textarea>
            <p><a href="{{ $session->qr_url }}" target="_blank" rel="noopener noreferrer">Buka gambar QRIS</a></p>
        @elseif ($session->status === 'pending')
            <div class="qr-placeholder"><p>QRIS belum tersedia.</p><p>Jalankan <code>php artisan parking:watch</code> atau buat tagihan dengan tombol berikut.</p></div>
            <form method="post" action="/p/{{ $session->id }}/charge">@csrf<button type="submit">Buat tagihan QRIS</button></form>
        @else
            <div class="qr-placeholder"><p>{{ $session->status === 'expired' ? 'Tagihan berakhir. Palang tetap tertutup.' : 'Pembayaran sudah terverifikasi.' }}</p><p>QRIS tidak ditampilkan untuk pembayaran ulang.</p></div>
        @endif
    </section>
    <section aria-label="Rincian dan status pembayaran">
        <h2>Rincian tagihan</h2>
        <dl>
            <dt>Status sesi</dt><dd id="parking-status">{{ ['pending'=>'Menunggu pembayaran', 'paid'=>'Lunas', 'closed'=>'Selesai', 'expired'=>'Tagihan berakhir'][$session->status] ?? $session->status }}</dd>
            <dt>Status Midtrans</dt><dd id="provider-status">{{ $session->payment_status }}</dd>
            <dt>Nominal terverifikasi</dt><dd id="paid-amount">Rp{{ number_format($session->amount, 0, ',', '.') }}</dd>
            <dt>Perangkat</dt><dd>{{ $session->device_id }}</dd>
            <dt>Boot ID</dt><dd>{{ $session->boot_id }}</dd>
            <dt>Order ID</dt><dd>{{ $session->order_id }}</dd>
            <dt>Transaction ID</dt><dd>{{ $session->transaction_id ?? 'Belum tersedia' }}</dd>
        </dl>
        <p id="read-status" role="status">Status database dibaca setiap 5 detik.</p>
        @if ($session->last_error)<p role="alert" class="error">{{ $session->last_error }}</p>@endif
        @if ($session->status === 'pending')
            <form method="post" action="/p/{{ $session->id }}/sync">@csrf<button type="submit">Periksa ke Midtrans</button></form>
            <p>Backend memberi jeda minimal 10 detik antarpermintaan status. Tombol ini tidak menandai pembayaran lunas.</p>
        @endif
    </section>
</div>
@if ($session->status === 'pending')
<section class="instructions">
    <h2>Bayar melalui simulator Sandbox</h2>
    <ol>
        <li>Buka <a href="https://docs.midtrans.com/docs/testing-payment-on-sandbox" target="_blank" rel="noopener noreferrer">panduan simulator resmi Midtrans</a>, lalu pilih simulator QRIS yang sesuai dengan akun.</li>
        <li>Masukkan URL gambar QRIS sesi ini, periksa order dan nominal, lalu simulasikan pembayaran berhasil.</li>
        <li>Biarkan <code>parking:watch</code> berjalan. Setelah status penyedia <code>settlement</code> terverifikasi, sesi menjadi lunas dan ESP32 membuka palang.</li>
    </ol>
    <p>Jangan memindai QRIS ini dengan aplikasi bank atau dompet digital sungguhan.</p>
</section>
@endif
<script>
const id = @json($session->id);
const initialStatus = @json($session->status);
const initialPayment = @json($session->payment_status);
const labels = {pending: 'Menunggu pembayaran', paid: 'Lunas', closed: 'Selesai', expired: 'Tagihan berakhir'};
const qrImage = document.querySelector('#qris-image');
if (qrImage) {
    const imageState = document.querySelector('#qris-image-state');
    const imageLoaded = () => { imageState.textContent = 'Gambar QRIS siap. Cocokkan sesi dan nominal sebelum simulasi.'; };
    const imageFailed = () => { imageState.textContent = 'Gambar QRIS belum dapat dimuat. Periksa internet atau gunakan tautan Buka gambar QRIS.'; };
    qrImage.addEventListener('load', imageLoaded);
    qrImage.addEventListener('error', imageFailed);
    if (qrImage.complete) qrImage.naturalWidth > 0 ? imageLoaded() : imageFailed();
}
let reading = false;
async function readStatus() {
    if (reading) return;
    reading = true;
    try {
        const response = await fetch(`/api/sessions/${id}`, {headers: {Accept: 'application/json'}, cache: 'no-store'});
        if (!response.ok) throw new Error('server');
        const data = await response.json();
        document.querySelector('#parking-status').textContent = labels[data.status] ?? data.status;
        document.querySelector('#provider-status').textContent = data.payment_status;
        document.querySelector('#paid-amount').textContent = new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(data.amount);
        document.querySelector('#read-status').textContent = 'Status database berhasil dibaca. Pemeriksaan ke Midtrans dilakukan backend.';
        if (data.status !== initialStatus || data.payment_status !== initialPayment) location.reload();
    } catch {
        document.querySelector('#read-status').textContent = 'Status belum dapat dibaca. Periksa server Laravel; halaman akan mencoba lagi.';
    } finally {
        reading = false;
    }
}
setInterval(readStatus, 5000);
document.querySelectorAll('form').forEach(form => form.addEventListener('submit', () => {
    const button = form.querySelector('button');
    button.disabled = true;
    button.textContent = 'Memproses permintaan…';
}));
</script>
@endsection
