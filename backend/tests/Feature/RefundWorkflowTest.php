<?php

namespace Tests\Feature;

use App\Models\Refund;
use App\Services\Financial\CashLedgerService;
use Database\Seeders\RolePermissionSeeder;
use Tests\CoreApiTestCase;

/**
 * Historical refund regression.
 *
 * Refund records and their cash impact remain readable for reporting, but the
 * former operational refund API was intentionally retired. These tests protect
 * the absence of that write surface and the historical, idempotent ledger
 * behaviour used by FinancialMetricsService.
 */
final class RefundWorkflowTest extends CoreApiTestCase
{
    private function setupHistoricalRefund(): array
    {
        $this->seed(RolePermissionSeeder::class);
        $master = $this->seedMasterData();
        $owner = $this->userWithRole('owner');
        $karyawan = $this->userWithRole('karyawan');
        $admin = $this->userWithRole('admin');
        $kurir = $this->userWithRole('kurir');

        $order = $this->orderWithLines([['harga' => 100000, 'jumlah' => 1]], [
            'status_pesanan' => 'selesai',
        ]);
        $payment = $this->successfulPayment($order, 100000, $master['cash'], 100000);

        return [$owner, $karyawan, $admin, $kurir, $order, $payment];
    }

    public function test_retired_refund_routes_are_not_exposed(): void
    {
        [$owner, $karyawan, $admin, $kurir, $order, $payment] = $this->setupHistoricalRefund();

        foreach ([$owner, $karyawan, $admin, $kurir] as $actor) {
            $this->actingAs($actor, 'sanctum')
                ->postJson('/api/v1/refunds', [
                    'id_pesanan' => $order->id_pesanan,
                    'id_pembayaran' => $payment->id_pembayaran,
                    'nominal' => 30000,
                    'metode' => 'tunai',
                    'alasan' => 'Historis saja',
                ])
                ->assertNotFound();
        }

        $this->assertSame(0, Refund::count());
    }

    public function test_retired_refund_action_routes_are_not_exposed(): void
    {
        [$owner, , $admin, $kurir, $order, $payment] = $this->setupHistoricalRefund();
        $refund = $this->historicalPaidRefund($owner->id, $order->id_pesanan, $payment->id_pembayaran);

        foreach ([$owner, $admin, $kurir] as $actor) {
            $this->actingAs($actor, 'sanctum')
                ->postJson('/api/v1/refunds/'.$refund->id_refund.'/approve')
                ->assertNotFound();
            $this->actingAs($actor, 'sanctum')
                ->postJson('/api/v1/refunds/'.$refund->id_refund.'/pay')
                ->assertNotFound();
        }

        $this->assertSame('dibayarkan', $refund->fresh()->status);
    }

    public function test_historical_paid_refund_posts_one_idempotent_cash_outflow(): void
    {
        [$owner, , , , $order, $payment] = $this->setupHistoricalRefund();
        $refund = $this->historicalPaidRefund($owner->id, $order->id_pesanan, $payment->id_pembayaran);

        CashLedgerService::recordRefundPaid($refund);
        CashLedgerService::recordRefundPaid($refund);

        $this->assertSame(1, \App\Models\CashLedgerEntry::query()
            ->where('source_type', 'refund')
            ->where('source_id', $refund->id_refund)
            ->count());
    }

    private function historicalPaidRefund(int $ownerId, int $orderId, int $paymentId): Refund
    {
        return Refund::create([
            'kode_refund' => 'RFD-HIST-'.strtoupper(str()->random(8)),
            'id_pesanan' => $orderId,
            'id_pembayaran' => $paymentId,
            'jenis_refund' => 'pembayaran',
            'nominal' => 30000,
            'metode' => 'tunai',
            'status' => 'dibayarkan',
            'alasan' => 'Refund historis',
            'requested_by' => $ownerId,
            'approved_by' => $ownerId,
            'approved_at' => now(),
            'paid_by' => $ownerId,
            'paid_at' => now(),
        ]);
    }
}
