<?php
/**
 * RK ADMIN — GST INVOICE & DELIVERY SLIP HELPERS
 *
 * Seller settings, invoice numbering, GST split (CGST+SGST within the
 * seller's state, IGST across states), amounts in words and a Code 128
 * barcode for the delivery slip.
 */

require_once __DIR__ . '/db.php';

/** GST state codes (first two digits of a GSTIN), keyed by state name. */
function rk_gst_states() {
    return [
        'Jammu and Kashmir' => '01', 'Himachal Pradesh' => '02', 'Punjab' => '03',
        'Chandigarh' => '04', 'Uttarakhand' => '05', 'Haryana' => '06', 'Delhi' => '07',
        'Rajasthan' => '08', 'Uttar Pradesh' => '09', 'Bihar' => '10', 'Sikkim' => '11',
        'Arunachal Pradesh' => '12', 'Nagaland' => '13', 'Manipur' => '14', 'Mizoram' => '15',
        'Tripura' => '16', 'Meghalaya' => '17', 'Assam' => '18', 'West Bengal' => '19',
        'Jharkhand' => '20', 'Odisha' => '21', 'Chhattisgarh' => '22', 'Madhya Pradesh' => '23',
        'Gujarat' => '24', 'Dadra and Nagar Haveli and Daman and Diu' => '26',
        'Maharashtra' => '27', 'Karnataka' => '29', 'Goa' => '30', 'Lakshadweep' => '31',
        'Kerala' => '32', 'Tamil Nadu' => '33', 'Puducherry' => '34',
        'Andaman and Nicobar Islands' => '35', 'Telangana' => '36', 'Andhra Pradesh' => '37',
        'Ladakh' => '38',
    ];
}

/** Match a typed state name ("UP", "Tamilnadu", "J&K") to [official name, code], or null. */
function rk_gst_state($name) {
    $norm = function ($s) {
        $s = strtolower(str_replace('&', 'and', (string)$s));
        return preg_replace('/[^a-z]/', '', $s);
    };
    $aliases = [
        'up' => 'Uttar Pradesh', 'mp' => 'Madhya Pradesh', 'ap' => 'Andhra Pradesh',
        'tn' => 'Tamil Nadu', 'wb' => 'West Bengal', 'jandk' => 'Jammu and Kashmir',
        'jk' => 'Jammu and Kashmir', 'newdelhi' => 'Delhi', 'ncr' => 'Delhi', 'orissa' => 'Odisha',
        'pondicherry' => 'Puducherry', 'uttaranchal' => 'Uttarakhand', 'mh' => 'Maharashtra',
        'ka' => 'Karnataka', 'ts' => 'Telangana', 'rj' => 'Rajasthan', 'gj' => 'Gujarat',
    ];
    $key = $norm($name);
    if ($key === '') {
        return null;
    }
    if (isset($aliases[$key])) {
        $key = $norm($aliases[$key]);
    }
    foreach (rk_gst_states() as $state => $code) {
        if ($norm($state) === $key) {
            return [$state, $code];
        }
    }
    return null;
}

function rk_get_invoice_settings($pdo) {
    $row = $pdo->query("SELECT * FROM `invoice_settings` WHERE `id` = 1")->fetch(PDO::FETCH_ASSOC);
    return $row ?: [];
}

/** Indian financial year label for a date, e.g. 2026-10-31 -> "26-27". */
function rk_financial_year($date) {
    $ts = strtotime($date);
    $y  = (int)date('Y', $ts);
    $start = ((int)date('n', $ts) >= 4) ? $y : $y - 1;
    return sprintf('%02d-%02d', $start % 100, ($start + 1) % 100);
}

