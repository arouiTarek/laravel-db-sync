# Laravel Db Sync — Implementation Plan

## Legend

| Icon | Meaning |
|------|---------|
| ✅ | Done |
| 🔜 | In Progress |
| ⬜ | Pending |

---

## Phase 1 — Foundation (Completed)

### 1.1 Package Scaffolding

- [x] Create directory structure
- [x] Create `composer.json` with PSR-4 autoloading
- [x] Register local path repository in root `composer.json`
- [x] Run `composer require aroui_tarek/laravel-db-sync:@dev`
- [x] Add `/packages` to root `.gitignore`

### 1.2 Service Provider & Config

- [x] Create `DbSyncServiceProvider` (extends `Spatie\LaravelPackageTools\PackageServiceProvider`)
- [x] Create `config/db-sync.php` (publishable config)
- [x] Register config via `hasConfigFile()`
- [x] Register commands via `hasCommand()`

### 1.3 Core Services

- [x] Create `Contracts/BinaryCheckerInterface`
- [x] Create `DTOs/BinaryCheckResult`
- [x] Create `Exceptions/BinaryNotFoundException`
- [x] Create `Services/BinaryCheckerService`
  - Windows `where` + Linux `which` detection
  - Config override support (absolute paths)
  - Returns `BinaryCheckResult`

### 1.4 Demo Command

- [x] Create `Commands/DbSyncTestCommand`
  - Display package version
  - Verify `mysqldump`, `mysql`, `gzip` binaries
  - Display PHP version, Laravel version, OS info

### 1.5 Facade & Support

- [x] Create `Facades/DbSync`
- [x] Create `Support/Version`

### 1.6 Testing

- [x] Create Pest test suite with Orchestra Testbench
- [x] `ArchTest` — package structure conventions
- [x] `BinaryCheckerServiceTest` — unit tests
- [x] `DbSyncTestCommandTest` — command integration tests

### 1.7 Documentation

- [x] `README.md` — installation, usage, publishing
- [x] `PLAN.md` — this file
- [x] `LICENSE` — MIT

---

## Phase 2 — MySQL Export Engine

### 2.1 Database Connection

- [x] Create `DTOs/DatabaseConfig` (host, port, user, pass, database, socket, charset)
- [x] Create `DTOs/ExportOptions` (export flags, table filters, where, timeout)
- [x] Create `DTOs/ConnectionResult` (success/failure, server version, error)
- [x] Create `Contracts/ExportEngineInterface`
- [x] Create `Contracts/ConnectionValidatorInterface`
- [x] Create `Exceptions/ConnectionFailedException`
- [x] Update `config/db-sync.php` with connection and export defaults
- [x] Register new bindings in `DbSyncServiceProvider`

### 2.2 MySQL Dump Service

- [x] Create `Services/Export/MySqlDumpService`
  - Build `mysqldump` command from config
  - Support `--single-transaction`, `--quick`, `--no-tablespaces`
  - Support table whitelist/blacklist (`--ignore-table=`)
  - Support `--where` conditions
  - Socket vs TCP connection auto-detection
  - Stream output to file via `>` redirection
  - Timeout management using Symfony Process
  - All standard mysqldump flags configurable via `ExportOptions`

### 2.3 Connection Validator

- [x] Create `Services/ConnectionValidator`
  - Test connection with `mysql --host ... --connect-timeout=5 -e "SELECT 1"`
  - Returns `ConnectionResult` with server version
  - `assertCanConnect()` throws `ConnectionFailedException` on failure

---

## Phase 3 — Compression Layer (Completed)

### 3.1 Gzip Service

- [x] Create `Contracts/CompressionEngineInterface`
- [x] Create `Services/Compress/GzipService`
  - Inline pipe: `gzip -c` for streaming output
  - Post-hoc: compress existing dump file to `.gz`
  - Configurable compression level (1–9) auto-clamped to valid range
  - Decompression via `gzip -dc` with optional output destination
  - `getPipeCommand()` for use in shell pipe chains
  - `getExtension()` returns `.gz`
  - `supports('gz'|'gzip')` for format detection

### 3.2 Extensible Architecture

- [x] Register `CompressionEngineInterface` in service provider
- [x] Config key `compression.engine` and `compression.level`
- [x] GzipService implements interface — swap engines via DI binding

---

## Phase 4 — AWS RDS Import (Completed)

### 4.1 Import Engine

- [x] Create `Contracts/ImportEngineInterface`
- [x] Create `DTOs/ImportOptions` (SSL, IAM, max_allowed_packet, timeout)
- [x] Create `Services/Import/MySqlImportService`
  - Direct `.sql` import: `mysql ... db < file.sql`
  - Auto-detected `.sql.gz` import: `gzip -dc file.sql.gz | mysql ... db`
  - Pipe mode for streaming chains: `getPipeCommand()` returns mysql side only
  - Process with configurable timeout

### 4.2 AWS RDS Specific

- [x] RDS SSL/TLS flags (`--ssl-ca`, `--ssl-cert`, `--ssl-key`, `--ssl-verify-server-cert=OFF`)
- [x] RDS IAM auth support (`--enable-cleartext-plugin`)
- [x] Configurable `--max-allowed-packet` for RDS bulk imports

---

