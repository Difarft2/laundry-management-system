<?php

namespace App\Services\Financial;

use App\Models\CashAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CashAccountService — kelola akun kas (tunai/bank/e-wallet).
 *
 * Akun bersifat dinamis (Owner dapat menambah), dengan tepat satu akun
 * default per tipe. Akun yang sudah memiliki ledger entry tidak dihapus,
 * hanya dinonaktifkan (audit trail terjaga).
 */
final class CashAccountService
{
    public const TIPE = ['tunai', 'bank', 'e_wallet', 'other'];

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data, ?int $actorId = null): CashAccount
    {
        return DB::transaction(function () use ($data, $actorId) {
            self::assertValidTipe($data['tipe_akun'] ?? null);

            if (CashAccount::where('kode_akun', $data['kode_akun'])->exists()) {
                throw ValidationException::withMessages([
                    'kode_akun' => 'Kode akun kas sudah dipakai.',
                ]);
            }

            $account = CashAccount::create([
                'kode_akun' => $data['kode_akun'],
                'nama_akun' => $data['nama_akun'],
                'tipe_akun' => $data['tipe_akun'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'is_default' => (bool) ($data['is_default'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'metadata' => $data['metadata'] ?? null,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            if ($account->is_default) {
                self::setDefault($account);
            }

            return $account;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(CashAccount $account, array $data, ?int $actorId = null): CashAccount
    {
        return DB::transaction(function () use ($account, $data, $actorId) {
            if (array_key_exists('tipe_akun', $data)) {
                self::assertValidTipe($data['tipe_akun']);
            }

            if (isset($data['kode_akun']) && $data['kode_akun'] !== $account->kode_akun) {
                if (CashAccount::where('kode_akun', $data['kode_akun'])->whereKeyNot($account->getKey())->exists()) {
                    throw ValidationException::withMessages([
                        'kode_akun' => 'Kode akun kas sudah dipakai.',
                    ]);
                }
            }

            $account->fill($data);
            $account->updated_by = $actorId;
            $account->save();

            if (($data['is_default'] ?? false) === true) {
                self::setDefault($account);
            }

            return $account->refresh();
        });
    }

    /**
     * Jadikan akun ini satu-satunya default untuk tipe-nya.
     */
    public static function setDefault(CashAccount $account): void
    {
        DB::transaction(function () use ($account) {
            CashAccount::query()
                ->where('tipe_akun', $account->tipe_akun)
                ->whereKeyNot($account->getKey())
                ->update(['is_default' => false]);

            $account->forceFill(['is_default' => true])->save();
        });
    }

    /**
     * Nonaktifkan akun. Akun dengan saldo tidak nol tidak boleh dinonaktifkan
     * agar laporan kas tidak kehilangan sumber.
     */
    public static function deactivate(CashAccount $account, ?int $actorId = null): CashAccount
    {
        $balance = CashLedgerService::accountBalance((int) $account->id_cash_account);

        if (abs($balance) > 0.01) {
            throw ValidationException::withMessages([
                'is_active' => 'Akun kas dengan saldo tidak nol tidak dapat dinonaktifkan.',
            ]);
        }

        $account->forceFill([
            'is_active' => false,
            'is_default' => false,
            'updated_by' => $actorId,
        ])->save();

        return $account->refresh();
    }

    private static function assertValidTipe(?string $tipe): void
    {
        if (! in_array($tipe, self::TIPE, true)) {
            throw ValidationException::withMessages([
                'tipe_akun' => 'Tipe akun kas tidak valid. Pilih: '.implode(', ', self::TIPE).'.',
            ]);
        }
    }
}
