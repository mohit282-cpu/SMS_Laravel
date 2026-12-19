<?php

namespace App\Services\BulkImport;

use RuntimeException;
use ZipArchive;

class XlsxReader
{
    /**
     * Read rows from an uploaded .xlsx, .csv, or .txt file.
     * Returns an indexed array of rows, each row an indexed array of string values.
     *
     * @return array<int, array<int, string>>
     */
    public function read(string $filePath, string $extension): array
    {
        $ext = strtolower(trim($extension));

        if (in_array($ext, ['csv', 'txt'], true)) {
            return $this->readCsv($filePath);
        }

        if ($ext === 'xlsx') {
            return $this->readXlsx($filePath);
        }

        throw new RuntimeException("Unsupported spreadsheet format: .{$ext}. Please upload an .xlsx or .csv file.");
    }

    /**
     * @return array<int, array<int, string>>
     */
    protected function readCsv(string $filePath): array
    {
        $handle = @fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the uploaded CSV file.');
        }

        $rows = [];
        $isFirst = true;

        try {
            while (($row = fgetcsv($handle)) !== false) {
                if ($isFirst && isset($row[0])) {
                    // Strip UTF-8 BOM if present
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
                    $isFirst = false;
                }
                $rows[] = array_map(fn ($v) => trim((string) $v), $row);
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    /**
     * Minimal, zero-dependency OOXML (.xlsx) reader using ZipArchive + SimpleXML.
     *
     * @return array<int, array<int, string>>
     */
    protected function readXlsx(string $filePath): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required to read .xlsx files.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Unable to open the uploaded .xlsx file. Ensure it is a valid Excel workbook.');
        }

        try {
            $sharedStrings = $this->parseSharedStrings($zip);
            $dateStyleIds = $this->parseDateStyleIds($zip);
            $sheetPath = $this->resolveFirstSheetPath($zip);
            $sheetXml = $zip->getFromName($sheetPath);

            if ($sheetXml === false) {
                throw new RuntimeException('The Excel workbook does not contain a readable worksheet.');
            }

            $xml = @simplexml_load_string($sheetXml);
            if ($xml === false) {
                throw new RuntimeException('Failed to parse worksheet XML in the uploaded .xlsx file.');
            }

            $ns = $xml->getNamespaces(true);
            $mainNs = $ns[''] ?? 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
            $sheetData = $xml->children($mainNs)->sheetData;

            if (!$sheetData) {
                return [];
            }

            $rows = [];
            foreach ($sheetData->row as $rowNode) {
                $rowValues = [];
                $maxCol = -1;

                foreach ($rowNode->c as $cell) {
                    $attrs = $cell->attributes();
                    $ref = (string) ($attrs['r'] ?? '');
                    $colIndex = $ref !== '' ? $this->columnLettersToIndex($ref) : ($maxCol + 1);
                    if ($colIndex > $maxCol) {
                        $maxCol = $colIndex;
                    }

                    $type = (string) ($attrs['t'] ?? '');
                    $styleIdx = isset($attrs['s']) ? (int) $attrs['s'] : null;
                    $value = '';

                    if ($type === 's') {
                        $idx = (int) ($cell->v ?? 0);
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = $this->extractInlineString($cell, $mainNs);
                    } elseif ($type === 'b') {
                        $value = ((string) ($cell->v ?? '0')) === '1' ? '1' : '0';
                    } elseif ($type === 'str' || $type === 'e') {
                        $value = (string) ($cell->v ?? '');
                    } else {
                        $raw = (string) ($cell->v ?? '');
                        if ($raw !== '' && is_numeric($raw) && $styleIdx !== null && isset($dateStyleIds[$styleIdx])) {
                            $value = $this->excelSerialToDate((float) $raw);
                        } else {
                            $value = $raw;
                        }
                    }

                    $rowValues[$colIndex] = trim($value);
                }

                if ($maxCol >= 0) {
                    $denseRow = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $denseRow[] = $rowValues[$i] ?? '';
                    }
                    $rows[] = $denseRow;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<int, string>
     */
    protected function parseSharedStrings(ZipArchive $zip): array
    {
        $content = $zip->getFromName('xl/sharedStrings.xml');
        if ($content === false) {
            return [];
        }

        $xml = @simplexml_load_string($content);
        if ($xml === false) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $parts = [];
                foreach ($si->r as $run) {
                    $parts[] = (string) ($run->t ?? '');
                }
                $strings[] = implode('', $parts);
            } else {
                $strings[] = '';
            }
        }

        return $strings;
    }

    /**
     * Identify cellXf style indices that represent Excel date formats.
     *
     * @return array<int, bool>
     */
    protected function parseDateStyleIds(ZipArchive $zip): array
    {
        $stylesXml = $zip->getFromName('xl/styles.xml');
        if ($stylesXml === false) {
            return [];
        }

        $xml = @simplexml_load_string($stylesXml);
        if ($xml === false) {
            return [];
        }

        $customDateNumFmts = [];
        if (isset($xml->numFmts->numFmt)) {
            foreach ($xml->numFmts->numFmt as $nf) {
                $id = (int) ($nf['numFmtId'] ?? 0);
                $code = strtolower((string) ($nf['formatCode'] ?? ''));
                // Exclude elapsed time or pure numeric codes; look for y/m/d markers
                if ($code !== '' && preg_match('/[ymd]/', preg_replace('/"[^"]*"/', '', $code))) {
                    $customDateNumFmts[$id] = true;
                }
            }
        }

        $builtInDateIds = [14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47];
        $dateStyleIds = [];

        if (isset($xml->cellXfs->xf)) {
            $idx = 0;
            foreach ($xml->cellXfs->xf as $xf) {
                $numFmtId = (int) ($xf['numFmtId'] ?? 0);
                if (in_array($numFmtId, $builtInDateIds, true) || isset($customDateNumFmts[$numFmtId])) {
                    $dateStyleIds[$idx] = true;
                }
                $idx++;
            }
        }

        return $dateStyleIds;
    }

    protected function resolveFirstSheetPath(ZipArchive $zip): string
    {
        if ($zip->locateName('xl/worksheets/sheet1.xml') !== false) {
            return 'xl/worksheets/sheet1.xml';
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name && str_starts_with($name, 'xl/worksheets/sheet') && str_ends_with($name, '.xml')) {
                return $name;
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    protected function extractInlineString(\SimpleXMLElement $cell, string $ns): string
    {
        $is = $cell->children($ns)->is;
        if (!$is) {
            return '';
        }
        if (isset($is->t)) {
            return (string) $is->t;
        }
        $parts = [];
        foreach ($is->r as $run) {
            $parts[] = (string) ($run->t ?? '');
        }
        return implode('', $parts);
    }

    protected function columnLettersToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($cellRef));
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $index - 1);
    }

    protected function excelSerialToDate(float $serial): string
    {
        if ($serial <= 0) {
            return '';
        }
        // Excel epoch (1900 date system with 1900 leap-year bug offset)
        $unix = (int) round(($serial - 25569) * 86400);
        return gmdate('Y-m-d', $unix);
    }
}
