<?php

namespace App\Services;

use App\Models\ParkingSession;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class MidtransClient
{
    public function assertConfigured(): void
    {
        $key = config('parking.midtrans.server_key');
        if (! is_string($key) || ! str_starts_with($key, 'SB-Mid-server-')) {
            throw new PaymentUnavailable('Isi MIDTRANS_SERVER_KEY dengan Server Key Sandbox, lalu jalankan php artisan config:clear.');
        }
    }

    private function request(string $method, string $path, array $body = []): array
    {
        $this->assertConfigured();
        $key = config('parking.midtrans.server_key');
        try {
            $request = Http::acceptJson()->asJson()->withBasicAuth($key, '')
                ->connectTimeout(3)->timeout(8)->withoutRedirecting();
            $url = config('parking.midtrans.base_url').$path;
            $response = $method === 'POST' ? $request->post($url, $body) : $request->get($url);
        } catch (ConnectionException) {
            throw new PaymentUnavailable('Koneksi ke Midtrans gagal. Periksa internet atau CA PHP; hasil transaksi harus diperiksa ulang.');
        }
        $data = $response->json();
        if ($response->status() === 404 || (is_array($data) && ($data['status_code'] ?? '') === '404')) {
            return ['not_found' => true];
        }
        if (! $response->successful() || ! is_array($data) ||
            ! isset($data['order_id'], $data['transaction_id'], $data['transaction_status'])) {
            throw new PaymentUnavailable('Midtrans menolak permintaan. Periksa izin Core API, key Sandbox, dan status order pada dashboard.');
        }

        return $data;
    }

    public function charge(ParkingSession $session): array
    {
        return $this->request('POST', '/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $session->order_id, 'gross_amount' => $session->expected_amount],
            'item_details' => [['id' => 'parkir', 'price' => $session->expected_amount, 'quantity' => 1, 'name' => 'Parkir praktikum']],
            'qris' => ['acquirer' => 'gopay'],
        ]);
    }

    public function status(ParkingSession $session): array
    {
        return $this->request('GET', '/'.rawurlencode($session->order_id).'/status');
    }
}
