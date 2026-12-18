<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/admin/includes/db.php';
require_once __DIR__ . '/whatsapp.php';

$pdo = get_db_connection();
if (!$pdo) throw new RuntimeException('Store database is unavailable.');
$pdo->exec("CREATE TABLE IF NOT EXISTS rk_whatsapp_settings (
    id TINYINT PRIMARY KEY, sender VARCHAR(16) NOT NULL, token TEXT NOT NULL, enabled TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS rk_whatsapp_outbox (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, event VARCHAR(16) NOT NULL,
    customer_id INT UNSIGNED NULL, phone VARCHAR(32) NOT NULL, reference VARCHAR(255) NOT NULL DEFAULT '',
    amount_paise BIGINT NOT NULL DEFAULT 0, status VARCHAR(12) NOT NULL DEFAULT 'queued',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (status,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS rk_whatsapp_wishlist (
    customer_id INT UNSIGNED PRIMARY KEY, opted_in TINYINT NOT NULL DEFAULT 0, last_queued_at DATETIME NULL,
    FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB");

$enabled = "EXISTS (SELECT 1 FROM rk_whatsapp_settings WHERE id=1 AND enabled=1)";
$triggers = [
    'rk_wa_customer_new' => "AFTER INSERT ON customers FOR EACH ROW BEGIN
        IF NEW.status='active' AND NEW.phone<>'' AND $enabled THEN
            INSERT INTO rk_whatsapp_outbox(event,customer_id,phone) VALUES ('registered',NEW.id,NEW.phone);
        END IF;
    END",
    'rk_wa_customer_update' => "AFTER UPDATE ON customers FOR EACH ROW BEGIN
        IF NEW.status='active' AND COALESCE(NEW.phone,OLD.phone,'')<>'' AND $enabled THEN
            IF NOT (NEW.last_login <=> OLD.last_login) AND NEW.last_login IS NOT NULL THEN
                INSERT INTO rk_whatsapp_outbox(event,customer_id,phone) VALUES ('login',NEW.id,NEW.phone);
            END IF;
            IF NOT (NEW.password <=> OLD.password) THEN
                INSERT INTO rk_whatsapp_outbox(event,customer_id,phone) VALUES ('password',NEW.id,COALESCE(NULLIF(OLD.phone,''),NEW.phone));
            END IF;
            IF NOT (NEW.full_name <=> OLD.full_name AND NEW.email <=> OLD.email AND NEW.phone <=> OLD.phone AND NEW.gender <=> OLD.gender AND NEW.dob <=> OLD.dob AND NEW.preferred_weave <=> OLD.preferred_weave AND NEW.avatar <=> OLD.avatar) THEN
                INSERT INTO rk_whatsapp_outbox(event,customer_id,phone) VALUES ('profile',NEW.id,COALESCE(NULLIF(OLD.phone,''),NEW.phone));
            END IF;
        END IF;
    END",
    'rk_wa_order_new' => "AFTER INSERT ON orders FOR EACH ROW BEGIN
        IF NEW.customer_phone<>'' AND $enabled THEN
            INSERT INTO rk_whatsapp_outbox(event,customer_id,phone,reference) VALUES ('order',NEW.customer_id,NEW.customer_phone,NEW.order_number);
            IF NEW.payment_status='paid' THEN
                INSERT INTO rk_whatsapp_outbox(event,customer_id,phone,reference) VALUES ('payment',NEW.customer_id,NEW.customer_phone,NEW.order_number);
            END IF;
        END IF;
    END",
    'rk_wa_order_paid' => "AFTER UPDATE ON orders FOR EACH ROW BEGIN
        IF NEW.payment_status='paid' AND OLD.payment_status IN ('pending','failed') AND NEW.customer_phone<>'' AND $enabled THEN
            INSERT INTO rk_whatsapp_outbox(event,customer_id,phone,reference) VALUES ('payment',NEW.customer_id,NEW.customer_phone,NEW.order_number);
        END IF;
    END",
    'rk_wa_refund_complete' => "AFTER UPDATE ON order_refunds FOR EACH ROW BEGIN
        IF NEW.status='SUCCESS' AND OLD.status<>'SUCCESS' AND NEW.method<>'wallet' AND $enabled THEN
            INSERT INTO rk_whatsapp_outbox(event,customer_id,phone,reference,amount_paise)
                SELECT 'refund',customer_id,customer_phone,order_number,NEW.amount_paise FROM orders WHERE id=NEW.order_id AND customer_phone<>'';
        END IF;
    END",
    'rk_wa_wallet_return' => "AFTER INSERT ON wallet_ledger FOR EACH ROW BEGIN
        IF NEW.kind='order_refund' AND NEW.amount_paise>0 AND $enabled THEN
            INSERT INTO rk_whatsapp_outbox(event,customer_id,phone,amount_paise)
                SELECT 'wallet',id,phone,NEW.amount_paise FROM customers WHERE id=NEW.customer_id AND status='active' AND phone<>'';
        END IF;
    END",
];
foreach ($triggers as $name => $definition) $pdo->exec("CREATE TRIGGER IF NOT EXISTS $name $definition");

if (($argv[1] ?? '') === '--configure') {
    $token = trim(stream_get_contents(STDIN));
    rk_wa_save($pdo, $argv[2] ?? '', $token, true);
}
echo "WhatsApp storage and notification triggers are ready.\n";
