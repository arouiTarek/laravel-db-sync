# Laravel Db Sync — Package Guide

## Complete File Tree

```
packages/aroui_tarek/laravel-db-sync/
│
├── composer.json                         # Package definition, PSR-4, dependencies, scripts
├── LICENSE                               # MIT license
├── README.md                             # Quick-start installation & usage
├── PLAN.md                               # Implementation plan (6 phases completed)
├── ARCHITECTURE.md                       # Handoff doc for AI-assisted development
│
├── config/
│   └── db-sync.php                       # Publishable config (binaries, connections, export, import, compression, logging)
│
├── database/
│   └── .gitkeep                          # Reserved for future migrations (Phase 7 logging tables)
│
├── src/
│   ├── Commands/                         # 5 Artisan commands — stateless, delegate to services
│   │   ├── DbSyncTestCommand.php         #   db-sync:test    — verify env & binaries
│   │   ├── DbSyncTransferCommand.php     #   db-sync:transfer — full source→dest pipeline
│   │   ├── DbSyncBackupCommand.php       #   db-sync:backup   — export + compress + retention
│   │   ├── DbSyncImportCommand.php       #   db-sync:import   — import .sql/.sql.gz + dry-run
│   │   └── DbSyncMonitorCommand.php      #   db-sync:monitor  — list/watch transfer progress
│   │
│   ├── Contracts/                        # 5 interfaces — swap implementations via DI
│   │   ├── BinaryCheckerInterface.php    #   check(), checkAll(), assertFound()
│   │   ├── ConnectionValidatorInterface.php # validate(), assertCanConnect()
│   │   ├── ExportEngineInterface.php     #   export(), getCommand(), supports()
│   │   ├── ImportEngineInterface.php     #   import(), getImportCommand(), getPipeCommand(), supports()
│   │   └── CompressionEngineInterface.php # compress(), getPipeCommand(), getExtension(), supports()
│   │
│   ├── DTOs/                             # 10 immutable value objects (readonly constructor promotion)
│   │   ├── DatabaseConfig.php            #   host, port, username, password, database, unixSocket, charset
│   │   ├── ExportOptions.php             #   single-transaction, quick, tables, exclude, where, timeout, etc.
│   │   ├── ImportOptions.php             #   SSL flags, IAM, max_allowed_packet, timeout
│   │   ├── BinaryCheckResult.php         #   binary found? path, version, error
│   │   ├── ConnectionResult.php          #   connection success? server version, error
│   │   ├── StreamResult.php              #   stream outcome: bytes, duration, throughput, tableResults[]
│   │   ├── TransferResult.php            #   pipeline outcome: steps[], bytes, duration, throughput()
│   │   ├── TransferOptions.php           #   full pipeline config: source, dest, tables, compress, dry-run, etc.
│   │   ├── Checkpoint.php                #   per-table: start→complete, fileSize, checksum, timestamps
│   │   └── TransferManifest.php          #   transfer-wide: status, checkpoints[], concurrency, id
│   │
│   ├── Exceptions/
│   │   ├── BinaryNotFoundException.php   #   BinaryChecker throws when binary missing
│   │   └── ConnectionFailedException.php #   ConnectionValidator throws on failed test
│   │
│   ├── Facades/
│   │   └── DbSync.php                    #   Facade for BinaryCheckerInterface
│   │
│   ├── Providers/
│   │   └── DbSyncServiceProvider.php     #   Registers config, commands, interface→implementation bindings
│   │
│   ├── Services/
│   │   ├── BinaryCheckerService.php      #   Implements BinaryCheckerInterface — uses `where`/`which`
│   │   ├── ConnectionValidator.php       #   Implements ConnectionValidatorInterface — `mysql -e "SELECT 1"`
│   │   ├── TransferOrchestrator.php      #   Central pipeline: binaries→connections→export→import→verify
│   │   │
│   │   ├── Compress/
│   │   │   └── GzipService.php           #   Implements CompressionEngineInterface — gzip -c, -dc, pipe mode
│   │   │
│   │   ├── Export/
│   │   │   └── MySqlDumpService.php      #   Implements ExportEngineInterface — builds mysqldump commands
│   │   │
│   │   ├── Import/
│   │   │   └── MySqlImportService.php    #   Implements ImportEngineInterface — mysql < file / gzip -dc | mysql
│   │   │
│   │   └── Stream/                       # Phase 5 — streaming, parallelism, resumability
│   │       ├── ProcessStream.php         #   Symfony Process wrapper: streamToFile(), streamToHandle(), readChunk()
│   │       ├── ParallelDumpService.php   #   Concurrent table dumps via ProcessStream, batch by concurrency
│   │       └── CheckpointManager.php     #   JSON-persisted manifests: create, save, load, markCompleted, list
│   │
│   └── Support/
│       └── Version.php                   # Package name, version, description constants
│
└── tests/
    ├── TestCase.php                      # Orchestra Testbench base — loads service provider, sets config
    ├── ArchTest.php                      # Architectural convention enforcement (Pest Arch plugin)
    │
    ├── Commands/                         # Integration tests (uses Testbench artisan)
    │   ├── DbSyncTestCommandTest.php
    │   ├── DbSyncTransferCommandTest.php
    │   ├── DbSyncBackupCommandTest.php
    │   ├── DbSyncImportCommandTest.php
    │   └── DbSyncMonitorCommandTest.php
    │
    ├── DTOs/                             # Unit tests for each value object
    │   ├── BinaryCheckResultTest.php
    │   ├── DatabaseConfigTest.php
    │   ├── ExportOptionsTest.php
    │   ├── ImportOptionsTest.php
    │   ├── ConnectionResultTest.php
    │   ├── StreamResultTest.php
    │   ├── TransferResultTest.php
    │   ├── TransferOptionsTest.php
    │   ├── CheckpointTest.php
    │   └── TransferManifestTest.php
    │
    └── Services/                         # Unit + integration tests with Mockery
        ├── BinaryCheckerServiceTest.php
        ├── ConnectionValidatorTest.php
        ├── TransferOrchestratorTest.php
        ├── Compress/
        │   └── GzipServiceTest.php
        ├── Export/
        │   └── MySqlDumpServiceTest.php
        ├── Import/
        │   └── MySqlImportServiceTest.php
        └── Stream/
            ├── ProcessStreamTest.php
            ├── CheckpointManagerTest.php
            └── ParallelDumpServiceTest.php
```

