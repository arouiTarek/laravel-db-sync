<?php

namespace ArouiTarek\LaravelDbSync\Commands;

use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;
use Illuminate\Console\Command;

class DbSyncMonitorCommand extends Command
{
    protected $signature = 'db-sync:monitor
        {manifest? : The manifest ID to monitor}
        {--watch : Continuously watch progress every 2 seconds}';

    protected $description = 'Monitor active or completed database transfers';

    public function __construct(
        private readonly TransferOrchestrator $orchestrator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $manifestId = $this->argument('manifest');

        if ($manifestId !== null) {
            return $this->showSingleManifest($manifestId);
        }

        return $this->showAllManifests();
    }

    protected function showSingleManifest(string $manifestId): int
    {
        $progress = $this->orchestrator->getManifestProgress($manifestId);

        if ($progress === null) {
            $this->components->error(sprintf('Manifest not found: %s', $manifestId));

            return self::FAILURE;
        }

        $this->components->info(sprintf('Transfer: %s', $manifestId));
        $this->newLine();

        $this->components->twoColumnDetail('Database', $progress['manifest']['database']);
        $this->components->twoColumnDetail('Status', $progress['is_complete'] ? '<fg=green>Completed</>' : '<fg=yellow>In Progress</>');
        $this->components->twoColumnDetail('Progress', sprintf(
            '%d / %d tables (%s%%)',
            $progress['completed_tables'],
            $progress['total_tables'],
            $progress['progress_percent'],
        ));

        if ($this->option('watch') && !$progress['is_complete']) {
            $this->watchManifest($manifestId);
        }

        return self::SUCCESS;
    }

    protected function showAllManifests(): int
    {
        $manifests = $this->orchestrator->getActiveManifests();

        if (empty($manifests)) {
            $this->components->info('No transfer manifests found');

            return self::SUCCESS;
        }

        $this->components->info('Active Transfers');
        $this->newLine();

        $rows = [];

        foreach ($manifests as $manifest) {
            $total = count($manifest->checkpoints);
            $completed = 0;

            foreach ($manifest->checkpoints as $cp) {
                if ($cp->completed) {
                    $completed++;
                }
            }

            $rows[] = [
                substr($manifest->id, 0, 8) . '...',
                $manifest->database,
                $manifest->status,
                sprintf('%d/%d', $completed, $total),
            ];
        }

        $this->table(['ID', 'Database', 'Status', 'Tables'], $rows);

        $this->newLine();
        $this->components->info('Use db-sync:monitor {manifest-id} to see details');

        return self::SUCCESS;
    }

    protected function watchManifest(string $manifestId): void
    {
        $this->newLine();
        $this->components->info('Watching transfer progress (Ctrl+C to stop)...');
        $this->newLine();

        while (true) {
            $progress = $this->orchestrator->getManifestProgress($manifestId);

            if ($progress === null) {
                $this->components->error('Manifest disappeared');

                return;
            }

            $bar = sprintf(
                '[%s%s] %d%% — %d/%d tables',
                str_repeat('=', max(0, (int) ($progress['progress_percent'] / 5))),
                str_repeat(' ', max(0, 20 - (int) ($progress['progress_percent'] / 5))),
                $progress['progress_percent'],
                $progress['completed_tables'],
                $progress['total_tables'],
            );

            $this->output->write(sprintf("\r%s", $bar));

            if ($progress['is_complete']) {
                $this->newLine(2);
                $this->components->success('Transfer completed');

                return;
            }

            sleep(2);
        }
    }
}
