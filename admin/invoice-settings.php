<?php
/**
 * RK ADMIN — INVOICE & GST SETTINGS
 *
 * The seller details printed on every GST invoice and delivery slip: legal
 * name, GSTIN, address and state (which decides CGST+SGST vs IGST), default
 * HSN code and the invoice number prefix. Invoices already issued keep the
 * details they were issued with.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once __DIR__ . '/includes/invoice-helpers.php';

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

$errors  = [];
$success = '';
$s = rk_get_invoice_settings($pdo);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $in = [
        'legal_name'     => trim($_POST['legal_name'] ?? ''),
        'gstin'          => strtoupper(preg_replace('/\s+/', '', $_POST['gstin'] ?? '')),
        'pan'            => strtoupper(preg_replace('/\s+/', '', $_POST['pan'] ?? '')),
        'address_line'   => trim($_POST['address_line'] ?? ''),
        'city'           => trim($_POST['city'] ?? ''),
        'state'          => trim($_POST['state'] ?? ''),
        'pincode'        => trim($_POST['pincode'] ?? ''),
        'phone'          => trim($_POST['phone'] ?? ''),
        'email'          => trim($_POST['email'] ?? ''),
        'hsn_default'    => trim($_POST['hsn_default'] ?? ''),
        'invoice_prefix' => strtoupper(trim($_POST['invoice_prefix'] ?? '')),
        'declaration'    => trim($_POST['declaration'] ?? ''),
    ];
    $state = rk_gst_state($in['state']);

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security validation failed or session expired. Please refresh.';
    }
    if ($in['legal_name'] === '') $errors[] = 'Legal business name is required.';
    if ($in['address_line'] === '' || $in['city'] === '') $errors[] = 'Business address and city are required.';
    if (!$state) $errors[] = 'Please choose the state your business is registered in.';
    if (!preg_match('/^\d{6}$/', $in['pincode'])) $errors[] = 'PIN code must be 6 digits.';
    if ($in['gstin'] !== '') {
        if (!preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $in['gstin'])) {
            $errors[] = 'GSTIN format looks wrong. It is 15 characters, e.g. 09ABCDE1234F1Z5.';
        } elseif ($state && substr($in['gstin'], 0, 2) !== $state[1]) {
            $errors[] = 'GSTIN starts with ' . substr($in['gstin'], 0, 2) . ', but ' . $state[0] . ' is state code ' . $state[1] . '. Check the state or the GSTIN.';
        }
    }
    if ($in['pan'] !== '' && !preg_match('/^[A-Z]{5}\d{4}[A-Z]$/', $in['pan'])) $errors[] = 'PAN format looks wrong, e.g. ABCDE1234F.';
    if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (!preg_match('/^\d{4,8}$/', $in['hsn_default'])) $errors[] = 'HSN code must be 4 to 8 digits (5007 is woven silk).';
    if (!preg_match('/^[A-Z0-9]{1,6}$/', $in['invoice_prefix'])) $errors[] = 'Invoice prefix must be 1 to 6 letters or digits.';

    if (!$errors) {
        $in['state'] = $state[0];
        $pdo->prepare("
            UPDATE `invoice_settings` SET
                `legal_name` = :legal_name, `gstin` = :gstin, `pan` = :pan, `address_line` = :address_line,
                `city` = :city, `state` = :state, `pincode` = :pincode, `phone` = :phone, `email` = :email,
                `hsn_default` = :hsn_default, `invoice_prefix` = :invoice_prefix, `declaration` = :declaration
            WHERE `id` = 1
        ")->execute($in);
        $success = 'Invoice & GST details saved. New invoices will use them.';
        $s = rk_get_invoice_settings($pdo);
    } else {
        $s = array_merge($s, $in);
    }
}

$issued = (int)$pdo->query("SELECT COUNT(*) FROM `order_invoices`")->fetchColumn();

$admin_page  = 'invoice-settings';
$admin_title = 'Invoice & GST Settings';
$csrf_token  = get_csrf_token();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$v = function ($k) use ($s) { return htmlspecialchars((string)($s[$k] ?? '')); };
?>

<main class="admin-main">
    <div class="admin-content" style="max-width: 860px; margin: 0 auto;">

        <div class="admin-page-header" style="margin-bottom: 20px;">
            <div class="admin-page-header__left">
                <div class="admin-breadcrumb-strip">
                    <a href="./" class="admin-back-link"><i class="bi bi-house"></i> Dashboard</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <a href="orders" class="admin-back-link">Orders &amp; Management</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <span class="admin-breadcrumb-current">Invoice &amp; GST</span>
                </div>
                <h2 class="admin-page-header__title">Invoice &amp; GST Settings</h2>
                <p class="admin-page-header__subtitle">Seller details printed on GST invoices and delivery slips. <?php echo $issued; ?> invoice<?php echo $issued === 1 ? '' : 's'; ?> issued so far.</p>
            </div>
        </div>

        <?php if ($errors): ?>
            <div class="admin-form-alert admin-form-alert--error" role="alert">
                <div class="admin-form-alert__icon"><i class="bi bi-exclamation-circle-fill"></i></div>
                <div class="admin-form-alert__content">
                    <h4 class="admin-form-alert__title">Please fix the following</h4>
                    <ul style="margin: 6px 0 0; padding-left: 18px; font-size: 13px;">
                        <?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php elseif ($success): ?>
            <div class="admin-form-alert admin-form-alert--success" role="alert">
                <div class="admin-form-alert__icon"><i class="bi bi-check-circle-fill"></i></div>
                <div class="admin-form-alert__content"><h4 class="admin-form-alert__title"><?php echo htmlspecialchars($success); ?></h4></div>
            </div>
        <?php endif; ?>

        <?php if (($s['gstin'] ?? '') === ''): ?>
            <div class="admin-form-alert admin-form-alert--error" role="note" style="background: #fffbeb; border-color: #fcd34d; color: #92400e;">
                <div class="admin-form-alert__icon"><i class="bi bi-info-circle-fill"></i></div>
                <div class="admin-form-alert__content">
                    <h4 class="admin-form-alert__title">GSTIN not added yet</h4>
                    <p style="margin: 4px 0 0; font-size: 13px;">A tax invoice must show the seller's GSTIN. Add it below before issuing invoices.</p>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="invoice-settings" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

            <div class="admin-form-card" style="margin-bottom: 20px;">
                <div class="admin-form-card__header">
                    <h3 class="admin-form-card__title">Business &amp; GST Registration</h3>
                    <p class="admin-form-card__subtitle">Exactly as on your GST registration certificate</p>
                </div>
                <div class="admin-form-card__body">
                    <div class="admin-form-grid-2" style="margin-bottom: 16px;">
                        <div>
                            <label class="admin-form-label" for="legalName">Legal business name <span style="color:#ef4444;">*</span></label>
                            <input type="text" id="legalName" name="legal_name" class="admin-form-input" value="<?php echo $v('legal_name'); ?>" maxlength="150" required>
                        </div>
                        <div>
                            <label class="admin-form-label" for="gstin">GSTIN</label>
                            <input type="text" id="gstin" name="gstin" class="admin-form-input" value="<?php echo $v('gstin'); ?>" maxlength="15" placeholder="09ABCDE1234F1Z5" style="text-transform: uppercase; letter-spacing: 0.05em;">
                            <span class="admin-form-hint">15 characters; the first two digits are your state code.</span>
                        </div>
                    </div>
                    <div class="admin-form-grid-2">
                        <div>
                            <label class="admin-form-label" for="pan">PAN</label>
                            <input type="text" id="pan" name="pan" class="admin-form-input" value="<?php echo $v('pan'); ?>" maxlength="10" placeholder="ABCDE1234F" style="text-transform: uppercase;">
                        </div>
                        <div>
                            <label class="admin-form-label" for="state">State of registration <span style="color:#ef4444;">*</span></label>
                            <select id="state" name="state" class="admin-form-select" required>
                                <?php $cur = rk_gst_state($s['state'] ?? ''); foreach (rk_gst_states() as $name => $code): ?>
                                    <option value="<?php echo htmlspecialchars($name); ?>" <?php echo ($cur && $cur[0] === $name) ? 'selected' : ''; ?>><?php echo htmlspecialchars($name . ' (' . $code . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="admin-form-hint">Orders shipped within this state get CGST + SGST; others get IGST.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-form-card" style="margin-bottom: 20px;">
                <div class="admin-form-card__header">
                    <h3 class="admin-form-card__title">Address &amp; Contact</h3>
                    <p class="admin-form-card__subtitle">Shown as "Sold by" on invoices and as the return address on delivery slips</p>
                </div>
                <div class="admin-form-card__body">
                    <div style="margin-bottom: 16px;">
                        <label class="admin-form-label" for="addressLine">Address <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="addressLine" name="address_line" class="admin-form-input" value="<?php echo $v('address_line'); ?>" maxlength="255" placeholder="Shop no., building, street, area" required>
                    </div>
                    <div class="admin-form-grid-3" style="margin-bottom: 16px;">
                        <div>
                            <label class="admin-form-label" for="city">City <span style="color:#ef4444;">*</span></label>
                            <input type="text" id="city" name="city" class="admin-form-input" value="<?php echo $v('city'); ?>" maxlength="100" required>
                        </div>
                        <div>
                            <label class="admin-form-label" for="pincode">PIN code <span style="color:#ef4444;">*</span></label>
                            <input type="text" id="pincode" name="pincode" class="admin-form-input" value="<?php echo $v('pincode'); ?>" maxlength="6" inputmode="numeric" required>
                        </div>
                        <div>
                            <label class="admin-form-label" for="phone">Phone</label>
                            <input type="tel" id="phone" name="phone" class="admin-form-input" value="<?php echo $v('phone'); ?>" maxlength="25" placeholder="+91 98765 43210">
                        </div>
                    </div>
                    <div>
                        <label class="admin-form-label" for="email">Email</label>
                        <input type="email" id="email" name="email" class="admin-form-input" value="<?php echo $v('email'); ?>" maxlength="150" placeholder="orders@clothingstore.com">
                    </div>
                </div>
            </div>

            <div class="admin-form-card" style="margin-bottom: 20px;">
                <div class="admin-form-card__header">
                    <h3 class="admin-form-card__title">Invoice Format</h3>
                    <p class="admin-form-card__subtitle">Numbering, HSN code and the note printed at the bottom</p>
                </div>
                <div class="admin-form-card__body">
                    <div class="admin-form-grid-2" style="margin-bottom: 16px;">
                        <div>
                            <label class="admin-form-label" for="prefix">Invoice number prefix <span style="color:#ef4444;">*</span></label>
                            <input type="text" id="prefix" name="invoice_prefix" class="admin-form-input" value="<?php echo $v('invoice_prefix'); ?>" maxlength="6" style="text-transform: uppercase;" required>
                            <span class="admin-form-hint">Numbers look like <strong><?php echo htmlspecialchars(($s['invoice_prefix'] ?: 'RK') . '/' . rk_financial_year(date('Y-m-d')) . '/0001'); ?></strong> and restart every April.</span>
                        </div>
                        <div>
                            <label class="admin-form-label" for="hsn">Default HSN code <span style="color:#ef4444;">*</span></label>
                            <input type="text" id="hsn" name="hsn_default" class="admin-form-input" value="<?php echo $v('hsn_default'); ?>" maxlength="8" inputmode="numeric" required>
                            <span class="admin-form-hint">5007 = woven silk fabrics (silk sarees). Confirm with your CA.</span>
                        </div>
                    </div>
                    <div>
                        <label class="admin-form-label" for="declaration">Declaration / terms (optional)</label>
                        <textarea id="declaration" name="declaration" class="admin-form-textarea" rows="3" maxlength="600" placeholder="e.g. Goods once sold will be exchanged within 7 days with original tags. Subject to Varanasi jurisdiction."><?php echo $v('declaration'); ?></textarea>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-bottom: 40px;">
                <a href="orders" class="admin-btn admin-btn--secondary">Cancel</a>
                <button type="submit" class="admin-btn admin-btn--primary"><i class="bi bi-check2"></i> Save Details</button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
