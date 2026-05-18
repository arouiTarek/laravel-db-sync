# Laravel Db Sync

> Production-grade database transfer package for Laravel — MySQL export, gzip compression, AWS RDS import, streaming, checkpoints, and parallel dump orchestration.

[![PHP](https://img.shields.io/badge/PHP-8.3+-blue?style=flat&logo=php)](https://php.net)
[![Laravel](https://img.shields.io/badge/Laravel-10.x%2F11.x%2F12.x%2F13.x-red?style=flat&logo=laravel)](https://laravel.com)
[![License](https://img.shields.io/badge/license-MIT-green?style=flat)](LICENSE)

---

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Commands](#commands)
  - [Environment Check](#php-artisan-db-synctest)
  - [Database Transfer](#php-artisan-db-synctransfer)
  - [Database Backup](#php-artisan-db-syncbackup)
  - [Database Import](#php-artisan-db-syncimport)
  - [Monitor Transfers](#php-artisan-db-syncmonitor)
- [Programmatic Usage](#programmatic-usage)
- [AWS RDS Integration](#aws-rds-integration)
- [Streaming & Large Backups](#streaming--large-backups)
- [Resumability & Checkpoints](#resumability--checkpoints)
- [Architecture](#architecture)
- [Extending the Package](#extending-the-package)
- [Testing](#testing)

---

## Requirements

- PHP 8.3+
- Laravel 10.x, 11.x, 12.x, or 13.x
- `mysqldump`, `mysql`, and `gzip` binaries in system PATH

---

## Installation

### Local Development (Path Repository)

```bash
# Create the packages directory
mkdir -p packages/aroui_tarek

# Clone the package
git clone https://github.com/your-org/laravel-db-sync packages/aroui_tarek/laravel-db-sync

# Register the path repository
composer config repositories.laravel-db-sync '{"type": "path", "url": "packages/aroui_tarek/laravel-db-sync"}' --file composer.json

# Require the package
composer require aroui_tarek/laravel-db-sync:@dev
```

The service provider `ArouiTarek\LaravelDbSync\Providers\DbSyncServiceProvider` is auto-discovered by Laravel's package auto-discovery. If you've disabled auto-discovery, register it manually in `config/app.php`:

```php
'providers' => [
    ArouiTarek\LaravelDbSync\Providers\DbSyncServiceProvider::class,
],
```

---

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag=db-sync-config
```

The published `config/db-sync.php` exposes these sections:

### Binary Paths

```php
'mysqldump_binary' => env('DB_SYNC_MYSQLDUMP_BINARY', 'mysqldump'),
'mysql_binary'     => env('DB_SYNC_MYSQL_BINARY', 'mysql'),
'gzip_binary'      => env('DB_SYNC_GZIP_BINARY', 'gzip'),
```

### Connection Defaults

```php
'connection' => [
    'host'        => env('DB_SYNC_HOST', '127.0.0.1'),
    'port'        => env('DB_SYNC_PORT', 3306),
    'username'    => env('DB_SYNC_USERNAME', 'root'),
    'password'    => env('DB_SYNC_PASSWORD'),
    'database'    => env('DB_SYNC_DATABASE', ''),
    'unix_socket' => env('DB_SYNC_UNIX_SOCKET'),
    'charset'     => env('DB_SYNC_CHARSET', 'utf8mb4'),
],
```

### Export Defaults

```php
'export' => [
    'single_transaction' => env('DB_SYNC_SINGLE_TRANSACTION', true),
    'quick'              => env('DB_SYNC_QUICK', true),
    'no_tablespaces'     => env('DB_SYNC_NO_TABLESPACES', true),
    'add_drop_table'     => env('DB_SYNC_ADD_DROP_TABLE', false),
    'hex_blob'           => env('DB_SYNC_HEX_BLOB', true),
    'extended_insert'    => env('DB_SYNC_EXTENDED_INSERT', true),
    'include_routines'   => env('DB_SYNC_INCLUDE_ROUTINES', false),
    'include_events'     => env('DB_SYNC_INCLUDE_EVENTS', false),
],
```

### Compression Defaults

```php
'compression' => [
    'engine' => env('DB_SYNC_COMPRESSION_ENGINE', 'gzip'),
    'level'  => (int) env('DB_SYNC_COMPRESSION_LEVEL', 6),
],
```

### Import Defaults (RDS)

```php
'import' => [
    'ssl_ca'                   => env('DB_SYNC_SSL_CA'),
    'ssl_cert'                 => env('DB_SYNC_SSL_CERT'),
    'ssl_key'                  => env('DB_SYNC_SSL_KEY'),
    'ssl_verify_server_cert'   => env('DB_SYNC_SSL_VERIFY_SERVER_CERT', true),
    'enable_cleartext_plugin'  => env('DB_SYNC_ENABLE_CLEARTEXT_PLUGIN', false),
    'max_allowed_packet'       => env('DB_SYNC_MAX_ALLOWED_PACKET'),
],
```

### .env Reference

```dotenv
DB_SYNC_HOST=127.0.0.1
DB_SYNC_PORT=3306
DB_SYNC_USERNAME=root
DB_SYNC_PASSWORD=secret
DB_SYNC_DATABASE=my_database
DB_SYNC_BACKUP_DIR=/backups/database
DB_SYNC_TIMEOUT=300
DB_SYNC_COMPRESSION_LEVEL=6
DB_SYNC_SINGLE_TRANSACTION=true
```

---

## Commands

### `php artisan db-sync:test`

Verify the package installation and check required binaries:

```bash
php artisan db-sync:test
```

Output:

```
  Laravel Db Sync — Environment Check

  Package     ─ aroui_tarek/laravel-db-sync
  Description ─ Production-grade database transfer package...
  Version     ─ dev-main

  PHP Version      ─ 8.3.12
  OS Family        ─ Linux
  Laravel Version  ─ 11.0.0

  Binary    ─ Status
  ────────── ─ ──────────
  mysqldump ─ ✓ /usr/bin/mysqldump
                └ mysqldump Ver 8.0.35
  mysql     ─ ✓ /usr/bin/mysql
  gzip      ─ ✓ /usr/bin/gzip
```

---

### `php artisan db-sync:transfer`

Full pipeline: validate binaries → validate source → validate destination → parallel export → import into destination.

```bash
# Basic transfer (same credentials, different database)
php artisan db-sync:transfer \
  --source-db=production_db \
  --dest-db=staging_db

# Different servers
php artisan db-sync:transfer \
  --source-host=10.0.0.1 \
  --source-user=root \
  --source-password=secret \
  --source-db=production \
  --dest-host=10.0.0.2 \
  --dest-user=root \
  --dest-password=secret \
  --dest-db=staging

# Specific tables with compression, 8 parallel dumps
php artisan db-sync:transfer \
  --source-db=production \
  --dest-db=analytics \
  --tables=users \
  --tables=orders \
  --tables=products \
  --compress \
  --compression-level=9 \
  --concurrency=8

# Exclude tables
php artisan db-sync:transfer \
  --source-db=production \
  --dest-db=staging \
  --exclude=sessions \
  --exclude=cache

# Drop existing destination tables before import
php artisan db-sync:transfer \
  --source-db=production \
  --dest-db=staging \
  --drop-tables

# No timeout (default, uses process default)
php artisan db-sync:transfer \
  --source-db=production \
  --dest-db=staging \
  --timeout=0

# Timeout after 5 minutes
php artisan db-sync:transfer \
  --source-db=production \
  --dest-db=staging \
  --timeout=300

# Resume an interrupted transfer
php artisan db-sync:transfer \
  --source-db=production \
  --dest-db=staging \
  --resume=transfer_67f8a2b3c4d5e6.789012
```

**Pipeline steps:**

1. Verify `mysqldump`, `mysql`, `gzip` binaries exist
2. Validate source database connection (`SELECT 1`)
3. Validate destination database connection (`SELECT 1`)
4. Parallel table dump to temp files (with optional compression)
5. Import each table into the destination database

---

### `php artisan db-sync:backup`

Export a database with optional gzip compression and retention policy.

```bash
# Basic backup (uncompressed)
php artisan db-sync:backup --db=my_database

# Compressed backup
php artisan db-sync:backup \
  --db=my_database \
  --compress

# Custom output directory with retention (keep last 10 backups)
php artisan db-sync:backup \
  --db=my_database \
  --compress \
  --output-dir=/backups \
  --retention=10

# Parallel table dumps (faster for large databases)
php artisan db-sync:backup \
  --db=my_database \
  --concurrency=8 \
  --compress

# Specific tables
php artisan db-sync:backup \
  --db=my_database \
  --tables=users \
  --tables=orders

# Remote server backup
php artisan db-sync:backup \
  --host=10.0.0.1 \
  --user=root \
  --password=secret \
  --db=production
```

Backup files follow the naming pattern: `{database}_{Ymd_His}.sql` (or `.sql.gz` with compression).

---

### `php artisan db-sync:import`

Import a `.sql` or `.sql.gz` file into a database.

```bash
# Import uncompressed SQL
php artisan db-sync:import /backups/my_database_20250101_120000.sql \
  --db=my_database

# Import compressed SQL
php artisan db-sync:import /backups/my_database_20250101_120000.sql.gz \
  --db=my_database

# Import into a remote database
php artisan db-sync:import /backups/production.sql \
  --host=10.0.0.2 \
  --user=admin \
  --password=secret \
  --db=staging

# Dry-run (validate file and connection without importing)
php artisan db-sync:import /backups/production.sql \
  --db=staging \
  --dry-run
```

---

### `php artisan db-sync:monitor`

Monitor active or completed transfers.

```bash
# List all manifests
php artisan db-sync:monitor

# Show details for a specific manifest
php artisan db-sync:monitor transfer_67f8a2b3c4d5e6.789012

# Live watch mode (polls every 2 seconds)
php artisan db-sync:monitor transfer_67f8a2b3c4d5e6.789012 --watch
```

Watch mode displays a live progress bar:

```
[===============       ] 75% — 6/8 tables
```

---

## Programmatic Usage

### Using the `DbSync` Facade

The facade provides binary checking:

```php
use ArouiTarek\LaravelDbSync\Facades\DbSync;

// Check if a binary exists
$result = DbSync::check('mysqldump');

if ($result->found()) {
    echo $result->path;      // /usr/bin/mysqldump
    echo $result->version;   // mysqldump Ver 8.0.35
}

// Check multiple binaries at once
$results = DbSync::checkAll(['mysqldump', 'mysql', 'gzip']);

// Assert or throw
DbSync::assertFound('mysqldump');
```

### Using the TransferOrchestrator

The orchestrator is the main entry point for programmatic database operations. Inject it via DI:

```php
use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\TransferOptions;
use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;

class YourService
{
    public function __construct(
        private TransferOrchestrator $orchestrator,
    ) {}

    public function syncDatabases(): void
    {
        $source = new DatabaseConfig(
            host: '10.0.0.1',
            port: 3306,
            username: 'root',
            password: 'secret',
            database: 'production',
        );

        $destination = new DatabaseConfig(
            host: '10.0.0.2',
            port: 3306,
            username: 'root',
            password: 'secret',
            database: 'staging',
        );

        $options = new TransferOptions(
            source: $source,
            destination: $destination,
            tables: ['users', 'orders'],
            compress: true,
            concurrency: 4,
        );

        $result = $this->orchestrator->transfer(
            options: $options,
            onProgress: function (int $bytes, float $duration) {
                printf("Transferred %d bytes in %.2fs\n", $bytes, $duration);
            },
        );

        if ($result->failed()) {
            echo "Transfer failed: " . $result->error;
        } else {
            echo sprintf(
                "Transferred %d bytes in %.2fs (%.2f MB/s)",
                $result->bytesTransferred,
                $result->duration,
                $result->throughput() / 1024 / 1024,
            );
        }
    }
}
```

### Export-Only (Backup)

```php
$source = new DatabaseConfig(
    host: '127.0.0.1',
    port: 3306,
    username: 'root',
    password: 'secret',
    database: 'production',
);

$options = new TransferOptions(
    source: $source,
    tables: ['users', 'orders'],
    compress: true,
    backupDirectory: '/backups',
);

$result = $this->orchestrator->backup($options, $onProgress);
```

### Import From File

```php
$options = new TransferOptions(
    source: new DatabaseConfig(database: 'staging'),
    importPath: '/backups/production_20250101_120000.sql.gz',
    dryRun: false,
);

$result = $this->orchestrator->importFromFile($options, $onProgress);
```

### Using Individual Services

Each service can be used independently via DI:

```php
use ArouiTarek\LaravelDbSync\Contracts\ExportEngineInterface;
use ArouiTarek\LaravelDbSync\Contracts\ImportEngineInterface;
use ArouiTarek\LaravelDbSync\Contracts\CompressionEngineInterface;
use ArouiTarek\LaravelDbSync\Contracts\ConnectionValidatorInterface;
use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ExportOptions;
use ArouiTarek\LaravelDbSync\DTOs\ImportOptions;

// Export a dump
$dumpProcess = $exportEngine->export(
    $config,
    new ExportOptions(tables: ['users'], hexBlob: true),
);

// Compress a file
$compressProcess = $compressionEngine->compress(
    '/backups/dump.sql',
    '/backups/dump.sql.gz',
    9,
);

// Decompress
$decompressCmd = $compressionEngine->getDecompressCommand('/backups/dump.sql.gz');

// Import with SSL (RDS)
$importProcess = $importEngine->import(
    $rdsConfig,
    '/backups/dump.sql.gz',
    new ImportOptions(
        sslCa: '/path/to/rds-ca.pem',
        enableCleartextPlugin: true,
    ),
);

// Test connection
$result = $connectionValidator->validate($config);
$connectionValidator->assertCanConnect($config); // throws ConnectionFailedException
```

---

## AWS RDS Integration

The package supports AWS RDS MySQL imports with SSL/TLS and IAM authentication.

### Basic RDS Import

```bash
php artisan db-sync:import /backups/production.sql.gz \
  --host=mydb.abcdef123456.us-east-1.rds.amazonaws.com \
  --user=admin \
  --password=secret \
  --db=mydb
```

### RDS with SSL

```bash
php artisan db-sync:transfer \
  --source-host=10.0.0.1 \
  --source-db=production \
  --dest-host=mydb.abcdef123456.us-east-1.rds.amazonaws.com \
  --dest-user=admin \
  --dest-password=secret \
  --dest-db=mydb
```

Configure SSL via `.env`:

```dotenv
DB_SYNC_SSL_CA=/path/to/rds-ca-2019-root.pem
DB_SYNC_SSL_VERIFY_SERVER_CERT=false
```

Or at runtime:

```php
$options = new ImportOptions(
    sslCa: '/path/to/rds-ca-2019-root.pem',
    sslVerifyServerCert: false,
);
```

### RDS IAM Authentication

```dotenv
DB_SYNC_ENABLE_CLEARTEXT_PLUGIN=true
```

---

## Streaming & Large Backups

The package handles large databases efficiently using streaming and parallelism.

### Chunked Streaming

`ProcessStream` reads process output in real-time, writing chunks to disk without loading the entire dump into memory:

```php
use ArouiTarek\LaravelDbSync\Services\Stream\ProcessStream;
use Symfony\Component\Process\Process;

$stream = app(ProcessStream::class);
$process = Process::fromShellCommandline('mysqldump --host=... db > dump.sql');

$result = $stream->streamToFile(
    process: $process,
    outputPath: '/backups/dump.sql',
    onProgress: function (int $bytes, float $duration) {
        // Real-time progress callback
    },
);
```

### Parallel Dumps

`ParallelDumpService` dumps tables concurrently using multiple Symfony Process instances:

```php
use ArouiTarek\LaravelDbSync\Services\Stream\ParallelDumpService;

$result = $parallelDumpService->dump(
    config: $config,
    baseOptions: new ExportOptions(),
    tables: ['users', 'orders', 'products', 'inventory'],
    outputDir: '/backups/tables',
    concurrency: 4,     // 4 tables at a time
    onTableProgress: function (int $bytes, float $duration) {
        // Called per-table progress
    },
);
```

This is significantly faster for databases with many tables, as each table is dumped by its own `mysqldump` process running in parallel.

---

## Resumability & Checkpoints

Transfers automatically create checkpoints — JSON manifests stored in the backup directory.

### How Checkpoints Work

1. When a transfer starts, a `TransferManifest` is created with a checkpoint per table
2. Each completed table is marked in the manifest with its file size and MD5 checksum
3. If the transfer is interrupted, use `--resume` to skip completed tables

```bash
# Start a transfer
php artisan db-sync:transfer --source-db=production --dest-db=staging

# Output includes a manifest ID:
# Transfer: transfer_67f8a2b3c4d5e6.789012

# If interrupted, resume:
php artisan db-sync:transfer --source-db=production --dest-db=staging \
  --resume=transfer_67f8a2b3c4d5e6.789012
```

### Monitoring Manifests

```bash
# List all manifests
php artisan db-sync:monitor

# View manifest details
php artisan db-sync:monitor transfer_67f8a2b3c4d5e6.789012

# Live watch
php artisan db-sync:monitor transfer_67f8a2b3c4d5e6.789012 --watch
```

### Programmatic Monitoring

```php
$manifests = $orchestrator->getActiveManifests();

$progress = $orchestrator->getManifestProgress('transfer_67f8a2b3c4d5e6.789012');
// [
//     'total_tables' => 12,
//     'completed_tables' => 8,
//     'remaining_tables' => ['inventory', 'logs', 'audit', 'sessions'],
//     'is_complete' => false,
//     'progress_percent' => 66.7,
// ]
```

---

## Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                         Artisan CLI                          │
│  db-sync:test   db-sync:transfer   db-sync:backup             │
│  db-sync:import   db-sync:monitor                             │
└──────────┬──────────────────────────────────────────────────┘
           │
┌──────────▼──────────────────────────────────────────────────┐
│                      Commands Layer                          │
│  Thin, stateless, delegates to services via DI               │
└──────────┬──────────────────────────────────────────────────┘
           │
┌──────────▼──────────────────────────────────────────────────┐
│                      Service Layer                           │
│  ┌──────────────────┐  ┌──────────────────┐                 │
│  │ TransferOrchestrator  │  BinaryCheckerService │         │
│  │ (pipeline orchestrator) │  ConnectionValidator │         │
│  ├──────────────────┤  ├──────────────────┤                 │
│  │ MySqlDumpService │  │ MySqlImportService│                 │
│  │ GzipService      │  │ ProcessStream     │                 │
│  │ ParallelDump     │  │ CheckpointManager │                 │
│  └──────────────────┘  └──────────────────┘                 │
└──────────┬──────────────────────────────────────────────────┘
           │
┌──────────▼──────────────────────────────────────────────────┐
│                   Contracts / Interfaces                     │
│  ExportEngineInterface    ImportEngineInterface              │
│  CompressionEngineInterface  BinaryCheckerInterface          │
│  ConnectionValidatorInterface                                │
└──────────┬──────────────────────────────────────────────────┘
           │
┌──────────▼──────────────────────────────────────────────────┐
│                   DTOs / Value Objects                        │
│  DatabaseConfig  TransferOptions  TransferResult              │
│  ExportOptions   ImportOptions    StreamResult                │
│  BinaryCheckResult  ConnectionResult                          │
│  Checkpoint  TransferManifest                                 │
└─────────────────────────────────────────────────────────────┘
```

### Service Provider Bindings

| Interface                      | Concrete Implementation |
| ------------------------------ | ----------------------- |
| `BinaryCheckerInterface`       | `BinaryCheckerService`  |
| `ExportEngineInterface`        | `MySqlDumpService`      |
| `ConnectionValidatorInterface` | `ConnectionValidator`   |
| `CompressionEngineInterface`   | `GzipService`           |
| `ImportEngineInterface`        | `MySqlImportService`    |

### SOLID Principles

| Principle                 | Application                                                  |
| ------------------------- | ------------------------------------------------------------ |
| **S**ingle Responsibility | Each service has one job (dump, compress, import, validate)  |
| **O**pen/Closed           | Add engines via interfaces — no existing code changes needed |
| **L**iskov Substitution   | All implementations interchangeable through contracts        |
| **I**nterface Segregation | Separate interfaces per concern (Export ≠ Import ≠ Compress) |
| **D**ependency Inversion  | Commands depend on interfaces, not concrete implementations  |

---

## Extending the Package

### Custom Export Engine

Implement `ExportEngineInterface` to add support for other databases (PostgreSQL, MariaDB-specific flags, etc.):

```php
use ArouiTarek\LaravelDbSync\Contracts\ExportEngineInterface;
use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ExportOptions;

class MyCustomDumpService implements ExportEngineInterface
{
    public function export(DatabaseConfig $config, ExportOptions $options): Process
    {
        // Build and return a Process
    }

    public function getCommand(DatabaseConfig $config, ExportOptions $options): string
    {
        // Return the shell command string
    }

    public function supports(DatabaseConfig $config): bool
    {
        return true;
    }
}
```

Register your implementation in a service provider:

```php
$this->app->bind(
    \ArouiTarek\LaravelDbSync\Contracts\ExportEngineInterface::class,
    MyCustomDumpService::class,
);
```

### Custom Compression Engine

```php
use ArouiTarek\LaravelDbSync\Contracts\CompressionEngineInterface;

class ZstdService implements CompressionEngineInterface
{
    public function compress(string $sourcePath, ?string $destinationPath = null, int $level = 6): Process { ... }
    public function getCompressCommand(...): string { ... }
    public function getDecompressCommand(...): string { ... }
    public function getPipeCommand(int $level = 6): string { return 'zstd -c'; }
    public function getExtension(): string { return '.zst'; }
    public function supports(string $format): bool { return in_array($format, ['zst', 'zstd']); }
}
```

---

## Testing

```bash
composer test
```

The suite uses Pest with Orchestra Testbench and covers:

- Binary detection on both Windows and Linux
- Command output formatting
- DTO construction and serialization
- Checkpoint creation and completion
- Manifest persistence and resumption
- Architecture conventions

---

## Security

If you discover any security vulnerabilities, please email the author directly instead of using the issue tracker.

---

## License

The MIT License (MIT). See [LICENSE](LICENSE) for more information.
