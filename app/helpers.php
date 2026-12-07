<?php

if (! function_exists('inr')) {
    /**
     * Format a number with Indian digit grouping: 100000 => "1,00,000.00".
     */
    function inr($amount, int $decimals = 2): string
    {
        $n = round((float) $amount, $decimals);
        $negative = $n < 0;
        $parts = explode('.', number_format(abs($n), $decimals, '.', ''), 2);
        $int = $parts[0];

        if (strlen($int) > 3) {
            $int = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3)) . ',' . substr($int, -3);
        }

        return ($negative ? '-' : '') . $int . (isset($parts[1]) ? '.' . $parts[1] : '');
    }
}
