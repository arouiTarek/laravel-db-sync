<?php

use ArouiTarek\LaravelDbSync\DTOs\StreamResult;
use ArouiTarek\LaravelDbSync\Services\Stream\ProcessStream;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->stream = new ProcessStream;
});

it('can stream a process output to a file', function () {
    $process = Process::fromShellCommandline(
        PHP_OS_FAMILY === 'Windows' ? 'echo HelloStream' : 'echo "HelloStream"',
    );

    $outputFile = tempnam(sys_get_temp_dir(), 'stream_test_');

    $result = $this->stream->streamToFile($process, $outputFile);

    expect($result)->toBeInstanceOf(StreamResult::class)
        ->and($result->successful())->toBeTrue()
        ->and($result->bytesTransferred)->toBeGreaterThan(0);

    $content = file_get_contents($outputFile);
    expect($content)->toContain('HelloStream');

    unlink($outputFile);
});

it('captures error output on failed command', function () {
    $process = new Process([
        PHP_OS_FAMILY === 'Windows' ? 'cmd' : 'sh',
        PHP_OS_FAMILY === 'Windows' ? '/c' : '-c',
        'exit 1',
    ]);

    $outputFile = tempnam(sys_get_temp_dir(), 'stream_err_');

    $result = $this->stream->streamToFile($process, $outputFile);

    expect($result->successful())->toBeFalse();

    unlink($outputFile);
});

it('streams to a handle', function () {
    $process = Process::fromShellCommandline(
        PHP_OS_FAMILY === 'Windows' ? 'echo HandleTest' : 'echo "HandleTest"',
    );

    $outputFile = tempnam(sys_get_temp_dir(), 'handle_');
    $handle = fopen($outputFile, 'w');

    $result = $this->stream->streamToHandle($process, $handle);

    fclose($handle);

    expect($result->successful())->toBeTrue();

    $content = file_get_contents($outputFile);
    expect($content)->toContain('HandleTest');

    unlink($outputFile);
});

it('calls progress callback', function () {
    $process = Process::fromShellCommandline(
        PHP_OS_FAMILY === 'Windows'
            ? 'echo ProgressTest'
            : 'echo "ProgressTest"',
    );

    $callbackCalled = false;

    $result = $this->stream->streamToFile($process, tempnam(sys_get_temp_dir(), 'prog_'), function ($bytes, $duration) use (&$callbackCalled) {
        $callbackCalled = true;
        expect($bytes)->toBeGreaterThan(0);
        expect($duration)->toBeGreaterThanOrEqual(0);
    });

    expect($result->bytesTransferred)->toBeGreaterThan(0);
    expect($callbackCalled)->toBeTrue();
});

it('reads incremental output chunks', function () {
    $process = new Process([
        PHP_OS_FAMILY === 'Windows' ? 'cmd' : 'sh',
        PHP_OS_FAMILY === 'Windows' ? '/c' : '-c',
        'echo chunked_output',
    ]);
    $process->run();

    $chunk = $this->stream->readChunk($process);

    expect($chunk)->toContain('chunked_output');
});
