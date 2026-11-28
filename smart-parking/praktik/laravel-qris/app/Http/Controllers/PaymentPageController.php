<?php

namespace App\Http\Controllers;

use App\Models\ParkingSession;
use App\Services\PaymentService;

class PaymentPageController extends Controller
{
    public function index()
    {
        return view('sessions', ['sessions' => ParkingSession::latest('id')->limit(30)->get()]);
    }

    public function show(ParkingSession $session)
    {
        return view('payment', compact('session'));
    }

    public function charge(ParkingSession $session, PaymentService $payments)
    {
        $payments->ensureCharge($session);

        return redirect('/p/'.$session->id)->with('notice', 'Hasil pembuatan tagihan sudah diperiksa.');
    }

    public function sync(ParkingSession $session, PaymentService $payments)
    {
        $payments->sync($session);

        return redirect('/p/'.$session->id)->with('notice', 'Status diperiksa. Permintaan ke Midtrans diberi jeda minimal 10 detik.');
    }
}
