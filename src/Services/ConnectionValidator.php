<?php

namespace ArouiTarek\LaravelDbSync\Services;

use ArouiTarek\LaravelDbSync\Contracts\ConnectionValidatorInterface;
use ArouiTarek\LaravelDbSync\DTOs\ConnectionResult;
use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\Exceptions\ConnectionFailedException;
use Symfony\Component\Process\Process;

class ConnectionValidator implements ConnectionValidatorInterface
{
    public function __construct(
        protected readonly string $mysqlBinary = 'mysql',
    ) {}

    public function validate(DatabaseConfig $config): ConnectionResult
    {
        $command = $this->buildTestCommand($config);

        $process = Process::fromShellCommandline($command);
        $process->setTimeout(10);
        $process->run();

        if (!$process->isSuccessful()) {
            return new ConnectionResult(
                success: false,
                message: 'Connection failed',
                error: trim($process->getErrorOutput() ?: 'Unknown error'),
            );
        }

        $output = trim($process->getOutput());

        preg_match('/Server version:\s+(.+)/i', $output, $versionMatches);
        $serverVersion = $versionMatches[1] ?? null;

        return new ConnectionResult(
            success: true,
            message: 'Connection successful',
            serverVersion: $serverVersion,
        );
    }

    public function assertCanConnect(DatabaseConfig $config): void
    {
        $result = $this->validate($config);

        if ($result->failed()) {
            throw ConnectionFailedException::make($config, $result->error ?? 'Unknown error');
        }
    }

    protected function buildTestCommand(DatabaseConfig $config): string
    {
        $parts = [$this->mysqlBinary];

        if ($config->unixSocket !== null) {
            $parts[] = sprintf('--socket=%s', escapeshellarg($config->unixSocket));
        } else {
            $parts[] = sprintf('--host=%s', escapeshellarg($config->host));
            $parts[] = sprintf('--port=%d', $config->port);
        }

        if ($config->username !== '') {
            $parts[] = sprintf('--user=%s', escapeshellarg($config->username));
        }

        if ($config->password !== null) {
            $parts[] = sprintf('--password=%s', escapeshellarg($config->password));
        }

        $parts[] = '--connect-timeout=5';
        $parts[] = '-e';
        $parts[] = escapeshellarg('SELECT 1 AS test;');

        return implode(' ', $parts);
    }
}
