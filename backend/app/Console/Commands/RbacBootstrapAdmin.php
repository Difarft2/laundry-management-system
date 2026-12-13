<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Throwable;

class RbacBootstrapAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rbac:bootstrap-admin {--force : Bypass the interactive TTY check (requires the confirmation prompt otherwise)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bootstrap the initial Admin account for RBAC Phase 2.';

    /**
     * Forbidden database targets for bootstrapping.
     */
    private const FORBIDDEN_DATABASES = [
        'information_schema',
        'mysql',
        'performance_schema',
        'sys',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $interactive = $this->input->isInteractive();

        // 1. Non-interactive refusal unless explicitly forced (tests).
        if (! $interactive && ! $this->option('force')) {
            $this->error('Operation aborted: Bootstrap must be run interactively for password entry.');
            return self::FAILURE;
        }

        $database = (string) config('database.connections.mysql.database');

        // 2. Forbidden DB targets check
        if ($this->isForbiddenDatabase($database)) {
            $this->error("Operation aborted: Bootstrap is forbidden on database '{$database}'.");
            return self::FAILURE;
        }

        // 3. DB identity confirmation. Required in production (and when not
        //    explicitly forced); skipped only on the forced test path to allow
        //    mocked answers.
        $confirmIsRequired = ! $this->option('force');

        if ($confirmIsRequired) {
            $this->warn("CAUTION: You are about to bootstrap an Admin account on database: '{$database}'.");
            $confirmation = $this->ask("Type the database name to confirm ('{$database}')");

            if ($confirmation !== $database) {
                $this->error('Database name mismatch. Aborting.');
                return self::FAILURE;
            }
        }

        // 4. Refuse if any Admin ever existed (including inactive/soft-deleted)
        if ($this->anyAdminEverExisted()) {
            $this->error('Operation aborted: At least one Admin account has existed in this system. Takeover is forbidden.');
            return self::FAILURE;
        }

        // 5. Check bootstrap state marker
        if ($this->isAlreadyBootstrapped()) {
            $this->error('Operation aborted: System already has a recorded Admin bootstrap state.');
            return self::FAILURE;
        }

        // 6. Gather credentials
        $name = $this->ask('Admin Full Name');
        $email = $this->ask('Admin Email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email format.');
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('A user with this email already exists.');
            return self::FAILURE;
        }

        $password = $this->secret('Admin Password (min 12 characters)');

        if (mb_strlen($password) < 12) {
            $this->error('Password must be at least 12 characters.');
            return self::FAILURE;
        }

        $passwordConfirmation = $this->secret('Confirm Password');

        if ($password !== $passwordConfirmation) {
            $this->error('Password confirmation does not match.');
            return self::FAILURE;
        }

        // 7. Atomic bootstrap
        try {
            DB::transaction(function () use ($name, $email, $password) {
                // Ensure the 'admin' role exists (defensive, should be created by migration)
                Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

                $admin = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'status' => 'active',
                ]);

                $admin->assignRole('admin');

                DB::table('rbac_bootstrap_states')->insert([
                    'key' => 'admin',
                    'bootstrapped_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            $this->info("Successfully bootstrapped Admin: {$email}");
            $this->line('The system state is now marked as bootstrapped.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Bootstrap failed: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function isForbiddenDatabase(string $database): bool
    {
        $denylist = array_merge(
            self::FORBIDDEN_DATABASES,
            array_filter(explode(',', (string) env('RBAC_BOOTSTRAP_FORBIDDEN_DATABASES')))
        );

        return in_array(strtolower($database), $denylist, true);
    }

    private function anyAdminEverExisted(): bool
    {
        return User::withTrashed()
            ->role('admin')
            ->exists();
    }

    private function isAlreadyBootstrapped(): bool
    {
        return DB::table('rbac_bootstrap_states')
            ->where('key', 'admin')
            ->exists();
    }
}
