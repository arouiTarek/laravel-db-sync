# Laravel Db Sync

> Production-grade database transfer package for Laravel — MySQL export, gzip compression, AWS RDS import, streaming, and DevOps database operations.

[![PHP](https://img.shields.io/badge/PHP-8.3+-blue?style=flat&logo=php)](https://php.net)
[![Laravel](https://img.shields.io/badge/Laravel-10.x%2F11.x%2F12.x%2F13.x-red?style=flat&logo=laravel)](https://laravel.com)
[![License](https://img.shields.io/badge/license-MIT-green?style=flat)](LICENSE)

---

## Requirements

- PHP 8.3+
- Laravel 10.x, 11.x, 12.x, or 13.x
- `mysqldump`, `mysql`, and `gzip` binaries in system PATH

---

## Installation

### Production

```bash
composer require aroui_tarek/laravel-db-sync
```

### Local Development

For local development, clone the package into your project:

```bash
# Ensure the directory structure exists
mkdir -p packages/aroui_tarek

# Clone or copy the package
git clone https://github.com/your-org/laravel-db-sync packages/aroui_tarek/laravel-db-sync

# Add the path repository to composer.json (or manually as shown below)
composer config repositories.laravel-db-sync '{"type": "path", "url": "packages/aroui_tarek/laravel-db-sync"}' --file composer.json

# Require the package
composer require aroui_tarek/laravel-db-sync:@dev
```

---

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag=db-sync-config
```

This will create `config/db-sync.php`. Key configuration options:

```php
// config/db-sync.php

'mysqldump_binary' => env('DB_SYNC_MYSQLDUMP_BINARY', 'mysqldump'),
'mysql_binary'     => env('DB_SYNC_MYSQL_BINARY', 'mysql'),
'gzip_binary'      => env('DB_SYNC_GZIP_BINARY', 'gzip'),
'backup_directory' => env('DB_SYNC_BACKUP_DIR', storage_path('db-sync')),
'timeout'          => env('DB_SYNC_TIMEOUT', 0),
```

Override any binary path via `.env`:

```dotenv
DB_SYNC_MYSQLDUMP_BINARY=/usr/local/bin/mysqldump
DB_SYNC_MYSQL_BINARY=/usr/local/bin/mysql
DB_SYNC_GZIP_BINARY=/usr/bin/gzip
DB_SYNC_BACKUP_DIR=/backups/database
DB_SYNC_TIMEOUT=300
```

---

## Commands

### `php artisan db-sync:test`

Verify the package installation and check required binaries:

```bash
php artisan db-sync:test
```

Output example:

```
  Laravel Db Sync — Environment Check

  Package     ─ aroui_tarek/laravel-db-sync
  Description ─ Production-grade database transfer package...
  Version     ─ dev-main

  PHP Version      ─ 8.3.12
  OS Family        ─ Windows
  OS               ─ WINNT
  Laravel Version  ─ 13.8.0

  Binary    ─ Status
  ────────── ─ ──────────
  mysqldump ─ ✓ C:\laragon\bin\mysql\mysql-8.0.13-winx64\bin\mysqldump.exe
               └ mysqldump Ver 8.0.13
  mysql     ─ ✓ C:\laragon\bin\mysql\mysql-8.0.13-winx64\bin\mysql.exe
  gzip      ─ ✓ C:\Program Files\Git\usr\bin\gzip.exe
```

---

## Architecture

```
Commands       → Services       → Contracts        → DTOs
(stateless)      (business         (interfaces)       (value objects)
                  logic)
```

- **Commands**: Thin, delegate to services via dependency injection.
- **Services**: All business logic, runtime checks, process execution.
- **Contracts**: Interfaces for extensibility and testability.
- **DTOs**: Immutable data transfer objects.
- **Exceptions**: Typed exceptions for each error case.
- **Facades**: Static proxy to the underlying service.
- **Support**: Utility helpers (version info, etc.).

---

## Testing

```bash
composer test
```

---

## Security

If you discover any security vulnerabilities, please email the author directly instead of using the issue tracker.

---

## License

The MIT License (MIT). See [LICENSE](LICENSE) for more information.
