<?php

if (! function_exists('rupiah')) {
    /** Format angka menjadi Rupiah, misalnya 25000 -> "Rp25.000". */
    function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((float) $amount, 0, ',', '.');
    }
}
