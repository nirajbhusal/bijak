<?php

namespace App\Support;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Sends a report table as a CSV, Excel, XML or PDF download, as the e-billing procedure asks.
 * CSV, Excel and XML are written by hand; PDF uses mPDF so that Nepali text is drawn correctly.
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
     * A landscape A4 table with the header repeated on every page. Nepali text is shaped properly.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public static function pdf(string $title, array $headers, array $rows): string
    {
        $temp = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($temp);
        $pdf = new Mpdf([
            'format' => 'A4-L', 'tempDir' => $temp, 'default_font' => 'freesans',
            'margin_left' => 8, 'margin_right' => 8, 'margin_top' => 10, 'margin_bottom' => 12,
        ]);
        $pdf->autoScriptToLang = true;
        $pdf->autoLangToFont = true;
        $pdf->shrink_tables_to_fit = 2.5;
        $pdf->SetTitle($title);
        $pdf->SetCreator('Bijak');
        $pdf->SetFooter('{PAGENO} / {nbpg}');

        $cell = fn (string $tag, string $value): string => "<{$tag}".(preg_match('/^-?[\d,]+\.\d{2}$/', $value) ? ' align="right"' : '').'>'.e($value)."</{$tag}>";
        $row = fn (string $tag, array $values): string => '<tr>'.implode('', array_map(fn ($value): string => $cell($tag, (string) $value), $values)).'</tr>';

        $pdf->WriteHTML('<style>h1{font-size:12pt;margin:0 0 6pt}table{border-collapse:collapse;width:100%;font-size:8pt}'
            .'th{background:#e2e8f0;text-align:left}th,td{border:0.2mm solid #94a3b8;padding:1.2mm 1.5mm}</style>'
            .'<h1>'.e($title).'</h1><table><thead>'.$row('th', $headers).'</thead><tbody>'
            .implode('', array_map(fn (array $values): string => $row('td', $values), $rows)).'</tbody></table>');

        return $pdf->Output('', 'S');
    }
}