---

## Architecture Layers

```
┌──────────────────────────────────────────────────────────────────┐
│                     Artisan CLI (entry points)                    │
│  db-sync:test    db-sync:transfer    db-sync:backup              │
│  db-sync:import  db-sync:monitor                                 │
└─────────────────────────┬────────────────────────────────────────┘
                          │
┌─────────────────────────▼────────────────────────────────────────┐
│  Commands (thin, stateless)  — parse args, call orchestrator    │
│  DbSyncTestCommand  DbSyncTransferCommand  DbSyncBackupCommand  │
│  DbSyncImportCommand  DbSyncMonitorCommand                      │
└─────────────────────────┬────────────────────────────────────────┘
                          │
┌─────────────────────────▼────────────────────────────────────────┐
│  Orchestrator  — pipeline logic                                  │
│  TransferOrchestrator                                            │
│    transfer()  → binaries → source check → dest check → export  │
│                     → import → result                            │
│    backup()    → binaries → source check → export → result      │
│    importFromFile() → binaries → dest check → import → result   │
└─────────────────────────┬────────────────────────────────────────┘
                          │
┌─────────────────────────▼────────────────────────────────────────┐
│  Services  — business logic                                      │
│                                                                  │
│  ┌──────────────────┐  ┌──────────────────┐  ┌────────────────┐ │
│  │ BinaryChecker    │  │ ConnectionValidator│  │ MySqlDump     │ │
│  │ (where/which)    │  │ (mysql -e SQL)    │  │ (mysqldump)   │ │
│  └──────────────────┘  └──────────────────┘  └────────────────┘ │
│  ┌──────────────────┐  ┌──────────────────┐  ┌────────────────┐ │
│  │ MySqlImport      │  │ GzipService      │  │ ProcessStream  │ │
│  │ (mysql < file)   │  │ (gzip -c, -dc)   │  │ (symfony proc) │ │
│  └──────────────────┘  └──────────────────┘  └────────────────┘ │
│  ┌──────────────────┐  ┌──────────────────┐                     │
│  │ ParallelDump     │  │ CheckpointManager│                     │
│  │ (concurrent)     │  │ (JSON manifests) │                     │
│  └──────────────────┘  └──────────────────┘                     │
└─────────────────────────┬────────────────────────────────────────┘
                          │
┌─────────────────────────▼────────────────────────────────────────┐
│  Contracts (interfaces) — swap engines via DI                    │
│  BinaryChecker  │  ConnectionValidator  │  ExportEngine          │
│  ImportEngine   │  CompressionEngine                              │
└─────────────────────────┬────────────────────────────────────────┘
                          │
┌─────────────────────────▼────────────────────────────────────────┐
│  DTOs (immutable value objects)                                  │
│  DatabaseConfig  │  ExportOptions  │  ImportOptions              │
│  TransferOptions │  TransferResult │  StreamResult               │
│  Checkpoint      │  TransferManifest                             │
└──────────────────────────────────────────────────────────────────┘
```

