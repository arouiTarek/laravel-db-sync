<?php

namespace ArouiTarek\LaravelDbSync\Services\Import;

use ArouiTarek\LaravelDbSync\Contracts\ImportEngineInterface;
use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ImportOptions;
use Symfony\Component\Process\Process;

class MySqlImportService implements ImportEngineInterface
{
    public function __construct(
        protected readonly string $mysqlBinary = 'mysql',
        protected readonly string $gzipBinary = 'gzip',
    ) {}

    public function import(DatabaseConfig $config, string $sourcePath, ImportOptions $options): Process
    {
        $command = $this->getImportCommand($config, $sourcePath, $options);

        $process = Process::fromShellCommandline($command);

        if ($options->timeout > 0) {
            $process->setTimeout($options->timeout);
        }

        $process->start();

        return $process;
    }

    public function getImportCommand(DatabaseConfig $config, string $sourcePath, ImportOptions $options): string
    {
        $isGzipped = str_ends_with($sourcePath, '.gz');

        if ($isGzipped) {
            $decompressCmd = sprintf('%s -dc %s', $this->gzipBinary, escapeshellarg($sourcePath));
            $mysqlCmd = $this->buildMysqlCommand($config, $options);

            return sprintf('%s | %s', $decompressCmd, $mysqlCmd);
        }

        $mysqlCmd = $this->buildMysqlCommand($config, $options);

        return sprintf('%s < %s', $mysqlCmd, escapeshellarg($sourcePath));
    }

    public function getPipeCommand(DatabaseConfig $config, ImportOptions $options): string
    {
        return $this->buildMysqlCommand($config, $options);
    }

    public function supports(DatabaseConfig $config): bool
    {
        return true;
    }

    protected function buildMysqlCommand(DatabaseConfig $config, ImportOptions $options): string
    {
        $parts = [$this->mysqlBinary];

        $parts = array_merge($parts, $this->getConnectionFlags($config));

        if ($options->sslCa !== null) {
            $parts = array_merge($parts, $options->toSslFlags());
        }

        if ($options->enableCleartextPlugin) {
            $parts[] = '--enable-cleartext-plugin';
        }

        if ($options->maxAllowedPacket !== null) {
            $parts[] = sprintf('--max-allowed-packet=%d', $options->maxAllowedPacket);
        }

        $parts[] = escapeshellarg($config->database);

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

        return $flags;
    }
}
