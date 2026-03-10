<?php

namespace App\Services;

/**
 * Lightweight XLSX reader using PHP's ZipArchive.
 * No external dependencies required.
 * Reads the first sheet and returns an array of rows.
 */
class XlsxReader
{
    /**
     * Read an .xlsx file and return rows as arrays.
     *
     * @param string $filePath Absolute path to the .xlsx file
     * @return array<int, array<int, mixed>> Rows of cell values
     */
    public static function read(string $filePath): array
    {
        $zip = new \ZipArchive();

        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException("Cannot open XLSX file: {$filePath}");
        }

        // Read shared strings
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml) {
            $ss = new \SimpleXMLElement($ssXml);
            foreach ($ss->si as $si) {
                // Handle rich text (multiple <r> elements) and plain text (<t>)
                $text = '';
                if (isset($si->r)) {
                    foreach ($si->r as $r) {
                        $text .= (string) $r->t;
                    }
                } else {
                    $text = (string) $si->t;
                }
                $sharedStrings[] = $text;
            }
        }

        // Read first sheet
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (!$sheetXml) {
            $zip->close();
            throw new \RuntimeException("Cannot find sheet1.xml in XLSX file");
        }

        $sheet = new \SimpleXMLElement($sheetXml);
        $rows = [];

        foreach ($sheet->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $cell) {
                $value = null;
                $type = (string) ($cell['t'] ?? '');

                if ($type === 's') {
                    // Shared string
                    $idx = (int) $cell->v;
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'b') {
                    // Boolean
                    $value = (bool) (string) $cell->v;
                } elseif (isset($cell->v)) {
                    // Number or date
                    $value = (string) $cell->v;
                    if (is_numeric($value)) {
                        $value = strpos($value, '.') !== false ? (float) $value : (int) $value;
                    }
                }

                // Get column index from cell reference (e.g., "A1" -> 0, "B1" -> 1)
                $ref = (string) $cell['r'];
                $colLetters = preg_replace('/[0-9]/', '', $ref);
                $colIndex = self::columnToIndex($colLetters);

                $rowData[$colIndex] = $value;
            }

            // Fill gaps with null
            if (!empty($rowData)) {
                $maxCol = max(array_keys($rowData));
                for ($i = 0; $i <= $maxCol; $i++) {
                    if (!isset($rowData[$i])) {
                        $rowData[$i] = null;
                    }
                }
                ksort($rowData);
            }

            $rows[] = $rowData;
        }

        $zip->close();

        return $rows;
    }

    /**
     * Convert Excel column letters to zero-based index.
     * A=0, B=1, ..., Z=25, AA=26, etc.
     */
    private static function columnToIndex(string $letters): int
    {
        $index = 0;
        $letters = strtoupper($letters);
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }

    /**
     * Convert Excel serial date to a DateTime.
     */
    public static function excelDateToDateTime($serial): ?\DateTime
    {
        if (!is_numeric($serial) || $serial < 1) {
            return null;
        }

        // Excel epoch is 1900-01-01, but Excel incorrectly considers 1900 a leap year
        $epoch = new \DateTime('1899-12-30');
        $epoch->modify("+{$serial} days");
        return $epoch;
    }
}
