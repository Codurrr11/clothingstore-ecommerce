<?php
/**
 * Storefront page output: strips source indentation and gzips the HTML.
 * The templates are deeply indented, which was about half of every page.
 * Leading whitespace on a line never changes how HTML renders; the blocks
 * where it can matter are left exactly as they are.
 */

function rk_html_compact($html) {
    $parts = preg_split('~(<(?:pre|textarea|script|style)\b[^>]*>.*?</(?:pre|textarea|script|style)>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) return $html;

    foreach ($parts as $i => $part) {
        if ($i % 2 === 0) $parts[$i] = preg_replace('/\r?\n\s+/', "\n", $part) ?? $part;
    }
    return implode('', $parts);
}

function rk_html_output_start() {
    static $started = false;
    if ($started || headers_sent()) return;
    $started = true;

    // Skip gzip where the server or PHP already compresses the response
    if (extension_loaded('zlib') && !ini_get('zlib.output_compression')) ob_start('ob_gzhandler');
    ob_start('rk_html_compact');
}
