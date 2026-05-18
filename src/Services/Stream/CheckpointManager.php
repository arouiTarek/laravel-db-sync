<?php

namespace ArouiTarek\LaravelDbSync\Services\Stream;

use ArouiTarek\LaravelDbSync\DTOs\Checkpoint;
use ArouiTarek\LaravelDbSync\DTOs\TransferManifest;

class CheckpointManager
{
    public function __construct(
        protected readonly string $manifestDirectory,
    ) {}

    public function createManifest(string $database, array $tables, string $outputDir, int $concurrency = 4): TransferManifest
    {
        $manifest = TransferManifest::create($database, $tables, $outputDir, $concurrency);

        $this->saveManifest($manifest);

        return $manifest;
    }

    public function saveManifest(TransferManifest $manifest): void
    {
        $this->ensureDirectoryExists();

        $path = $this->manifestPath($manifest->id);

        file_put_contents(
            $path,
            json_encode($manifest->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );
    }

    public function loadManifest(string $manifestId): ?TransferManifest
    {
        $path = $this->manifestPath($manifestId);

        if (!file_exists($path)) {
            return null;
        }

        $data = json_decode(file_get_contents($path), true);

        if ($data === null) {
            return null;
        }

        return TransferManifest::fromArray($data);
    }

    public function getRemainingTables(TransferManifest $manifest): array
    {
        return $manifest->getRemainingTables();
    }

    public function markTableCompleted(TransferManifest $manifest, string $tableName, string $outputFile, int $fileSize, ?string $checksum = null): TransferManifest
    {
        $checkpoint = Checkpoint::start($tableName, $outputFile)
            ->complete($fileSize, $checksum);

        $updated = $manifest->withCheckpoint($checkpoint);

        $this->saveManifest($updated);

        return $updated;
    }

    public function listManifests(): array
    {
        $this->ensureDirectoryExists();

        $files = glob($this->manifestDirectory . DIRECTORY_SEPARATOR . '*.json');

        $manifests = [];

        foreach ($files as $file) {
            $manifestId = pathinfo($file, PATHINFO_FILENAME);
            $manifest = $this->loadManifest($manifestId);

            if ($manifest !== null) {
                $manifests[] = $manifest;
            }
        }

        return $manifests;
    }

    protected function manifestPath(string $manifestId): string
    {
        return $this->manifestDirectory . DIRECTORY_SEPARATOR . $manifestId . '.json';
    }

    protected function ensureDirectoryExists(): void
    {
        if (!is_dir($this->manifestDirectory)) {
            mkdir($this->manifestDirectory, 0755, true);
        }
    }
}