## Phase 5 — Streaming & Large Backups (Completed)

### 5.1 Streaming Architecture

- [x] Create `Services/Stream/ProcessStream`
  - Symfony Process with real-time output
  - Chunked reading for memory efficiency
  - Progress callbacks

### 5.2 Parallelism

- [x] Create `Services/Stream/ParallelDumpService`
  - Multiple table dumps in parallel (Symfony Process + concurrency via array_map)
  - Progress aggregation across parallel processes
- [x] Create `DTOs/StreamResult` — success, bytes, duration, throughput, output, error

### 5.3 Resumability

- [x] Create `Services/Stream/CheckpointManager` — JSON-persisted transfer manifests
- [x] Create `DTOs/Checkpoint` — per-table progress: start, complete, checksum, fileSize
- [x] Create `DTOs/TransferManifest` — full transfer state: status, remaining tables, concurrency
- [x] Resume from interrupted transfers (load manifest → skip completed → dump remaining)
- [x] Partial transfer detection (file-based .sql output + checkpoint CRC tracking)

---

## Phase 6 — Orchestration & CLI (Completed)

### 6.1 Transfer Command

- [x] `php artisan db-sync:transfer` — full pipeline (binaries → source validation → destination validation → export → import)
- [x] Options for source, destination, compression, concurrency, timeout, table filtering, resume
- [x] Create `DTOs/TransferOptions` — source/dest DB configs, tables, compression, concurrency, timeout, dry-run, import path, resume manifest
- [x] Create `DTOs/TransferResult` — success, steps[], duration, bytesTransferred, throughput, error, output
- [x] Create `Services/TransferOrchestrator` — ties all services into pipeline:
  - `transfer()` — full source→destination pipeline
  - `backup()` — export-only (no import)
  - `importFromFile()` — import .sql/.sql.gz with dry-run support
  - `getActiveManifests()` / `getManifestProgress()` — for monitoring

### 6.2 Backup Command

- [x] `php artisan db-sync:backup` — export + compress
- [x] Timestamp-based file naming (`{db}_{Ymd_His}.sql` / `.sql.gz`)
- [x] Retention policy (keep last N backups, auto-deletes oldest)

### 6.3 Import Command

- [x] `php artisan db-sync:import` — import from .sql / .sql.gz file
- [x] Dry-run mode (`--dry-run`)
- [x] File existence and readability validation

### 6.4 Monitor Command

- [x] `php artisan db-sync:monitor` — watch active transfers
- [x] List all manifests with table progress
- [x] Single manifest detail view
- [x] `--watch` mode: live progress bar polling every 2 seconds

---

## Phase 7 — Production Readiness

### 7.1 Logging & Monitoring

- [ ] Detailed logging per transfer (start, progress, errors, completion)
- [ ] Laravel Notification integration (Slack, email on failures)

### 7.2 Error Recovery

- [ ] Retry logic with exponential backoff
- [ ] Partial transfer cleanup
- [ ] Integrity checks (row counts, CRC)

### 7.3 Security

- [ ] Credential encryption in config
- [ ] `.env` integration for sensitive values
- [ ] RDS IAM credential rotation support

### 7.4 CI/CD

- [ ] GitHub Actions — PHPStan, Pint, Pest
- [ ] Packagist auto-publishing

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────┐
│                    Artisan CLI                       │
│  db-sync:test      db-sync:transfer                 │
│  db-sync:backup    db-sync:import                   │
│  db-sync:monitor                                    │
└──────────┬──────────────────────────────────────────┘
           │
┌──────────▼──────────────────────────────────────────┐
│                  Commands Layer                      │
│  (stateless, delegates to services)                  │
└──────────┬──────────────────────────────────────────┘
           │
┌──────────▼──────────────────────────────────────────┐
│                  Service Layer                       │
│  BinaryChecker  │  MySqlDump  │  MySqlImport         │
│  GzipService    │  ConnectionValidator               │
│  ProcessStream  │  ParallelDumpService               │
│  CheckpointManager  │  TransferOrchestrator          │
└──────────┬──────────────────────────────────────────┘
           │
┌──────────▼──────────────────────────────────────────┐
│                Contracts / Interfaces                │
│  ExportEngine  │  ImportEngine  │  CompressionEngine │
│  BinaryChecker │  ConnectionValidator                │
└──────────┬──────────────────────────────────────────┘
           │
┌──────────▼──────────────────────────────────────────┐
│                  DTOs / Value Objects                │
│  DatabaseConfig  │  TransferOptions  │  TransferResult │
│  ExportOptions   │  ImportOptions    │  BinaryCheck    │
│  ConnectionResult│  StreamResult     │  Checkpoint     │
│  TransferManifest│  BackupManifest                    │
└─────────────────────────────────────────────────────┘
```

## SOLID Principles Applied

| Principle | Implementation |
|-----------|---------------|
| **S** Single Responsibility | Each service has one job (dump, compress, import) |
| **O** Open/Closed | New engines via interfaces, no modification of existing code |
| **L** Liskov Substitution | All engine implementations interchangeable |
| **I** Interface Segregation | Separate interfaces per concern (Export ≠ Import ≠ Compress) |
| **D** Dependency Inversion | Commands depend on interfaces, not concrete classes |
