<?php

if (! function_exists('format_amount')) {
    function format_amount($amount, $decimals = 2)
    {
        return \App\Helpers\MoneyFormatter::format($amount, $decimals);
    }
}

if (! function_exists('format_indian_number')) {
    /**
     * Indian digit grouping (e.g. 1250000 => "12,50,000", 1250000.5 => "12,50,000.50").
     * Pure string math: no DB access, safe to call from any view.
     */
    function format_indian_number($amount, int $decimals = 2): string
    {
        if ($amount === null || $amount === '') {
            return number_format(0, $decimals, '.', '');
        }

        $n = round((float) $amount, $decimals);
        $negative = $n < 0;
        $fixed = number_format(abs($n), $decimals, '.', '');
        $parts = explode('.', $fixed, 2);
        $int = $parts[0];
        $dec = $parts[1] ?? '';

        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }

        return ($negative ? '-' : '').$int.($decimals > 0 ? '.'.$dec : '');
    }
}

if (! function_exists('format_smart_number')) {
    /**
     * Format a number without trailing .00; keep 2 decimals when a fraction exists.
     * Examples: 40000 => "40,000", 40000.5 => "40,000.50"
     */
    function format_smart_number($amount, int $decimals = 2, bool $thousandsSeparator = true): string
    {
        if ($amount === null || $amount === '') {
            return '0';
        }

        $n = round((float) $amount, $decimals);
        $sep = $thousandsSeparator ? ',' : '';

        if (abs($n - round($n)) < 0.0000001) {
            return number_format(round($n), 0, '.', $sep);
        }

        return number_format($n, $decimals, '.', $sep);
    }
}

if (! function_exists('format_smart_money')) {
    /**
     * Currency display without trailing .00 (default ₹).
     */
    function format_smart_money($amount, string $symbol = '₹'): string
    {
        $symbol = trim($symbol);
        if ($symbol === '') {
            $symbol = '₹';
        }

        return $symbol . format_smart_number($amount);
    }
}

if (! function_exists('format_email_money')) {
    /**
     * Email-safe money formatting.
     * Arabic / RTL currency glyphs (e.g. د.إ) often corrupt in Gmail/Outlook,
     * so prefer an ASCII currency code when the symbol is not email-safe.
     */
    function format_email_money($amount, ?string $symbol = null, ?string $code = null): string
    {
        $symbol = trim((string) $symbol);
        $code = strtoupper(trim((string) $code));
        $number = format_smart_number($amount);

        $symbolIsUnsafe = $symbol === ''
            || preg_match('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}]/u', $symbol);

        if ($symbolIsUnsafe) {
            $prefix = $code !== '' ? $code : 'INR';

            return $prefix . ' ' . $number;
        }

        return $symbol . $number;
    }
}
