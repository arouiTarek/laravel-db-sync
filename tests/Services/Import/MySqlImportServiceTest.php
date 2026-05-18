<?php

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ImportOptions;
use ArouiTarek\LaravelDbSync\Services\Import\MySqlImportService;

beforeEach(function () {
    $this->service = new MySqlImportService('mysql', 'gzip');
    $this->q = PHP_OS_FAMILY === 'Windows' ? '"' : "'";
});

it('builds a direct import command for .sql files', function () {
    $config = new DatabaseConfig(
        host: 'localhost',
        port: 3306,
        username: 'root',
        password: 'secret',
        database: 'my_app',
    );

    $command = $this->service->getImportCommand($config, '/tmp/dump.sql', new ImportOptions);

    expect($command)->toMatch('/^mysql /')
        ->and($command)->toContain('--host=' . $this->q . 'localhost' . $this->q)
        ->and($command)->toContain('--port=3306')
        ->and($command)->toContain('--user=' . $this->q . 'root' . $this->q)
        ->and($command)->toContain($this->q . 'my_app' . $this->q)
        ->and($command)->toContain('<')
        ->and($command)->toContain($this->q . '/tmp/dump.sql' . $this->q);
});

it('builds a piped import command for .sql.gz files', function () {
    $config = new DatabaseConfig(
        host: 'rds.amazonaws.com',
        port: 3306,
        username: 'admin',
        database: 'prod',
    );

    $command = $this->service->getImportCommand($config, '/backups/prod.sql.gz', new ImportOptions);

    expect($command)->toMatch('/^gzip /')
        ->and($command)->toContain('-dc')
        ->and($command)->toContain($this->q . '/backups/prod.sql.gz' . $this->q)
        ->and($command)->toContain('|')
        ->and($command)->toContain('mysql')
        ->and($command)->toContain('--host=' . $this->q . 'rds.amazonaws.com' . $this->q)
        ->and($command)->toContain($this->q . 'prod' . $this->q)
        ->and($command)->not->toContain('<');
});

it('includes ssl flags for rds connections', function () {
    $config = new DatabaseConfig(
        host: 'my-db.rds.amazonaws.com',
        port: 3306,
        username: 'rds_user',
        database: 'app',
    );

    $options = new ImportOptions(sslCa: '/etc/ssl/rds-ca-2019-root.pem');

    $command = $this->service->getImportCommand($config, '/tmp/dump.sql', $options);

    expect($command)->toContain('--ssl-ca=')
        ->and($command)->toContain($this->q . '/etc/ssl/rds-ca-2019-root.pem' . $this->q);
});

it('includes cleartext plugin flag when iam auth enabled', function () {
    $config = new DatabaseConfig(
        host: 'my-db.rds.amazonaws.com',
        port: 3306,
        username: 'rds_iam_user',
        password: 'generated-token',
        database: 'app',
    );

    $options = new ImportOptions(enableCleartextPlugin: true);

    $command = $this->service->getImportCommand($config, '/tmp/dump.sql', $options);

    expect($command)->toContain('--enable-cleartext-plugin');
});

it('includes max allowed packet flag', function () {
    $config = new DatabaseConfig(database: 'app');
    $options = new ImportOptions(maxAllowedPacket: 536870912);

    $command = $this->service->getImportCommand($config, '/tmp/dump.sql', $options);

    expect($command)->toContain('--max-allowed-packet=536870912');
});

it('builds pipe command (mysql side only)', function () {
    $config = new DatabaseConfig(
        host: '10.0.0.1',
        port: 3306,
        username: 'pipe_user',
        database: 'target_db',
    );

    $command = $this->service->getPipeCommand($config, new ImportOptions);

    expect($command)->toMatch('/^mysql /')
        ->and($command)->toContain('--host=')
        ->and($command)->toContain('--port=3306')
        ->and($command)->toContain($this->q . 'target_db' . $this->q)
        ->and($command)->not->toContain('<')
        ->and($command)->not->toContain('|');
});

it('uses socket connection when unix socket is configured', function () {
    $config = new DatabaseConfig(
        username: 'root',
        database: 'local_db',
        unixSocket: '/var/run/mysqld/mysqld.sock',
    );

    $command = $this->service->getImportCommand($config, '/tmp/dump.sql', new ImportOptions);

    expect($command)->toContain('--socket=')
        ->and($command)->not->toContain('--host');
});

it('returns a process on import', function () {
    $config = new DatabaseConfig(database: 'test');
    $options = new ImportOptions(timeout: 30);

    $tempFile = tempnam(sys_get_temp_dir(), 'import_test_') . '.sql';
    file_put_contents($tempFile, 'SELECT 1;');

    try {
        $process = $this->service->import($config, $tempFile, $options);

        expect($process)->toBeInstanceOf(\Symfony\Component\Process\Process::class);
    } finally {
        if (file_exists($tempFile)) unlink($tempFile);
    }
});

it('reports support for any config', function () {
    $config = new DatabaseConfig;

    expect($this->service->supports($config))->toBeTrue();
});
