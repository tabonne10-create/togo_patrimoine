<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Garde-fou : interrompt le test AVANT tout rafraîchissement de base
     * si la connexion effective n'est pas la base isolée de test.
     * Attendue : SQLite :memory: (phpunit.xml) ou une base dédiée
     * explicitement autorisée. Ne jamais pointer vers auth_db.
     */
    protected function setUpTraits()
    {
        $this->assertIsolatedTestDatabase();

        parent::setUpTraits();
    }

    private function assertIsolatedTestDatabase(): void
    {
        $default = config('database.default');
        $database = config("database.connections.{$default}.database");
        $driver = config("database.connections.{$default}.driver");

        $allowed = $driver === 'sqlite' && $database === ':memory:';

        // Échappatoire explicite : base PostgreSQL dédiée aux tests,
        // jamais la base de travail. À n'activer que sur accord.
        $testPgDatabase = env('TEST_PG_DATABASE');
        if (! $allowed && $testPgDatabase && $driver === 'pgsql' && $database === $testPgDatabase) {
            $allowed = true;
        }

        if (! $allowed) {
            throw new \RuntimeException(sprintf(
                'Test interrompu : connexion de test non isolée (driver=%s, database=%s). ' .
                'Les tests exigent SQLite :memory: ou une base dédiée via TEST_PG_DATABASE.',
                $driver,
                $database
            ));
        }
    }
}
