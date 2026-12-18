<?php
/**
 * RK ADMIN — COUPONS
 * Create, edit, switch on/off and delete discount codes applied at checkout.
 * coupons?edit=<id> loads a coupon into the form.
 */
require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once dirname(__DIR__) . '/includes/coupons.php';

$pdo = get_db_connection();
$flash_msg = ''; $flash_type = 'success';
$form = null; $errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $flash_msg = 'Session expired. Please reload and try again.'; $flash_type = 'error';
    } elseif ($action === 'save') {
        $id   = (int)($_POST['id'] ?? 0);
        $form = [
            'id' => $id,
            'code' => rk_coupon_normalise((string)($_POST['code'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'type' => ($_POST['type'] ?? '') === 'flat' ? 'flat' : 'percent',
            'value' => trim((string)($_POST['value'] ?? '')),
            'min_order' => trim((string)($_POST['min_order'] ?? '0')),
            'max_discount' => trim((string)($_POST['max_discount'] ?? '')),
            'starts_at' => trim((string)($_POST['starts_at'] ?? '')),
            'ends_at' => trim((string)($_POST['ends_at'] ?? '')),
            'usage_limit' => trim((string)($_POST['usage_limit'] ?? '')),
            'per_customer_limit' => trim((string)($_POST['per_customer_limit'] ?? '')),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        $num = function ($v) { return $v !== '' && is_numeric($v) && (float)$v >= 0; };
        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $form['code'])) $errors[] = 'Code must be 3–30 letters, numbers, - or _.';
        if (!$num($form['value']) || (float)$form['value'] <= 0) $errors[] = 'Enter a discount value above 0.';
        elseif ($form['type'] === 'percent' && (float)$form['value'] > 90) $errors[] = 'A percentage discount can be at most 90%.';
        if (!$num($form['min_order'])) $errors[] = 'Minimum order must be 0 or more.';
        if ($form['max_discount'] !== '' && !$num($form['max_discount'])) $errors[] = 'Maximum discount must be a number.';
        foreach (['usage_limit' => 'Total uses', 'per_customer_limit' => 'Uses per customer'] as $k => $label) {
            if ($form[$k] !== '' && !ctype_digit($form[$k])) $errors[] = $label . ' must be a whole number (leave empty for unlimited).';
        }
        foreach (['starts_at', 'ends_at'] as $k) {
            if ($form[$k] !== '' && !strtotime($form[$k])) $errors[] = 'Enter a valid date.';
        }
        if ($form['starts_at'] !== '' && $form['ends_at'] !== '' && strtotime($form['ends_at']) <= strtotime($form['starts_at'])) $errors[] = 'End date must be after the start date.';
        if (mb_strlen($form['description']) > 255) $errors[] = 'Description is too long.';
        $dup = $pdo->prepare('SELECT id FROM coupons WHERE code = ? AND id <> ?');
        $dup->execute([$form['code'], $id]);
        if ($dup->fetchColumn()) $errors[] = 'Another coupon already uses the code ' . $form['code'] . '.';

        if (!$errors) {
            $vals = [
                ':code' => $form['code'], ':description' => $form['description'] ?: null, ':type' => $form['type'],
                ':value' => (float)$form['value'], ':min_order' => (float)$form['min_order'],
                ':max_discount' => $form['type'] === 'percent' && $form['max_discount'] !== '' ? (float)$form['max_discount'] : null,
                ':starts_at' => $form['starts_at'] !== '' ? date('Y-m-d H:i:s', strtotime($form['starts_at'])) : null,
                ':ends_at' => $form['ends_at'] !== '' ? date('Y-m-d H:i:s', strtotime($form['ends_at'])) : null,
                ':usage_limit' => $form['usage_limit'] !== '' ? (int)$form['usage_limit'] : null,
                ':per_customer_limit' => $form['per_customer_limit'] !== '' ? (int)$form['per_customer_limit'] : null,
                ':is_active' => $form['is_active'],
            ];
            if ($id > 0) {
                $pdo->prepare('UPDATE coupons SET code=:code, description=:description, type=:type, value=:value, min_order=:min_order, max_discount=:max_discount,
                               starts_at=:starts_at, ends_at=:ends_at, usage_limit=:usage_limit, per_customer_limit=:per_customer_limit, is_active=:is_active WHERE id=:id')
                    ->execute($vals + [':id' => $id]);
                $flash_msg = 'Coupon ' . $form['code'] . ' updated.';
            } else {
                $pdo->prepare('INSERT INTO coupons (code, description, type, value, min_order, max_discount, starts_at, ends_at, usage_limit, per_customer_limit, is_active)
                               VALUES (:code, :description, :type, :value, :min_order, :max_discount, :starts_at, :ends_at, :usage_limit, :per_customer_limit, :is_active)')
                    ->execute($vals);
                $flash_msg = 'Coupon ' . $form['code'] . ' created.';
            }
            $form = null;
        } else {
            $flash_msg = implode(' ', $errors); $flash_type = 'error';
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare('UPDATE coupons SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
        $flash_msg = 'Coupon status changed.';
    } elseif ($action === 'delete') {
        $cid = (int)$_POST['id'];
        $used = $pdo->prepare('SELECT COUNT(*) FROM coupon_redemptions WHERE coupon_id = ?');
        $used->execute([$cid]);
        if ($used->fetchColumn()) {
            // Orders refer to it: keep the record, just switch it off
            $pdo->prepare('UPDATE coupons SET is_active = 0 WHERE id = ?')->execute([$cid]);
            $flash_msg = 'This coupon has been used on orders, so it was switched off instead of deleted.';
        } else {
            $pdo->prepare('DELETE FROM coupons WHERE id = ?')->execute([$cid]);
            $flash_msg = 'Coupon deleted.';
        }
    }
}

if ($form === null && isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM coupons WHERE id = ?');
    $s->execute([(int)$_GET['edit']]);
    if ($row = $s->fetch(PDO::FETCH_ASSOC)) {
        $form = $row;
        foreach (['starts_at', 'ends_at'] as $k) $form[$k] = $row[$k] ? date('Y-m-d\TH:i', strtotime($row[$k])) : '';
        foreach (['max_discount', 'usage_limit', 'per_customer_limit'] as $k) $form[$k] = $row[$k] === null ? '' : rtrim(rtrim((string)$row[$k], '0'), '.');
        $form['value'] = rtrim(rtrim((string)$row['value'], '0'), '.');
        $form['min_order'] = rtrim(rtrim((string)$row['min_order'], '0'), '.') ?: '0';
    }
}
$f = $form ?? ['id' => 0, 'code' => '', 'description' => '', 'type' => 'percent', 'value' => '', 'min_order' => '0', 'max_discount' => '',
               'starts_at' => '', 'ends_at' => '', 'usage_limit' => '', 'per_customer_limit' => '1', 'is_active' => 1];

$coupons = $pdo->query("SELECT c.*,
        (SELECT COUNT(*) FROM coupon_redemptions r JOIN orders o ON o.id = r.order_id WHERE r.coupon_id = c.id AND o.status NOT IN ('cancelled','rto')) AS uses,
        (SELECT COALESCE(SUM(r.discount),0) FROM coupon_redemptions r JOIN orders o ON o.id = r.order_id WHERE r.coupon_id = c.id AND o.status NOT IN ('cancelled','rto')) AS given
    FROM coupons c ORDER BY c.id DESC")->fetchAll(PDO::FETCH_ASSOC);

$state = function ($c) {
    $now = time();
    if (!$c['is_active']) return ['Off', 'other'];
    if ($c['ends_at'] && strtotime($c['ends_at']) < $now) return ['Expired', 'cancelled'];
    if ($c['starts_at'] && strtotime($c['starts_at']) > $now) return ['Scheduled', 'pending'];
    if ($c['usage_limit'] !== null && (int)$c['uses'] >= (int)$c['usage_limit']) return ['Used up', 'rto'];
    return ['Active', 'delivered'];
};

$admin_page  = 'coupons';
$admin_title = 'Coupons';
$csrf_token  = get_csrf_token();
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
$v = function ($k) use ($f) { return htmlspecialchars((string)($f[$k] ?? '')); };
?>
<main class="admin-main">
<div class="admin-content">
    <?php if ($flash_msg !== ''): ?>
        <div id="adminFlashMessage" hidden data-message="<?php echo htmlspecialchars(htmlspecialchars($flash_msg)); ?>" data-type="<?php echo $flash_type; ?>"></div>
    <?php endif; ?>

    <div class="admin-page-header">
        <div class="admin-page-header__left">
            <h2 class="admin-page-header__title">Coupons</h2>
            <p class="admin-page-header__subtitle">Discount codes customers enter at checkout. The discount comes off the item price before GST.</p>
        </div>
    </div>

    <form method="post" action="coupons<?php echo $f['id'] ? '?edit=' . (int)$f['id'] : ''; ?>" class="admin-form-card rk-coupon-form" id="couponForm">
        <div class="admin-form-card__header">
            <div class="admin-form-label-row">
                <div>
                    <h3 class="admin-form-card__title"><?php echo $f['id'] ? 'Edit coupon ' . $v('code') : 'New coupon'; ?></h3>
                    <p class="admin-form-card__subtitle">Leave a limit empty for unlimited.</p>
                </div>
                <?php if ($f['id']): ?><a href="coupons" class="admin-btn admin-btn--secondary admin-btn--sm">+ New coupon</a><?php endif; ?>
            </div>
        </div>
        <div class="admin-form-card__body">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo (int)$f['id']; ?>">
            <div class="rk-coupon-grid">
                <div class="admin-form-group">
                    <label class="admin-form-label" for="cpCode">Coupon code <span class="req">*</span></label>
                    <input class="admin-form-input rk-coupon-code-input" id="cpCode" name="code" maxlength="30" required value="<?php echo $v('code'); ?>" placeholder="e.g. FESTIVE10" autocomplete="off">
                </div>
                <div class="admin-form-group">
                    <span class="admin-form-label">Discount type</span>
                    <div class="rk-wallet-toggle">
                        <label class="rk-wallet-toggle__opt rk-wallet-toggle__opt--add"><input type="radio" name="type" value="percent" <?php echo $f['type'] !== 'flat' ? 'checked' : ''; ?>><span><i class="bi bi-percent"></i> Percentage</span></label>
                        <label class="rk-wallet-toggle__opt rk-wallet-toggle__opt--add"><input type="radio" name="type" value="flat" <?php echo $f['type'] === 'flat' ? 'checked' : ''; ?>><span><i class="bi bi-currency-rupee"></i> Flat amount</span></label>
                    </div>
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label" for="cpValue"><span id="cpValueLabel"><?php echo $f['type'] === 'flat' ? 'Discount (₹)' : 'Discount (%)'; ?></span> <span class="req">*</span></label>
                    <input class="admin-form-input" id="cpValue" name="value" type="number" step="0.01" min="0.01" required value="<?php echo $v('value'); ?>">
                </div>
                <div class="admin-form-group" id="cpMaxWrap"<?php echo $f['type'] === 'flat' ? ' hidden' : ''; ?>>
                    <label class="admin-form-label" for="cpMax">Maximum discount (₹)</label>
                    <input class="admin-form-input" id="cpMax" name="max_discount" type="number" step="0.01" min="0" value="<?php echo $v('max_discount'); ?>" placeholder="No cap">
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label" for="cpMin">Minimum order (₹, before GST)</label>
                    <input class="admin-form-input" id="cpMin" name="min_order" type="number" step="0.01" min="0" value="<?php echo $v('min_order'); ?>">
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label" for="cpStart">Starts</label>
                    <input class="admin-form-input" id="cpStart" name="starts_at" type="datetime-local" value="<?php echo $v('starts_at'); ?>">
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label" for="cpEnd">Ends</label>
                    <input class="admin-form-input" id="cpEnd" name="ends_at" type="datetime-local" value="<?php echo $v('ends_at'); ?>">
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label" for="cpLimit">Total uses</label>
                    <input class="admin-form-input" id="cpLimit" name="usage_limit" type="number" min="1" step="1" value="<?php echo $v('usage_limit'); ?>" placeholder="Unlimited">
                </div>
                <div class="admin-form-group">
                    <label class="admin-form-label" for="cpPer">Uses per customer</label>
                    <input class="admin-form-input" id="cpPer" name="per_customer_limit" type="number" min="1" step="1" value="<?php echo $v('per_customer_limit'); ?>" placeholder="Unlimited">
                </div>
            </div>
            <div class="admin-form-group">
                <label class="admin-form-label" for="cpDesc">Description <small class="admin-form-optional">(for your reference)</small></label>
                <input class="admin-form-input" id="cpDesc" name="description" maxlength="255" value="<?php echo $v('description'); ?>" placeholder="e.g. Diwali 2026 campaign">
            </div>
            <label class="rk-check" for="cpActive"><input type="checkbox" id="cpActive" name="is_active" value="1" <?php echo $f['is_active'] ? 'checked' : ''; ?>>
                <span><strong>Active</strong> <small>Customers can use this code within its dates.</small></span></label>
            <button type="submit" class="admin-btn admin-btn--primary"><?php echo $f['id'] ? 'Save changes' : 'Create coupon'; ?></button>
        </div>
    </form>

    <div class="admin-table-card">
        <div class="admin-table-toolbar"><div class="admin-table-toolbar__left"><span class="admin-count-badge"><?php echo count($coupons); ?> Coupons</span></div></div>
        <?php if (!$coupons): ?>
            <div class="admin-table-empty">
                <div class="admin-table-empty__icon"><i class="bi bi-ticket-perforated"></i></div>
                <h4 class="admin-table-empty__title">No coupons yet</h4>
                <p class="admin-table-empty__desc">Create your first code above.</p>
            </div>
        <?php else: ?>
            <div class="admin-table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Code</th><th>Discount</th><th>Min. order</th><th>Valid</th><th>Used</th><th>Given</th><th>Status</th><th class="admin-text-right">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($coupons as $c): [$st_label, $st_class] = $state($c); ?>
                        <tr>
                            <td><span class="admin-coupon-code"><i class="bi bi-ticket-perforated"></i> <?php echo htmlspecialchars($c['code']); ?></span>
                                <?php if ($c['description']): ?><br><small class="admin-user-email"><?php echo htmlspecialchars($c['description']); ?></small><?php endif; ?></td>
                            <td><strong><?php echo htmlspecialchars(rk_coupon_label($c)); ?></strong></td>
                            <td><?php echo (float)$c['min_order'] > 0 ? '₹' . number_format((float)$c['min_order']) : '—'; ?></td>
                            <td><span class="admin-user-email"><?php echo $c['starts_at'] ? date('d M Y', strtotime($c['starts_at'])) : 'Now'; ?> → <?php echo $c['ends_at'] ? date('d M Y', strtotime($c['ends_at'])) : 'No end'; ?></span></td>
                            <td><?php echo (int)$c['uses']; ?><?php echo $c['usage_limit'] !== null ? ' / ' . (int)$c['usage_limit'] : ''; ?>
                                <br><small class="admin-user-email"><?php echo $c['per_customer_limit'] !== null ? (int)$c['per_customer_limit'] . ' per customer' : 'no per-customer limit'; ?></small></td>
                            <td>₹<?php echo number_format((float)$c['given'], 2); ?></td>
                            <td><span class="admin-order-status-badge admin-order-status-badge--<?php echo $st_class; ?>"><?php echo $st_label; ?></span></td>
                            <td class="admin-text-right">
                                <div class="admin-table-actions admin-actions-end">
                                    <a class="admin-btn admin-btn--secondary admin-btn--sm" href="coupons?edit=<?php echo (int)$c['id']; ?>"><i class="bi bi-pencil"></i> Edit</a>
                                    <form method="post" action="coupons" style="margin:0">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                        <button class="admin-btn admin-btn--secondary admin-btn--sm" type="submit"><?php echo $c['is_active'] ? 'Turn off' : 'Turn on'; ?></button>
                                    </form>
                                    <form method="post" action="coupons" style="margin:0" class="js-coupon-delete" data-code="<?php echo htmlspecialchars($c['code']); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                        <button class="admin-btn admin-btn--danger admin-btn--sm" type="submit" aria-label="Delete coupon"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
</main>
<script>
(function () {
    // Percent shows a cap field; flat does not. Codes are typed in capitals.
    var form = document.getElementById('couponForm');
    form.querySelectorAll('input[name=type]').forEach(function (r) {
        r.addEventListener('change', function () {
            var flat = form.type.value === 'flat';
            document.getElementById('cpMaxWrap').hidden = flat;
            document.getElementById('cpValueLabel').textContent = flat ? 'Discount (₹)' : 'Discount (%)';
        });
    });
    var code = document.getElementById('cpCode');
    code.addEventListener('input', function () { var p = code.selectionStart; code.value = code.value.toUpperCase().replace(/[^A-Z0-9_-]/g, ''); code.setSelectionRange(p, p); });
    document.querySelectorAll('.js-coupon-delete').forEach(function (f) {
        var ok = false;
        f.addEventListener('submit', function (e) {
            if (ok || !window.rkSwal) return;
            e.preventDefault();
            window.rkSwal({ icon: 'warning', tone: 'danger', title: 'Delete ' + f.dataset.code + '?', text: 'A coupon already used on orders is switched off instead.', showCancelButton: true, confirmButtonText: 'Delete', cancelButtonText: 'Cancel' })
                .then(function (r) { if (r.isConfirmed) { ok = true; f.requestSubmit(); } });
        });
    });
}());
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
