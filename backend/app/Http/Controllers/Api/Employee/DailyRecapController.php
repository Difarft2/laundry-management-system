<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Services\Employee\DailyRecapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap Harian. Domain Employee Experience — terpisah dari V1.
 * Otorisasi dilakukan lewat middleware permission di rute.
 */
final class DailyRecapController extends Controller
{
    public function __invoke(
        Request $request,
        DailyRecapService $service
    ): JsonResponse {
        $date = $this->resolveDate($request->query('date'));

        return response()->json([
            'success' => true,
            'data' => $service->recap($date),
        ]);
    }

    public function export(
        Request $request,
        DailyRecapService $service
    ): StreamedResponse {
        abort_unless(
            $request->user()?->hasPermissionTo('finance.view'),
            403,
            'Hanya Admin dan Owner yang dapat mengekspor rekap keuangan.'
        );

        $date = $this->resolveDate($request->query('date'));
        $recap = $service->recap($date);

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();

        $sheet->setTitle('Rekap Harian');
        $sheet->setCellValue('A1', 'Rekap Harian · '.$recap['date']);
        $sheet->setCellValue(
            'A2',
            'Diekspor: '.now(config('app.timezone'))->format('Y-m-d H:i:s T')
        );

        $sheet->setCellValue('A4', 'Ringkasan');
        $sheet->fromArray(['Metrik', 'Nilai'], null, 'A5');

        $sheet->fromArray([
            ['Pesanan masuk', $recap['summary']['orders_in']],
            ['Uang masuk', $recap['summary']['cash_in']],
            ['Pesanan selesai', $recap['summary']['orders_done']],
            ['Pesanan menunggu', $recap['summary']['orders_waiting']],
            ['Pesanan belum lunas', $recap['summary']['unpaid_orders']],
        ], null, 'A6');

        $sheet->setCellValue('A13', 'Pembayaran Diterima');

        $sheet->fromArray([
            'Kode Pembayaran',
            'Kode Pesanan',
            'Pelanggan',
            'Metode',
            'Jenis',
            'Nominal',
            'Tanggal',
        ], null, 'A14');

        $paymentRows = array_map(
            fn (array $item) => [
                $item['kode_pembayaran'],
                $item['kode_pesanan'],
                $item['nama_pelanggan'],
                $item['nama_metode'],
                $item['jenis_pembayaran'],
                $item['jumlah'],
                $item['tanggal_pembayaran'],
            ],
            $recap['payments']['items']
        );

        foreach ($paymentRows as $i => $row) {
            $sheet->fromArray($row, null, 'A'.(15 + $i));
        }

        $sheet->setCellValue(
            'A'.(17 + count($paymentRows)),
            'Pesanan Masuk'
        );

        $ordersStart = 18 + count($paymentRows);

        $sheet->fromArray([
            'Kode Pesanan',
            'Pelanggan',
            'Status Pesanan',
            'Status Pembayaran',
            'Tagihan',
            'Dibayar',
            'Sisa',
        ], null, 'A'.$ordersStart);

        foreach ($recap['orders']['items'] as $i => $item) {
            $sheet->fromArray([
                $item['kode_pesanan'],
                $item['nama_pelanggan'],
                $item['status_pesanan'],
                $item['status_pembayaran'],
                $item['total_tagihan'],
                $item['jumlah_dibayar'],
                $item['sisa_tagihan'],
            ], null, 'A'.($ordersStart + 1 + $i));
        }

        $sheet->getStyle('B7')
            ->getNumberFormat()
            ->setFormatCode('[$Rp-421] #,##0.00');

        $paymentEnd = max(15, 14 + count($paymentRows));

        $sheet->getStyle('F15:F'.$paymentEnd)
            ->getNumberFormat()
            ->setFormatCode('[$Rp-421] #,##0.00');

        $sheet->getStyle(
            'E'.($ordersStart + 1).':G'.(
                $ordersStart + count($recap['orders']['items'])
            )
        )
            ->getNumberFormat()
            ->setFormatCode('[$Rp-421] #,##0.00');

        if ($paymentRows === []) {
            $sheet->setCellValue(
                'A15',
                'Tidak ada pembayaran pada tanggal ini.'
            );
        }

        foreach (range('A', 'G') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(
            fn () => (new Xlsx($book))->save('php://output'),
            'rekap-harian-'.$recap['date'].'.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
        );
    }

    private function resolveDate(?string $date): Carbon
    {
        if ($date === null || $date === '') {
            return Carbon::now();
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw ValidationException::withMessages([
                'date' => 'Format tanggal harus YYYY-MM-DD.',
            ]);
        }

        $parsedDate = Carbon::createFromFormat('!Y-m-d', $date);

        if (
            $parsedDate === false
            || $parsedDate->format('Y-m-d') !== $date
        ) {
            throw ValidationException::withMessages([
                'date' => 'Tanggal tidak valid.',
            ]);
        }

        return $parsedDate->startOfDay();
    }
}
