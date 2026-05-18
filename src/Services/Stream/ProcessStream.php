<?php

namespace ArouiTarek\LaravelDbSync\Services\Stream;

use ArouiTarek\LaravelDbSync\DTOs\StreamResult;
use Symfony\Component\Process\Process;

class ProcessStream
{
    public function streamToFile(Process $process, string $outputPath, ?callable $onProgress = null): StreamResult
    {
        $handle = fopen($outputPath, 'w');

        if (!$handle) {
            return new StreamResult(
                success: false,
                error: sprintf('Cannot open file for writing: %s', $outputPath),
            );
        }

        try {
            return $this->streamToHandle($process, $handle, $onProgress);
        } finally {
            fclose($handle);
        }
    }

    public function streamToHandle(Process $process, $handle, ?callable $onProgress = null): StreamResult
    {
        $startTime = microtime(true);
        $totalBytes = 0;
        $outputBuffer = '';

        $process->start();

        while ($process->isRunning()) {
            $chunk = $process->getIncrementalOutput();
            $length = strlen($chunk);

            if ($length > 0) {
                fwrite($handle, $chunk);
                $outputBuffer .= $chunk;
                $totalBytes += $length;

                if ($onProgress !== null) {
                    $onProgress($totalBytes, microtime(true) - $startTime);
                }
            }

            usleep(10_000);
        }

        $remaining = $process->getOutput();
        if (strlen($remaining) > 0) {
            fwrite($handle, $remaining);
            $outputBuffer .= $remaining;
            $totalBytes += strlen($remaining);

            if ($onProgress !== null) {
                $onProgress($totalBytes, microtime(true) - $startTime);
            }
        }

        $duration = microtime(true) - $startTime;

        return new StreamResult(
            success: $process->isSuccessful(),
            bytesTransferred: $totalBytes,
            duration: $duration,
            throughput: $duration > 0 ? $totalBytes / $duration : 0,
            output: $outputBuffer,
            error: $process->isSuccessful() ? null : $process->getErrorOutput(),
        );
    }

    public function readChunk(Process $process, int $chunkSize = 8192): ?string
    {
        $output = $process->getIncrementalOutput();

        if (strlen($output) === 0 && !$process->isRunning()) {
            $output = $process->getOutput();

            if (strlen($output) === 0) {
                return null;
            }

            return $output;
        }

        return $output;
    }
}
