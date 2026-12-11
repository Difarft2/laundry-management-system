<?php

namespace App\Services\Payments;

/**
 * Read-time normalization for payment-method reporting.
 *
 * Historical rows are never rewritten. Only aliases that have an explicit,
 * documented equivalence are folded; an unknown value remains its own bucket.
 */
final class PaymentMethodNormalizer
{
    /** @var array<string, array{code: string, label: string}> */
    private const ALIASES = [
        'tunai' => ['code' => 'tunai', 'label' => 'Tunai'],
        'cash' => ['code' => 'tunai', 'label' => 'Tunai'],
        'transfer bank' => ['code' => 'transfer_bank', 'label' => 'Transfer Bank'],
        'transfer_bank' => ['code' => 'transfer_bank', 'label' => 'Transfer Bank'],
        'bank transfer' => ['code' => 'transfer_bank', 'label' => 'Transfer Bank'],
        'qris' => ['code' => 'qris', 'label' => 'QRIS'],
        'e wallet' => ['code' => 'e_wallet', 'label' => 'E-Wallet'],
        'e_wallet' => ['code' => 'e_wallet', 'label' => 'E-Wallet'],
        'ewallet' => ['code' => 'e_wallet', 'label' => 'E-Wallet'],
    ];

    /** @return array{code: string, label: string, known: bool} */
    public static function normalize(?string $code, ?string $name = null): array
    {
        foreach ([$code, $name] as $value) {
            $key = self::key($value);
            if ($key !== '' && isset(self::ALIASES[$key])) {
                return self::ALIASES[$key] + ['known' => true];
            }
        }

        // Unknown methods must remain visible and must not be silently mapped.
        $label = trim((string) ($name ?: $code));
        $key = self::key($label);

        return [
            'code' => $key !== '' ? $key : 'unknown',
            'label' => $label !== '' ? $label : 'Metode tidak diketahui',
            'known' => false,
        ];
    }

    private static function key(?string $value): string
    {
        return strtolower((string) preg_replace('/\s+/', ' ', trim((string) $value)));
    }
}
