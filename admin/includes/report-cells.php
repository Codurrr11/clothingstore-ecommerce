<?php
/** A cell's displayed HTML, export value, and numeric alignment. */
function rk_cell($html, $value = null, $num = false) {
    return ['html'=>$html, 'value'=>$value === null ? trim(strip_tags($html)) : $value, 'num'=>$num];
}
function rk_money_cell($n) { return rk_cell('₹'.number_format((float)$n, 2), round((float)$n, 2), true); }
function rk_int_cell($n) { return rk_cell(number_format((int)$n), (int)$n, true); }
