<?php

use ArouiTarek\LaravelDbSync\DTOs\ConnectionResult;
use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\Services\ConnectionValidator;

beforeEach(function () {
    $this->validator = new ConnectionValidator('mysql');
    $this->quote = PHP_OS_FAMILY === 'Windows' ? '"' : "'";
});

it('builds a test connection command', function () {
    $config = new DatabaseConfig(
        host: '10.0.0.1',
        port: 3306,
        username: 'monitor',
        password: 'check',
        database: 'mysql',
    );

    $reflection = new ReflectionMethod($this->validator, 'buildTestCommand');
    $command = $reflection->invoke($this->validator, $config);

    expect($command)->toMatch('/^mysql /')
        ->and($command)->toContain('--host=' . $this->quote . '10.0.0.1' . $this->quote)
        ->and($command)->toContain('--port=3306')
        ->and($command)->toContain('--user=' . $this->quote . 'monitor' . $this->quote)
        ->and($command)->toContain('--password=' . $this->quote . 'check' . $this->quote)
        ->and($command)->toContain('--connect-timeout=5')
        ->and($command)->toContain('SELECT 1');
});

it('uses socket when configured', function () {
    $config = new DatabaseConfig(
        username: 'root',
        database: 'test',
        unixSocket: '/tmp/mysql.sock',
    );

    $reflection = new ReflectionMethod($this->validator, 'buildTestCommand');
    $command = $reflection->invoke($this->validator, $config);

    expect($command)->toContain('--socket=' . $this->quote . '/tmp/mysql.sock' . $this->quote)
        ->and($command)->not->toContain('--host');
});

it('returns connection result object from validate', function () {
    $config = new DatabaseConfig(database: 'nonexistent_db_xyz');

    $result = $this->validator->validate($config);

    expect($result)->toBeInstanceOf(ConnectionResult::class);
});

it('throws exception on assertCanConnect for invalid config', function () {
    $validator = Mockery::mock(\ArouiTarek\LaravelDbSync\Services\ConnectionValidator::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $validator->shouldReceive('validate')
        ->once()
        ->andReturn(new \ArouiTarek\LaravelDbSync\DTOs\ConnectionResult(
            success: false,
            error: 'Connection refused',
        ));

    $config = new DatabaseConfig;

    $validator->assertCanConnect($config);
})->throws(\ArouiTarek\LaravelDbSync\Exceptions\ConnectionFailedException::class);
