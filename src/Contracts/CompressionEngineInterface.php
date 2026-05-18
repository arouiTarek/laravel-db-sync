<?php

namespace ArouiTarek\LaravelDbSync\Contracts;

use Symfony\Component\Process\Process;

interface CompressionEngineInterface
{
    public function compress(string $sourcePath, ?string $destinationPath = null, int $level = 6): Process;

    public function getCompressCommand(string $sourcePath, ?string $destinationPath = null, int $level = 6): string;

    public function getDecompressCommand(string $sourcePath, ?string $destinationPath = null): string;

    public function getPipeCommand(int $level = 6): string;

    public function getExtension(): string;

    public function supports(string $format): bool;
}
