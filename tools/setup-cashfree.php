<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/admin/includes/db.php';
require_once dirname(__DIR__) . '/includes/cashfree.php';
$pdo = get_db_connection();
if (!$pdo) throw new RuntimeException('Database unavailable');
$path = dirname(__DIR__) . '/includes/cashfree-key.php';
if (!is_file($path)) {
    $file = fopen($path, 'x');
    if (!$file) throw new RuntimeException('Cannot create encryption key');
    fwrite($file, "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n");
    fclose($file);
    @chmod($path, 0600);
}
echo "Cashfree schema and encryption key ready. Gateway remains disabled until configured in Website Settings.\n";
