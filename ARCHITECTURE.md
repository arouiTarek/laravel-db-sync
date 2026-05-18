# Laravel Db Sync — Architecture Handoff

## Project Location

`C:\laragon\www\sync-db` — monorepo with a local package at `packages/aroui_tarek/laravel-db-sync/`.  
The root `composer.json` uses a path repository to load the package.

## Running Tests

```bash
export PATH="/c/laragon/bin/php/php-8.3.4-nts-Win32-vs16-x64:$PATH"
php vendor/bin/pest packages/aroui_tarek/laravel-db-sync/tests
```

The PHP binary path is specific to the development machine (Windows + Laragon).  
103 tests pass with 267 assertions across all 5 completed phases.

## Project Structure

```
packages/aroui_tarek/laravel-db-sync/
├── config/db-sync.php              # publishable config
├── database/                        # (reserved for migrations)
├── src/
│   ├── Commands/
│   │   └── DbSyncTestCommand.php    # Phase 1: health-check/version command
│   ├── Contracts/
│   │   ├── BinaryCheckerInterface.php
│   │   ├── CompressionEngineInterface.php
│   │   ├── ConnectionValidatorInterface.php
│   │   ├── ExportEngineInterface.php
│   │   └── ImportEngineInterface.php
│   ├── DTOs/
│   │   ├── BackupManifest.php       # Phase 3: compression metadata
│   │   ├── BinaryCheckResult.php    # Phase 1: binary path/version info
│   │   ├── Checkpoint.php           # Phase 5: per-table progress
│   │   ├── ConnectionResult.php     # Phase 2: connection validation
│   │   ├── DatabaseConfig.php       # Phase 2: DB connection params
│   │   ├── ExportOptions.php        # Phase 2: mysqldump flags
│   │   ├── ImportOptions.php        # Phase 4: import flags
│   │   ├── StreamResult.php         # Phase 5: stream/parallel result
│   │   └── TransferManifest.php     # Phase 5: full transfer state
│   ├── Exceptions/
│   │   ├── BinaryNotFoundException.php
│   │   └── ConnectionFailedException.php
│   ├── Facades/
│   │   └── DbSync.php
│   ├── Services/
│   │   ├── BinaryCheckerService.php
│   │   ├── ConnectionValidator.php
│   │   ├── Compress/
│   │   │   └── GzipService.php
│   │   ├── Export/
│   │   │   └── MySqlDumpService.php
│   │   ├── Import/
│   │   │   └── MySqlImportService.php
│   │   ├── Stream/
│   │   │   ├── CheckpointManager.php
│   │   │   ├── ParallelDumpService.php
│   │   │   └── ProcessStream.php
│   │   └── TransferOrchestrator.php  # NOT YET IMPLEMENTED (Phase 6)
│   └── Support/
│       └── Version.php
├── tests/
│   ├── ArchTest.php
│   ├── DTOs/
│   │   ├── BackupManifestTest.php
│   │   ├── BinaryCheckResultTest.php
│   │   ├── CheckpointTest.php
│   │   ├── ConnectionResultTest.php
│   │   ├── ExportOptionsTest.php
│   │   ├── ImportOptionsTest.php
│   │   ├── StreamResultTest.php
│   │   └── TransferManifestTest.php
│   ├── Services/
│   │   ├── BinaryCheckerServiceTest.php
│   │   ├── CommandValidatorTest.php
│   │   ├── ConnectionValidatorTest.php
│   │   ├── Compress/
│   │   │   └── GzipServiceTest.php
│   │   ├── Export/
│   │   │   └── MySqlDumpServiceTest.php
│   │   ├── Import/
│   │   │   └── MySqlImportServiceTest.php
│   │   └── Stream/
│   │       ├── CheckpointManagerTest.php
│   │       ├── ParallelDumpServiceTest.php
│   │       └── ProcessStreamTest.php
│   └── Commands/
│       └── DbSyncTestCommandTest.php
└── PLAN.md
```

