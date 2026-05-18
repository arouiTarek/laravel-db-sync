<?php

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ExportOptions;
use ArouiTarek\LaravelDbSync\Services\Export\MySqlDumpService;

beforeEach(function () {
    $this->service = new MySqlDumpService('mysqldump');
    $this->quote = PHP_OS_FAMILY === 'Windows' ? '"' : "'";
});

it('builds a basic mysqldump command', function () {
    $config = new DatabaseConfig(
        host: 'localhost',
        port: 3306,
        username: 'root',
        password: 'secret',
        database: 'my_app',
    );

    $options = new ExportOptions;

    $command = $this->service->getCommand($config, $options);

    expect($command)->toMatch('/^mysqldump /')
        ->and($command)->toContain('--host=' . $this->quote . 'localhost' . $this->quote)
        ->and($command)->toContain('--port=3306')
        ->and($command)->toContain('--user=' . $this->quote . 'root' . $this->quote)
        ->and($command)->toContain('--password=' . $this->quote . 'secret' . $this->quote)
        ->and($command)->toContain($this->quote . 'my_app' . $this->quote)
        ->and($command)->toContain('--single-transaction')
        ->and($command)->toContain('--quick')
        ->and($command)->toContain('--no-tablespaces')
        ->and($command)->toContain('--hex-blob')
        ->and($command)->toContain('--skip-routines')
        ->and($command)->toContain('--skip-events');
});

it('includes socket flag instead of host when unix socket is set', function () {
    $config = new DatabaseConfig(
        username: 'root',
        database: 'test',
        unixSocket: '/var/run/mysqld/mysqld.sock',
    );

    $command = $this->service->getCommand($config, new ExportOptions);

    expect($command)->toContain('--socket=' . $this->quote . '/var/run/mysqld/mysqld.sock' . $this->quote)
        ->and($command)->not->toContain('--host');
});

it('includes specific tables when provided', function () {
    $config = new DatabaseConfig(database: 'app');
    $options = new ExportOptions(tables: ['users', 'posts']);

    $command = $this->service->getCommand($config, $options);

    expect($command)->toContain($this->quote . 'users' . $this->quote)
        ->and($command)->toContain($this->quote . 'posts' . $this->quote);
});

it('adds ignore-table for excluded tables', function () {
    $config = new DatabaseConfig(database: 'app');
    $options = new ExportOptions(excludeTables: ['logs', 'sessions']);

    $command = $this->service->getCommand($config, $options);

    expect($command)->toContain('--ignore-table=app.logs')
        ->and($command)->toContain('--ignore-table=app.sessions');
});

it('adds output redirection when output path is set', function () {
    $config = new DatabaseConfig(database: 'backup');
    $options = new ExportOptions(outputPath: '/tmp/backup.sql');

    $command = $this->service->getCommand($config, $options);

    expect($command)->toContain('>')
        ->and($command)->toContain($this->quote . '/tmp/backup.sql' . $this->quote);
});

it('includes where clause', function () {
    $config = new DatabaseConfig(database: 'app');
    $options = new ExportOptions(where: "created_at > '2024-01-01'");

    $command = $this->service->getCommand($config, $options);

    expect($command)->toContain('--where=');
});

it('returns a process on export', function () {
    $config = new DatabaseConfig(database: 'test');
    $options = new ExportOptions(timeout: 30);

    $process = $this->service->export($config, $options);

    expect($process)->toBeInstanceOf(\Symfony\Component\Process\Process::class);
});

it('reports support for any config', function () {
    $config = new DatabaseConfig;

    expect($this->service->supports($config))->toBeTrue();
});
