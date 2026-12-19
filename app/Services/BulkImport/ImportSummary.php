<?php

namespace App\Services\BulkImport;

class ImportSummary
{
    public bool $dryRun;
    public string $importerKey;
    public string $duplicateStrategy;
    public int $totalRows = 0;
    public int $createdCount = 0;
    public int $updatedCount = 0;
    public int $skippedCount = 0;
    public int $failedCount = 0;

    /** @var array<int, array> */
    public array $createdRows = [];

    /** @var array<int, array> */
    public array $updatedRows = [];

    /** @var array<int, array> */
    public array $skippedRows = [];

    /** @var array<int, array> */
    public array $failedRows = [];

    public function __construct(string $importerKey, string $duplicateStrategy, bool $dryRun = false)
    {
        $this->importerKey = $importerKey;
        $this->duplicateStrategy = $duplicateStrategy;
        $this->dryRun = $dryRun;
    }

    public function addResult(ImportRowResult $result): void
    {
        $this->totalRows++;
        $item = $result->toArray();

        match ($result->status) {
            ImportRowResult::STATUS_CREATED => [$this->createdCount++, $this->createdRows[] = $item],
            ImportRowResult::STATUS_UPDATED => [$this->updatedCount++, $this->updatedRows[] = $item],
            ImportRowResult::STATUS_SKIPPED => [$this->skippedCount++, $this->skippedRows[] = $item],
            default => [$this->failedCount++, $this->failedRows[] = $item],
        };
    }

    public function successCount(): int
    {
        return $this->createdCount + $this->updatedCount;
    }

    public function toArray(): array
    {
        return [
            'dry_run' => $this->dryRun,
            'importer_key' => $this->importerKey,
            'duplicate_strategy' => $this->duplicateStrategy,
            'total_rows' => $this->totalRows,
            'created_count' => $this->createdCount,
            'updated_count' => $this->updatedCount,
            'skipped_count' => $this->skippedCount,
            'failed_count' => $this->failedCount,
            'created_rows' => $this->createdRows,
            'updated_rows' => $this->updatedRows,
            'skipped_rows' => $this->skippedRows,
            'failed_rows' => $this->failedRows,
        ];
    }
}
