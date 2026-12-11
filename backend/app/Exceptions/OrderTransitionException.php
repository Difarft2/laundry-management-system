<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan transisi status pesanan.
 *
 * Controller menangkap exception ini dan mengembalikan HTTP 422 dengan pesan
 * bisnis apa adanya (bukan pesan validasi generik), sehingga UI dapat
 * menampilkan alasan penolakan yang jelas.
 */
final class OrderTransitionException extends RuntimeException
{
}
