<?php

namespace ArouiTarek\LaravelDbSync\Services\Compress;

use ArouiTarek\LaravelDbSync\Contracts\CompressionEngineInterface;
use Symfony\Component\Process\Process;

class GzipService implements CompressionEngineInterface
{
    public function __construct(
        protected readonly string $gzipBinary = 'gzip',
    ) {}

    public function compress(string $sourcePath, ?string $destinationPath = null, int $level = 6): Process
    {
        $command = $this->getCompressCommand($sourcePath, $destinationPath, $level);

        $process = Process::fromShellCommandline($command);
        $process->run();

        return $process;
    }

    public function getCompressCommand(string $sourcePath, ?string $destinationPath = null, int $level = 6): string
    {
        $level = $this->normalizeLevel($level);

        $parts = [
            $this->gzipBinary,
            sprintf('-%d', $level),
            '-c',
            escapeshellarg($sourcePath),
        ];

        if ($destinationPath !== null) {
            $parts[] = '>';
            $parts[] = escapeshellarg($destinationPath);
        }

        return implode(' ', $parts);
    }

    public function getDecompressCommand(string $sourcePath, ?string $destinationPath = null): string
    {
        $parts = [
            $this->gzipBinary,
            '-dc',
            escapeshellarg($sourcePath),
        ];

        if ($destinationPath !== null) {
            $parts[] = '>';
            $parts[] = escapeshellarg($destinationPath);
        }

        return implode(' ', $parts);
    }

    public function getPipeCommand(int $level = 6): string
    {
        $level = $this->normalizeLevel($level);

        return sprintf('%s -%d -c', $this->gzipBinary, $level);
    }

    public function getExtension(): string
    {
        return '.gz';
    }

    public function supports(string $format): bool
    {
        return in_array($format, ['gz', 'gzip', ''], true);
    }

    protected function normalizeLevel(int $level): int
    {
        return max(1, min(9, $level));
    }
}
