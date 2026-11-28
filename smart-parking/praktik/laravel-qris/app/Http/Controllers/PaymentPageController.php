<?php

namespace App\Http\Controllers;

use App\Models\ParkingSession;
use App\Services\PaymentService;
use Illuminate\Http\Request;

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

    public function sync(Request $request, ParkingSession $session, PaymentService $payments)
    {
        $session = $payments->sync($session);

        if ($request->expectsJson()) {
            return response()->json($session->deviceResponse())->header('Cache-Control', 'no-store');
        }

        return redirect('/p/'.$session->id)->with('notice', 'Status diperiksa. Permintaan ke Midtrans diberi jeda minimal 10 detik.');
    }
}
