<?php

if (! function_exists('money')) {
    function money($amount, int $decimals = 2): string
    {
        return config('garage.currency').' '.number_format((float) $amount, $decimals);
    }
}

if (! function_exists('km')) {
    function km($value): string
    {
        return $value === null ? '—' : number_format((int) $value).' km';
    }
}
