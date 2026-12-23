<?php

if (! function_exists('money')) {
    /** Format an amount; drops ".00" for whole numbers, keeps paise otherwise (1,250 / 1,250.50). */
    function money($value): string
    {
        $value = round((float) $value, 2);
        return number_format($value, fmod($value, 1) == 0.0 ? 0 : 2);
    }
}
