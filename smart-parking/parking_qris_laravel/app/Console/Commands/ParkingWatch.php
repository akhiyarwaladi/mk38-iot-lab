<?php

namespace App\Console\Commands;

use App\Models\ParkingSession;
use App\Services\PaymentService;
use App\Services\PaymentUnavailable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\LockTimeoutException;

class ParkingWatch extends Command
{
    protected $signature = 'parking:watch {--once : Jalankan satu putaran saja}';

    protected $description = 'Membuat QRIS dan memeriksa pembayaran pending setiap 10 detik';

    public function handle(PaymentService $payments): int
    {
        $this->info('Midtrans Sandbox. Ctrl+C untuk berhenti. ESP32 tetap membaca database melalui API.');
        do {
            foreach (ParkingSession::where('status', 'pending')->orderBy('id')->limit(50)->get() as $session) {
                try {
                    $session = $payments->ensureCharge($session);
                    if ($session->status === 'pending') {
                        $session = $payments->sync($session);
                    }
                    $this->line("Sesi {$session->id}: {$session->status} / {$session->payment_status}");
                } catch (PaymentUnavailable|LockTimeoutException $e) {
                    $this->warn("Sesi {$session->id}: ".$e->getMessage());
                }
            }
            if (! $this->option('once')) {
                sleep(10);
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }
}
