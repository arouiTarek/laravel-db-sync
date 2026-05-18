<?php

namespace ArouiTarek\LaravelDbSync\Contracts;

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ImportOptions;
use Symfony\Component\Process\Process;

interface ImportEngineInterface
{
    public function import(DatabaseConfig $config, string $sourcePath, ImportOptions $options): Process;

    public function getImportCommand(DatabaseConfig $config, string $sourcePath, ImportOptions $options): string;

    public function getPipeCommand(DatabaseConfig $config, ImportOptions $options): string;

    public function supports(DatabaseConfig $config): bool;
}
