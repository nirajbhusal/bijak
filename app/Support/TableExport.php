<?php

namespace App\Support;

use Illuminate\Http\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Sends a report table as a CSV, Excel, XML or PDF download, as the e-billing procedure asks.
 * Everything is written by hand so that no extra package is needed.
 */
class TableExport
{
    public const FORMATS = ['csv' => 'CSV', 'xlsx' => 'Excel', 'xml' => 'XML', 'pdf' => 'PDF'];

    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int|string, string|int|null>>  $rows
     */
    public static function download(string $format, string $filename, string $title, array $headers, iterable $rows): Response|StreamedResponse
    {
        if ($format === 'csv') {
            return response()->streamDownload(function () use ($headers, $rows): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, $headers);
                foreach ($rows as $row) {
                    fputcsv($out, array_values($row));
                }
                fclose($out);
            }, "{$filename}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $rows = collect($rows)->map(fn (array $row): array => array_map(fn ($value): string => (string) $value, array_values($row)))->all();
        [$content, $type] = match ($format) {
            'xlsx' => [self::xlsx($title, $headers, $rows), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'xml' => [self::xml($title, $headers, $rows), 'application/xml; charset=UTF-8'],
            'pdf' => [self::pdf($title, $headers, $rows), 'application/pdf'],
            default => abort(404),
        };

        return response($content, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => "attachment; filename=\"{$filename}.{$format}\"",
        ]);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public static function xml(string $title, array $headers, array $rows): string
    {
        $escape = fn (string $text): string => htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $tags = array_map(fn (string $header): string => preg_replace('/^(?=[^A-Za-z_])/', '_', preg_replace('/[^A-Za-z0-9_]+/', '_', trim($header))), $headers);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<report title="'.$escape($title).'">'."\n";
        foreach ($rows as $row) {
            $xml .= '  <row>';
            foreach ($row as $index => $value) {
                $xml .= "<{$tags[$index]}>".$escape($value)."</{$tags[$index]}>";
            }
            $xml .= "</row>\n";
        }

        return $xml."</report>\n";
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public static function xlsx(string $title, array $headers, array $rows): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Excel export needs the PHP zip extension.');
        }
        $escape = fn (string $text): string => htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $cell = function (string $value) use ($escape): string {
            // Amounts and counts become numbers; anything with a leading zero (a PAN, say) stays text.
            if (preg_match('/^-?(0|[1-9]\d{0,14})(\.\d+)?$/', $value)) {
                return "<c><v>{$value}</v></c>";
            }

            return '<c t="inlineStr"><is><t xml:space="preserve">'.$escape($value).'</t></is></c>';
        };
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        $sheet .= '<row>'.implode('', array_map(fn (string $header): string => '<c t="inlineStr"><is><t>'.$escape($header).'</t></is></c>', $headers)).'</row>';
        foreach ($rows as $row) {
            $sheet .= '<row>'.implode('', array_map($cell, $row)).'</row>';
        }
        $sheet .= '</sheetData></worksheet>';

        $path = tempnam(sys_get_temp_dir(), 'bijak-xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.$escape(mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/', ' ', $title), 0, 31)).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    /**
     * A plain table on landscape A4. The built-in PDF fonts cover Latin text only,
     * so characters outside it (Devanagari names, for example) print as "?".
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public static function pdf(string $title, array $headers, array $rows): string
    {
        $latin = fn (string $text): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], mb_convert_encoding($text, 'Windows-1252', 'UTF-8'));
        $pageWidth = 842;
        $pageHeight = 595;
        $margin = 28;
        $columns = max(1, count($headers));

        // Share the width by how long each column's content is, within sensible limits.
        $lengths = array_map(fn (string $header): int => mb_strlen($header), $headers);
        foreach ($rows as $row) {
            foreach ($row as $index => $value) {
                $lengths[$index] = min(40, max($lengths[$index] ?? 0, mb_strlen($value)));
            }
        }
        $usable = $pageWidth - 2 * $margin;
        $total = max(1, array_sum($lengths) + 2 * $columns);
        // Shrink the type on wide tables until every column fits its longest value.
        $size = max(4.5, min(8, round($usable / ($total * 0.56), 1)));
        $charWidth = $size * 0.56;
        $lineHeight = $size + 5;
        $widths = array_map(fn (int $length): float => ($length + 2) / $total * $usable, $lengths);

        $line = function (array $cells, float $y, string $font) use ($widths, $margin, $size, $charWidth, $latin): string {
            $x = $margin;
            $out = '';
            foreach ($cells as $index => $value) {
                $fits = max(1, (int) floor($widths[$index] / $charWidth) - 1);
                $text = mb_strlen($value) > $fits ? mb_substr($value, 0, max(1, $fits - 1)).'.' : $value;
                $out .= sprintf("BT /%s %s Tf %.2f %.2f Td (%s) Tj ET\n", $font, $size, $x, $y, $latin($text));
                $x += $widths[$index];
            }

            return $out;
        };

        $perPage = (int) floor(($pageHeight - 2 * $margin - 40) / $lineHeight);
        $chunks = array_chunk($rows, max(1, $perPage)) ?: [[]];
        $streams = [];
        foreach ($chunks as $number => $chunk) {
            $y = $pageHeight - $margin - 12;
            $stream = sprintf("BT /F2 12 Tf %d %.2f Td (%s) Tj ET\n", $margin, $y, $latin($title));
            $stream .= sprintf("BT /F1 7 Tf %d %.2f Td (%s) Tj ET\n", $pageWidth - $margin - 60, $y, 'Page '.($number + 1).' of '.count($chunks));
            $y -= 24;
            $stream .= $line($headers, $y, 'F2');
            $stream .= sprintf("%d %.2f m %d %.2f l S\n", $margin, $y - 4, $pageWidth - $margin, $y - 4);
            foreach ($chunk as $row) {
                $y -= $lineHeight;
                $stream .= $line($row, $y, 'F1');
            }
            $streams[] = $stream;
        }

        // Objects: 1 catalog, 2 pages, 3 and 4 fonts, then a page and its content stream for each page.
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>', 4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
        $kids = [];
        foreach ($streams as $index => $stream) {
            $page = 5 + $index * 2;
            $kids[] = "{$page} 0 R";
            $objects[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$pageWidth} {$pageHeight}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ".($page + 1).' 0 R >>';
            $objects[$page + 1] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $start = strlen($pdf);
        $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer'."\n".'<< /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\nstartxref\n{$start}\n%%EOF\n";
    }
}
