@extends('layout')
@section('title', 'Pembayaran sesi #'.$session->id.' | Sandbox')

@section('content')
    <nav class="back-nav" aria-label="Navigasi sesi">
        <a href="/">Kembali ke daftar sesi</a>
    </nav>
    <div class="page-heading">
        <div class="ticket-title">
            <h1>Pembayaran sesi #{{ $session->id }}</h1>
            <x-parking-status :status="$session->status" />
        </div>
        <p>Perangkat <code>{{ $session->device_id }}</code></p>
    </div>

    <div class="payment-grid"
        data-session-url="/api/sessions/{{ $session->id }}"
        data-status="{{ $session->status }}"
        data-payment-status="{{ $session->payment_status }}">
        <section class="panel charge" aria-labelledby="charge-title">
            <div class="panel-body charge-heading">
                <h2 id="charge-title">Tagihan QRIS</h2>
                <p class="price">Rp{{ number_format($session->expected_amount, 0, ',', '.') }}</p>
            </div>

            @if ($session->qr_url && $session->status === 'pending')
                <div class="panel-body qr-panel">
                    <label for="qr-url">URL gambar QRIS</label>
                    <div class="url-controls">
                        <input id="qr-url" type="url" value="{{ $session->qr_url }}" readonly spellcheck="false">
                        <button class="button button--secondary" id="copy-qr-url" type="button" hidden>Salin URL</button>
                    </div>
                    <p id="copy-message" class="feedback" role="status"></p>
                    <div class="actions">
                        <a class="button button--primary" href="https://simulator.sandbox.midtrans.com/v2/qris/index"
                            target="_blank" rel="noopener noreferrer">Buka simulator QRIS</a>
                        <a class="text-action" href="{{ $session->qr_url }}" target="_blank" rel="noopener noreferrer">Buka gambar QRIS</a>
                    </div>
                    <div class="qr-frame">
                        <img id="qris-image" src="{{ $session->qr_url }}" width="300" height="300"
                            alt="Gambar QRIS Sandbox untuk sesi {{ $session->id }}">
                    </div>
                    <p id="qris-image-state" class="feedback" role="status"></p>
                    <div class="payment-steps">
                        <h3>Di simulator Midtrans</h3>
                        <ol>
                            <li>Tempel URL pada <strong>QR Code Image Url</strong>, lalu klik <strong>Scan QR</strong>.</li>
                            <li>Pilih <strong>GoPay</strong> di <strong>Issuer</strong>, lalu klik <strong>Pay</strong>.</li>
                            <li>Kembali ke halaman ini dan tunggu status <strong>Lunas</strong>.</li>
                        </ol>
                    </div>
                </div>
            @elseif ($session->status === 'pending')
                <div class="panel-body charge-action">
                    <p>Buat tagihan untuk mendapatkan URL gambar QRIS sesi ini.</p>
                    <form method="post" action="/p/{{ $session->id }}/charge">
                        @csrf
                        <button class="button button--primary" type="submit"
                            data-busy-label="Membuat tagihan…">Buat tagihan QRIS</button>
                    </form>
                </div>
            @elseif ($session->status === 'expired')
                <div class="panel-body charge-action">
                    <p>Tagihan berakhir. Periksa status sesi pada Serial Monitor.</p>
                </div>
            @else
                <div class="panel-body charge-action">
                    <p>Pembayaran sudah terverifikasi.</p>
                </div>
            @endif
        </section>

        <section class="panel status-panel" aria-labelledby="status-title">
            <div class="panel-body">
                <h2 id="status-title">Status pembayaran</h2>
                <dl class="record">
                    <div><dt>Status Midtrans</dt><dd><code>{{ $session->payment_status }}</code></dd></div>
                    <div><dt>Nominal terverifikasi</dt><dd class="amount">Rp{{ number_format($session->amount, 0, ',', '.') }}</dd></div>
                </dl>
                @if ($session->last_error)
                    <p role="alert" class="error">{{ $session->last_error }}</p>
                @endif
                @if ($session->status === 'pending' && $session->qr_url)
                    <form id="sync-payment" class="check-form" method="post" action="/p/{{ $session->id }}/sync">
                        @csrf
                        <button class="button button--secondary" type="submit"
                            data-busy-label="Memeriksa status…">Periksa ke Midtrans</button>
                    </form>
                @endif
                @if (in_array($session->status, ['pending', 'paid'], true))
                    <p id="read-status" class="feedback" role="status"></p>
                @endif
            </div>
            <details class="technical-details">
                <summary>Rincian transaksi</summary>
                <dl class="record record--technical">
                    <div><dt>Order ID</dt><dd><code>{{ $session->order_id }}</code></dd></div>
                    <div><dt>Transaction ID</dt><dd><code>{{ $session->transaction_id ?? 'Belum tersedia' }}</code></dd></div>
                    <div><dt>Boot ID</dt><dd><code>{{ $session->boot_id }}</code></dd></div>
                </dl>
            </details>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('parking-payment.js') }}" defer></script>
@endpush
