<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tolak test selain di SQLite :memory:, karena config cache bisa membuat
     * RefreshDatabase menghapus database MySQL asli.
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