function rk_get_order_invoice($pdo, $order_id) {
    $stmt = $pdo->prepare("SELECT * FROM `order_invoices` WHERE `order_id` = :oid LIMIT 1");
    $stmt->execute([':oid' => (int)$order_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

/**
 * Issue the invoice for an order (or return the existing one). Numbers look
 * like RK/26-27/0001: prefix, financial year, then the next number in that
 * year, at most 16 characters as GST allows.
 */
function rk_create_order_invoice($pdo, $order_id, $admin_id = null) {
    $existing = rk_get_order_invoice($pdo, $order_id);
    if ($existing) {
        return $existing;
    }

    $settings = rk_get_invoice_settings($pdo);
    $prefix   = preg_replace('/[^A-Z0-9]/', '', strtoupper($settings['invoice_prefix'] ?? 'RK')) ?: 'RK';
    $today    = date('Y-m-d');
    $fy       = rk_financial_year($today);

    // Two admins clicking at once can race for the same number; the unique
    // key on (fy, seq) rejects the loser, who simply takes the next number.
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $next = (int)$pdo->query("SELECT COALESCE(MAX(`seq`), 0) + 1 FROM `order_invoices` WHERE `fy` = " . $pdo->quote($fy))->fetchColumn();
        $number = substr($prefix, 0, 6) . '/' . $fy . '/' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
        try {
            $pdo->prepare("
                INSERT INTO `order_invoices` (`order_id`, `invoice_number`, `fy`, `seq`, `invoice_date`, `seller_json`, `created_by`)
                VALUES (:oid, :num, :fy, :seq, :dt, :seller, :by)
            ")->execute([
                ':oid'    => (int)$order_id,
                ':num'    => $number,
                ':fy'     => $fy,
                ':seq'    => $next,
                ':dt'     => $today,
                ':seller' => json_encode($settings, JSON_UNESCAPED_UNICODE),
                ':by'     => $admin_id ? (int)$admin_id : null,
            ]);
            return rk_get_order_invoice($pdo, $order_id);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
            // Duplicate: either another admin issued this order's invoice
            // just now, or took this number. Re-check, then retry.
            $existing = rk_get_order_invoice($pdo, $order_id);
            if ($existing) {
                return $existing;
            }
        }
    }
    throw new RuntimeException('Could not allocate an invoice number. Please try again.');
}

/**
 * GST lines for an order. Prices in this store are before tax and GST is the
 * order's stored tax_amount. Each line uses the GST rate and HSN code saved
 * with it; older orders saved neither, so their rate is read back from the
 * order total and the HSN is the default. Paise are reconciled to the stored
 * total. Returns [lines, rate] where rate is null when lines differ in rate.
 */
function rk_invoice_lines($order, $items, $hsn_default) {
    // A coupon discount lowers the taxable value; GST was charged on what is left
    $subtotal   = (float)$order['subtotal'] - (float)($order['discount_amount'] ?? 0);
    $tax        = (float)$order['tax_amount'];
    $order_rate = $subtotal > 0 ? round($tax / $subtotal * 100, 2) : 0.0;

    $lines = [];
    $tax_sum = 0.0;
    foreach ($items as $i => $it) {
        $taxable  = round((float)$it['total_price'] - (float)($it['discount_amount'] ?? 0), 2);
        $gst      = isset($it['gst_percent']) && $it['gst_percent'] !== null ? (float)$it['gst_percent'] : $order_rate;
        $line_tax = round($taxable * $gst / 100, 2);
        $tax_sum += $line_tax;
        $lines[] = [
            'title'   => $it['product_title'],
            'sku'     => $it['product_sku'],
            'detail'  => trim(($it['color'] ?? '') . (($it['blouse'] ?? '') !== '' ? ' · Blouse: ' . $it['blouse'] : ''), ' ·'),
            'hsn'     => ($it['hsn_code'] ?? '') !== '' ? $it['hsn_code'] : $hsn_default,
            'gst'     => $gst,
            'qty'     => (int)$it['quantity'],
            'rate'    => (float)$it['unit_price'],
            'taxable' => $taxable,
            'tax'     => $line_tax,
        ];
    }
    // Put any rounding difference (a paisa or two) on the last line
    if ($lines) {
        $lines[count($lines) - 1]['tax'] = round($lines[count($lines) - 1]['tax'] + ($tax - $tax_sum), 2);
    }
    $rates = array_unique(array_column($lines, 'gst'));
    return [$lines, count($rates) <= 1 ? (float)($rates[0] ?? $order_rate) : null];
}

/** GST summary rows grouped by HSN code and rate, as printed on GST bills. */
function rk_invoice_hsn_rows(array $lines) {
    $rows = [];
    foreach ($lines as $l) {
        $key = $l['hsn'] . '|' . $l['gst'];
        if (!isset($rows[$key])) {
            $rows[$key] = ['hsn' => $l['hsn'], 'gst' => $l['gst'], 'taxable' => 0.0, 'tax' => 0.0];
        }
        $rows[$key]['taxable'] += $l['taxable'];
        $rows[$key]['tax']     += $l['tax'];
    }
    return array_values($rows);
}

/** 14488.95 -> "Fourteen Thousand Four Hundred Eighty-Eight Rupees and Ninety-Five Paise Only" */
function rk_amount_in_words($amount) {
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    $two = function ($n) use ($ones, $tens) {
        if ($n < 20) return $ones[$n];
        return $tens[intdiv($n, 10)] . ($n % 10 ? '-' . $ones[$n % 10] : '');
    };
    $three = function ($n) use ($two, $ones) {
        $out = [];
        if ($n >= 100) $out[] = $ones[intdiv($n, 100)] . ' Hundred';
        if ($n % 100) $out[] = $two($n % 100);
        return implode(' ', $out);
    };
    // Indian grouping: crore, lakh, thousand, hundred
    $words = function ($n) use ($two, $three) {
        if ($n === 0) return 'Zero';
        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand']] as [$div, $label]) {
            if ($n >= $div) {
                $chunk = intdiv($n, $div);
                $parts[] = ($chunk >= 100 ? $three($chunk) : $two($chunk)) . ' ' . $label;
                $n %= $div;
            }
        }
        if ($n) $parts[] = $three($n);
        return implode(' ', $parts);
    };

    $amount = round((float)$amount, 2);
    $rupees = (int)floor($amount);
    $paise  = (int)round(($amount - $rupees) * 100);
    $text = $words($rupees) . ' Rupees';
    if ($paise > 0) {
        $text .= ' and ' . $words($paise) . ' Paise';
    }
    return $text . ' Only';
}

