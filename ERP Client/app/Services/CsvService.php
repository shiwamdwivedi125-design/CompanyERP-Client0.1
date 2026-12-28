<?php

declare(strict_types=1);

namespace App\Services;

final class CsvService
{
    public static function generate(array $headers, array $rows): string
    {
        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, $headers);
        foreach ($rows as $row) {
            // Formula injection guard for Excel
            $safe = array_map(static function ($cell) {
                $s = (string) ($cell ?? '');
                if ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true) && !is_numeric($s)) {
                    return "'" . $s;
                }
                return $s;
            }, $row);
            fputcsv($fp, $safe);
        }
        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);
        return $csv;
    }

    /**
     * Parse bank statement CSV with flexible headers:
     * date, description, amount (or debit/credit), reference
     */
    public static function parseBankStatement(string $filePath): array
    {
        $fp = fopen($filePath, 'r');
        if (!$fp) {
            return [];
        }
        $headerRow = fgetcsv($fp);
        if (!$headerRow) {
            fclose($fp);
            return [];
        }
        $headers = array_map(static fn ($h) => strtolower(trim((string) $h)), $headerRow);
        $items = [];
        while (($row = fgetcsv($fp)) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $i => $key) {
                $assoc[$key] = trim((string) ($row[$i] ?? ''));
            }
            $dateRaw = $assoc['date'] ?? $assoc['txn_date'] ?? $assoc['transaction date'] ?? '';
            $ts = strtotime($dateRaw);
            if (!$ts) {
                continue;
            }
            $desc = $assoc['description'] ?? $assoc['narration'] ?? $assoc['particulars'] ?? 'Imported Transaction';
            $ref = $assoc['reference'] ?? $assoc['ref'] ?? $assoc['reference_number'] ?? '';

            $direction = 'in';
            $amount = 0.0;
            if (isset($assoc['debit']) || isset($assoc['credit'])) {
                $dr = (float) str_replace([',', '₹', '$', ' '], '', $assoc['debit'] ?? '0');
                $cr = (float) str_replace([',', '₹', '$', ' '], '', $assoc['credit'] ?? '0');
                if ($dr > 0) {
                    $direction = 'out';
                    $amount = $dr;
                } elseif ($cr > 0) {
                    $direction = 'in';
                    $amount = $cr;
                }
            } else {
                $amt = (float) str_replace([',', '₹', '$', ' '], '', $assoc['amount'] ?? '0');
                $direction = $amt < 0 ? 'out' : 'in';
                $amount = abs($amt);
            }

            if ($amount <= 0) {
                continue;
            }

            $items[] = [
                'txn_date'         => date('Y-m-d', $ts),
                'description'      => substr($desc, 0, 500),
                'reference_number' => substr($ref, 0, 120),
                'direction'        => $direction,
                'amount'           => number_format($amount, 2, '.', ''),
            ];
        }
        fclose($fp);
        return $items;
    }
}
