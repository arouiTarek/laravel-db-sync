<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class ExportOptions
{
    public function __construct(
        readonly public ?array $tables = null,
        readonly public ?array $excludeTables = null,
        readonly public ?string $where = null,
        readonly public bool $singleTransaction = true,
        readonly public bool $quick = true,
        readonly public bool $noTablespaces = true,
        readonly public bool $addDropTable = false,
        readonly public bool $lockTables = false,
        readonly public bool $compact = false,
        readonly public bool $completeInsert = false,
        readonly public bool $extendedInsert = true,
        readonly public bool $hexBlob = true,
        readonly public bool $noData = false,
        readonly public bool $includeTriggers = true,
        readonly public bool $includeRoutines = false,
        readonly public bool $includeEvents = false,
        readonly public ?string $outputPath = null,
        readonly public int $timeout = 0,
    ) {}

    public function toCommandFlags(): array
    {
        $flags = [];

        if ($this->singleTransaction) {
            $flags[] = '--single-transaction';
        }

        if ($this->quick) {
            $flags[] = '--quick';
        }

        if ($this->noTablespaces) {
            $flags[] = '--no-tablespaces';
        }

        if ($this->addDropTable) {
            $flags[] = '--add-drop-table';
        }

        if ($this->lockTables) {
            $flags[] = '--lock-tables';
        }

        if ($this->compact) {
            $flags[] = '--compact';
        }

        if ($this->completeInsert) {
            $flags[] = '--complete-insert';
        }

        if ($this->extendedInsert) {
            $flags[] = '--extended-insert';
        }

        if ($this->hexBlob) {
            $flags[] = '--hex-blob';
        }

        if ($this->noData) {
            $flags[] = '--no-data';
        }

        if (!$this->includeTriggers) {
            $flags[] = '--skip-triggers';
        }

        if (!$this->includeRoutines) {
            $flags[] = '--skip-routines';
        }

        if ($this->includeRoutines) {
            $flags[] = '--routines';
        }

        if (!$this->includeEvents) {
            $flags[] = '--skip-events';
        }

        if ($this->includeEvents) {
            $flags[] = '--events';
        }

        return $flags;
    }

    public function toArray(): array
    {
        return [
            'tables' => $this->tables,
            'exclude_tables' => $this->excludeTables,
            'where' => $this->where,
            'single_transaction' => $this->singleTransaction,
            'quick' => $this->quick,
            'no_tablespaces' => $this->noTablespaces,
            'add_drop_table' => $this->addDropTable,
            'lock_tables' => $this->lockTables,
            'compact' => $this->compact,
            'complete_insert' => $this->completeInsert,
            'extended_insert' => $this->extendedInsert,
            'hex_blob' => $this->hexBlob,
            'no_data' => $this->noData,
            'include_triggers' => $this->includeTriggers,
            'include_routines' => $this->includeRoutines,
            'include_events' => $this->includeEvents,
            'output_path' => $this->outputPath,
            'timeout' => $this->timeout,
        ];
    }
}
