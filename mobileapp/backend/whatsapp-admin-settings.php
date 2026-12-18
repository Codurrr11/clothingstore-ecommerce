<?php
if (!function_exists('rk_admin_is_super') || !rk_admin_is_super()) { http_response_code(403); exit; }
require_once __DIR__ . '/whatsapp.php';

if (($_POST['action'] ?? '') === 'save_whatsapp') {
    if (!is_string($_POST['csrf_token'] ?? null) || !verify_csrf_token($_POST['csrf_token'])) {
        http_response_code(403);
        exit;
    }
    try {
        rk_wa_save($pdo, trim($_POST['sender'] ?? ''), trim($_POST['wa_api_token'] ?? ''), isset($_POST['enabled']));
        $_SESSION['wa_notice'] = 'WhatsApp settings saved.';
    } catch (InvalidArgumentException $error) {
        $_SESSION['wa_notice'] = $error->getMessage();
    } catch (Throwable $error) {
        $_SESSION['wa_notice'] = 'WhatsApp settings could not be saved.';
    }
    header('Location: settings?tab=whatsapp-notifications#whatsapp-notifications', true, 303);
    exit;
}

try {
    $waConfig = rk_wa_config($pdo);
    $waCounts = $pdo->query('SELECT status, COUNT(*) FROM rk_whatsapp_outbox GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $error) {
    $waConfig = null;
}
?>
<section class="admin-settings-panel<?= $active_tab === 'whatsapp-notifications' ? ' is-active' : '' ?>" id="whatsapp-notifications" aria-labelledby="waSettingsTitle">
    <header class="admin-panel-head">
        <div class="admin-panel-title-wrap">
            <h2 class="admin-panel-title" id="waSettingsTitle">WhatsApp notifications</h2>
            <p class="admin-panel-desc">The notification worker uses the sender and API token saved here. Save a new token here whenever you rotate it. Wishlist reminders are sent every three days to customers who enable them.</p>
        </div>
    </header>
    <div class="admin-meta-ai__form">
        <div>
            <h3 class="admin-panel-title">Reconnect WhatsApp</h3>
            <p class="admin-panel-desc">Open WhatsApp Devices and select Add Device. On your phone, open WhatsApp → Linked devices → Link a device and scan the QR code.</p>
        </div>
        <a class="admin-btn admin-btn--secondary"
           href="https://wa.shineing.digital/user?page=wa-qr-connect"
           target="_blank" rel="noopener noreferrer">
            <i class="bi bi-qr-code-scan" aria-hidden="true"></i> Open QR reconnect
        </a>
    </div>
    <?php if (isset($_SESSION['wa_notice'])): ?>
        <p role="status"><?= htmlspecialchars($_SESSION['wa_notice']) ?></p>
        <?php unset($_SESSION['wa_notice']); ?>
    <?php endif; ?>
    <?php if ($waConfig === null): ?>
        <p>Run the WhatsApp database setup to enable these settings.</p>
    <?php else: ?>
        <p class="admin-panel-desc">Queued <?= (int)($waCounts['queued'] ?? 0) ?> · Sent <?= (int)($waCounts['sent'] ?? 0) ?> · Failed or unconfirmed <?= (int)($waCounts['failed'] ?? 0) + (int)($waCounts['uncertain'] ?? 0) ?></p>
        <form method="post" action="settings?tab=whatsapp-notifications" class="admin-meta-ai__form" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
            <input type="hidden" name="action" value="save_whatsapp">
            <div class="admin-form-group">
                <label class="admin-form-label" for="waSender">Connected sender number</label>
                <input class="admin-input-control" id="waSender" name="sender" type="tel" value="<?= htmlspecialchars($waConfig['sender']) ?>" required>
            </div>
            <div class="admin-form-group">
                <label class="admin-form-label" for="waApiToken">API token</label>
                <input class="admin-input-control" id="waApiToken" name="wa_api_token" type="password" maxlength="1024" autocomplete="new-password" placeholder="<?= $waConfig['token'] ? 'Token saved. Leave blank to keep it.' : 'Paste your API token' ?>">
            </div>
            <label><input type="checkbox" name="enabled" value="1" <?= $waConfig['enabled'] ? 'checked' : '' ?>> Enable WhatsApp notifications</label>
            <button type="submit" class="admin-btn admin-btn--primary">Save WhatsApp settings</button>
        </form>
    <?php endif; ?>
</section>
