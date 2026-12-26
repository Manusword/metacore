<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('ind_money_format')) {
    /**
     * Formats a number to Indian Currency System (Lakhs/Crores grouping)
     * e.g., 1234567.89 -> 12,34,567.89
     *
     * @param float $amount
     * @param bool $with_symbol
     * @return string
     */
    function ind_money_format($amount, $with_symbol = false) {
        $is_negative = false;
        if ($amount < 0) {
            $is_negative = true;
            $amount = abs($amount);
        }
        
        // Round to 2 decimal places
        $amount = round($amount, 2);
        
        // Split into integer and decimal parts
        $parts = explode('.', $amount);
        $num = $parts[0];
        $decimal = isset($parts[1]) ? $parts[1] : '00';
        if (strlen($decimal) == 1) {
            $decimal .= '0';
        }

        // Format integer part according to Indian numbering system
        $last_three = substr($num, -3);
        $rest = substr($num, 0, -3);
        if ($rest != '') {
            $rest = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $rest);
            $formatted_num = $rest . ',' . $last_three;
        } else {
            $formatted_num = $last_three;
        }

        $result = $formatted_num . '.' . $decimal;
        if ($is_negative) {
            $result = '-' . $result;
        }
        
        if ($with_symbol) {
            return '₹' . $result;
        }
        return $result;
    }
}

if (!function_exists('ind_num')) {
    /**
     * Format any number using the Indian numbering system (Lakhs/Crores grouping).
     * Examples:
     *   ind_num(11015000)       -> "1,10,15,000"
     *   ind_num(567344, 2)      -> "5,67,344.00"
     *   ind_num(-1234567.5, 2)  -> "-12,34,567.50"
     *
     * @param float|int|string $number
     * @param int $decimals
     * @return string
     */
    function ind_num($number, $decimals = 0) {
        $n = (float)$number;
        $neg = ($n < 0);
        if ($neg) $n = abs($n);
        $dec = max(0, (int)$decimals);
        $formatted = number_format($n, $dec, '.', '');
        $parts = explode('.', $formatted);
        $intPart = $parts[0];
        $decPart = isset($parts[1]) ? $parts[1] : '';

        if (strlen($intPart) > 3) {
            $lastThree = substr($intPart, -3);
            $rest = substr($intPart, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $intPart = $rest . ',' . $lastThree;
        }

        $out = ($dec > 0) ? ($intPart . '.' . $decPart) : $intPart;
        return $neg ? ('-' . $out) : $out;
    }
}
