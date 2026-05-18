<?php

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\TransferOptions;

it('creates transfer options with source only', function () {
    $source = new DatabaseConfig(database: 'my_db');
    $options = new TransferOptions(source: $source);

    expect($options->destination())->toBe($source)
        ->and($options->isSameServer())->toBeTrue();
});

it('creates transfer options with separate destination', function () {
    $source = new DatabaseConfig(host: 'src.example.com', database: 'db1');
    $dest = new DatabaseConfig(host: 'dest.example.com', database: 'db2');
    $options = new TransferOptions(source: $source, destination: $dest);

    expect($options->destination()->host)->toBe('dest.example.com')
        ->and($options->isSameServer())->toBeFalse();
});

it('builds export options from transfer options', function () {
    $source = new DatabaseConfig(database: 'test');
    $options = new TransferOptions(
        source: $source,
        tables: ['users', 'posts'],
        timeout: 300,
    );

    $exportOptions = $options->toExportOptions();

    expect($exportOptions->tables)->toBe(['users', 'posts'])
        ->and($exportOptions->timeout)->toBe(300);
});

it('builds import options from transfer options', function () {
    $source = new DatabaseConfig(database: 'test');
    $options = new TransferOptions(
        source: $source,
        timeout: 120,
    );

    $importOptions = $options->toImportOptions();

    expect($importOptions->timeout)->toBe(120);
});

it('converts to array', function () {
    $source = new DatabaseConfig(database: 'app');
    $options = new TransferOptions(
        source: $source,
        compress: true,
        concurrency: 2,
    );

    $array = $options->toArray();

    expect($array['compress'])->toBeTrue()
        ->and($array['concurrency'])->toBe(2)
        ->and($array['source']['database'])->toBe('app');
});

it('detects same server', function () {
    $source = new DatabaseConfig(host: '127.0.0.1', port: 3306, database: 'a');
    $dest = new DatabaseConfig(host: '127.0.0.1', port: 3306, database: 'b');
    $options = new TransferOptions(source: $source, destination: $dest);

    expect($options->isSameServer())->toBeTrue();
});
