<?php

namespace App\Services\Filings;

/**
 * Stateless generic CSV contract (ADR-035): UTF-8 BOM, CRLF, RFC 4180 quoting
 * and spreadsheet formula neutralization. Integer cells stay plain integers.
 */
class CsvExportWriter
{
    private const BOM = "\xEF\xBB\xBF";

    private const EOL = "\r\n";

    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * @param  array<int|string, mixed>  $headers
     * @param  array<int|string, array<int|string, mixed>>  $rows
     */
    public function write(array $headers, array $rows): string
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

    public function neutralizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        $text = (string) $value;

        return $text !== '' && in_array($text[0], self::FORMULA_PREFIXES, true) ? "'".$text : $text;
    }

    public function filename(string $base): string
    {
        $safe = (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $base);
        $safe = trim((string) preg_replace('/\.csv$/i', '', $safe), '.-');

        return ($safe === '' ? 'export' : $safe).'.csv';
    }

    /**
     * @param  array<int|string, mixed>  $cells
     */
    private function row(array $cells): string
    {
        $escaped = array_map(function (mixed $cell): string {
            $text = $this->neutralizeCell($cell);

            return strpbrk($text, ",\"\r\n") === false
                ? $text
                : '"'.str_replace('"', '""', $text).'"';
        }, $cells);

        return implode(',', $escaped).self::EOL;
    }
}
