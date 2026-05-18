<?php

use ArouiTarek\LaravelDbSync\Services\Compress\GzipService;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->service = new GzipService(
        PHP_OS_FAMILY === 'Windows' ? 'gzip' : 'gzip',
    );
    $this->q = PHP_OS_FAMILY === 'Windows' ? '"' : "'";
});

it('builds a compress command for a file', function () {
    $command = $this->service->getCompressCommand('/tmp/dump.sql');

    expect($command)->toMatch('/^gzip /')
        ->and($command)->toContain('-6')
        ->and($command)->toContain('-c')
        ->and($command)->toContain($this->q . '/tmp/dump.sql' . $this->q);
});

it('adds output redirection when destination is provided', function () {
    $command = $this->service->getCompressCommand('/tmp/dump.sql', '/tmp/dump.sql.gz');

    expect($command)->toContain('>')
        ->and($command)->toContain($this->q . '/tmp/dump.sql.gz' . $this->q);
});

it('builds a decompress command', function () {
    $command = $this->service->getDecompressCommand('/tmp/dump.sql.gz');

    expect($command)->toMatch('/^gzip /')
        ->and($command)->toContain('-dc')
        ->and($command)->toContain($this->q . '/tmp/dump.sql.gz' . $this->q);
});

it('builds decompress command with output destination', function () {
    $command = $this->service->getDecompressCommand(
        '/tmp/dump.sql.gz',
        '/tmp/restored.sql',
    );

    expect($command)->toContain('>')
        ->and($command)->toContain($this->q . '/tmp/restored.sql' . $this->q);
});

it('builds pipe command', function () {
    $command = $this->service->getPipeCommand();

    expect($command)->toBe('gzip -6 -c');
});

it('builds pipe command with custom level', function () {
    $command = $this->service->getPipeCommand(9);

    expect($command)->toBe('gzip -9 -c');
});

it('clamps compression level between 1 and 9', function () {
    expect($this->service->getPipeCommand(0))->toBe('gzip -1 -c')
        ->and($this->service->getPipeCommand(10))->toBe('gzip -9 -c')
        ->and($this->service->getPipeCommand(-5))->toBe('gzip -1 -c')
        ->and($this->service->getPipeCommand(99))->toBe('gzip -9 -c');
});

it('returns gzip extension', function () {
    expect($this->service->getExtension())->toBe('.gz');
});

it('supports gz and gzip formats', function () {
    expect($this->service->supports('gz'))->toBeTrue()
        ->and($this->service->supports('gzip'))->toBeTrue()
        ->and($this->service->supports(''))->toBeTrue()
        ->and($this->service->supports('bz2'))->toBeFalse()
        ->and($this->service->supports('zst'))->toBeFalse()
        ->and($this->service->supports('xz'))->toBeFalse();
});

it('compresses an existing file', function () {
    $source = tempnam(sys_get_temp_dir(), 'gzip_test_');
    file_put_contents($source, 'test data content for compression');
    $dest = $source . '.gz';

    try {
        $process = $this->service->compress($source, $dest, 1);

        expect($process)->toBeInstanceOf(Process::class)
            ->and($process->isSuccessful())->toBeTrue()
            ->and(file_exists($dest))->toBeTrue()
            ->and(filesize($dest))->toBeGreaterThan(0);
    } finally {
        if (file_exists($source)) unlink($source);
        if (file_exists($dest)) unlink($dest);
    }
});

it('compresses a file without explicit destination', function () {
    $source = tempnam(sys_get_temp_dir(), 'gzip_test2_');
    file_put_contents($source, 'more test data');
    $expectedDest = $source . '.gz';

    try {
        $process = $this->service->compress($source, null, 1);

        expect($process->isSuccessful())->toBeTrue();
    } finally {
        if (file_exists($source)) unlink($source);
        if (file_exists($expectedDest)) unlink($expectedDest);
    }
});
