<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/admin/includes/db.php';
require_once __DIR__ . '/whatsapp.php';

$pdo = get_db_connection();
if (!$pdo) throw new RuntimeException('Store database is unavailable.');
$config = rk_wa_config($pdo);
if (in_array('--check', $argv, true)) {
    echo $config['enabled'] && rk_wa_phone($config['sender']) && $config['token'] && rk_cf_decrypt($config['token']) !== '' && function_exists('curl_init')
        ? "Sender and encrypted token configured. No messages sent.\n" : "WhatsApp delivery disabled.\n";
    exit;
}
if (!$config['enabled'] || !$config['token']) exit;
if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is required for WhatsApp delivery.');
$dryRun = in_array('--dry-run', $argv, true);
$lock = 'rk-wa-' . sha1((string)$pdo->query('SELECT DATABASE()')->fetchColumn());
$acquire = $pdo->prepare('SELECT GET_LOCK(?,0)');
$acquire->execute([$lock]);
if ((int)$acquire->fetchColumn() !== 1) exit;

try {
    if (!$dryRun) {
        $pdo->exec("UPDATE rk_whatsapp_outbox SET status='uncertain' WHERE status='sending'");
        $pdo->exec("DELETE FROM rk_whatsapp_outbox WHERE created_at < NOW() - INTERVAL 30 DAY AND status <> 'queued'");
    }
    $pdo->beginTransaction();
    $reminders = $pdo->query("SELECT w.customer_id,c.phone FROM rk_whatsapp_wishlist w
        JOIN customers c ON c.id=w.customer_id
        WHERE w.opted_in=1 AND c.status='active' AND c.phone<>''
          AND (w.last_queued_at IS NULL OR w.last_queued_at <= NOW() - INTERVAL 3 DAY)
          AND NOT EXISTS (SELECT 1 FROM rk_whatsapp_outbox q WHERE q.customer_id=w.customer_id AND q.event='wishlist' AND q.status='queued')
          AND EXISTS (SELECT 1 FROM customer_wishlist s JOIN products p ON p.id=s.product_id
                      WHERE s.customer_id=w.customer_id AND p.stock_status='in_stock'
                        AND (p.track_inventory=0 OR p.stock_quantity IS NULL OR p.stock_quantity>0))
        ORDER BY w.last_queued_at,w.customer_id LIMIT 100 FOR UPDATE");
    $queue = $pdo->prepare("INSERT INTO rk_whatsapp_outbox(event,customer_id,phone) VALUES ('wishlist',?,?)");
    $touch = $pdo->prepare('UPDATE rk_whatsapp_wishlist SET last_queued_at=NOW() WHERE customer_id=?');
    $due = $reminders->fetchAll(PDO::FETCH_ASSOC);
    foreach ($due as $reminder) {
        $queue->execute([$reminder['customer_id'], $reminder['phone']]);
        $touch->execute([$reminder['customer_id']]);
    }
    if ($dryRun) {
        $pdo->rollBack();
        echo 'Wishlist reminders due: ' . count($due) . ". No messages sent.\n";
        exit;
    }
    $pdo->commit();

    $wishlist = $pdo->prepare("SELECT p.title,p.price,p.sale_price,p.track_inventory,p.stock_quantity,c.phone
        FROM rk_whatsapp_wishlist w JOIN customers c ON c.id=w.customer_id
        JOIN customer_wishlist s ON s.customer_id=w.customer_id JOIN products p ON p.id=s.product_id
        WHERE w.customer_id=? AND w.opted_in=1 AND c.status='active' AND p.stock_status='in_stock'
          AND (p.track_inventory=0 OR p.stock_quantity IS NULL OR p.stock_quantity>0)
        ORDER BY s.id DESC LIMIT 3");
    $status = $pdo->prepare('UPDATE rk_whatsapp_outbox SET status=?,phone=IF(?=1,\'\',phone) WHERE id=?');
    $rows = $pdo->query("SELECT * FROM rk_whatsapp_outbox WHERE status='queued' ORDER BY id LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $config = rk_wa_config($pdo);
        if (!(int)$config['enabled']) break;
        $token = rk_cf_decrypt($config['token']);
        $sender = rk_wa_phone($config['sender']);
        if ($token === '' || $sender === null) {
            error_log('WhatsApp delivery paused: check the sender and API token in Admin Settings.');
            break;
        }
        if ($row['event'] === 'wishlist') {
            $wishlist->execute([$row['customer_id']]);
            $items = $wishlist->fetchAll(PDO::FETCH_ASSOC);
            if (!$items) {
                $status->execute(['skipped', 1, $row['id']]);
                continue;
            }
            $row['phone'] = $items[0]['phone'];
            $row['reference'] = implode(' · ', array_map(static function ($item) {
                $sale = (float)$item['sale_price'];
                $price = (float)$item['price'];
                $offer = $sale > 0 && $sale < $price ? ' · now ₹' . rk_wallet_money((int)round($sale * 100)) : '';
                $low = $item['track_inventory'] && $item['stock_quantity'] !== null && (int)$item['stock_quantity'] <= 3
                    ? ' · only ' . (int)$item['stock_quantity'] . ' left' : '';
                return mb_substr($item['title'], 0, 85) . $offer . $low;
            }, $items)) . '.';
        }
        $recipient = rk_wa_phone($row['phone']);
        if (!$recipient || $recipient === $sender) {
            $status->execute(['skipped', 1, $row['id']]);
            continue;
        }
        $payload = [
            'messageType' => 'text',
            'requestType' => 'GET',
            'token' => $token,
            'from' => $sender,
            'to' => $recipient,
            'text' => rk_wa_text($row),
        ];
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $status->execute(['sending', 0, $row['id']]);
        $curl = curl_init(RK_WA_ENDPOINT);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $token,
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $response = curl_exec($curl);
        $http = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        $curlErrorCode = curl_errno($curl);
        curl_close($curl);
        if ($curlError !== '') {
            error_log(sprintf('WhatsApp outbox %d: cURL error %d (HTTP %d).', $row['id'], $curlErrorCode, $http));
        }
        $reply = is_string($response) ? json_decode($response, true) : null;
        $sent = $http >= 200 && $http < 300 && ($reply['success'] ?? null) === true;
        $rejected = ($reply['success'] ?? null) === false || ($http >= 400 && $http < 500);
        $status->execute([$sent ? 'sent' : ($rejected ? 'failed' : 'uncertain'), 1, $row['id']]);
        if (!$sent && $curlError === '') {
            error_log(sprintf('WhatsApp outbox %d: gateway did not confirm acceptance (HTTP %d).', $row['id'], $http));
        }
        if (in_array($http, [401, 403, 429], true)) break;
    }
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
    $release->execute([$lock]);
}
