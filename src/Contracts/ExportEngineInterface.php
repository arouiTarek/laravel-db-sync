<?php

namespace ArouiTarek\LaravelDbSync\Contracts;

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ExportOptions;
use Symfony\Component\Process\Process;

interface ExportEngineInterface
{
    public function export(DatabaseConfig $config, ExportOptions $options): Process;

    public function getCommand(DatabaseConfig $config, ExportOptions $options): string;

    public function supports(DatabaseConfig $config): bool;
}
