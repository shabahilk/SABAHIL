<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight zero-dependency PDF 1.4 generator for Owner Operational Reports.
 */
final class PdfExporter
{
    /**
     * @param array<int, string> $lines
     */
    public static function downloadReport(string $filename, string $title, string $subtitle, array $summaryLines, array $tableHeaders, array $tableRows): void
    {
        $pages = [];
        $currentOps = [];
        $y = 785;

        $escape = static function (string $text): string {
            // Normalize to ASCII/WinAnsi safe characters
            $text = str_replace(["\r", "\n", "\t"], ' ', $text);
            $text = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';
            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        };

        $addText = static function (array &$ops, float $x, float $yPos, int $size, string $text, bool $bold = false) use ($escape): void {
            $font = $bold ? 'F2' : 'F1';
            $ops[] = sprintf("BT /%s %d Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET", $font, $size, $x, $yPos, $escape($text));
        };

        $addHeader = static function (array &$ops) use ($title, $subtitle, $addText): float {
            $ops[] = "0.17 0.12 0.09 rg 36 742 523 64 re f";
            $ops[] = "1 1 1 rg";
            $addText($ops, 48, 782, 16, 'CAFE HUB - ' . $title, true);
            $addText($ops, 48, 762, 10, $subtitle, false);
            $ops[] = "0.15 0.15 0.15 rg";
            return 722.0;
        };

        $y = $addHeader($currentOps);

        // Summary block
        $addText($currentOps, 40, $y, 11, 'RINGKASAN OPERASIONAL', true);
        $y -= 16;
        foreach ($summaryLines as $line) {
            $addText($currentOps, 44, $y, 9, $line, false);
            $y -= 13;
        }
        $y -= 8;
        $currentOps[] = sprintf("0.80 0.76 0.72 RG 1 w 40 %.2F m 555 %.2F l S", $y, $y);
        $y -= 18;

        // Table headers
        $colWidths = [74, 62, 105, 62, 82, 72, 60];
        $drawTableHeader = static function (array &$ops, float &$yPos) use ($tableHeaders, $colWidths, $addText): void {
            $ops[] = sprintf("0.94 0.90 0.85 rg 40 %.2F 515 18 re f", $yPos - 5);
            $ops[] = "0.17 0.12 0.09 rg";
            $x = 44.0;
            foreach ($tableHeaders as $idx => $hdr) {
                $addText($ops, $x, $yPos, 8, (string) $hdr, true);
                $x += $colWidths[$idx] ?? 70;
            }
            $yPos -= 18;
        };

        $drawTableHeader($currentOps, $y);

        foreach ($tableRows as $row) {
            if ($y < 58) {
                $pages[] = implode("\n", $currentOps);
                $currentOps = [];
                $y = $addHeader($currentOps);
                $drawTableHeader($currentOps, $y);
            }
            $x = 44.0;
            $currentOps[] = "0.18 0.18 0.18 rg";
            foreach ($row as $idx => $cell) {
                $maxChars = (int) floor(($colWidths[$idx] ?? 70) / 4.8);
                $val = (string) $cell;
                if (strlen($val) > $maxChars && $maxChars > 3) {
                    $val = substr($val, 0, $maxChars - 2) . '..';
                }
                $addText($currentOps, $x, $y, 8, $val, false);
                $x += $colWidths[$idx] ?? 70;
            }
            $y -= 14;
        }

        // Footer timestamp
        $currentOps[] = "0.45 0.45 0.45 rg";
        $addText($currentOps, 40, 28, 8, 'Dicetak oleh Sistem Aplikasi CAFE HUB pada ' . date('d/m/Y H:i:s'), false);
        $pages[] = implode("\n", $currentOps);

        // Assemble PDF objects
        $objects = [];
        $objects[] = "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj";

        $pageObjIds = [];
        $nextId = 5; // 3=F1, 4=F2
        $pageSpecs = [];
        foreach ($pages as $streamContent) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageObjIds[] = $pageId . " 0 R";
            $pageSpecs[] = [$pageId, $contentId, $streamContent];
        }

        $objects[] = "2 0 obj << /Type /Pages /Kids [" . implode(' ', $pageObjIds) . "] /Count " . count($pageObjIds) . " >> endobj";
        $objects[] = "3 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj";
        $objects[] = "4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >> endobj";

        // Sort objects by id order
        $byId = [
            1 => $objects[0],
            2 => $objects[1],
            3 => $objects[2],
            4 => $objects[3],
        ];
        foreach ($pageSpecs as [$pageId, $contentId, $stream]) {
            $len = strlen($stream);
            $byId[$contentId] = "{$contentId} 0 obj << /Length {$len} >> stream\n{$stream}\nendstream endobj";
            $byId[$pageId] = "{$pageId} 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >> endobj";
        }
        ksort($byId);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($byId as $id => $obj) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $obj . "\n";
        }
        $xrefOffset = strlen($pdf);
        $totalObjs = count($byId) + 1;
        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size {$totalObjs} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }
}
