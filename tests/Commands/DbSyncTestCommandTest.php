<?php

use ArouiTarek\LaravelDbSync\Contracts\BinaryCheckerInterface;
use ArouiTarek\LaravelDbSync\DTOs\BinaryCheckResult;
use ArouiTarek\LaravelDbSync\Tests\TestCase;

uses(TestCase::class);

it('runs the db-sync:test command successfully', function () {
    $this->artisan('db-sync:test')
        ->assertSuccessful();
});

it('displays package information', function () {
    $this->artisan('db-sync:test')
        ->expectsOutputToContain('Laravel Db Sync')
        ->expectsOutputToContain('Package');
});

it('shows binary status table', function () {
    $this->artisan('db-sync:test')
        ->expectsOutputToContain('mysqldump')
        ->expectsOutputToContain('mysql')
        ->expectsOutputToContain('gzip');
});

it('uses the binary checker service', function () {
    $result = new BinaryCheckResult(
        binary: 'mysqldump',
        found: true,
        path: '/usr/local/bin/mysqldump',
        version: 'mysqldump Ver 8.0.33',
    );

    $mock = mock(BinaryCheckerInterface::class, function ($mock) use ($result) {
        $mock->shouldReceive('check')
            ->times(3)
            ->andReturn($result);
    });

    $this->instance(BinaryCheckerInterface::class, $mock);

    $this->artisan('db-sync:test')
        ->assertSuccessful();
});

it('warns about missing binaries', function () {
    $result = new BinaryCheckResult(
        binary: 'mysqldump',
        found: false,
        error: 'Not found',
    );

    $mock = mock(BinaryCheckerInterface::class, function ($mock) use ($result) {
        $mock->shouldReceive('check')
            ->times(3)
            ->andReturn($result);
    });

    $this->instance(BinaryCheckerInterface::class, $mock);

    $this->artisan('db-sync:test')
        ->expectsOutputToContain('Not found')
        ->assertSuccessful();
});
