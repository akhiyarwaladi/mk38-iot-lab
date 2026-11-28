<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parking_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 64);
            $table->string('boot_id', 64);
            $table->string('status', 16)->default('pending')->index();
            $table->unsignedInteger('expected_amount');
            $table->unsignedInteger('amount')->default(0);
            $table->string('currency', 3)->default('IDR');
            $table->string('order_id', 64)->unique();
            $table->string('transaction_id', 64)->nullable()->unique();
            $table->string('payment_status', 32)->default('not_created');
            $table->text('qr_url')->nullable();
            $table->timestamp('charge_attempted_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->string('last_error', 200)->nullable();
            $table->timestamps();
            $table->unique(['device_id', 'boot_id']);
        });
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parking_session_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);
            $table->string('fingerprint', 64);
            $table->string('provider_status', 32)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['parking_session_id', 'kind', 'fingerprint'], 'unique_payment_event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('parking_sessions');
    }
};
