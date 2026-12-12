<?php
if (! function_exists('format_rupiah')) {
    function format_rupiah($angka, $prefix = 'Rp ')
    {
        $angka = (float) $angka ?: 0;
        return $prefix . number_format($angka, 0, ',', '.');
    }
}

if (! function_exists('format_quantity')) {
    function format_quantity($quantity): string
    {
        $formatted = number_format((float) $quantity, 3, '.', '');
        [$integer, $fraction] = array_pad(explode('.', $formatted, 2), 2, '');
        $fraction = rtrim($fraction, '0');

        return number_format((float) $integer, 0, ',', '.')
            . ($fraction !== '' ? ',' . $fraction : '');
    }
}

if (! function_exists('format_quantity_input')) {
    function format_quantity_input($quantity): string
    {
        return rtrim(rtrim(number_format((float) $quantity, 3, '.', ''), '0'), '.') ?: '0';
    }
}
