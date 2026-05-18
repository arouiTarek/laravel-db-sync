<?php

namespace ArouiTarek\LaravelDbSync\Tests;

use ArouiTarek\LaravelDbSync\Providers\DbSyncServiceProvider;
use Illuminate\Support\Facades\Config;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function getPackageProviders($app): array
    {
        return [
            DbSyncServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'DbSync' => \ArouiTarek\LaravelDbSync\Facades\DbSync::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        Config::set('db-sync.mysqldump_binary', 'mysqldump');
        Config::set('db-sync.mysql_binary', 'mysql');
        Config::set('db-sync.gzip_binary', 'gzip');
    }
}
