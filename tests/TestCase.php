<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Boot the testing helper traits after enforcing the test database safety lock.
     *
     * @return array<class-string, class-string>
     */
    protected function setUpTraits()
    {
        $this->assertSafeTestDatabase();

        return parent::setUpTraits();
    }

    protected function assertSafeTestDatabase(): void
    {
        $connectionName = (string) config('database.default', '');
        $connectionConfig = config("database.connections.{$connectionName}");

        if (! is_array($connectionConfig)) {
            throw new RuntimeException('Pruebas bloqueadas: base de datos no permitida');
        }

        $driver = (string) ($connectionConfig['driver'] ?? '');
        $database = (string) ($connectionConfig['database'] ?? '');
        $url = (string) ($connectionConfig['url'] ?? '');

        if ($url !== '') {
            throw new RuntimeException('Pruebas bloqueadas: base de datos no permitida');
        }

        $isAllowedSqlite = $driver === 'sqlite' && $database === ':memory:';
        $isAllowedPgsql = $driver === 'pgsql' && $database === 'educapublica_phpunit';

        if (! $isAllowedSqlite && ! $isAllowedPgsql) {
            throw new RuntimeException('Pruebas bloqueadas: base de datos no permitida');
        }

        if ($isAllowedPgsql) {
            $connection = DB::connection($connectionName);

            if ($connection->getDriverName() !== 'pgsql') {
                throw new RuntimeException('Pruebas bloqueadas: base de datos no permitida');
            }

            $current = $connection->selectOne('SELECT current_database() AS db');
            $effectiveDatabase = is_object($current) && isset($current->db)
                ? (string) $current->db
                : '';

            if ($effectiveDatabase !== 'educapublica_phpunit') {
                throw new RuntimeException('Pruebas bloqueadas: base de datos no permitida');
            }
        }
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
