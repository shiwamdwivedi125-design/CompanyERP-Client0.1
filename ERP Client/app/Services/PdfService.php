<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Money;

/**
 * Pure-PHP PDF 1.4 Generator (Zero external packages required).
 * Produces valid, crisp, printable A4 PDF documents for:
 *  - Tax Invoices
 *  - Quotations
 *  - Payment Receipts
 *  - Financial Reports
 */
final class PdfService
{
    private const PAGE_W = 595.28;
    private const PAGE_H = 841.89;
    private const MARGIN = 40.0;

    private array $pages = [];
    private string $stream = '';
    private float $y = 0.0;

    private function newPage(): void
    {
        if ($this->stream !== '') {
            $this->pages[] = $this->stream;
        }
        $this->stream = '';
        $this->y = self::PAGE_H - self::MARGIN;
    }

    private function checkPageBreak(float $needed = 30.0): void
    {
        if ($this->y - $needed < self::MARGIN + 20) {
            $this->newPage();
        }
    }

    private function rect(float $x, float $y, float $w, float $h, string $fillHex = '', string $strokeHex = ''): void
    {
        if ($fillHex !== '') {
            [$r, $g, $b] = self::rgb($fillHex);
            $this->stream .= sprintf("%.3f %.3f %.3f rg\n", $r, $g, $b);
        }
        if ($strokeHex !== '') {
            [$r, $g, $b] = self::rgb($strokeHex);
            $this->stream .= sprintf("%.3f %.3f %.3f RG 0.6 w\n", $r, $g, $b);
        }
        $op = ($fillHex !== '' && $strokeHex !== '') ? 'B' : ($fillHex !== '' ? 'f' : 'S');
        $this->stream .= sprintf("%.2f %.2f %.2f %.2f re %s\n", $x, $y, $w, $h, $op);
    }

    private function text(float $x, float $y, string $text, float $size = 9.0, bool $bold = false, string $hex = '#0f172a', string $align = 'L', float $boxW = 0): void
    {
        $clean = self::sanitize($text);
        if ($align !== 'L' && $boxW > 0) {
            $approxW = strlen($clean) * $size * ($bold ? 0.54 : 0.49);
            if ($align === 'R') {
                $x = $x + $boxW - $approxW;
            } elseif ($align === 'C') {
                $x = $x + max(0, ($boxW - $approxW) / 2);
            }
        }
        [$r, $g, $b] = self::rgb($hex);
        $font = $bold ? '/F2' : '/F1';
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
        $this->stream .= sprintf(
            "BT %s %.2f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n",
            $font,
            $size,
            $r,
            $g,
            $b,
            $x,
            $y,
            $escaped
        );
    }

    private function line(float $x1, float $y1, float $x2, float $y2, string $hex = '#cbd5e1', float $width = 0.6): void
    {
        [$r, $g, $b] = self::rgb($hex);
        $this->stream .= sprintf("%.3f %.3f %.3f RG %.2f w %.2f %.2f m %.2f %.2f l S\n", $r, $g, $b, $width, $x1, $y1, $x2, $y2);
    }

