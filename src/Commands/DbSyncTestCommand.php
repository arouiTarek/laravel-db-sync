<?php

namespace ArouiTarek\LaravelDbSync\Commands;

use ArouiTarek\LaravelDbSync\Contracts\BinaryCheckerInterface;
use ArouiTarek\LaravelDbSync\Support\Version;
use Illuminate\Console\Command;

class DbSyncTestCommand extends Command
{
    protected $signature = 'db-sync:test';

    protected $description = 'Verify the database sync environment and required binaries';

    public function __construct(
        private readonly BinaryCheckerInterface $binaryChecker,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->components->info('Laravel Db Sync — Environment Check');
        $this->newLine();

        $this->displayPackageInfo();
        $this->newLine();

        $this->displayEnvironmentInfo();
        $this->newLine();

        $this->checkBinaries();
        $this->newLine();

        $this->components->info('Environment check completed.');

        return self::SUCCESS;
    }

    private function displayPackageInfo(): void
    {
        $this->components->twoColumnDetail('Package', Version::getPackageName());
        $this->components->twoColumnDetail('Description', Version::getDescription());
        $this->components->twoColumnDetail('Version', Version::get());
    }

    private function displayEnvironmentInfo(): void
    {
        $this->components->twoColumnDetail('PHP Version', PHP_VERSION);
        $this->components->twoColumnDetail('OS Family', PHP_OS_FAMILY);
        $this->components->twoColumnDetail('OS', PHP_OS);
        $this->components->twoColumnDetail('Laravel Version', app()->version());
    }

    private function checkBinaries(): void
    {
        $binaries = [
            'mysqldump' => config('db-sync.mysqldump_binary', 'mysqldump'),
            'mysql' => config('db-sync.mysql_binary', 'mysql'),
            'gzip' => config('db-sync.gzip_binary', 'gzip'),
        ];

        $this->components->twoColumnDetail('Binary', 'Status');
        $this->components->twoColumnDetail('──────────', '──────────');

        foreach ($binaries as $label => $binaryPath) {
            $result = $this->binaryChecker->check($binaryPath);

            if ($result->found()) {
                $this->components->twoColumnDetail(
                    $label,
                    sprintf('<fg=green>✓</> %s', $result->path),
                );

                if ($result->version) {
                    $this->line(sprintf('  └─ %s', $result->version));
                }
            } else {
                $this->components->twoColumnDetail(
                    $label,
                    '<fg=red>✗ Not found</>',
                );
            }
        }
    }
}
