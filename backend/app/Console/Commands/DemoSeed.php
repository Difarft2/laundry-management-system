<?php

namespace App\Console\Commands;

use App\Services\Demo\DemoDatasetSeeder;
use Illuminate\Console\Command;
use Throwable;

final class DemoSeed extends Command
{
    protected $signature = 'demo:seed {--force : Lewati konfirmasi interaktif}';

    protected $description = 'Buat dataset dummy Development pemuda-laundry-demo-v1 pada database laundry';

    public function handle(DemoDatasetSeeder $seeder): int
    {
        $error = $seeder->guardError();

        if ($error !== null) {
            $this->error($error);

            return self::FAILURE;
        }

        $this->warn('Target: database laundry (MySQL lokal 127.0.0.1:3306), environment local.');
        $this->warn('Identitas dataset: '.$seeder::IDENTITY.'. Tidak ada data lama yang dihapus atau ditimpa.');

        if (! $this->option('force') && ! $this->confirm('Lanjutkan pembuatan dataset demo?', true)) {
            $this->line('Dibatalkan oleh pengguna.');

            return self::SUCCESS;
        }

        try {
            $result = $seeder->run();
        } catch (Throwable $exception) {
            $this->error('demo:seed gagal: '.$exception->getMessage());
            $this->error('Seluruh perubahan dibatalkan oleh transaksi. Perbaiki penyebab lalu jalankan ulang.');

            return self::FAILURE;
        }

        if ($result['skipped']) {
            $this->info('Dataset '.$seeder::IDENTITY.' sudah ada. Tidak ada baris yang dibuat atau diubah.');
            $this->line('Counts: '.json_encode($result['existing']));

            return self::SUCCESS;
        }

        $this->info('Dataset demo berhasil dibuat.');
        $this->line('Created: '.json_encode($result['created']));
        $this->line('Totals: '.json_encode($result['totals']));

        return self::SUCCESS;
    }
}
