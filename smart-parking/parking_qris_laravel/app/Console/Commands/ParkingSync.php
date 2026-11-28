<?php

namespace App\Console\Commands;

use App\Models\ParkingSession;
use App\Services\PaymentService;
use App\Services\PaymentUnavailable;
use Illuminate\Console\Command;

class ParkingSync extends Command
{
    protected $signature = 'parking:sync {id : ID sesi pada database Laravel}';

    protected $description = 'Memeriksa satu pembayaran langsung ke Midtrans Sandbox';

    public function handle(PaymentService $payments): int
    {
        $session = ParkingSession::find($this->argument('id'));
        if (! $session) {
            $this->error('ID sesi tidak ditemukan.');

            return self::FAILURE;
        }
        try {
            $session = $payments->sync($session);
            $this->info("Sesi {$session->id}: {$session->status}, Midtrans: {$session->payment_status}, amount: {$session->amount}");

            return self::SUCCESS;
        } catch (PaymentUnavailable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
