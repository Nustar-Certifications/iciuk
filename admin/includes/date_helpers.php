<?php

/**
 * Site-wide date display and input parsing (dd/mm/yyyy).
 */

if (!function_exists('icv_format_date')) {
    function icv_format_date($date, $empty = '-')
    {
        if ($date === null || $date === '' || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return $empty;
        }

        $ts = strtotime((string) $date);
        if ($ts === false) {
            return $empty;
        }

        return date('d/m/Y', $ts);
    }
}

if (!function_exists('icv_format_datetime')) {
    function icv_format_datetime($datetime, $empty = '-')
    {
        if ($datetime === null || $datetime === '' || $datetime === '0000-00-00' || $datetime === '0000-00-00 00:00:00') {
            return $empty;
        }

        $ts = strtotime((string) $datetime);
        if ($ts === false) {
            return $empty;
        }

        return date('d/m/Y H:i', $ts);
    }
}

if (!function_exists('icv_parse_date_input')) {
    /**
     * Parse user/admin input (dd/mm/yyyy, dd-mm-yyyy, yyyy-mm-dd) to Y-m-d for DB.
     */
    function icv_parse_date_input($value)
    {
        if ($value === null) {
            return '';
        }

        $raw = trim((string) $value);
        if ($raw === '' || strtolower($raw) === 'null' || $raw === '-') {
            return '';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            $parts = explode('-', $raw);
            if (checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
                return $raw;
            }
            return '';
        }

        $normalized = str_replace(['.', '\\'], ['/', '/'], $raw);
        $formats = [
            'd/m/Y', 'd-m-Y', 'd/m/y', 'd-m-y',
            'j/n/Y', 'j-n-Y', 'j/n/y', 'j-n-y',
        ];

        foreach ($formats as $format) {
            $dt = DateTime::createFromFormat('!' . $format, $normalized);
            if ($dt instanceof DateTime) {
                $errors = DateTime::getLastErrors();
                if (empty($errors['warning_count']) && empty($errors['error_count'])) {
                    $year = (int) $dt->format('Y');
                    if ($year >= 1990 && $year <= 2100) {
                        return $dt->format('Y-m-d');
                    }
                }
            }
        }

        $timestamp = strtotime($raw);
        if ($timestamp !== false) {
            $year = (int) date('Y', $timestamp);
            if ($year >= 1990 && $year <= 2100) {
                return date('Y-m-d', $timestamp);
            }
        }

        return '';
    }
}