## Architectural Decisions

### Interface-Driven Design
Every engine is behind a contract interface. The service provider binds interfaces to implementations, so swapping engines (e.g. `GzipService` → `ZstdService`) requires zero changes to callers.

### DTOs Are Immutable
All DTOs use readonly constructor promotion. State transitions (e.g. `Checkpoint::start()` → `->complete()`) return **new instances** — the originals are untouched. This prevents accidental mutation in parallel contexts.

### Symfony Process for Shell Execution
All shell commands (`mysqldump`, `mysql`, `gzip`) run through `Symfony\Component\Process\Process`. This provides:
- Timeout management (`$process->setTimeout()`)
- Real-time output streaming (`getIncrementalOutput()`)
- Exit code checking (`isSuccessful()`)
- Cross-platform compatibility (Windows `where` / Unix `which`)

### Service Provider Registration (`DbSyncServiceProvider`)

Registered bindings and their concrete classes:

| Interface | Default Implementation | Phase |
|-----------|----------------------|-------|
| `BinaryCheckerInterface` | `BinaryCheckerService` | 1 |
| `ExportEngineInterface` | `MySqlDumpService` | 2 |
| `ConnectionValidatorInterface` | `ConnectionValidator` | 2 |
| `CompressionEngineInterface` | `GzipService` | 3 |
| `ImportEngineInterface` | `MySqlImportService` | 4 |

The service provider also calls `$this->loadMigrationsFrom(__DIR__ . '/../database/migrations');` (currently empty — ready for Phase 7 logging tables).

## Phase-by-Phase Summary

### Phase 1 — Foundation
Package scaffolding, service provider, config publishing, binary checker, test command, Pest/Orchestra testing. Facade + `Version` helper class.

### Phase 2 — Export Engine
`DatabaseConfig` / `ExportOptions` DTOs. `MySqlDumpService` builds full `mysqldump` CLI commands with all standard flags, table whitelist/blacklist, `--where` filtering, socket vs TCP auto-detection. `ConnectionValidator` runs `mysql -e "SELECT 1"` to verify credentials and returns server version.

### Phase 3 — Compression
`GzipService` implements `CompressionEngineInterface` with inline pipe (`gzip -c`), post-hoc compression, decompression with optional destination, configurable level (1–9 auto-clamped), and format detection via `supports()`.

### Phase 4 — AWS RDS Import
`MySqlImportService` handles `.sql` and `.sql.gz` imports. RDS-specific SSL flags (`--ssl-ca`, `--ssl-cert`, etc.), IAM auth support (`--enable-cleartext-plugin`), `--max-allowed-packet` config. Pipe mode for streaming chains.

### Phase 5 — Streaming & Large Backups (Current — just completed)
Three services for handling large database transfers:

1. **ProcessStream** — Wraps Symfony Process for real-time output streaming. Key methods:
   - `streamToFile(Process, path, ?callable)` — streams process output to a file with optional progress callback
   - `streamToHandle(Process, handle, ?callable)` — streams to any writable stream handle
   - `readChunk(Process, chunkSize)` — incremental output reading (used by consumers that need chunked access)

2. **ParallelDumpService** — Orchestrates concurrent table dumps:
   - `dump(DatabaseConfig, ExportOptions, tables[], outputDir, concurrency)` → `StreamResult` — creates manifest, dumps each table in parallel via `ProcessStream::streamToFile`
   - `resume(DatabaseConfig, ExportOptions, manifestId, outputDir)` → `StreamResult` — loads existing manifest, skips completed tables, dumps remaining
   - Uses `CheckpointManager` for state persistence

3. **CheckpointManager** — JSON-file-backed persistence:
   - `createManifest(dbName, tables[], outputDir, concurrency)` → `TransferManifest`
   - `loadManifest(id)` → `?TransferManifest`
   - `markTableCompleted(manifest, table, outputFile, fileSize, checksum)` → updated `TransferManifest`
   - `getRemainingTables(manifest)` → `string[]`
   - `listManifests()` → `TransferManifest[]`

