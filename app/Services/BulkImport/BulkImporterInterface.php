<?php

namespace App\Services\BulkImport;

interface BulkImporterInterface
{
    /**
     * Unique key for this importer (e.g., "students", "parents").
     */
    public function key(): string;

    /**
     * Human-readable module label.
     */
    public function label(): string;

    /**
     * Short description of what this importer imports.
     */
    public function description(): string;

    /**
     * Column definitions. Each entry:
     * [
     *   'key' => 'name',
     *   'label' => 'Student Name',
     *   'required' => true,
     *   'aliases' => ['student_name', 'full_name'],
     *   'example' => 'Aarav Sharma',
     *   'notes' => 'Full name of the student',
     * ]
     *
     * @return array<int, array<string, mixed>>
     */
    public function columns(): array;

    /**
     * Supported duplicate handling strategies.
     *
     * @return array<string, string>
     */
    public function duplicateStrategies(): array;

    /**
     * Validate and import (or dry-run) a single normalized row.
     * Keys in $row correspond to column 'key' values.
     */
    public function importRow(
        array $row,
        int $rowNumber,
        string $duplicateStrategy,
        bool $dryRun = false,
        array &$context = []
    ): ImportRowResult;
}
