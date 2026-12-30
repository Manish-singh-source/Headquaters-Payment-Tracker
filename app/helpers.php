<?php

if (! function_exists('money')) {
    /** Format an amount; drops ".00" for whole numbers, keeps paise otherwise (1,250 / 1,250.50). */
    function money($value): string
    {
        $value = round((float) $value, 2);
        [$whole, $paise] = explode('.', number_format(abs($value), 2, '.', ''));
        // Indian grouping: last three digits, then groups of two (1,00,000)
        $whole = preg_replace('/(?<=\d)(?=(\d\d)*\d{3}$)/', ',', $whole);

        return ($value < 0 ? '-' : '') . $whole . ($paise === '00' ? '' : ".$paise");
    }
}
