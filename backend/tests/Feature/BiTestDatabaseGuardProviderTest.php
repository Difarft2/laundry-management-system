<?php

namespace Tests\Feature;

use App\Providers\BiTestDatabaseGuardProvider;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Output\NullOutput;
use Tests\CoreApiTestCase;

/**
 * Regression provider: `test` tidak mendefinisikan `--database`, tetapi guard
 * tidak boleh error; proteksi database harus tetap ketat.
 */
final class BiTestDatabaseGuardProviderTest extends CoreApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->register(BiTestDatabaseGuardProvider::class);
    }

    public function test_test_command_without_database_option_does_not_throw_option_error(): void
    {
        $definition = new InputDefinition(); // sengaja TANPA `database`
        $input = new ArrayInput([], $definition);
        $this->assertFalse($input->hasOption('database'));

        $thrown = null;
        try {
            Event::dispatch(new CommandStarting('test', $input, new NullOutput()));
        } catch (\Throwable $e) {
            $thrown = $e;
        }

        $this->assertNull($thrown, 'Guard tidak boleh melempar "database option does not exist".');
    }

    public function test_phpunit_command_without_database_option_is_also_safe(): void
    {
        $input = new ArrayInput([], new InputDefinition());

        $thrown = null;
        try {
            Event::dispatch(new CommandStarting('phpunit', $input, new NullOutput()));
        } catch (\Throwable $e) {
            $thrown = $e;
        }

        $this->assertNull($thrown);
    }

    public function test_protected_command_rejects_production_database_outside_testing_without_confirmation(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $definition = new InputDefinition();
        $definition->addOption(new \Symfony\Component\Console\Input\InputOption('database'));
        $input = new ArrayInput(['--database' => 'laundry'], $definition);

        // Pastikan koneksi `laundry` (production) ditolak saat non-testing tanpa konfirmasi.
        config(['database.connections.mysql.database' => 'laundry']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/BI database guard/');

        Event::dispatch(new CommandStarting('migrate', $input, new NullOutput()));
    }

    public function test_protection_is_not_disabled(): void
    {
        // Provider tetap terdaftar & listener tetap memfilter command.
        $this->assertTrue(Event::hasListeners(CommandStarting::class));
    }
}