Each layer only depends on the layer below it. Commands know about the Orchestrator. The Orchestrator knows about Services. Services implement Contracts. Contracts and DTOs have zero dependencies.

---

## How the Transfer Pipeline Works

```
db-sync:transfer --source-host=a --dest-host=b --compress
```

### Step-by-step flow through TransferOrchestrator::transfer():

```
┌──── STEP 1 ────┐
│ Binary Check    │  BinaryCheckerService::checkAll(['mysqldump', 'mysql', 'gzip'])
│ mysqldump ✓    │  Runs `where mysqldump` (Win) or `which mysqldump` (Unix)
│ mysql ✓        │  Fails fast if any binary is missing
│ gzip ✓         │
└───────┬────────┘
        │
┌───────▼────────┐
│ STEP 2         │
│ Source Validate│  ConnectionValidator::validate(source)
│ 127.0.0.1:3306 │  Runs `mysql --host=... -e "SELECT 1"` with 5s timeout
│ Server: 8.0.32 │  Returns ConnectionResult (server version, error)
└───────┬────────┘
        │
┌───────▼────────┐
│ STEP 3         │
│ Dest Validate  │  If same host, skips. Otherwise validates like Step 2
│ dest.example.. │
└───────┬────────┘
        │
┌───────▼────────┐
│ STEP 4         │
│ Export         │  ParallelDumpService::dump(source, tables[], concurrency=4)
│                │  Creates TransferManifest with Checkpoints (JSON)
│  ┌── table_1   │  For each table: builds `mysqldump --host=... db table`
│  ├── table_2   │  Runs up to `concurrency` processes in parallel
│  ├── table_3   │  Each streams output via ProcessStream::streamToFile()
│  └── table_N   │  On complete: CheckpointManager::markTableCompleted()
│                │  Stores CRC checksum + fileSize per table
└───────┬────────┘
        │
┌───────▼────────┐
│ STEP 5         │
│ Import         │  Runs import for each completed checkpoint
│                │  If compress: gzip -c table.sql → table.sql.gz first
│ table_1 → dest │  Then: mysql --host=dest db < table.sql
│ table_2 → dest │  Or: gzip -dc table.sql.gz | mysql --host=dest db
│ table_3 → dest │
│ table_N → dest │
└───────┬────────┘
        │
┌───────▼────────┐
│ STEP 6         │
│ Result         │  TransferResult: success, duration, bytesTransferred,
│                │  throughput, steps[], error
│ Transfer OK!   │
│ 12.3s, 45 MB   │
│ 3.7 MB/s       │
└────────────────┘
```

---

