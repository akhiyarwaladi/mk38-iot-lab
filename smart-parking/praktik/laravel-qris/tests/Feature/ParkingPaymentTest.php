<?php

namespace Tests\Feature;

use App\Models\ParkingSession;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ParkingPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'mysql' ||
            config('database.connections.mysql.database') !== 'smart_parking_qris_test' ||
            config('database.connections.mysql.username') !== 'parking_test') {
            throw new \RuntimeException('Tes hanya boleh berjalan pada MySQL smart_parking_qris_test dengan pengguna parking_test.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['parking.midtrans.server_key' => 'SB-Mid-server-test-fixture',
            'parking.midtrans.signature_secret' => 'test-signature-secret',
            'parking.midtrans.merchant_id' => 'test-merchant']);
        Http::preventStrayRequests();
    }

    private function parkingSession(): ParkingSession
    {
        $id = $this->postJson('/api/sessions', ['device_id' => 'parkir-kelompok-01', 'boot_id' => 'uji-boot'])
            ->assertCreated()->assertJsonPath('status', 'pending')->assertJsonPath('amount', 0)->json('id');

        return ParkingSession::findOrFail($id);
    }

    private function provider(ParkingSession $session, string $status = 'pending'): array
    {
        return [
            'status_code' => $status === 'pending' ? '201' : '200',
            'order_id' => $session->order_id, 'transaction_id' => 'sandbox-transaction-001',
            'merchant_id' => 'test-merchant', 'gross_amount' => '1000.00', 'currency' => 'IDR',
            'payment_type' => 'qris', 'transaction_status' => $status, 'fraud_status' => 'accept',
            'actions' => [['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/test/qr-code']],
        ];
    }

    private function charge(ParkingSession $session): void
    {
        Http::fake(['*/charge' => Http::response($this->provider($session), 201)]);
        app(PaymentService::class)->ensureCharge($session);
        $session->refresh();
    }

    private function notification(ParkingSession $session, array $changes = []): array
    {
        $body = array_replace($this->provider($session, 'settlement'), $changes);
        $body['signature_key'] = hash('sha512', $body['order_id'].$body['status_code'].$body['gross_amount'].'test-signature-secret');

        return $body;
    }

    public function test_idempotent_session_and_database_only_polling(): void
    {
        $session = $this->parkingSession();
        $this->postJson('/api/sessions', ['device_id' => $session->device_id, 'boot_id' => $session->boot_id])
            ->assertOk()->assertJsonPath('id', $session->id)->assertJsonPath('expected_amount', 1000);
        $this->getJson('/api/sessions/'.$session->id)->assertOk()->assertJsonPath('amount', 0);
        $this->assertDatabaseCount('parking_sessions', 1);
        Http::assertNothingSent();
    }

    public function test_client_cannot_set_price_or_paid_state(): void
    {
        foreach (['amount' => 1000, 'expected_amount' => 1, 'status' => 'paid', 'currency' => 'USD'] as $key => $value) {
            $this->postJson('/api/sessions', ['device_id' => 'parkir-kelompok-01', 'boot_id' => 'fake', $key => $value])->assertUnprocessable();
        }
        $this->assertDatabaseCount('parking_sessions', 0);
    }

    public function test_pending_cannot_close_and_demo_payment_route_does_not_exist(): void
    {
        $session = $this->parkingSession();
        $this->postJson('/api/sessions/'.$session->id.'/close', [])->assertConflict();
        $this->postJson('/api/sessions/'.$session->id.'/pay', ['amount' => 1000])->assertNotFound();
        $this->assertSame('pending', $session->fresh()->status);
    }

    public function test_unknown_device_and_malformed_boot_are_rejected(): void
    {
        $this->postJson('/api/sessions', ['device_id' => 'other', 'boot_id' => 'ok'])->assertUnprocessable();
        $this->postJson('/api/sessions', ['device_id' => 'parkir-kelompok-01', 'boot_id' => '../oops'])->assertUnprocessable();
    }

    public function test_charge_is_server_priced_authenticated_and_idempotent(): void
    {
        $session = $this->parkingSession();
        $this->charge($session);
        app(PaymentService::class)->ensureCharge($session);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' &&
            $r['transaction_details']['gross_amount'] === 1000 &&
            $r['transaction_details']['order_id'] === $session->order_id &&
            $r->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test-fixture:')));
        $this->assertSame('pending', $session->status);
        $this->assertSame(0, $session->amount);
        $this->get('/p/'.$session->id)->assertOk()->assertSee('URL gambar QRIS')->assertDontSee('SB-Mid-server');
    }

    public function test_missing_key_fails_without_creating_a_provider_attempt(): void
    {
        $session = $this->parkingSession();
        config(['parking.midtrans.server_key' => '']);
        $this->post('/p/'.$session->id.'/charge')->assertStatus(503)->assertSee('MIDTRANS_SERVER_KEY');
        $this->assertNull($session->fresh()->charge_attempted_at);
        Http::assertNothingSent();
    }

    public function test_invalid_signature_does_not_call_provider_or_open_gate(): void
    {
        $session = $this->parkingSession();
        $body = $this->notification($session);
        $body['signature_key'] = str_repeat('0', 128);
        $this->postJson('/api/midtrans/notification', $body)->assertForbidden();
        Http::assertNothingSent();
        $this->assertSame('pending', $session->fresh()->status);
    }

    public function test_valid_notification_still_requires_provider_settlement(): void
    {
        $session = $this->parkingSession();
        $this->charge($session);
        Http::fake(['*/status' => Http::response($this->provider($session))]);
        $this->postJson('/api/midtrans/notification', $this->notification($session))->assertOk()->assertJsonPath('status', 'pending');
        $this->assertSame(0, $session->fresh()->amount);
    }

    public function test_verified_settlement_closes_once_and_late_notifications_do_not_reopen(): void
    {
        $session = $this->parkingSession();
        $this->charge($session);
        Http::fake(['*/status' => Http::response($this->provider($session, 'settlement'))]);
        $body = $this->notification($session);
        $this->postJson('/api/midtrans/notification', $body)->assertOk()->assertJsonPath('status', 'paid');
        $this->postJson('/api/midtrans/notification', $body)->assertOk();
        $this->getJson('/api/sessions/'.$session->id)->assertJsonPath('status', 'paid')->assertJsonPath('amount', 1000)->assertJsonPath('currency', 'IDR');
        $this->postJson('/api/sessions/'.$session->id.'/close')->assertOk()->assertJsonPath('status', 'closed');
        $this->postJson('/api/sessions/'.$session->id.'/close')->assertOk();
        $this->postJson('/api/midtrans/notification', $this->notification($session, ['transaction_status' => 'pending']))
            ->assertOk()->assertJsonPath('status', 'closed');
        $this->assertSame(1, $session->events()->where('provider_status', 'settlement')->count());
        $this->assertSame(1, $session->events()->where('kind', 'closed')->count());
    }

    public static function mismatches(): array
    {
        return [
            'amount' => [['gross_amount' => '999.00']],
            'fractional amount' => [['gross_amount' => '1000.01']],
            'scientific amount' => [['gross_amount' => '1e3']],
            'currency' => [['currency' => 'USD']],
            'order' => [['order_id' => 'someone-elses-order']],
            'transaction' => [['transaction_id' => 'someone-elses-transaction']],
            'merchant' => [['merchant_id' => 'someone-else']],
            'payment type' => [['payment_type' => 'credit_card']],
            'fraud' => [['fraud_status' => 'challenge']],
            'capture' => [['transaction_status' => 'capture']],
        ];
    }

    #[DataProvider('mismatches')]
    public function test_mismatched_provider_response_never_sets_paid(array $changes): void
    {
        $session = $this->parkingSession();
        $this->charge($session);
        Http::fake(['*/status' => Http::response(array_replace($this->provider($session, 'settlement'), $changes))]);
        $this->postJson('/api/midtrans/notification', $this->notification($session))->assertStatus(503);
        $this->assertSame('pending', $session->fresh()->status);
        $this->assertSame(0, $session->fresh()->amount);
    }

    public function test_expired_provider_response_cannot_open_gate(): void
    {
        $session = $this->parkingSession();
        $this->charge($session);
        Http::fake(['*/status' => Http::response(array_replace($this->provider($session, 'expire'), ['status_code' => '407']))]);
        $this->postJson('/api/midtrans/notification', $this->notification($session))->assertOk()->assertJsonPath('status', 'expired');
        $this->assertSame(0, $session->fresh()->amount);
        $this->postJson('/api/sessions/'.$session->id.'/close')->assertConflict();
    }

    public function test_local_status_reconciliation_is_throttled_and_esp_poll_does_not_bypass_it(): void
    {
        $session = $this->parkingSession();
        $this->charge($session);
        Http::fake(['*/status' => Http::response($this->provider($session, 'settlement'))]);
        $payments = app(PaymentService::class);
        $payments->sync($session);
        $this->assertSame('pending', $session->fresh()->status);
        $this->travel(11)->seconds();
        $payments->sync($session);
        $payments->sync($session);
        for ($i = 0; $i < 5; $i++) {
            $this->getJson('/api/sessions/'.$session->id)->assertJsonPath('status', 'paid');
        }
        Http::assertSentCount(1);
    }

    public function test_network_failure_leaves_pending_and_reuses_order_after_timeout(): void
    {
        $session = $this->parkingSession();
        Http::fake(['*/charge' => Http::failedConnection()]);
        $this->post('/p/'.$session->id.'/charge')->assertStatus(503);
        $order = $session->order_id;
        Http::fake(['*/status' => Http::response($this->provider($session))]);
        $this->post('/p/'.$session->id.'/charge')->assertRedirect('/p/'.$session->id);
        $this->assertSame($order, $session->fresh()->order_id);
        $this->assertSame('pending', $session->fresh()->status);
        Http::assertSentCount(1);
    }

    public function test_payment_page_reconciles_sandbox_status_for_its_own_session(): void
    {
        $session = $this->parkingSession();
        $this->charge($session);
        $path = '/p/'.$session->id;
        $this->get($path)->assertOk()->assertSee('id="sync-payment"', false);
        Http::fake(['*/status' => Http::response($this->provider($session, 'settlement'))]);

        $this->postJson($path.'/sync')->assertOk()->assertJsonPath('status', 'pending');
        Http::assertNothingSent();

        $this->travel(11)->seconds();
        $this->postJson($path.'/sync')->assertOk()
            ->assertJsonPath('id', $session->id)
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('payment_status', 'settlement')
            ->assertJsonPath('amount', 1000);
        Http::assertSentCount(1);
        $this->post($path.'/sync')->assertRedirect($path);
        $this->getJson('/api/sessions/'.$session->id)->assertJsonPath('status', 'paid');
    }

    public function test_external_device_requests_are_blocked(): void
    {
        $session = $this->parkingSession();
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])->getJson('/api/sessions/'.$session->id)->assertForbidden();
    }

    public function test_empty_page_and_health_use_actual_mysql(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada sesi');
        $version = $this->getJson('/api/health')->assertOk()->json('database');
        $this->assertMatchesRegularExpression('/^[0-9]+\.[0-9]+\./', $version);
    }
}
