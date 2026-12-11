<?php

namespace App\Console\Commands\Financial;

use App\Models\Pesanan;
use App\Services\Employee\EmployeePayments;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * FinancialAuditDryRun — mengaudit data keuangan legacy V1.
 *
 * Menghasilkan laporan CSV yang mengklasifikasikan setiap record ke dalam:
 * - CONFIRMED: data konsisten antara total_harga dan alokasi pembayaran.
 * - RECONSTRUCTABLE: ada selisih jumlah_bayar vs amount_applied yang bisa diperbaiki.
 * - AMBIGUOUS: total_harga tidak konsisten dengan detail atau status.
 * - INVALID: data rusak atau hilang.
 */
class FinancialAuditDryRun extends Command
{
    protected $signature = 'laundry:audit-financial {--output=audit_report.csv}';

    protected $description = 'Audit data keuangan legacy dan hasilkan laporan klasifikasi CSV (Dry Run).';

    public function handle(): int
    {
        $this->info('Memulai audit data keuangan legacy...');

        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            $this->error('Gagal membuat temporary CSV stream.');

            return self::FAILURE;
        }

        fputcsv($handle, [
            'Order ID',
            'Kode Pesanan',
            'Status',
            'Total Harga',
            'Total Applied',
            'Total Received',
            'Change Returned',
            'Sisa Tagihan (System)',
            'Classification',
            'Issues',
        ]);

        Pesanan::query()
            ->chunk(100, function (Collection $chunk) use ($handle): bool {
                foreach ($chunk as $order) {
                    /** @var Pesanan $order */
                    $metrics = $this->auditOrder($order);

                    fputcsv($handle, [
                        $order->id_pesanan,
                        $order->kode_pesanan,
                        $order->status_pesanan,
                        $order->total_harga,
                        $metrics['applied'],
                        $metrics['received'],
                        $metrics['change'],
                        $metrics['outstanding'],
                        $metrics['classification'],
                        implode('; ', $metrics['issues']),
                    ]);
                }

                return true;
            });

        rewind($handle);

        $csvContent = stream_get_contents($handle);

        fclose($handle);

        if ($csvContent === false) {
            $this->error('Gagal membaca hasil temporary CSV.');

            return self::FAILURE;
        }

        $outputPath = $this->option('output');

        $stored = Storage::disk('local')->put($outputPath, $csvContent);

        if (! $stored) {
            $this->error('Gagal menyimpan laporan audit.');

            return self::FAILURE;
        }

        $this->info("Audit selesai. Laporan disimpan di storage/app/{$outputPath}");

        return self::SUCCESS;
    }

    /**
     * @return array{
     *     applied: float,
     *     received: float,
     *     change: float,
     *     outstanding: float,
     *     classification: string,
     *     issues: string[]
     * }
     */
    private function auditOrder(Pesanan $order): array
    {
        $applied = (float) EmployeePayments::successful()
            ->where('id_pesanan', $order->id_pesanan)
            ->sum('amount_applied');

        $received = (float) EmployeePayments::successful()
            ->where('id_pesanan', $order->id_pesanan)
            ->sum('amount_received');

        $change = (float) EmployeePayments::successful()
            ->where('id_pesanan', $order->id_pesanan)
            ->sum('change_amount');

        $total = (float) $order->total_harga;

        $outstanding = max(
            0.0,
            round($total - $applied, 2)
        );

        $issues = [];
        $classification = 'CONFIRMED';

        // Check 1: Over-application.
        if ($applied > $total + 0.01) {
            $issues[] = "Over-applied: {$applied} > {$total}";
            $classification = 'RECONSTRUCTABLE';
        }

        // Check 2: Status vs Payment.
        if (
            $order->status_pesanan === 'selesai'
            && $outstanding > 0.01
        ) {
            $issues[] = "Completed with debt: {$outstanding} left";
            $classification = 'AMBIGUOUS';
        }

        // Check 3: Net Cash Mismatch.
        $netCash = round($received - $change, 2);

        if (
            abs($netCash - $applied) > 0.01
            && $netCash < $applied
        ) {
            $issues[] = "Cash shortfall: net cash {$netCash} < applied {$applied}";
            $classification = 'RECONSTRUCTABLE';
        }

        // Check 4: Cancelled with money.
        if (
            $order->status_pesanan === 'dibatalkan'
            && $applied > 0
        ) {
            $issues[] = "Cancelled order with applied funds: {$applied}";
            $classification = 'CONFIRMED';
        }

        if (empty($order->kode_pesanan)) {
            $classification = 'INVALID';
            $issues[] = 'Missing order code';
        }

        return [
            'applied' => $applied,
            'received' => $received,
            'change' => $change,
            'outstanding' => $outstanding,
            'classification' => $classification,
            'issues' => $issues,
        ];
    }
}
