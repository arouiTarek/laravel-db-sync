<?php

namespace ArouiTarek\LaravelDbSync\Services;

use ArouiTarek\LaravelDbSync\Contracts\BinaryCheckerInterface;
use ArouiTarek\LaravelDbSync\DTOs\BinaryCheckResult;
use ArouiTarek\LaravelDbSync\Exceptions\BinaryNotFoundException;
use Symfony\Component\Process\Process;

class BinaryCheckerService implements BinaryCheckerInterface
{
    public function check(string $binary): BinaryCheckResult
    {
        $process = new Process(
            PHP_OS_FAMILY === 'Windows'
                ? ['where', $binary]
                : ['which', $binary]
        );

        $process->run();

        if (!$process->isSuccessful()) {
            return new BinaryCheckResult(
                binary: $binary,
                found: false,
                error: trim($process->getErrorOutput() ?: 'Binary not found in PATH'),
            );
        }

        $path = trim($process->getOutput());

        $versionResult = $this->getVersion($path);

        return new BinaryCheckResult(
            binary: $binary,
            found: true,
            path: $path,
            version: $versionResult,
        );
    }

    public function checkAll(array $binaries): array
    {
        $results = [];

        foreach ($binaries as $binary) {
            $results[$binary] = $this->check($binary);
        }

        return $results;
    }

    public function assertFound(string $binary): BinaryCheckResult
    {
        $result = $this->check($binary);

        if (!$result->found()) {
            throw BinaryNotFoundException::make($binary, $result->path);
        }

        return $result;
    }

    protected function getVersion(string $binaryPath): ?string
    {
        $process = new Process([$binaryPath, '--version']);
        $process->run();

        if (!$process->isSuccessful()) {
            return null;
        }

        $versionLine = trim($process->getOutput());

        return $versionLine;
    }
}
