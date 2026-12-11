<?php

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Contract #17: every timestamp in an API V2 response is serialized as
 * explicit ISO 8601 UTC ending in `Z`. The normalization is applied at the
 * response boundary so resources, nested audit metadata, and manually built
 * payloads all follow the same rule.
 */
final class NormalizeV2Timestamps
{
    /** @var list<string> */
    private const EXPLICIT_TIMESTAMP_KEYS = [
        'calculated_at',
        'created_at',
        'deleted_at',
        'end',
        'end_db',
        'estimasi_selesai',
        'expires_at',
        'expired_at',
        'jadwal',
        'paid_at',
        'previous_end',
        'previous_start',
        'printed_at',
        'rejected_at',
        'reopened_at',
        'reviewed_at',
        'start',
        'start_db',
        'status_changed_at',
        'tanggal_masuk',
        'tanggal_pembayaran',
        'tanggal_perubahan',
        'tanggal_selesai',
        'updated_at',
        'verified_at',
        'void_at',
        'occurred_at',
    ];

    public function handle(Request $request, Closure $next): mixed
    {
        $response = $next($request);

        if (! $request->is('api/v2/*') || ! $response instanceof JsonResponse) {
            return $response;
        }

        $data = $response->getData(true);

        if (! is_array($data)) {
            return $response;
        }

        $normalized = $this->normalize($data);

        if ($normalized !== $data) {
            $response->setData($normalized);
        }

        return $response;
    }

    private function normalize(mixed $value): mixed
    {
        if (is_array($value)) {
            $result = [];

            foreach ($value as $key => $item) {
                $result[$key] = $this->normalizeValue((string) $key, $item);
            }

            return $result;
        }

        return $value;
    }

    private function normalizeValue(string $key, mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->normalize($value);
        }

        if (! is_string($value) || ! $this->isTimestampKey($key) || ! $this->isTimestampString($value)) {
            return $value;
        }

        try {
            return CarbonImmutable::parse($value, (string) config('app.timezone'))
                ->setTimezone('UTC')
                ->format('Y-m-d\TH:i:s\Z');
        } catch (Throwable) {
            return $value;
        }
    }

    private function isTimestampKey(string $key): bool
    {
        if (str_ends_with($key, '_at') || str_ends_with($key, '_iso')) {
            return true;
        }

        return in_array($key, self::EXPLICIT_TIMESTAMP_KEYS, true);
    }

    private function isTimestampString(string $value): bool
    {
        return preg_match(
            '/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})?$/',
            $value,
        ) === 1;
    }
}
