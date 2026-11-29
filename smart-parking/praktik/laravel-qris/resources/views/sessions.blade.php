@extends('layout')
@section('title', 'Sesi parkir | Sandbox')
@section('content')
    <div class="page-heading page-heading--list">
        <div>
            <h1>Sesi parkir</h1>
            <p>Pilih sesi dengan ID yang sama seperti di Serial Monitor.</p>
        </div>
        <a class="button button--secondary" href="/">Muat ulang daftar</a>
    </div>

    @if ($sessions->isEmpty())
        <section class="empty-state panel">
            <h2>Belum ada sesi</h2>
            <p>Nyalakan simulator ESP32, lalu tekan tombol <strong>MASUK</strong>.</p>
        </section>
    @else
        <section class="session-list panel" aria-label="Daftar sesi parkir">
            <table role="table">
                <caption class="sr-only">Hingga 30 sesi parkir terbaru</caption>
                <thead>
                    <tr>
                        <th scope="col">Sesi dan perangkat</th>
                        <th scope="col">Status sesi</th>
                        <th scope="col" class="amount">Tagihan</th>
                        <th scope="col">Status Midtrans</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($sessions as $session)
                    <tr>
                        <th scope="row">
                            <a class="session-link" href="/p/{{ $session->id }}">Sesi #{{ $session->id }}</a>
                            <span class="device-name">{{ $session->device_id }}</span>
                        </th>
                        <td data-label="Status sesi"><x-parking-status :status="$session->status" /></td>
                        <td data-label="Tagihan" class="amount"><span>Rp{{ number_format($session->expected_amount, 0, ',', '.') }}</span></td>
                        <td data-label="Status Midtrans">
                            <span>{{ match ($session->payment_status) {
                                'not_created' => 'Belum dibuat',
                                'pending' => 'Menunggu pembayaran',
                                'settlement' => 'Lunas',
                                'expire' => 'Kedaluwarsa',
                                'cancel' => 'Dibatalkan',
                                'deny' => 'Ditolak',
                                'failure' => 'Gagal',
                                default => $session->payment_status,
                            } }}</span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @endif
@endsection
