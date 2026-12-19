<?php

namespace App\Services\BulkImport;

use App\Services\BulkImport\Importers\StudentBulkImporter;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class BulkImportManager
{
    /** @var array<string, BulkImporterInterface> */
    protected array $importers = [];

    public function __construct(
        protected XlsxReader $reader,
        protected XlsxTemplateBuilder $templateBuilder,
        StudentBulkImporter $studentImporter
    ) {
        $this->register($studentImporter);
    }

    public function register(BulkImporterInterface $importer): void
    {
        $this->importers[$importer->key()] = $importer;
    }

    /**
     * @return array<string, BulkImporterInterface>
     */
    public function all(): array
    {
        return $this->importers;
    }

    public function get(string $key): BulkImporterInterface
    {
        if (!isset($this->importers[$key])) {
            throw new InvalidArgumentException("Unknown bulk importer: {$key}");
        }
        return $this->importers[$key];
    }

    /**
     * Generate a downloadable template (.xlsx or .csv) for the given importer.
     *
     * @return array{path: ?string, content: ?string, filename: string, mime: string}
     */
    public function generateTemplate(string $key, string $format = 'xlsx'): array
    {
        $importer = $this->get($key);
        $columns = $importer->columns();

        $headers = array_map(fn ($c) => $c['label'], $columns);
        $sampleRow = array_map(fn ($c) => (string) ($c['example'] ?? ''), $columns);

        if ($format === 'csv') {
            return [
                'path' => null,
                'content' => $this->templateBuilder->buildCsv($headers, [$sampleRow]),
                'filename' => "{$key}_import_template.csv",
                'mime' => 'text/csv; charset=UTF-8',
            ];
        }

        return [
            'path' => $this->templateBuilder->buildXlsx($headers, [$sampleRow]),
            'content' => null,
            'filename' => "{$key}_import_template.xlsx",
            'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
    }

    /**
     * Parse, validate, and import (or dry-run) an uploaded spreadsheet.
     */
    public function import(
        string $key,
        UploadedFile $file,
        string $duplicateStrategy = 'skip',
        bool $dryRun = false,
        array $context = []
    ): ImportSummary {
        $importer = $this->get($key);
        $ext = strtolower($file->getClientOriginalExtension() ?: 'xlsx');
        $rawRows = $this->reader->read($file->getRealPath(), $ext);

        if (count($rawRows) < 2) {
            throw new InvalidArgumentException('The uploaded spreadsheet must include a header row and at least one data row.');
        }

        $headerRow = array_shift($rawRows);
        $columnMap = $this->mapHeaderRow($headerRow, $importer->columns());

        $missingRequired = $this->findMissingRequiredColumns($columnMap, $importer->columns());
        if (!empty($missingRequired)) {
            throw new InvalidArgumentException(
                'Missing required column(s) in header row: ' . implode(', ', $missingRequired) . '.'
            );
        }

        $summary = new ImportSummary($key, $duplicateStrategy, $dryRun);
        $sharedContext = array_merge($context, ['seen_keys' => []]);

        foreach ($rawRows as $idx => $rawRow) {
            $rowNumber = $idx + 2; // 1-indexed with header at row 1
            if ($this->isRowEmpty($rawRow)) {
                continue;
            }

            $normalized = $this->normalizeRow($rawRow, $columnMap);
            $result = $importer->importRow($normalized, $rowNumber, $duplicateStrategy, $dryRun, $sharedContext);
            $summary->addResult($result);
        }

        if ($summary->totalRows === 0) {
            throw new InvalidArgumentException('No non-empty data rows were found in the uploaded spreadsheet.');
        }

        return $summary;
    }

    /**
     * @param array<int, string> $headerRow
     * @param array<int, array<string, mixed>> $columns
     * @return array<int, string> Map of column index => canonical column key
     */
    protected function mapHeaderRow(array $headerRow, array $columns): array
    {
        $lookup = [];
        foreach ($columns as $col) {
            $key = $col['key'];
            $lookup[$this->normalizeHeaderName($key)] = $key;
            $lookup[$this->normalizeHeaderName($col['label'])] = $key;
            foreach ($col['aliases'] ?? [] as $alias) {
                $lookup[$this->normalizeHeaderName($alias)] = $key;
            }
        }

        $map = [];
        foreach ($headerRow as $index => $headerCell) {
            $norm = $this->normalizeHeaderName($headerCell);
            if ($norm !== '' && isset($lookup[$norm])) {
                $map[$index] = $lookup[$norm];
            }
        }

        return $map;
    }

    /**
     * @param array<int, string> $columnMap
     * @param array<int, array<string, mixed>> $columns
     * @return array<int, string>
     */
    protected function findMissingRequiredColumns(array $columnMap, array $columns): array
    {
        $present = array_flip(array_values($columnMap));
        $missing = [];
        foreach ($columns as $col) {
            if (!empty($col['required']) && !isset($present[$col['key']])) {
                $missing[] = $col['label'];
            }
        }
        return $missing;
    }

    /**
     * @param array<int, string> $rawRow
     * @param array<int, string> $columnMap
     * @return array<string, string>
     */
    protected function normalizeRow(array $rawRow, array $columnMap): array
    {
        $normalized = [];
        foreach ($columnMap as $index => $key) {
            $val = isset($rawRow[$index]) ? trim((string) $rawRow[$index]) : '';
            // Guard against spreadsheet formula injection
            if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $val = ltrim($val, "=+-\t\r");
            }
            $normalized[$key] = $val;
        }
        return $normalized;
    }

    protected function normalizeHeaderName(string $name): string
    {
        $clean = preg_replace('/[^a-z0-9]+/i', '_', strtolower(trim($name)));
        return trim((string) $clean, '_');
    }

    /**
     * @param array<int, string> $row
     */
    protected function isRowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }
        return true;
    }
}
