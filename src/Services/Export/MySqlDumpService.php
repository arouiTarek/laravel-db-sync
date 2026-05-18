<?php

namespace ArouiTarek\LaravelDbSync\Services\Export;

use ArouiTarek\LaravelDbSync\Contracts\ExportEngineInterface;
use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ExportOptions;
use Symfony\Component\Process\Process;

class MySqlDumpService implements ExportEngineInterface
{
    public function __construct(
        protected readonly string $mysqldumpBinary = 'mysqldump',
    ) {}

    public function export(DatabaseConfig $config, ExportOptions $options): Process
    {
        $command = $this->buildCommand($config, $options);

        $process = Process::fromShellCommandline($command);

        if ($options->timeout > 0) {
            $process->setTimeout($options->timeout);
        }

        $process->start();

        return $process;
    }

    public function getCommand(DatabaseConfig $config, ExportOptions $options): string
    {
        return $this->buildCommand($config, $options);
    }

    public function supports(DatabaseConfig $config): bool
    {
        return true;
    }

    protected function buildCommand(DatabaseConfig $config, ExportOptions $options): string
    {
        $parts = [$this->mysqldumpBinary];

        $parts = array_merge($parts, $this->getConnectionFlags($config));

        $parts = array_merge($parts, $options->toCommandFlags());

        if ($options->where !== null) {
            $parts[] = sprintf('--where=%s', escapeshellarg($options->where));
        }

        $parts[] = escapeshellarg($config->database);

        if ($options->tables !== null) {
            foreach ($options->tables as $table) {
                $parts[] = escapeshellarg($table);
            }
        }

        if ($options->excludeTables !== null) {
            foreach ($options->excludeTables as $table) {
                $parts[] = sprintf('--ignore-table=%s.%s', $config->database, $table);
            }
        }

        if ($options->outputPath !== null) {
            $parts[] = '>';
            $parts[] = escapeshellarg($options->outputPath);
        }

        return implode(' ', $parts);
    }

    protected function getConnectionFlags(DatabaseConfig $config): array
    {
        $flags = [];

        if ($config->unixSocket !== null) {
            $flags[] = sprintf('--socket=%s', escapeshellarg($config->unixSocket));
        } else {
            $flags[] = sprintf('--host=%s', escapeshellarg($config->host));
            $flags[] = sprintf('--port=%d', $config->port);
        }

        if ($config->username !== '') {
            $flags[] = sprintf('--user=%s', escapeshellarg($config->username));
        }

        if ($config->password !== null) {
            $flags[] = sprintf('--password=%s', escapeshellarg($config->password));
        }

        $flags[] = sprintf('--default-character-set=%s', escapeshellarg($config->charset));

        return $flags;
    }
}
