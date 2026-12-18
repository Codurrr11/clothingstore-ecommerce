<?php $cf_escape = static function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }; ?>
<section class="admin-form-card" id="cashfree-settings" style="margin:24px 0;scroll-margin-top:100px">
    <div class="admin-form-card__header"><div><h3 class="admin-form-card__title">Cashfree Payment Gateway</h3><p class="admin-form-card__subtitle">Accept UPI, cards and net banking through secure hosted checkout.</p></div></div>
    <div class="admin-form-card__body">
        <?php if (isset($_SESSION['cf_notice'])): ?><p role="status" style="padding:14px;background:#faf4e6;border:1px solid #dfc38d;border-radius:8px"><?= $cf_escape($_SESSION['cf_notice']) ?></p><?php unset($_SESSION['cf_notice']); endif; ?>
        <form method="post" action="site-branding#cashfree-settings" autocomplete="off">
            <input type="hidden" name="action" value="save_cashfree"><input type="hidden" name="csrf_token" value="<?= $cf_escape(get_csrf_token()) ?>">
            <p><label><input type="checkbox" name="cashfree_enabled" value="1" <?= $cf_settings['enabled'] ? 'checked' : '' ?>> Enable Cashfree online payments</label></p>
            <div class="admin-form-group"><label class="admin-form-label" for="cashfreeMode">Checkout environment</label><select class="admin-form-input" name="cashfree_mode" id="cashfreeMode"><option value="sandbox" <?= $cf_settings['mode'] === 'sandbox' ? 'selected' : '' ?>>Test / Sandbox</option><option value="production" <?= $cf_settings['mode'] === 'production' ? 'selected' : '' ?>>Live / Production</option></select></div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:24px">
            <?php foreach (['sandbox' => 'Test credentials', 'production' => 'Live credentials'] as $env => $label): ?>
            <fieldset style="border:1px solid #e7e0d6;padding:20px;border-radius:12px;min-width:0"><legend style="font-size:15px;width:auto;padding:0 6px"><?= $label ?></legend>
                <div class="admin-form-group"><label class="admin-form-label" for="<?= $env ?>App">App ID</label><input class="admin-form-input" id="<?= $env ?>App" name="<?= $env ?>_app_id" maxlength="255" value="<?= $cf_escape($cf_settings[$env . '_app_id']) ?>" autocomplete="off"></div>
                <div class="admin-form-group"><label class="admin-form-label" for="<?= $env ?>Secret">Secret Key</label><input class="admin-form-input" type="password" id="<?= $env ?>Secret" name="<?= $env ?>_secret" autocomplete="new-password" placeholder="<?= empty($cf_settings[$env . '_secret']) ? 'Enter secret key' : 'Key saved — leave blank to keep' ?>"><small>Encrypted when saved. Leave blank to keep the current key.</small></div>
            </fieldset><?php endforeach; ?></div>
            <p style="margin-top:20px">Webhook URL: <code><?= $cf_escape((defined('RK_SITE_URL') ? rtrim(RK_SITE_URL, '/') : 'https://your-domain.com') . '/cashfree-webhook') ?></code></p>
            <p>Use your public HTTPS website URL in <code>RK_SITE_URL</code> and whitelist that domain in Cashfree. Webhooks cannot reach localhost. Keep the previous environment’s credentials to verify its pending orders.</p>
            <button type="submit" class="admin-btn admin-btn--primary">Save Cashfree Settings</button>
        </form>
        <?php // Separate forms so a test never posts (or saves) the typed keys ?>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-top:20px;padding-top:16px;border-top:1px solid #e7e0d6">
            <span style="font-size:13px">Status: <strong><?= rk_cf_available($cf_settings) ? 'On — ' . ($cf_settings['mode'] === 'production' ? 'Live' : 'Test') . ' mode' : 'Off (customers see Cash on Delivery only)' ?></strong></span>
            <?php foreach (['sandbox' => 'Test', 'production' => 'Live'] as $env => $label): if (empty($cf_settings[$env . '_app_id']) || empty($cf_settings[$env . '_secret'])) continue; ?>
            <form method="post" action="site-branding#cashfree-settings" style="margin:0">
                <input type="hidden" name="action" value="test_cashfree"><input type="hidden" name="test_mode" value="<?= $env ?>"><input type="hidden" name="csrf_token" value="<?= $cf_escape(get_csrf_token()) ?>">
                <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Test <?= $label ?> keys</button>
            </form>
            <?php endforeach; ?>
        </div>
    </div>
</section>
