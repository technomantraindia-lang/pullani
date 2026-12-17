<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

class SimpleXlsxExporter
{
    /**
     * Build a multi-sheet .xlsx binary file and return its contents.
     *
     * @param  array<int, array{title: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}>  $sheets
     */
    public static function build(array $sheets): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required for Excel export.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'ph_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to create temporary Excel file.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Unable to initialize Excel archive.');
        }

        $normalized = [];
        $usedNames = [];
        foreach ($sheets as $idx => $sheet) {
            $name = self::sanitizeSheetName((string) ($sheet['title'] ?? 'Sheet'.($idx + 1)), $usedNames);
            $usedNames[] = $name;
            $normalized[] = [
                'name' => $name,
                'headers' => array_values($sheet['headers'] ?? []),
                'rows' => array_values($sheet['rows'] ?? []),
            ];
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml(count($normalized)));
        $zip->addFromString('_rels/.rels', self::rootRelsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml($normalized));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml(count($normalized)));
        $zip->addFromString('xl/styles.xml', self::stylesXml());

        foreach ($normalized as $i => $sheet) {
            $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', self::sheetXml($sheet));
        }

        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    /**
     * @param  array<int, string>  $usedNames
     */
    private static function sanitizeSheetName(string $raw, array $usedNames): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', trim($raw)) ?: 'Sheet';
        $clean = preg_replace('/\s+/', ' ', $clean) ?: 'Sheet';
        $base = mb_substr($clean, 0, 31);
        $candidate = $base;
        $counter = 2;

        while (in_array(mb_strtolower($candidate), array_map('mb_strtolower', $usedNames), true)) {
            $suffix = ' '.$counter++;
            $candidate = mb_substr($base, 0, 31 - strlen($suffix)).$suffix;
        }

        return $candidate;
    }

    private static function contentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<int, array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}>  $sheets
     */
    private static function workbookXml(array $sheets): string
    {
        $sheetNodes = '';
        foreach ($sheets as $i => $sheet) {
            $id = $i + 1;
            $name = self::xmlEsc($sheet['name']);
            $sheetNodes .= '<sheet name="'.$name.'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="24000" windowHeight="13500" showSheetTabs="1" tabRatio="600" activeTab="0"/></bookViews>'
            .'<sheets>'.$sheetNodes.'</sheets>'
            .'</workbook>';
    }

    private static function workbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId'.$styleId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0B2D52"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFD8E1EC"/></left><right style="thin"><color rgb="FFD8E1EC"/></right><top style="thin"><color rgb="FFD8E1EC"/></top><bottom style="thin"><color rgb="FFD8E1EC"/></bottom></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="3">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    /**
     * @param  array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}  $sheet
     */
    private static function sheetXml(array $sheet): string
    {
        $headers = $sheet['headers'];
        $rows = $sheet['rows'];
        $colCount = max(1, count($headers));

        $widths = array_fill(0, $colCount, 12);
        foreach ($headers as $cIdx => $h) {
            $widths[$cIdx] = max($widths[$cIdx], min(44, mb_strlen((string) $h) + 5));
        }
        foreach ($rows as $row) {
            foreach ($row as $cIdx => $val) {
                if ($cIdx >= $colCount) {
                    continue;
                }
                $len = mb_strlen((string) ($val ?? ''));
                $widths[$cIdx] = max($widths[$cIdx], min(48, $len + 4));
            }
        }

        $colsXml = '<cols>';
        foreach ($widths as $cIdx => $width) {
            $colNum = $cIdx + 1;
            $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '';
        if ($headers !== []) {
            $sheetData .= self::rowXml(1, $headers, true);
        }

        $rowNum = 2;
        foreach ($rows as $row) {
            $sheetData .= self::rowXml($rowNum++, array_values($row), false);
        }

        $totalRows = max(1, count($rows) + ($headers !== [] ? 1 : 0));
        $lastCol = self::columnLetter($colCount - 1);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$lastCol.$totalRows.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .$colsXml
            .'<sheetData>'.$sheetData.'</sheetData>'
            .'</worksheet>';
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private static function rowXml(int $rowNum, array $values, bool $isHeader): string
    {
        $cells = '';
        foreach ($values as $cIdx => $value) {
            $ref = self::columnLetter($cIdx).$rowNum;
            if ($isHeader) {
                $text = self::xmlEsc((string) ($value ?? ''));
                $cells .= '<c r="'.$ref.'" t="inlineStr" s="1"><is><t xml:space="preserve">'.$text.'</t></is></c>';

                continue;
            }

            if (is_int($value)) {
                $cells .= '<c r="'.$ref.'" s="0"><v>'.$value.'</v></c>';
            } elseif (is_float($value)) {
                $cells .= '<c r="'.$ref.'" s="2"><v>'.number_format($value, 2, '.', '').'</v></c>';
            } else {
                $text = self::xmlEsc((string) ($value ?? ''));
                $cells .= '<c r="'.$ref.'" t="inlineStr" s="0"><is><t xml:space="preserve">'.$text.'</t></is></c>';
            }
        }

        return '<row r="'.$rowNum.'"'.($isHeader ? ' ht="22" customHeight="1"' : '').'>'.$cells.'</row>';
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem).$letter;
            $n = intdiv($n - 1, 26);
        }

        return $letter;
    }

    private static function xmlEsc(string $value): string
    {
        // Remove XML 1.0 disallowed control chars
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
