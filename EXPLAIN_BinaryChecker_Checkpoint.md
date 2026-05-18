# File Explanations

## 1. `BinaryCheckerInterface.php` (Contract)

**Goal:** Define the contract for finding system binaries on the server.

This is an **interface** (contract). It says: "any class that claims to be a binary checker must have these two methods." It doesn't contain logic — it's a promise.

```php
interface BinaryCheckerInterface
{
    public function check(string $binary): BinaryCheckResult;
    public function checkAll(array $binaries): array;
}
```

- **`check(string $binary)`** → Check one binary (e.g. `"mysqldump"`), return whether it exists and where.
- **`checkAll(array $binaries)`** → Check many binaries at once, return an array of results keyed by binary name.

**Why an interface?** So the rest of the package can depend on the interface, not a specific implementation. You could swap `BinaryCheckerService` with a custom one (e.g. check Docker containers instead of the host OS) without changing any other code.

---

## 2. `BinaryCheckerService.php` (Implementation)

**Goal:** Actually find binaries on the machine by running OS commands.

This class **implements** `BinaryCheckerInterface`. It contains the real logic.

```
BinaryCheckerService
  └─implements→ BinaryCheckerInterface
```

### How `check()` works:

```
User calls:  check("mysqldump")

On Windows:  Process(["where", "mysqldump"])   → "C:\mysql\bin\mysqldump.exe"
On Linux:    Process(["which", "mysqldump"])   → "/usr/bin/mysqldump"

If command fails → return BinaryCheckResult(found: false, error: "Not found")
If command works → run "--version" on the found path
                → return BinaryCheckResult(found: true, path: "...", version: "...")
```

### How `checkAll()` works:

Loops through the array and calls `check()` for each one. Returns results as:
```php
[
    'mysqldump' => BinaryCheckResult { found: true, path: '...' },
    'mysql'     => BinaryCheckResult { found: true, path: '...' },
    'gzip'      => BinaryCheckResult { found: false, error: '...' },
]
```

### How `assertFound()` works:

Same as `check()`, but if the binary is missing it **throws an exception** (`BinaryNotFoundException`) instead of returning a result. Use this when a binary is required and you want to halt execution.

### How `getVersion()` works:

Runs `{binaryPath} --version` and captures the first line of output. Returns `null` if the command fails (some binaries don't support `--version`).

---

## 3. `BinaryCheckResult.php` (DTO)

**Goal:** Hold the result of checking one binary — a pure data container.

A **DTO** (Data Transfer Object) is an immutable value object. Once created, its values cannot change (all properties are `readonly`).

```php
class BinaryCheckResult
{
    public function __construct(
        readonly public string $binary,   // e.g. "mysqldump"
        readonly public bool $found,      // true or false
        readonly public ?string $path,    // e.g. "/usr/bin/mysqldump"
        readonly public ?string $version, // e.g. "mysqldump Ver 8.0.33"
        readonly public ?string $error,   // e.g. "Binary not found in PATH"
    ) {}
}
```

| Property | Type | Meaning |
|----------|------|---------|
| `$binary` | `string` | The name that was searched for |
| `$found` | `bool` | Whether the binary was located |
| `$path` | `?string` | Full filesystem path (null if not found) |
| `$version` | `?string` | Output of `--version` (null if not found or no version) |
| `$error` | `?string` | Error message (null if found successfully) |

It also has:
- **`found()`** → convenience method, returns `$this->found`
- **`toArray()`** → convert to array for logging/serialization

---

## 4. `Checkpoint.php` (DTO)

**Goal:** Track the progress of dumping a single database table — used for **resumability**.

This is the most important DTO for the Phase 5 resumability system. It records the state of one table in a transfer.

### Lifecycle of a Checkpoint:

```
1. Start:     Checkpoint::start("users", "/backups/users.sql")
              → tableName: "users", outputFile: "/backups/users.sql"
                completed: false, startedAt: "2026-05-17 14:30:00"

2. Complete:  $checkpoint->complete(5242880, "abc123def...")
              → Returns NEW Checkpoint with:
                completed: true, fileSize: 5242880 (bytes)
                checksum: "abc123def...", completedAt: "2026-05-17 14:30:45"
```

### Immutability — Key Design Decision

`complete()` does **not** modify the original object. It returns a **new** instance:

```php
$cp = Checkpoint::start("users", "/tmp/users.sql");

$completedCp = $cp->complete(100, "chk");

$cp->completed;        // false (original unchanged)
$completedCp->completed; // true (new instance)
```

This is critical for **parallel processing** — no shared mutable state.

### Serialization

- **`toArray()`** → converts to array for saving as JSON
- **`fromArray(array)`** → static factory that reconstructs a Checkpoint from JSON

This enables the `CheckpointManager` to save progress to disk and reload it on resume.

```json
// Saved to manifest JSON file:
{
    "table_name": "users",
    "output_file": "/backups/users.sql",
    "file_size": 5242880,
    "checksum": "abc123def456",
    "started_at": "2026-05-17 14:30:00",
    "completed_at": "2026-05-17 14:30:45",
    "completed": true
}
```

---

## How They Work Together

```
┌─────────────────────────────────────────────────────────────┐
│                  TransferOrchestrator                        │
│                                                             │
│  1. BinaryCheckerService::checkAll(["mysqldump","mysql"])   │
│       ↓                                                     │
│     Returns: ["mysqldump" => BinaryCheckResult,              │
│               "mysql"    => BinaryCheckResult]               │
│       ↓                                                     │
│     If any binary missing → abort with error               │
│       ↓                                                     │
│  2. ParallelDumpService::dump(tables=["users","posts"])     │
│       ↓                                                     │
│     Creates TransferManifest with:                          │
│       Checkpoint::start("users",  "/backups/users.sql")     │
│       Checkpoint::start("posts",  "/backups/posts.sql")     │
│       ↓                                                     │
│  3. For each table dumped → checkpoint->complete()          │
│       ↓                                                     │
│     CheckpointManager saves updated manifest to JSON file   │
│       ↓                                                     │
│  4. On crash → resume loads JSON, skips completed tables    │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```
