<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParkingSession extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expected_amount' => 'integer', 'amount' => 'integer',
            'charge_attempted_at' => 'datetime', 'last_checked_at' => 'datetime',
            'verified_at' => 'datetime', 'paid_at' => 'datetime', 'closed_at' => 'datetime',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class);
    }

    public function deviceResponse(): array
    {
        return $this->only(['id', 'device_id', 'boot_id', 'status', 'amount',
            'expected_amount', 'currency', 'payment_status', 'order_id']);
    }
}
