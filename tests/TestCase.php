<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to run tests against anything but the in-memory SQLite database.
     *
     * A cached config (php artisan optimize / config:cache) makes Laravel ignore the
     * phpunit.xml environment, so RefreshDatabase would wipe the real MySQL database.
     * This check runs before any database trait touches a connection.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Tests dihentikan: database test adalah [{$connection}:{$database}], bukan sqlite :memory:. ".
                'Jalankan `php artisan optimize:clear` lalu ulangi test.'
            );
        }

        return $app;
    }
}
