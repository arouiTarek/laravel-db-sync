<?php

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;

it('can be created with default values', function () {
    $config = new DatabaseConfig;

    expect($config->host)->toBe('127.0.0.1')
        ->and($config->port)->toBe(3306)
        ->and($config->charset)->toBe('utf8mb4');
});

it('can be created from array', function () {
    $config = DatabaseConfig::fromArray([
        'host' => 'db.example.com',
        'port' => 3307,
        'username' => 'admin',
        'password' => 'secret',
        'database' => 'my_db',
        'charset' => 'latin1',
    ]);

    expect($config->host)->toBe('db.example.com')
        ->and($config->port)->toBe(3307)
        ->and($config->username)->toBe('admin')
        ->and($config->password)->toBe('secret')
        ->and($config->database)->toBe('my_db')
        ->and($config->charset)->toBe('latin1');
});

it('accepts alternative keys in fromArray', function () {
    $config = DatabaseConfig::fromArray([
        'user' => 'root',
        'pass' => 'p@ss',
        'db' => 'test',
        'socket' => '/tmp/mysql.sock',
    ]);

    expect($config->username)->toBe('root')
        ->and($config->password)->toBe('p@ss')
        ->and($config->database)->toBe('test')
        ->and($config->unixSocket)->toBe('/tmp/mysql.sock');
});

it('generates correct DSN', function () {
    $config = new DatabaseConfig(
        host: 'localhost',
        port: 3306,
        database: 'app',
    );

    expect($config->toDsn())->toBe('mysql:host=localhost;port=3306;dbname=app;charset=utf8mb4');
});

it('converts to array', function () {
    $config = new DatabaseConfig(
        host: '10.0.0.1',
        port: 3306,
        username: 'deploy',
        password: null,
        database: 'prod',
        unixSocket: null,
        charset: 'utf8mb4',
    );

    $array = $config->toArray();

    expect($array['host'])->toBe('10.0.0.1')
        ->and($array['username'])->toBe('deploy')
        ->and($array['password'])->toBeNull()
        ->and($array['unix_socket'])->toBeNull();
});

it('is immutable', function () {
    $config = new DatabaseConfig(host: 'old-host');

    expect(fn () => $config->host = 'new-host')
        ->toThrow(Error::class);
});
