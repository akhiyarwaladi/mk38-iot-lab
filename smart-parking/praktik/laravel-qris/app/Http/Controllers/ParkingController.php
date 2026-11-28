<?php

namespace App\Http\Controllers;

use App\Models\ParkingSession;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ParkingController extends Controller
{
    public function create(Request $request)
    {
        $input = $request->validate([
            'device_id' => ['required', 'string', Rule::in([config('parking.device_id')])],
            'boot_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/D'],
            'amount' => 'prohibited', 'expected_amount' => 'prohibited',
            'status' => 'prohibited', 'currency' => 'prohibited',
        ]);
        $identity = array_intersect_key($input, array_flip(['device_id', 'boot_id']));
        $session = ParkingSession::query()->firstOrCreate($identity, [
            'order_id' => 'PARK-'.Str::uuid(), 'expected_amount' => config('parking.price'),
        ]);
        $created = $session->wasRecentlyCreated;
        $session->refresh();

        return response()->json($session->deviceResponse(), $created ? 201 : 200);
    }

    public function show(ParkingSession $session)
    {
        // Polling ESP32 hanya membaca database, tanpa memanggil API Midtrans.
        return response()->json($session->deviceResponse())->header('Cache-Control', 'no-store');
    }

    public function close(ParkingSession $session)
    {
        $session = DB::transaction(function () use ($session) {
            $locked = ParkingSession::query()->lockForUpdate()->findOrFail($session->id);
            abort_unless(in_array($locked->status, ['paid', 'closed'], true), 409, 'Sesi belum lunas.');
            if ($locked->status !== 'closed') {
                $locked->update(['status' => 'closed', 'closed_at' => now()]);
                $locked->events()->firstOrCreate(['kind' => 'closed', 'fingerprint' => 'device']);
            }

            return $locked;
        });

        return response()->json($session->deviceResponse());
    }

    public function notification(Request $request, PaymentService $payments)
    {
        $payload = $request->json()->all();
        $payments->verifyNotification($payload);
        $session = ParkingSession::where('order_id', $payload['order_id'])->firstOrFail();
        // Status pada payload tidak dipakai untuk menetapkan lunas.
        $session = $payments->sync($session, notification: true);

        return response()->json(['received' => true, 'status' => $session->status]);
    }
}
