<?php

// FPDF 1.8 still checks this function, which was removed in PHP 8.
if (!function_exists('get_magic_quotes_runtime')) {
    function get_magic_quotes_runtime(): bool
    {
        return false;
    }
}
