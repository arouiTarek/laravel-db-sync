<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class DatabaseConfig
{
    public function __construct(
        readonly public string $host = '127.0.0.1',
        readonly public int $port = 3306,
        readonly public string $username = '',
        readonly public ?string $password = null,
        readonly public string $database = '',
        readonly public ?string $unixSocket = null,
        readonly public string $charset = 'utf8mb4',
    ) {}

    public static function fromArray(array $params): self
    {
        return new self(
            host: $params['host'] ?? '127.0.0.1',
            port: (int) ($params['port'] ?? 3306),
            username: $params['username'] ?? $params['user'] ?? '',
            password: $params['password'] ?? $params['pass'] ?? null,
            database: $params['database'] ?? $params['db'] ?? '',
            unixSocket: $params['unix_socket'] ?? $params['socket'] ?? null,
            charset: $params['charset'] ?? 'utf8mb4',
        );
    }

    public function toDsn(): string
    {
        return sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $this->host,
            $this->port,
            $this->database,
            $this->charset,
        );
    }

    public function toArray(): array
    {
        return [
            'host' => $this->host,
            'port' => $this->port,
            'username' => $this->username,
            'password' => $this->password,
            'database' => $this->database,
            'unix_socket' => $this->unixSocket,
            'charset' => $this->charset,
        ];
    }
}
