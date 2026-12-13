<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Services\Financial\FinancialMetricsService;
use App\Services\Payments\PaymentQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export laporan keuangan sederhana (Owner-only).
 *
 * Hanya memuat dua kelompok data pengeluaran:
 * 1. Rincian pengeluaran.
 * 2. Ringkasan pengeluaran berdasarkan kategori.
 *
 * Rincian pembayaran diekspor terpisah melalui GET /payments/export.
 *
 * Laba Rugi, Arus Kas, saldo awal/akhir, anggaran, akun kas, dan transfer kas
 * tidak lagi diekspor.
 *
 * Endpoint ini menerima parameter filter dari payments table:
 * - search, status_pembayaran, jenis_pembayaran, id_metode_pembayaran
 * - tanggal_mulai, tanggal_selesai, period
 * Semua filter diakhiri di dalam ekspor agar hasil sesuai tabel.
 */
final class FinanceExportController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        abort_unless(
            $request->user()->hasPermissionTo('finance.view'),
            403,
            'Hanya Admin dan Owner yang dapat mengekspor laporan keuangan.'
        );

        [$from, $to, $period] = $this->resolvePeriod($request);
        $spreadsheet = $this->buildFinanceSpreadsheet(
            $request,
            $from,
            $to,
            $period
        );

        $filename = 'laporan-keuangan-'
            .$from->format('Ymd')
            .'-'
            .$to->format('Ymd')
            .'.xlsx';

        return response()->streamDownload(
            function () use ($spreadsheet) {
                (new Xlsx($spreadsheet))->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
        );
    }

    private function buildFinanceSpreadsheet(
        Request $request,
        Carbon $from,
        Carbon $to,
        string $period
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $currency = '[$Rp-421] #,##0.00';

        $totalExpenses = FinancialMetricsService::totalExpenses(
            null,
            $from,
            $to
        );

        // Filter requests for summary & detail payment exports.
        $status = $request->input('status_pembayaran');
        $showAllStatuses = $status === null
            || $status === ''
            || $status === 'all';

        $paymentFilterRequest = Request::create('/finance/export', 'GET', [
            'search' => $request->input('search'),
            'status_pembayaran' => $showAllStatuses
                ? null
                : $request->input('status_pembayaran'),
            'jenis_pembayaran' => $request->input('jenis_pembayaran'),
            'id_metode_pembayaran' => $request->input('id_metode_pembayaran'),
            'tanggal_mulai' => $from->toDateString(),
            'tanggal_selesai' => $to->toDateString(),
        ]);

        $paymentQuery = PaymentQuery::applyFilters(
            Pembayaran::query()->whereNull('void_at'),
            $paymentFilterRequest,
        );

        $payments = FinancialMetricsService::paymentMethodBreakdown(
            $from,
            $to,
            null,
            $paymentQuery
        );

        // 2. Ringkasan Pemasukan.
        $income = $this->sheet(
            $spreadsheet,
            'Ringkasan Pemasukan',
            ['Komponen', 'Nilai']
        );

        $this->meta(
            $income,
            'Ringkasan Pemasukan',
            $period,
            $from,
            $to
        );

        $this->rows($income, 6, [
            ['Total Pemasukan Laundry', $payments['total']],
        ], $currency, [2]);

        $this->rows($income, 7, [
            ['Jumlah Transaksi', $payments['transactions']],
        ], $currency, []);

        $income->setCellValue('A10', 'Pemasukan per Metode Pembayaran');

        $income->fromArray([
            'Metode',
            'Transaksi',
            'Jumlah Bersih',
        ], null, 'A11');

        $methodRows = array_map(
            fn (array $method) => [
                $method['nama_metode'],
                $method['transactions'],
                $method['amount'],
            ],
            $payments['methods'],
        );

        $this->rows($income, 12, $methodRows, $currency, [3]);

        // 3. Rincian pengeluaran operasional.
        $expenseSheet = $this->sheet(
            $spreadsheet,
            'Pengeluaran',
            [
                'Kode',
                'Kategori',
                'Deskripsi',
                'Beban',
                'Dibayar',
                'Status',
                'Tanggal',
            ]
        );

        $this->meta(
            $expenseSheet,
            'Pengeluaran Berlaku',
            $period,
            $from,
            $to
        );

        $expenseRows = Pengeluaran::query()
            ->whereNull('deleted_at')
            ->whereIn(
                'status_pengeluaran',
                FinancialMetricsService::ACTIVE_EXPENSE_STATUSES
            )
            ->whereBetween('tanggal', [
                $from->toDateString(),
                $to->toDateString(),
            ])
            ->latest('tanggal')
            ->get()
            ->map(fn ($expense) => [
                $expense->kode_pengeluaran,
                $expense->kategori,
                $expense->deskripsi,
                (float) $expense->jumlah,
                (float) $expense->paid_amount,
                $this->expensePaymentStatusLabel(
                    $expense->payment_status
                ),
                $expense->tanggal?->toDateString(),
            ])
            ->all();

        $this->rows(
            $expenseSheet,
            6,
            $expenseRows,
            $currency,
            [4, 5]
        );

        // 7. Ringkasan pengeluaran berdasarkan kategori.
        $expenseSummary = $this->sheet(
            $spreadsheet,
            'Ringkasan Pengeluaran',
            [
                'Kategori',
                'Jumlah Pengeluaran',
                'Transaksi',
            ]
        );

        $this->meta(
            $expenseSummary,
            'Ringkasan Pengeluaran per Kategori',
            $period,
            $from,
            $to
        );

        $categoryRows = Pengeluaran::query()
            ->whereNull('deleted_at')
            ->whereIn(
                'status_pengeluaran',
                FinancialMetricsService::ACTIVE_EXPENSE_STATUSES
            )
            ->whereBetween('tanggal', [
                $from->toDateString(),
                $to->toDateString(),
            ])
            ->selectRaw(
                'kategori, COUNT(*) as transactions, SUM(jumlah) as total'
            )
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                $row->kategori,
                (float) $row->total,
                (int) $row->transactions,
            ])
            ->all();

        $this->rows(
            $expenseSummary,
            6,
            $categoryRows,
            $currency,
            [2]
        );

        $this->rows($expenseSummary, 6 + count($categoryRows), [
            ['Total Pengeluaran Operasional', $totalExpenses],
        ], $currency, [2]);

        // Formatting.
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheet->getStyle('A5:Z5')
                ->getFont()
                ->setBold(true);

            $sheet->getColumnDimension('A')->setWidth(28);

            foreach (range('B', 'H') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
        }

        $expenseSummary
            ->getStyle('A'.(6 + count($categoryRows)))
            ->getFont()
            ->setBold(true);

        return $spreadsheet;
    }

    /**
     * Export khusus Pembayaran: satu sheet, seluruh hasil filter (tanpa paginasi).
     */
    public function exportPayments(Request $request): StreamedResponse
    {
        abort_unless(
            $request->user()->hasPermissionTo('finance.view'),
            403,
            'Hanya Admin dan Owner yang dapat mengekspor pembayaran.'
        );

        $status = $request->input('status_pembayaran');

        $showAllStatuses = $status === null
            || $status === ''
            || $status === 'all';

        $paymentQuery = PaymentQuery::applyFilters(
            Pembayaran::query()->whereNull('void_at'),
            Request::create('/payments/export', 'GET', [
                'search' => $request->input('search'),
                'status_pembayaran' => $showAllStatuses ? null : $status,
                'jenis_pembayaran' => $request->input('jenis_pembayaran'),
                'id_metode_pembayaran' => $request->input('id_metode_pembayaran'),
                'tanggal_mulai' => $request->input('tanggal_mulai'),
                'tanggal_selesai' => $request->input('tanggal_selesai'),
            ]),
        );

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();

        $sheet->setTitle('Pembayaran');
        $sheet->setCellValue('A1', 'Daftar Pembayaran');

        $sheet->setCellValue(
            'A2',
            'Filter tanggal: '
            .($request->input('tanggal_mulai') ?: 'semua')
            .' s/d '
            .($request->input('tanggal_selesai') ?: 'semua')
        );

        $sheet->setCellValue(
            'A3',
            'Diekspor: '.now(config('app.timezone'))->format('Y-m-d H:i:s T')
        );

        $sheet->fromArray([
            'Kode Pembayaran',
            'Kode Pesanan',
            'Nama Pelanggan',
            'Metode Pembayaran',
            'Nominal Diterima',
            'Kembalian',
            'Kas Bersih',
            'Tanggal Pembayaran',
            'Status Pembayaran',
        ], null, 'A5');

        $rows = $paymentQuery
            ->with(['pesanan', 'metodePembayaran'])
            ->latest('tanggal_pembayaran')
            ->latest('id_pembayaran')
            ->get()
            ->map(fn ($payment) => [
                $payment->kode_pembayaran,
                $payment->pesanan?->kode_pesanan,
                $payment->pesanan?->nama_pelanggan,
                $payment->metodePembayaran?->nama_metode
                    ?? $payment->kode_metode,
                (float) $payment->amount_received,
                (float) $payment->change_amount,
                (float) $payment->amount_received
                    - (float) $payment->change_amount,
                $payment->tanggal_pembayaran
                    ?->timezone(config('app.timezone'))
                    ->format('Y-m-d H:i:s'),
                $payment->status_pembayaran,
            ])
            ->all();

        $this->rows(
            $sheet,
            6,
            $rows,
            '[$Rp-421] #,##0.00',
            [5, 6, 7]
        );

        $sheet->getStyle('A5:I5')
            ->getFont()
            ->setBold(true);

        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(
            fn () => (new Xlsx($book))->save('php://output'),
            'pembayaran-'.now(config('app.timezone'))->format('Ymd-His').'.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
        );
    }

    /**
     * Menentukan periode ekspor.
     *
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function resolvePeriod(Request $request): array
    {
        $tanggalMulai = $request->input('tanggal_mulai')
            ?? $request->input('start_date');

        $tanggalSelesai = $request->input('tanggal_selesai')
            ?? $request->input('end_date');

        $period = $request->input('period', 'bulanan');
        $now = now();

        if ($tanggalMulai && $tanggalSelesai) {
            $from = Carbon::parse($tanggalMulai)->startOfDay();
            $to = Carbon::parse($tanggalSelesai)->endOfDay();

            abort_if(
                $from->gt($to),
                422,
                'Tanggal mulai harus sebelum tanggal selesai.'
            );

            return [$from, $to, $period];
        }

        [$from, $to] = match ($period) {
            'harian' => [
                $now->copy()->startOfDay(),
                $now->copy()->endOfDay(),
            ],
            'mingguan' => [
                $now->copy()->startOfWeek(),
                $now->copy()->endOfWeek(),
            ],
            default => [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ],
        };

        return [$from, $to, $period];
    }

    private function expensePaymentStatusLabel(?string $status): string
    {
        return match ($status) {
            'paid' => 'Lunas',
            'partial' => 'Dibayar sebagian',
            'unpaid' => 'Belum dibayar',
            'unverified_historical' => 'Data historis belum diverifikasi',
            default => 'Status pembayaran tidak tersedia',
        };
    }

    private function sheet(
        Spreadsheet $book,
        string $title,
        array $head
    ): Worksheet {
        $sheet = $book->createSheet();
        $sheet->setTitle($title);
        $sheet->fromArray($head, null, 'A5');

        return $sheet;
    }

    /**
     * Mengisi metadata pada bagian atas worksheet.
     */
    private function meta(
        Worksheet $sheet,
        string $title,
        string $period,
        Carbon $from,
        Carbon $to
    ): void {
        $sheet->setCellValue('A1', $title);

        $sheet->setCellValue(
            'A2',
            'Periode: '.$period
            .' · '.$from->toDateString()
            .' s/d '.$to->toDateString()
        );

        $sheet->setCellValue(
            'A3',
            'Diekspor: '.now(config('app.timezone'))->format('Y-m-d H:i:s T')
        );
    }

    /**
     * Menuliskan data ke worksheet dan menerapkan format mata uang.
     *
     * @param array<int, mixed> $rows
     * @param array<int, int> $currencyColumns
     */
    private function rows(
        Worksheet $sheet,
        int $start,
        array $rows,
        string $currency,
        array $currencyColumns = [2]
    ): void {
        foreach ($rows as $index => $row) {
            $sheet->fromArray($row, null, 'A'.($start + $index));
        }

        foreach ($currencyColumns as $columnIndex) {
            $columnLetter = Coordinate::stringFromColumnIndex($columnIndex);

            $endRow = max(
                $start,
                $start + count($rows) - 1
            );

            $sheet->getStyle(
                "{$columnLetter}{$start}:{$columnLetter}{$endRow}"
            )
                ->getNumberFormat()
                ->setFormatCode($currency);
        }
    }
}
