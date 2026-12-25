<?php

namespace App\Services\Filings;

/**
 * Generic safe CSV writer (ADR-035): UTF-8 BOM, CRLF, RFC 4180 quoting and
 * spreadsheet formula neutralization. Pure: no database access and no audit.
 */
class CsvExportWriter
{
    private const BOM = "\xEF\xBB\xBF";

    private const EOL = "\r\n";

    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * @param  array<int|string, mixed>  $headers
     * @param  iterable<array<int|string, mixed>>  $rows
     */
    public function write(array $headers, iterable $rows): string
    {
        $content = self::BOM.$this->row($headers);

        foreach ($rows as $row) {
            $content .= $this->row($row);
        }

        return $content;
    }

    public function checksum(string $content): string
    {
        return hash('sha256', $content);
    }

    /**
     * Integers are emitted untouched (amounts may be negative); every other
     * value is text and must never be evaluated by a spreadsheet.
     */
    public function neutralizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $text = (string) $value;

        return $text !== '' && in_array($text[0], self::FORMULA_PREFIXES, true)
            ? "'".$text
            : $text;
    }

    public function filename(string $base): string
    {
        $name = preg_replace('/\.csv$/i', '', $base) ?? '';
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?? '';
        $name = trim($name, '-.');

        return ($name === '' ? 'export' : $name).'.csv';
    }

    /**
     * @param  array<int|string, mixed>  $cells
     */
    private function row(array $cells): string
    {
        return implode(',', array_map($this->cell(...), array_values($cells))).self::EOL;
    }

    private function cell(mixed $value): string
    {
        $text = $this->neutralizeCell($value);

        if (strpbrk($text, ",\"\r\n") === false) {
            return $text;
        }

        return '"'.str_replace('"', '""', $text).'"';
    }
}