**Key DTOs:**
- `Checkpoint` — per-table: `tableName`, `outputFile`, `completed`, `fileSize`, `checksum`, timestamps
- `TransferManifest` — transfer-wide: `id`, `database`, `checkpoints[]`, `status`, `concurrency`, timestamps. Methods: `withCheckpoint()`, `getCheckpoint()`, `getRemainingTables()`, `isComplete()`, `toArray()`/`fromArray()`
- `StreamResult` — `success`, `bytesTransferred`, `duration`, `throughput`, `output`, `error`

**Resumability approach:**
1. `dump()` creates a `TransferManifest` (saved as `{tmpDir}/{uuid}.json`)
2. Each table gets a `Checkpoint` — initially `completed: false`
3. After dumping a table, `markTableCompleted()` updates the checkpoint with `fileSize`, `checksum`, and `completed: true`
4. On resume, `loadManifest()` reads the JSON, `getRemainingTables()` returns incomplete checkpoints
5. Only incomplete tables are dumped in the resume pass
6. This handles crashes, network drops, and partial transfers

### Phase 6 — Orchestration & CLI (Current — just completed)
Full pipeline orchestration and CLI commands:

1. **TransferOrchestrator** — Central service that ties all engines together in a pipeline:
   - `transfer(TransferOptions)` → `TransferResult` — validates binaries → source connection → target connection → export → import
   - `backup(TransferOptions)` → `TransferResult` — validates binaries → source connection → export
   - `importFromFile(TransferOptions)` → `TransferResult` — validates binaries → target connection → import from `.sql`/`.sql.gz`
   - `getActiveManifests()` / `getManifestProgress()` — monitoring support
   - All steps return `StreamResult` objects aggregated into a `TransferResult`

2. **New DTOs:**
   - `TransferOptions` — source/destination `DatabaseConfig`, tables, compression, concurrency, timeout, `dryRun`, `importPath`, `manifestId`
   - `TransferResult` — `success`, `steps[]`, `duration`, `bytesTransferred`, `throughput()`, `error`, `output`

3. **CLI Commands:**
   - `db-sync:transfer` — full pipeline with `--source-host`, `--dest-host`, `--tables`, `--compress`, `--concurrency`, `--resume`
   - `db-sync:backup` — timestamped exports (`{db}_{Ymd_His}.sql`/`.sql.gz`) with `--retention=N` auto-cleanup
   - `db-sync:import` — import from file with `--dry-run` validation mode
   - `db-sync:monitor` — list/resume/`--watch` with real-time progress bar

4. **Service Provider** updated to register all 5 commands and singleton bindings for `ProcessStream`, `CheckpointManager`, `ParallelDumpService`, `TransferOrchestrator`.

## What's Next (Phase 7)

Phase 6 (Orchestration & CLI) is now implemented. Next up is **Production Readiness**:

1. **Logging & Monitoring** — Laravel Notification integration (Slack, email on failures), detailed transfer logging
2. **Error Recovery** — Retry logic with exponential backoff, partial transfer cleanup, integrity checks (row counts, CRC)
3. **Security** — Credential encryption, IAM credential rotation support
4. **CI/CD** — GitHub Actions (PHPStan, Pint, Pest), Packagist auto-publishing

### Key patterns to follow as you build:
- The `TransferOrchestrator` currently has a simple `runImport` that assumes file-based checkpoints. For Phase 7, enhance it with proper error recovery and notifications.
- Add database migrations for logging tables (the service provider already calls `$this->loadMigrationsFrom()` — just add the migration files in `database/migrations/`).
- Commands are stateless — they parse CLI args/options and delegate to services.
- Use the existing `config/db-sync.php` for defaults.
- Register new commands in `DbSyncServiceProvider` via `$this->hasCommands()`.
- Test commands with Orchestra Testbench's `$this->artisan('db-sync:transfer')` pattern.