function rk_money($n) {
    return number_format((float)$n, 2);
}

/**
 * Code 128 (set B) barcode as inline SVG, scannable by courier handhelds.
 * Covers printable ASCII, which is all an order number uses.
 */
function rk_code128_svg($text, $height = 56, $module = 2) {
    static $patterns = [
        '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213',
        '221312','231212','112232','122132','122231','113222','123122','123221','223211','221132',
        '221231','213212','223112','312131','311222','321122','321221','312212','322112','322211',
        '212123','212321','232121','111323','131123','131321','112313','132113','132311','211313',
        '231113','231311','112133','112331','132131','113123','113321','133121','313121','211331',
        '231131','213113','213311','213131','311123','311321','331121','312113','312311','332111',
        '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214',
        '112412','122114','122411','142112','142211','241211','221114','413111','241112','134111',
        '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141',
        '214121','412121','111143','111341','131141','114113','114311','411113','411311','113141',
        '114131','311141','411131','211412','211214','211232','2331112',
    ];
    $text = preg_replace('/[^\x20-\x7E]/', '', (string)$text);
    $codes = [104]; // Start B
    $sum = 104;
    foreach (str_split($text) as $i => $ch) {
        $v = ord($ch) - 32;
        $codes[] = $v;
        $sum += $v * ($i + 1);
    }
    $codes[] = $sum % 103; // checksum
    $codes[] = 106;        // stop

    $x = 10 * $module; // quiet zone
    $rects = '';
    foreach ($codes as $c) {
        foreach (str_split($patterns[$c]) as $k => $w) {
            $w = (int)$w * $module;
            if ($k % 2 === 0) {
                $rects .= '<rect x="' . $x . '" y="0" width="' . $w . '" height="' . $height . '"/>';
            }
            $x += $w;
        }
    }
    $width = $x + 10 * $module;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height . '" width="' . $width . '" height="' . $height
        . '" role="img" aria-label="Barcode ' . htmlspecialchars($text) . '" preserveAspectRatio="none"><rect width="100%" height="100%" fill="#fff"/><g fill="#000">' . $rects . '</g></svg>';
}