## Resumability Mechanism

When a **parallel dump** starts, `CheckpointManager::createManifest()` writes a JSON file:

```json
{
    "id": "550e8400-e29b-41d4-a716-446655440000",
    "database": "my_app",
    "status": "in_progress",
    "concurrency": 4,
    "checkpoints": [
        { "table": "users",      "completed": false },
        { "table": "posts",      "completed": false },
        { "table": "comments",   "completed": false },
        { "table": "sessions",   "completed": false }
    ]
}
```

After each table finishes, `markTableCompleted()` updates the checkpoint:

```json
{ "table": "users", "completed": true, "file_size": 5242880, "checksum": "abc...123" }
```

If the process crashes mid-transfer:

```
db-sync:transfer --resume=<manifest-id>
```

`ParallelDumpService::resume()` loads the JSON, calls `getRemainingTables()`, skips completed tables, and only dumps the unfinished ones. No data is lost or duplicated.

---

## Commands Reference

### `db-sync:test`
Verify environment: PHP version, Laravel version, OS, and check that `mysqldump`, `mysql`, `gzip` are in PATH.

```bash
php artisan db-sync:test
```

### `db-sync:transfer`
Full source-to-destination pipeline.

```bash
php artisan db-sync:transfer \
    --source-host=prod.example.com \
    --source-user=root \
    --source-password=secret \
    --source-db=my_app \
    --dest-host=staging.example.com \
    --dest-db=my_app_staging \
    --tables=users --tables=posts \
    --compress \
    --concurrency=4 \
    --timeout=300
```

### `db-sync:backup`
Export + compress with timestamp naming and retention.

```bash
php artisan db-sync:backup \
    --db=my_app \
    --compress \
    --output-dir=/backups \
    --retention=7
```

Output: `/backups/my_app_20260517_143000.sql.gz`. Retention keeps only the 7 most recent.

### `db-sync:import`
Import a `.sql` or `.sql.gz` file. `--dry-run` validates without executing.

```bash
php artisan db-sync:import /backups/my_app_20260517_143000.sql.gz \
    --host=localhost \
    --db=my_app_restored \
    --dry-run
```

### `db-sync:monitor`
List or watch active transfer progress.

```bash
php artisan db-sync:monitor                  # list all manifests
php artisan db-sync:monitor <manifest-id>    # single manifest details
php artisan db-sync:monitor <id> --watch     # live progress bar (poll 2s)
```

---

## Test Suite

```
131 tests, 331 assertions — all passing
```

- **ArchTest** (11 tests) — enforces conventions: DTOs don't extend, contracts are interfaces, commands extend `Illuminate\Console\Command`, services implement their interfaces, no `dd()` calls
- **DTO tests** — instantiate, mutate via `->complete()` (immutability), serialize to/from array
- **Service tests** — unit tests with Mockery mocks for all dependencies (no real DB/SSH calls)
- **Command tests** — Orchestra Testbench integration: `$this->artisan('db-sync:...')` with mocked `TransferOrchestrator`

Run with:
```bash
php vendor/bin/pest packages/aroui_tarek/laravel-db-sync/tests
```

---

## SOLID in Practice

| Principle | How it's applied |
|-----------|-----------------|
| **S** — Single Responsibility | `MySqlDumpService` builds commands, `ProcessStream` streams output, `CheckpointManager` persists state. Each class has one reason to change. |
| **O** — Open/Closed | New compression engine? Write `ZstdService implements CompressionEngineInterface` and swap the binding. Zero changes to callers. |
| **L** — Liskov Substitution | All `*Interface` implementations are interchangeable. Any `ExportEngineInterface` works with `ParallelDumpService`. |
| **I** — Interface Segregation | 5 separate interfaces (`ExportEngine ≠ ImportEngine ≠ CompressionEngine ≠ BinaryChecker ≠ ConnectionValidator`). No bloated god interfaces. |
| **D** — Dependency Inversion | Commands and `TransferOrchestrator` depend on interfaces, not concrete classes. The service provider wires implementations. |