    private function output(): string
    {
        if ($this->stream !== '') {
            $this->pages[] = $this->stream;
        }
        $objects = [];
        $objCount = 0;
        $addObj = static function (string $body) use (&$objects, &$objCount): int {
            $objCount++;
            $objects[$objCount] = $body;
            return $objCount;
        };

        $catalogId = $addObj(''); // 1
        $pagesId = $addObj('');   // 2
        $f1Id = $addObj('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>');
        $f2Id = $addObj('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>');

        $kids = [];
        foreach ($this->pages as $pageStream) {
            $contentId = $addObj(sprintf("<< /Length %d >>\nstream\n%sendstream", strlen($pageStream), $pageStream));
            $pageId = $addObj(sprintf(
                '<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 %d 0 R /F2 %d 0 R >> >> /Contents %d 0 R >>',
                $pagesId,
                self::PAGE_W,
                self::PAGE_H,
                $f1Id,
                $f2Id,
                $contentId
            ));
            $kids[] = "{$pageId} 0 R";
        }

        $objects[$catalogId] = "<< /Type /Catalog /Pages {$pagesId} 0 R >>";
        $objects[$pagesId] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', implode(' ', $kids), count($kids));

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        for ($i = 1; $i <= $objCount; $i++) {
            $offsets[$i] = strlen($pdf);
            $pdf .= "{$i} 0 obj\n{$objects[$i]}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . ($objCount + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $objCount; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= sprintf("trailer\n<< /Size %d /Root %d 0 R >>\nstartxref\n%d\n%%%%EOF", $objCount + 1, $catalogId, $xrefPos);
        return $pdf;
    }

    public static function documentPdf(string $docType, array $company, array $party, array $doc, array $items): string
    {
        $pdf = new self();
        $pdf->newPage();
        $sym = (string) ($company['currency_code'] ?? 'INR') . ' ';
        $w = self::PAGE_W - (self::MARGIN * 2);

        // Header Banner
        $pdf->rect(self::MARGIN, $pdf->y - 62, $w, 62, '#0f172a');
        $pdf->text(self::MARGIN + 16, $pdf->y - 26, (string) ($company['name'] ?? 'LedgerCore ERP'), 16, true, '#ffffff');
        $addr = trim(($company['address_line1'] ?? '') . ' ' . ($company['city'] ?? '') . ' ' . ($company['state'] ?? ''));
        if ($addr !== '') {
            $pdf->text(self::MARGIN + 16, $pdf->y - 41, substr($addr, 0, 75), 8, false, '#cbd5e1');
        }
        $gst = !empty($company['gstin']) ? 'GSTIN: ' . $company['gstin'] : '';
        if ($gst !== '') {
            $pdf->text(self::MARGIN + 16, $pdf->y - 53, $gst, 8, false, '#93c5fd');
        }
        $pdf->text(self::MARGIN + 320, $pdf->y - 28, strtoupper($docType), 16, true, '#ffffff', 'R', $w - 336);
        $pdf->text(self::MARGIN + 320, $pdf->y - 44, (string) ($doc['number'] ?? ''), 10, true, '#93c5fd', 'R', $w - 336);
        $pdf->text(self::MARGIN + 320, $pdf->y - 55, 'Status: ' . strtoupper(str_replace('_', ' ', (string) ($doc['status'] ?? ''))), 7.5, false, '#cbd5e1', 'R', $w - 336);
        $pdf->y -= 82;

        // Bill To & Document Metadata
        $pdf->text(self::MARGIN, $pdf->y, 'BILL TO', 8, true, '#64748b');
        $pdf->text(self::MARGIN + 300, $pdf->y, 'DOCUMENT DETAILS', 8, true, '#64748b');
        $pdf->y -= 14;
        $pdf->text(self::MARGIN, $pdf->y, (string) ($party['name'] ?? ''), 10.5, true, '#0f172a');
        $pdf->text(self::MARGIN + 300, $pdf->y, 'Date: ' . ($doc['date'] ?? ''), 9, false, '#334155');
        $pdf->y -= 13;
        if (!empty($party['company_name'])) {
            $pdf->text(self::MARGIN, $pdf->y, (string) $party['company_name'], 9, false, '#334155');
        }
        if (!empty($doc['due_date'])) {
            $pdf->text(self::MARGIN + 300, $pdf->y, ($doc['due_label'] ?? 'Due Date') . ': ' . $doc['due_date'], 9, false, '#334155');
        }
        $pdf->y -= 13;
        $pAddr = trim(($party['address_line1'] ?? '') . ', ' . ($party['city'] ?? '') . ' ' . ($party['state'] ?? ''), ', ');
        if ($pAddr !== '') {
            $pdf->text(self::MARGIN, $pdf->y, substr($pAddr, 0, 58), 8.5, false, '#475569');
        }
        if (!empty($doc['place_of_supply'])) {
            $pdf->text(self::MARGIN + 300, $pdf->y, 'Place of Supply: ' . $doc['place_of_supply'], 8.5, false, '#475569');
        }
        $pdf->y -= 12;
        if (!empty($party['gstin'])) {
            $pdf->text(self::MARGIN, $pdf->y, 'GSTIN: ' . $party['gstin'], 8.5, false, '#334155');
        }
        if (!empty($party['email'])) {
            $pdf->text(self::MARGIN + 300, $pdf->y, 'Email: ' . $party['email'], 8.5, false, '#475569');
        }
        $pdf->y -= 24;

        // Items Table Header
        $cols = [
            ['#', 24, 'L'],
            ['Description / HSN-SAC', 226, 'L'],
            ['Qty', 45, 'R'],
            ['Unit Price', 72, 'R'],
            ['Tax %', 46, 'R'],
            ['Tax Amt', 48, 'R'],
            ['Total', 54, 'R'],
        ];
        $pdf->rect(self::MARGIN, $pdf->y - 20, $w, 20, '#f1f5f9', '#cbd5e1');
        $cx = self::MARGIN + 4;
        foreach ($cols as [$label, $cw, $al]) {
            $pdf->text($cx, $pdf->y - 13, $label, 8, true, '#1e293b', $al, $cw - 4);
            $cx += $cw;
        }
        $pdf->y -= 22;

        foreach ($items as $idx => $item) {
            $pdf->checkPageBreak(26);
            $desc = (string) ($item['description'] ?? '');
            if (!empty($item['hsn_sac_code'])) {
                $desc .= ' [HSN: ' . $item['hsn_sac_code'] . ']';
            }
            $rowVals = [
                (string) ($idx + 1),
                substr($desc, 0, 46),
                number_format((float) ($item['quantity'] ?? 1), 2),
                Money::norm($item['unit_price'] ?? 0),
                number_format((float) ($item['tax_rate'] ?? 0), 1) . '%',
                Money::norm($item['tax_amount'] ?? 0),
                Money::norm($item['line_total'] ?? 0),
            ];
            $cx = self::MARGIN + 4;
            foreach ($cols as $ci => [$label, $cw, $al]) {
                $pdf->text($cx, $pdf->y - 12, $rowVals[$ci], 8, false, '#0f172a', $al, $cw - 4);
                $cx += $cw;
            }
            $pdf->y -= 18;
            $pdf->line(self::MARGIN, $pdf->y, self::MARGIN + $w, $pdf->y, '#e2e8f0');
        }

        $pdf->y -= 16;
        $pdf->checkPageBreak(130);

        // Totals Block
        $tx = self::MARGIN + 315;
        $tw = $w - 315;
        $totalRows = [
            ['Subtotal', $sym . Money::norm($doc['subtotal'] ?? 0), false],
            ['Discount', '-' . $sym . Money::norm($doc['discount_amount'] ?? 0), false],
            ['Taxable Amount', $sym . Money::norm($doc['taxable_amount'] ?? 0), false],
        ];
        if (Money::isPositive($doc['cgst_amount'] ?? 0)) {
            $totalRows[] = ['CGST', $sym . Money::norm($doc['cgst_amount']), false];
        }
        if (Money::isPositive($doc['sgst_amount'] ?? 0)) {
            $totalRows[] = ['SGST', $sym . Money::norm($doc['sgst_amount']), false];
        }
        if (Money::isPositive($doc['igst_amount'] ?? 0)) {
            $totalRows[] = ['IGST', $sym . Money::norm($doc['igst_amount']), false];
        }
        if (!Money::isPositive($doc['cgst_amount'] ?? 0) && !Money::isPositive($doc['igst_amount'] ?? 0)) {
            $totalRows[] = ['Tax Total', $sym . Money::norm($doc['tax_amount'] ?? 0), false];
        }
        foreach ($totalRows as [$lbl, $val, $bold]) {
            $pdf->text($tx, $pdf->y, $lbl, 9, $bold, '#475569');
            $pdf->text($tx + 100, $pdf->y, $val, 9, $bold, '#0f172a', 'R', $tw - 104);
            $pdf->y -= 14;
        }
        $pdf->rect($tx - 4, $pdf->y - 16, $tw + 4, 22, '#0f172a');
        $pdf->text($tx + 4, $pdf->y - 9, 'GRAND TOTAL', 9.5, true, '#ffffff');
        $pdf->text($tx + 95, $pdf->y - 9, $sym . Money::norm($doc['grand_total'] ?? 0), 10, true, '#ffffff', 'R', $tw - 100);
        $pdf->y -= 28;

        if (isset($doc['paid_amount'])) {
            $pdf->text($tx, $pdf->y, 'Paid Amount', 9, false, '#047857');
            $pdf->text($tx + 100, $pdf->y, $sym . Money::norm($doc['paid_amount']), 9, true, '#047857', 'R', $tw - 104);
            $pdf->y -= 14;
            $pdf->text($tx, $pdf->y, 'Balance Due', 9.5, true, '#b91c1c');
            $pdf->text($tx + 100, $pdf->y, $sym . Money::norm($doc['outstanding_amount'] ?? 0), 9.5, true, '#b91c1c', 'R', $tw - 104);
            $pdf->y -= 18;
        }

        if (!empty($doc['notes'])) {
            $pdf->y = min($pdf->y, self::PAGE_H - 380);
            $pdf->text(self::MARGIN, $pdf->y, 'NOTES', 8, true, '#64748b');
            $pdf->y -= 12;
            foreach (explode("\n", wordwrap((string) $doc['notes'], 95, "\n", true)) as $nl) {
                $pdf->checkPageBreak(14);
                $pdf->text(self::MARGIN, $pdf->y, $nl, 8.5, false, '#334155');
                $pdf->y -= 11;
            }
        }
        if (!empty($doc['terms'])) {
            $pdf->y -= 8;
            $pdf->text(self::MARGIN, $pdf->y, 'TERMS & CONDITIONS', 8, true, '#64748b');
            $pdf->y -= 12;
            foreach (explode("\n", wordwrap((string) $doc['terms'], 95, "\n", true)) as $tl) {
                $pdf->checkPageBreak(14);
                $pdf->text(self::MARGIN, $pdf->y, $tl, 8.5, false, '#475569');
                $pdf->y -= 11;
            }
        }

        // Footer
        $pdf->line(self::MARGIN, 44, self::MARGIN + $w, 44, '#cbd5e1');
        $pdf->text(self::MARGIN, 32, 'Generated by LedgerCore ERP — Double-Entry Accounting Management', 7.5, false, '#64748b');
        $pdf->text(self::MARGIN + 320, 32, 'Printed: ' . date('d M Y H:i'), 7.5, false, '#64748b', 'R', $w - 320);

        return $pdf->output();
    }

    public static function reportPdf(string $title, array $company, string $subtitle, array $headers, array $rows, array $totals = []): string
    {
        $pdf = new self();
        $pdf->newPage();
        $w = self::PAGE_W - (self::MARGIN * 2);

        $pdf->rect(self::MARGIN, $pdf->y - 46, $w, 46, '#0f172a');
        $pdf->text(self::MARGIN + 14, $pdf->y - 20, (string) ($company['name'] ?? 'LedgerCore ERP'), 12, true, '#ffffff');
        $pdf->text(self::MARGIN + 14, $pdf->y - 35, $title, 10, true, '#93c5fd');
        $pdf->text(self::MARGIN + 250, $pdf->y - 35, $subtitle, 8.5, false, '#e2e8f0', 'R', $w - 264);
        $pdf->y -= 62;

        $colCount = max(1, count($headers));
        $colW = $w / $colCount;

        $drawHeader = static function () use ($pdf, $headers, $colW, $w) {
            $pdf->rect(self::MARGIN, $pdf->y - 18, $w, 18, '#e2e8f0');
            $cx = self::MARGIN + 4;
            foreach ($headers as $h) {
                $pdf->text($cx, $pdf->y - 12, substr((string) $h, 0, 22), 7.5, true, '#0f172a', 'L', $colW - 6);
                $cx += $colW;
            }
            $pdf->y -= 20;
        };

        $drawHeader();
        foreach ($rows as $row) {
            if ($pdf->y < 66) {
                $pdf->newPage();
                $drawHeader();
            }
            $cx = self::MARGIN + 4;
            foreach (array_values($row) as $cell) {
                $pdf->text($cx, $pdf->y - 11, substr((string) ($cell ?? ''), 0, 26), 7.5, false, '#334155', 'L', $colW - 6);
                $cx += $colW;
            }
            $pdf->y -= 16;
            $pdf->line(self::MARGIN, $pdf->y, self::MARGIN + $w, $pdf->y, '#f1f5f9');
        }

        if ($totals) {
            $pdf->y -= 4;
            $pdf->rect(self::MARGIN, $pdf->y - 18, $w, 18, '#f8fafc', '#94a3b8');
            $cx = self::MARGIN + 4;
            foreach (array_values($totals) as $cell) {
                $pdf->text($cx, $pdf->y - 12, (string) $cell, 8, true, '#0f172a', 'L', $colW - 6);
                $cx += $colW;
            }
        }

        $pdf->line(self::MARGIN, 44, self::MARGIN + $w, 44, '#cbd5e1');
        $pdf->text(self::MARGIN, 32, 'Generated from posted double-entry ledger — LedgerCore ERP', 7.5, false, '#64748b');
        $pdf->text(self::MARGIN + 320, 32, date('d M Y H:i'), 7.5, false, '#64748b', 'R', $w - 320);
        return $pdf->output();
    }

    private static function rgb(string $hex): array
    {
        $h = ltrim($hex, '#');
        return [
            hexdec(substr($h, 0, 2)) / 255.0,
            hexdec(substr($h, 2, 2)) / 255.0,
            hexdec(substr($h, 4, 2)) / 255.0,
        ];
    }

    private static function sanitize(string $text): string
    {
        $t = str_replace(['₹', '–', '—', '’', '‘', '“', '”'], ['INR ', '-', '-', "'", "'", '"', '"'], $text);
        return preg_replace('/[^\x20-\x7E]/', '', $t) ?? '';
    }
}
