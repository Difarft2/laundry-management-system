<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\User;
use App\Services\WahaService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\CoreApiTestCase;

/**
 * Regresi invoice PNG: endpoint baru harus mengikuti data pesanan yang ada,
 * memakai QR tracking, dan tetap berada di balik permission orders.view.
 */
final class OrderInvoiceTest extends CoreApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.waha.base_url' => 'https://waha.test',
            'services.waha.api_key' => 'secret-test-key',
            'services.waha.session' => 'default',
            'services.waha.landing_url' => 'https://pemudalaundry.test',
        ]);

        Cache::flush();
    }

    public function test_invoice_is_returned_as_png_with_expected_dimensions(): void
    {
        [$user, $order] = $this->invoiceFixture();

        $response = $this->actingAs($user, 'sanctum')
            ->get('/api/v1/orders/'.$order->id_pesanan.'/invoice');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');

        $png = $response->getContent();

        $this->assertIsString($png);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);

        $size = getimagesizefromstring($png);

        $this->assertIsArray($size);
        $this->assertSame(480, $size[0]);
        $this->assertGreaterThan(900, $size[1]);
    }

    public function test_send_invoice_whatsapp_uses_waha_service_and_existing_template(): void
    {
        [$user, $order] = $this->invoiceFixture();
        $expectedTrackUrl = 'https://pemudalaundry.test/track/'.$order->kode_pesanan;

        Http::fake([
            'waha.test/*' => Http::response(['id' => 'wa-message-1'], 201),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/invoice/whatsapp');

        $response->assertOk()->assertJsonPath('success', true);
        $response->assertJsonPath('message', 'Invoice berhasil dikirim ke WhatsApp pelanggan.');

        Http::assertSent(function (ClientRequest $request) use ($order, $expectedTrackUrl): bool {
            $payload = $request->data();

            return $request->url() === 'https://waha.test/api/sendText'
                && ($payload['session'] ?? null) === 'default'
                && ($payload['chatId'] ?? null) === '6281234567890@c.us'
                && str_contains((string) ($payload['text'] ?? ''), '*NOTA ELEKTRONIK*')
                && str_contains((string) ($payload['text'] ?? ''), $order->kode_pesanan)
                && str_contains((string) ($payload['text'] ?? ''), $order->nama_pelanggan)
                && str_contains((string) ($payload['text'] ?? ''), $expectedTrackUrl)
                && str_contains((string) ($payload['text'] ?? ''), 'BELUM LUNAS (DP)');
        });

        // Credential WAHA tidak boleh ikut dikembalikan ke frontend.
        $this->assertStringNotContainsString('secret-test-key', json_encode($response->json()));
    }

    public function test_send_invoice_whatsapp_reports_waha_failure(): void
    {
        [$user, $order] = $this->invoiceFixture();

        Http::fake([
            'waha.test/*' => Http::response(['error' => 'gateway down'], 500),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/invoice/whatsapp');

        $response->assertStatus(502);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath(
            'message',
            'Invoice gagal dikirim melalui WhatsApp. Periksa koneksi atau konfigurasi WAHA.'
        );

        Http::assertSentCount(1);
    }

    public function test_send_invoice_whatsapp_reports_waha_connection_failure(): void
    {
        [$user, $order] = $this->invoiceFixture();

        $this->mock(WahaService::class, function ($mock): void {
            $mock->shouldReceive('sendOrderInvoice')
                ->once()
                ->andThrow(new \RuntimeException('connection refused'));
        });

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/invoice/whatsapp');

        $response->assertStatus(502);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath(
            'message',
            'Invoice gagal dikirim melalui WhatsApp. Periksa koneksi atau konfigurasi WAHA.'
        );
    }

    public function test_send_invoice_whatsapp_blocks_accidental_duplicate_clicks(): void
    {
        [$user, $order] = $this->invoiceFixture();

        Http::fake([
            'waha.test/*' => Http::response(['id' => 'wa-message-1'], 201),
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/invoice/whatsapp')
            ->assertOk();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/invoice/whatsapp')
            ->assertStatus(429)
            ->assertJsonPath('success', false);

        Http::assertSentCount(1);
    }

    public function test_send_invoice_whatsapp_handles_null_estimasi_selesai(): void
    {
        [$user, $order] = $this->invoiceFixture([
            'estimasi_selesai' => null,
            'tanggal_selesai' => null,
        ]);
        $expectedTrackUrl = 'https://pemudalaundry.test/track/'.$order->kode_pesanan;

        Http::fake([
            'waha.test/*' => Http::response(['id' => 'wa-message-2'], 201),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/invoice/whatsapp');

        $response->assertOk()->assertJsonPath('success', true);

        Http::assertSent(function (ClientRequest $request) use ($order, $expectedTrackUrl): bool {
            $text = (string) ($request->data()['text'] ?? '');

            return $request->url() === 'https://waha.test/api/sendText'
                && ($request->data()['chatId'] ?? null) === '6281234567890@c.us'
                && str_contains($text, "*NOTA ELEKTRONIK*\n\n")
                && str_contains($text, "No Nota :\n{$order->kode_pesanan}\n\n")
                && str_contains($text, "Tanggal Masuk    :\n02/11/2026 - 08:00\n\n")
                && str_contains($text, "Estimasi Selesai :\nBelum ditentukan\n\n")
                && str_contains($text, 'Status   : *BELUM LUNAS (DP)*')
                && str_contains($text, $expectedTrackUrl);
        });
    }

    public function test_invoice_png_handles_null_optional_dates(): void
    {
        [$user, $order] = $this->invoiceFixture([
            'estimasi_selesai' => null,
            'tanggal_selesai' => null,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->get('/api/v1/orders/'.$order->id_pesanan.'/invoice');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');

        $png = $response->getContent();
        $this->assertIsString($png);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);

        $size = getimagesizefromstring($png);
        $this->assertIsArray($size);
        $this->assertSame(480, $size[0]);
    }

    public function test_invoice_endpoints_require_orders_view_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->seedMasterData();
        $kurir = $this->userWithRole('kurir');
        $order = $this->orderWithLines([['harga' => 10000, 'jumlah' => 2]]);

        $this->actingAs($kurir, 'sanctum')
            ->get('/api/v1/orders/'.$order->id_pesanan.'/invoice')
            ->assertForbidden();

        $this->actingAs($kurir, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/invoice/whatsapp')
            ->assertForbidden();
    }

    public function test_invoice_message_marks_fully_paid_order_as_lunas(): void
    {
        [$user, $order] = $this->invoiceFixture(['diskon' => 0], 200000);

        Http::fake([
            'waha.test/*' => Http::response(['id' => 'wa-message-3'], 201),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->id_pesanan.'/invoice/whatsapp');

        $response->assertOk()->assertJsonPath('success', true);

        Http::assertSent(function (ClientRequest $request) use ($order): bool {
            $text = (string) $request->data()['text'];

            return str_contains($text, '*LUNAS*')
                && str_contains($text, 'Status   : *LUNAS*')
                && str_contains($text, 'Total        =  *Rp '.number_format((float) $order->total_harga, 0, ',', '.').'*');
        });
    }

    public function test_invoice_png_generation_succeeds_for_fully_paid_order(): void
    {
        [$user, $order] = $this->invoiceFixture(['diskon' => 0], 200000);

        $response = $this->actingAs($user, 'sanctum')
            ->get('/api/v1/orders/'.$order->id_pesanan.'/invoice');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');

        $png = $response->getContent();
        $this->assertIsString($png);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);

        $size = getimagesizefromstring($png);
        $this->assertIsArray($size);
        $this->assertSame(480, $size[0]);
    }

    /**
     * @param  array<string, mixed>  $orderOverrides
     * @return array{0: User, 1: Pesanan}
     */
    private function invoiceFixture(array $orderOverrides = [], float $paidAmount = 50000): array
    {
        $this->seed(RolePermissionSeeder::class);

        $master = $this->seedMasterData();
        $user = $this->userWithRole('karyawan');

        $order = $this->orderWithLines(
            [['harga' => 10000, 'jumlah' => 20]],
            array_merge([
                'status_pesanan' => 'diproses',
                'diskon' => 5000,
                'no_hp' => '081234567890',
                'tanggal_masuk' => '2026-11-02 08:00:00',
                'estimasi_selesai' => '2026-11-03 08:00:00',
            ], $orderOverrides)
        );

        $this->successfulPayment($order, $paidAmount, $master['cash']);

        return [$user, $order];
    }
}
