<?php

namespace App\Services;

use App\Models\ParkingSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PaymentService
{
    public function __construct(private MidtransClient $midtrans) {}

    public function ensureCharge(ParkingSession $session): ParkingSession
    {
        return Cache::lock('payment-'.$session->id, 30)->block(2, function () use ($session) {
            $session->refresh();
            if ($session->status !== 'pending' || $session->qr_url) {
                return $session;
            }
            if ($session->charge_attempted_at) {
                // Order ID tetap sama setelah timeout; jangan membuat tagihan kedua.
                $known = $this->midtrans->status($session);
                if (! isset($known['not_found'])) {
                    $session = $this->applyVerified($session, $known);
                    if ($session->qr_url || $session->status !== 'pending') {
                        return $session;
                    }
                    throw new PaymentUnavailable('Order sudah ada di Midtrans, tetapi URL QR belum tersedia. Periksa order pada dashboard; jangan membuat tagihan kedua.');
                }
                if ($session->charge_attempted_at->gt(now()->subSeconds(30))) {
                    throw new PaymentUnavailable('Hasil permintaan sebelumnya belum pasti. Tunggu 30 detik sebelum mencoba order yang sama.');
                }
            }
            $this->midtrans->assertConfigured();
            $session->update(['charge_attempted_at' => now(), 'last_error' => null]);
            try {
                $data = $this->midtrans->charge($session);
                if (isset($data['not_found'])) {
                    throw new PaymentUnavailable('Endpoint QRIS tidak tersedia untuk akun ini. Periksa konfigurasi Core API.');
                }

                return $this->applyVerified($session, $data);
            } catch (PaymentUnavailable $e) {
                $session->update(['last_error' => $e->getMessage()]);
                throw $e;
            }
        });
    }

    public function sync(ParkingSession $session, bool $notification = false): ParkingSession
    {
        return Cache::lock('payment-'.$session->id, 30)->block(2, function () use ($session, $notification) {
            $session->refresh();
            if (in_array($session->status, ['paid', 'closed'], true)) {
                return $session;
            }
            if (! $session->charge_attempted_at) {
                throw new PaymentUnavailable('Tagihan QRIS belum dibuat. Klik Buat tagihan QRIS atau jalankan parking:watch.');
            }
            if (! $notification && $session->last_checked_at?->gt(now()->subSeconds(10))) {
                return $session;
            }
            // Jeda tetap berlaku saat jaringan gagal.
            $session->update(['last_checked_at' => now()]);
            try {
                $data = $this->midtrans->status($session);
                if (isset($data['not_found'])) {
                    throw new PaymentUnavailable('Order belum ditemukan oleh Midtrans. Periksa order dan ulangi setelah jeda.');
                }

                return $this->applyVerified($session, $data);
            } catch (PaymentUnavailable $e) {
                $session->update(['last_error' => $e->getMessage()]);
                throw $e;
            }
        });
    }

    public function verifyNotification(array $payload): void
    {
        $secret = config('parking.midtrans.signature_secret');
        if (! is_string($secret) || $secret === '') {
            throw new PaymentUnavailable('MIDTRANS_SIGNATURE_SECRET belum diisi; webhook belum dapat diverifikasi.');
        }
        Validator::make($payload, [
            'order_id' => 'required|string|max:64', 'status_code' => 'required|string|max:3',
            'gross_amount' => 'required|string|max:32', 'signature_key' => 'required|string|size:128',
        ])->validate();
        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$secret);
        abort_unless(hash_equals($expected, $payload['signature_key']), 403, 'Signature notifikasi tidak valid.');
    }

    private function applyVerified(ParkingSession $session, array $data): ParkingSession
    {
        $amount = $data['gross_amount'] ?? null;
        $validAmount = is_string($amount) && preg_match('/^(0|[1-9][0-9]*)(?:\.0{1,2})?$/D', $amount) &&
            explode('.', $amount)[0] === (string) $session->expected_amount;
        $merchant = config('parking.midtrans.merchant_id');
        $status = $data['transaction_status'] ?? null;
        if (($data['order_id'] ?? null) !== $session->order_id || ! $validAmount ||
            ($data['currency'] ?? null) !== 'IDR' || ($data['payment_type'] ?? null) !== 'qris' ||
            ! is_string($data['transaction_id'] ?? null) || $data['transaction_id'] === '' || strlen($data['transaction_id']) > 64 ||
            ($session->transaction_id && $session->transaction_id !== $data['transaction_id']) ||
            ($merchant && ($data['merchant_id'] ?? null) !== $merchant) ||
            ! in_array($status, ['pending', 'settlement', 'expire', 'cancel', 'deny', 'failure'], true) ||
            (isset($data['fraud_status']) && $data['fraud_status'] !== 'accept')) {
            throw new PaymentUnavailable('Data Midtrans tidak cocok dengan tagihan. Status lunas tidak diberikan.');
        }
        $qr = null;
        foreach (is_array($data['actions'] ?? null) ? $data['actions'] : [] as $action) {
            if (! is_array($action)) {
                continue;
            }
            if (! in_array($action['name'] ?? '', ['generate-qr-code', 'generate-qr-code-v2'], true)) {
                continue;
            }
            $url = $action['url'] ?? '';
            if (is_string($url) && parse_url($url, PHP_URL_SCHEME) === 'https' &&
                in_array(parse_url($url, PHP_URL_HOST), ['api.sandbox.midtrans.com', 'api.midtrans.com'], true) &&
                ! parse_url($url, PHP_URL_USER) && ! parse_url($url, PHP_URL_PASS) &&
                (! parse_url($url, PHP_URL_PORT) || parse_url($url, PHP_URL_PORT) === 443)) {
                $qr = $url;
            }
        }

        return DB::transaction(function () use ($session, $data, $status, $qr) {
            $locked = ParkingSession::query()->lockForUpdate()->findOrFail($session->id);
            if (in_array($locked->status, ['paid', 'closed'], true)) {
                return $locked;
            }
            $changes = [
                'transaction_id' => $data['transaction_id'], 'payment_status' => $status,
                'verified_at' => now(), 'last_checked_at' => now(), 'last_error' => null,
            ];
            if ($qr) {
                $changes['qr_url'] = $qr;
            }
            if ($status === 'settlement') {
                $changes += ['status' => 'paid', 'amount' => $locked->expected_amount, 'paid_at' => now()];
            } elseif (in_array($status, ['expire', 'cancel', 'deny', 'failure'], true)) {
                $changes['status'] = 'expired';
            }
            $locked->update($changes);
            $locked->events()->firstOrCreate(
                ['kind' => 'provider_verified', 'fingerprint' => hash('sha256', $data['transaction_id'].'|'.$status)],
                ['provider_status' => $status],
            );

            return $locked;
        });
    }
}
