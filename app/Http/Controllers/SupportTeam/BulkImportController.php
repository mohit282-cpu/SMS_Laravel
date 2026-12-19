<?php

namespace App\Http\Controllers\SupportTeam;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\BulkImport\BulkImportManager;
use App\Services\BulkImport\XlsxTemplateBuilder;
use Illuminate\Http\Request;

class BulkImportController extends Controller
{
    public function __construct(
        protected BulkImportManager $importManager,
        protected XlsxTemplateBuilder $templateBuilder
    ) {
        $this->middleware('auth');
        $this->middleware('teamSA');
    }

    public function index(string $type = 'students')
    {
        $importers = $this->importManager->all();
        if (!isset($importers[$type])) {
            $type = array_key_first($importers) ?: 'students';
        }

        $activeImporter = $this->importManager->get($type);
        $summary = session('bulk_import_summary');

        return view('pages.support_team.bulk_import.index', compact(
            'importers',
            'activeImporter',
            'type',
            'summary'
        ));
    }

    public function downloadTemplate(Request $request, string $type = 'students')
    {
        $format = strtolower((string) $request->query('format', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $tpl = $this->importManager->generateTemplate($type, $format);

        if ($tpl['path'] !== null) {
            return response()->download($tpl['path'], $tpl['filename'], [
                'Content-Type' => $tpl['mime'],
            ])->deleteFileAfterSend(true);
        }

        return response($tpl['content'] ?? '', 200, [
            'Content-Type' => $tpl['mime'],
            'Content-Disposition' => 'attachment; filename="' . $tpl['filename'] . '"',
        ]);
    }

    public function store(Request $request, string $type = 'students')
    {
        $importer = $this->importManager->get($type);
        $allowedStrategies = implode(',', array_keys($importer->duplicateStrategies()));

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,csv,txt|max:10240',
            'duplicate_strategy' => "required|string|in:{$allowedStrategies}",
            'dry_run' => 'nullable|boolean',
        ]);

        $dryRun = $request->boolean('dry_run');
        $strategy = (string) $request->input('duplicate_strategy', 'skip');

        try {
            $summary = $this->importManager->import(
                $type,
                $request->file('import_file'),
                $strategy,
                $dryRun
            );
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('flash_danger', $e->getMessage());
        }

        if (!$dryRun) {
            app(AuditLogService::class)->log(
                "bulk_import.{$type}",
                $type,
                sprintf(
                    'Bulk import (%s): %d created, %d updated, %d skipped, %d failed.',
                    $type,
                    $summary->createdCount,
                    $summary->updatedCount,
                    $summary->skippedCount,
                    $summary->failedCount
                ),
                null,
                [],
                [
                    'total_rows' => $summary->totalRows,
                    'created' => $summary->createdCount,
                    'updated' => $summary->updatedCount,
                    'skipped' => $summary->skippedCount,
                    'failed' => $summary->failedCount,
                    'duplicate_strategy' => $strategy,
                ],
                $summary->failedCount > 0 ? 'warning' : 'success'
            );
        }

        $flashType = $summary->failedCount > 0 && $summary->successCount() === 0 ? 'flash_danger' : 'flash_success';
        $prefix = $dryRun ? __('Validation preview complete') : __('Bulk import complete');
        $message = sprintf(
            '%s: %d created, %d updated, %d skipped, %d failed (out of %d rows).',
            $prefix,
            $summary->createdCount,
            $summary->updatedCount,
            $summary->skippedCount,
            $summary->failedCount,
            $summary->totalRows
        );

        return redirect()
            ->route('bulk_import.index', ['type' => $type])
            ->with($flashType, $message)
            ->with('bulk_import_summary', $summary->toArray());
    }

    public function downloadFailedRows(Request $request, string $type = 'students')
    {
        $importer = $this->importManager->get($type);
        $summary = session('bulk_import_summary');

        if (empty($summary) || empty($summary['failed_rows'])) {
            return back()->with('flash_danger', __('No failed rows available to export.'));
        }

        $columns = $importer->columns();
        $headers = array_merge(['Row Number', 'Validation Errors'], array_map(fn ($c) => $c['label'], $columns));

        $rows = [];
        foreach ($summary['failed_rows'] as $failed) {
            $raw = $failed['raw'] ?? [];
            $rowVals = [
                (string) ($failed['row_number'] ?? ''),
                implode(' | ', $failed['errors'] ?? [$failed['message'] ?? '']),
            ];
            foreach ($columns as $col) {
                $rowVals[] = (string) ($raw[$col['key']] ?? '');
            }
            $rows[] = $rowVals;
        }

        $csv = $this->templateBuilder->buildCsv($headers, $rows);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $type . '_failed_rows.csv"',
        ]);
    }
}
