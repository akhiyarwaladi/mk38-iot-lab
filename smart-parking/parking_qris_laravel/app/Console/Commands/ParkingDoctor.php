<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ParkingDoctor extends Command
{
    protected $signature = 'parking:doctor';

    protected $description = 'Memeriksa koneksi database dan keberadaan konfigurasi tanpa menampilkan key';

    public function handle(): int
    {
        try {
            $version = DB::selectOne('select version() as version')->version;
            $count = DB::table('parking_sessions')->count();
        } catch (\Throwable) {
            $this->error('Database belum dapat dibaca. Periksa server, DB_PORT, pengguna, password, dan migrasi.');

            return self::FAILURE;
        }
        $this->info('Database: '.$version.'; port '.config('database.connections.mysql.port').'; sesi '.$count);
        $key = config('parking.midtrans.server_key');
        $ready = is_string($key) && str_starts_with($key, 'SB-Mid-server-');
        $this->line('Server Key Sandbox: '.($ready ? 'terisi' : 'belum siap'));
        $this->line('Signature Secret: '.(config('parking.midtrans.signature_secret') ? 'terisi' : 'kosong; webhook belum siap'));
        $this->line('Merchant ID: '.(config('parking.midtrans.merchant_id') ? 'terisi' : 'kosong; belum dicocokkan'));
        $this->line('Perintah ini tidak memanggil Midtrans dan tidak mengubah status pembayaran.');

        return $ready ? self::SUCCESS : self::FAILURE;
    }
}
