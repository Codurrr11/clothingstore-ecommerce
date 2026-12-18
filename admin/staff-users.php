<?php
/**
 * RK ADMIN — STAFF & ACCESS
 *
 * Super Admins add team sign-ins and choose which sections of the admin each
 * person may open (permission groups in includes/auth.php). Access is read
 * from the database on every request, so changes apply on the user's next
 * click. Guards keep at least one active Super Admin and stop an admin from
 * locking themselves out.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login(); // Super Admin only (see rk_admin_super_pages)

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

$me      = get_current_admin();
$me_id   = (int)($me['id'] ?? 0);
$groups  = rk_admin_permission_groups();
$flash_msg  = $_SESSION['flash_msg'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

function staff_redirect($msg, $type = 'success', $query = '') {
    $_SESSION['flash_msg']  = $msg;
    $_SESSION['flash_type'] = $type;
    header('Location: staff-users' . $query);
    exit;
}

/** Active Super Admins other than $except_id. */
function staff_other_supers($pdo, $except_id) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM `admin_users` WHERE `role` = :r AND `status` = 'active' AND `id` <> :id");
    $st->execute([':r' => RK_SUPER_ADMIN_ROLE, ':id' => (int)$except_id]);
    return (int)$st->fetchColumn();
}

$form_errors = [];
$form = null; // values to refill the form after a validation error

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        staff_redirect('Your session expired. Please try again.', 'error');
    }
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $is_new  = $id === 0;
        $name    = trim($_POST['name'] ?? '');
        $email   = strtolower(trim($_POST['email'] ?? ''));
        $phone   = trim($_POST['phone'] ?? '');
        $title   = trim($_POST['role_title'] ?? '') ?: 'Staff';
        $access  = ($_POST['access'] ?? 'custom') === 'super' ? 'super' : 'custom';
        $picked  = array_values(array_intersect((array)($_POST['groups'] ?? []), array_keys($groups)));
        $status  = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $pass    = (string)($_POST['password'] ?? '');

        if (mb_strlen($name) < 2)                       { $form_errors[] = 'Enter the person\'s full name.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $form_errors[] = 'Enter a valid email address; it is their sign-in.'; }
        if (strlen(preg_replace('/\D/', '', $phone)) < 10) { $form_errors[] = 'Enter a 10-digit mobile number.'; }
        if ($is_new && strlen($pass) < 8)               { $form_errors[] = 'Set a password of at least 8 characters.'; }
        if (!$is_new && $pass !== '' && strlen($pass) < 8) { $form_errors[] = 'A new password needs at least 8 characters.'; }
        if ($access === 'custom' && !$picked)           { $form_errors[] = 'Tick at least one section this person can open.'; }
        if ($access === 'custom' && strcasecmp($title, RK_SUPER_ADMIN_ROLE) === 0) {
            $form_errors[] = '"Super Admin" is reserved for full access. Choose another job title.';
        }

        $dup = $pdo->prepare("SELECT `id` FROM `admin_users` WHERE LOWER(`email`) = :e AND `id` <> :id LIMIT 1");
        $dup->execute([':e' => $email, ':id' => $id]);
        if ($dup->fetch()) {
            $form_errors[] = 'Another admin account already uses this email.';
        }

        // Never remove the last active Super Admin, or lock yourself out
        if (!$is_new) {
            $cur = $pdo->prepare("SELECT `role`, `status` FROM `admin_users` WHERE `id` = :id");
            $cur->execute([':id' => $id]);
            $existing = $cur->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                staff_redirect('That account no longer exists.', 'error');
            }
            $losing_super = $existing['role'] === RK_SUPER_ADMIN_ROLE && ($access !== 'super' || $status !== 'active');
            if ($id === $me_id && $losing_super) {
                $form_errors[] = 'You cannot remove your own Super Admin access or pause your own account.';
            } elseif ($losing_super && staff_other_supers($pdo, $id) === 0) {
                $form_errors[] = 'This is the only active Super Admin. Make someone else a Super Admin first.';
            }
        }

        if ($form_errors) {
            $form = compact('id', 'name', 'email', 'phone', 'title', 'access', 'picked', 'status');
        } else {
            $role  = $access === 'super' ? RK_SUPER_ADMIN_ROLE : $title;
            $perms = $access === 'super' ? null : json_encode($picked);
            if ($is_new) {
                $pdo->prepare("INSERT INTO `admin_users` (`name`, `email`, `phone`, `password`, `role`, `permissions`, `status`)
                               VALUES (:n, :e, :p, :pw, :r, :perm, :s)")
                    ->execute([':n' => $name, ':e' => $email, ':p' => $phone, ':pw' => password_hash($pass, PASSWORD_BCRYPT),
                               ':r' => $role, ':perm' => $perms, ':s' => $status]);
                staff_redirect($name . ' can now sign in at the admin login with ' . $email . '.');
            }
            $pdo->prepare("UPDATE `admin_users` SET `name` = :n, `email` = :e, `phone` = :p, `role` = :r, `permissions` = :perm, `status` = :s WHERE `id` = :id")
                ->execute([':n' => $name, ':e' => $email, ':p' => $phone, ':r' => $role, ':perm' => $perms, ':s' => $status, ':id' => $id]);
            if ($pass !== '') {
                // New password signs the person out of "remember me" everywhere
                $pdo->prepare("UPDATE `admin_users` SET `password` = :pw, `remember_token` = NULL WHERE `id` = :id")
                    ->execute([':pw' => password_hash($pass, PASSWORD_BCRYPT), ':id' => $id]);
            }
            staff_redirect('Saved. ' . $name . '\'s access applies from their next click.');
        }
    }

    if ($action === 'toggle_status' && $id > 0) {
        $cur = $pdo->prepare("SELECT `name`, `role`, `status` FROM `admin_users` WHERE `id` = :id");
        $cur->execute([':id' => $id]);
        $row = $cur->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            staff_redirect('That account no longer exists.', 'error');
        }
        if ($id === $me_id) {
            staff_redirect('You cannot pause your own account.', 'error');
        }
        $new = $row['status'] === 'active' ? 'inactive' : 'active';
        if ($new === 'inactive' && $row['role'] === RK_SUPER_ADMIN_ROLE && staff_other_supers($pdo, $id) === 0) {
            staff_redirect('This is the only active Super Admin, so it cannot be paused.', 'error');
        }
        $pdo->prepare("UPDATE `admin_users` SET `status` = :s, `remember_token` = NULL WHERE `id` = :id")->execute([':s' => $new, ':id' => $id]);
        staff_redirect($row['name'] . ($new === 'active' ? ' can sign in again.' : ' is paused and was signed out.'));
    }

    if ($action === 'delete' && $id > 0) {
        $cur = $pdo->prepare("SELECT `name`, `role` FROM `admin_users` WHERE `id` = :id");
        $cur->execute([':id' => $id]);
        $row = $cur->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            staff_redirect('That account no longer exists.', 'error');
        }
        if ($id === $me_id) {
            staff_redirect('You cannot delete your own account.', 'error');
        }
        if ($row['role'] === RK_SUPER_ADMIN_ROLE && staff_other_supers($pdo, $id) === 0) {
            staff_redirect('This is the only active Super Admin, so it cannot be deleted.', 'error');
        }
        $pdo->prepare("DELETE FROM `admin_users` WHERE `id` = :id")->execute([':id' => $id]);
        staff_redirect($row['name'] . '\'s sign-in was deleted.');
    }
}

$staff = $pdo->query("SELECT `id`, `name`, `email`, `phone`, `role`, `permissions`, `status`, `last_login`, `created_at`
                      FROM `admin_users` ORDER BY (`role` = 'Super Admin') DESC, `name` ASC")->fetchAll(PDO::FETCH_ASSOC);

// Form state: new, edit, or refilled after an error
$editing = null;
if ($form) {
    $editing = $form;
} elseif (isset($_GET['new'])) {
    $editing = ['id' => 0, 'name' => '', 'email' => '', 'phone' => '', 'title' => 'Staff', 'access' => 'custom',
                'picked' => ['orders', 'reports'], 'status' => 'active'];
} elseif (!empty($_GET['edit'])) {
    foreach ($staff as $row) {
        if ((int)$row['id'] === (int)$_GET['edit']) {
            $is_super = $row['role'] === RK_SUPER_ADMIN_ROLE;
            $editing = ['id' => (int)$row['id'], 'name' => $row['name'], 'email' => $row['email'], 'phone' => $row['phone'],
                        'title' => $is_super ? 'Staff' : $row['role'], 'access' => $is_super ? 'super' : 'custom',
                        'picked' => json_decode((string)$row['permissions'], true) ?: [], 'status' => $row['status'] === 'active' ? 'active' : 'inactive'];
        }
    }
}

$admin_page      = 'staff-users';
$admin_title     = 'Staff & Access';
$admin_extra_css = ['assets/css/admin-reports.css'];
$csrf_token      = get_csrf_token();
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };

// Icon per permission group (Bootstrap Icons)
$group_icons = [
    'dashboard' => 'speedometer2', 'orders' => 'bag-check', 'reports' => 'bar-chart-line',
    'catalog' => 'grid-3x3-gap', 'customers' => 'people', 'reviews' => 'star',
    'enquiries' => 'envelope-paper', 'content' => 'window-stack', 'settings' => 'sliders',
];

$count_super  = 0;
$count_active = 0;
foreach ($staff as $row) {
    $count_super  += $row['role'] === RK_SUPER_ADMIN_ROLE ? 1 : 0;
    $count_active += $row['status'] === 'active' ? 1 : 0;
}
$initials = function ($name) {
    $parts = preg_split('/\s+/', trim((string)$name));
    return strtoupper(mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
};

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
    <div class="admin-content">

        <div class="admin-page-header">
            <div class="admin-page-header__left">
                <div class="admin-breadcrumb-strip">
                    <a href="./" class="admin-back-link"><i class="bi bi-house"></i> Dashboard</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <?php if ($editing): ?>
                        <a href="staff-users" class="admin-back-link">Staff &amp; Access</a>
                        <span class="admin-breadcrumb-sep">/</span>
                        <span class="admin-breadcrumb-current"><?php echo (int)$editing['id'] === 0 ? 'New member' : 'Edit'; ?></span>
                    <?php else: ?>
                        <span class="admin-breadcrumb-current">Staff &amp; Access</span>
                    <?php endif; ?>
                </div>
                <h2 class="admin-page-header__title">Staff &amp; Access</h2>
                <p class="admin-page-header__subtitle">Give each team member their own sign-in and choose exactly which sections of the admin they can open.</p>
            </div>
            <?php if (!$editing): ?>
                <a href="staff-users?new=1" class="admin-btn admin-btn--primary"><i class="bi bi-person-plus"></i> <span>Add staff member</span></a>
            <?php endif; ?>
        </div>

        <?php if ($flash_msg !== ''): ?>
            <div class="admin-form-alert admin-form-alert--<?php echo $flash_type === 'error' ? 'error' : 'success'; ?>" role="alert">
                <div class="admin-form-alert__icon"><i class="bi bi-<?php echo $flash_type === 'error' ? 'exclamation-circle-fill' : 'check-circle-fill'; ?>"></i></div>
                <div class="admin-form-alert__content"><h4 class="admin-form-alert__title"><?php echo $h($flash_msg); ?></h4></div>
            </div>
        <?php endif; ?>

        <!-- TEAM SUMMARY -->
        <div class="rk-team-stats">
            <div class="rk-team-stat"><span class="rk-team-stat__icon"><i class="bi bi-people"></i></span><div><strong><?php echo count($staff); ?></strong><small>Team sign-ins</small></div></div>
            <div class="rk-team-stat"><span class="rk-team-stat__icon rk-team-stat__icon--gold"><i class="bi bi-shield-check"></i></span><div><strong><?php echo $count_super; ?></strong><small>Super Admins</small></div></div>
            <div class="rk-team-stat"><span class="rk-team-stat__icon rk-team-stat__icon--green"><i class="bi bi-person-check"></i></span><div><strong><?php echo $count_active; ?></strong><small>Active</small></div></div>
            <div class="rk-team-stat"><span class="rk-team-stat__icon rk-team-stat__icon--muted"><i class="bi bi-pause-circle"></i></span><div><strong><?php echo count($staff) - $count_active; ?></strong><small>Paused</small></div></div>
        </div>

        <?php if ($editing): $is_new = (int)$editing['id'] === 0; ?>
        <!-- ADD / EDIT FORM -->
        <form method="POST" action="staff-users" class="rk-staff-form" autocomplete="off" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $h($csrf_token); ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo (int)$editing['id']; ?>">

            <?php if ($form_errors): ?>
                <div class="admin-form-alert admin-form-alert--error" role="alert">
                    <div class="admin-form-alert__icon"><i class="bi bi-exclamation-circle-fill"></i></div>
                    <div class="admin-form-alert__content">
                        <h4 class="admin-form-alert__title">Please fix the following</h4>
                        <ul class="rk-error-list"><?php foreach ($form_errors as $err): ?><li><?php echo $h($err); ?></li><?php endforeach; ?></ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="rk-staff-layout">

                <!-- LEFT: who they are -->
                <section class="admin-form-card rk-staff-card">
                    <div class="rk-staff-card__head">
                        <span class="rk-avatar rk-avatar--lg" id="rkAvatarPreview"><?php echo $h($initials($editing['name']) ?: '+'); ?></span>
                        <div>
                            <h3 class="admin-form-card__title"><?php echo $is_new ? 'New staff member' : $h($editing['name']); ?></h3>
                            <p class="admin-form-card__subtitle"><?php echo $is_new ? 'They sign in at the admin login with this email and password.' : 'Changes apply from their next click; no need to sign out.'; ?></p>
                        </div>
                    </div>
                    <div class="admin-form-card__body rk-staff-fields">
                        <div class="rk-field">
                            <label class="admin-form-label" for="sName">Full name <span class="rk-req">*</span></label>
                            <div class="rk-input-icon"><i class="bi bi-person"></i><input type="text" id="sName" name="name" class="admin-form-input" required maxlength="100" value="<?php echo $h($editing['name']); ?>" placeholder="e.g. Priya Reddy"></div>
                        </div>
                        <div class="rk-field">
                            <label class="admin-form-label" for="sTitle">Job title</label>
                            <div class="rk-input-icon"><i class="bi bi-briefcase"></i><input type="text" id="sTitle" name="role_title" class="admin-form-input" maxlength="50" value="<?php echo $h($editing['title']); ?>" placeholder="e.g. Store Staff, Accountant" list="rkTitles"></div>
                            <datalist id="rkTitles"><option value="Store Staff"><option value="Accountant"><option value="Order Manager"><option value="Content Editor"><option value="Store Manager"></datalist>
                        </div>
                        <div class="rk-field">
                            <label class="admin-form-label" for="sEmail">Email (used to sign in) <span class="rk-req">*</span></label>
                            <div class="rk-input-icon"><i class="bi bi-envelope"></i><input type="email" id="sEmail" name="email" class="admin-form-input" required maxlength="150" value="<?php echo $h($editing['email']); ?>" placeholder="name@example.com"></div>
                        </div>
                        <div class="rk-field">
                            <label class="admin-form-label" for="sPhone">Mobile <span class="rk-req">*</span></label>
                            <div class="rk-input-icon"><i class="bi bi-phone"></i><input type="tel" id="sPhone" name="phone" class="admin-form-input" required maxlength="25" value="<?php echo $h($editing['phone']); ?>" placeholder="10-digit mobile"></div>
                        </div>
                        <div class="rk-field rk-field--full">
                            <label class="admin-form-label" for="sPass"><?php echo $is_new ? 'Password <span class="rk-req">*</span>' : 'New password'; ?></label>
                            <div class="rk-pass">
                                <div class="rk-input-icon"><i class="bi bi-key"></i><input type="password" id="sPass" name="password" class="admin-form-input" minlength="8" <?php echo $is_new ? 'required' : ''; ?> autocomplete="new-password" placeholder="<?php echo $is_new ? 'At least 8 characters' : 'Leave blank to keep the current password'; ?>"></div>
                                <button type="button" class="rk-pass__btn" id="rkPassToggle" title="Show password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                                <button type="button" class="rk-pass__btn rk-pass__btn--text" id="rkPassGen" title="Create a strong password"><i class="bi bi-magic"></i> Generate</button>
                            </div>
                            <span class="admin-form-hint">Share it with them privately. They can change it any time in Admin Settings.</span>
                        </div>
                        <div class="rk-field rk-field--full">
                            <span class="admin-form-label">Sign-in status</span>
                            <div class="rk-seg">
                                <label><input type="radio" name="status" value="active" <?php echo $editing['status'] === 'active' ? 'checked' : ''; ?>><span><i class="bi bi-check-circle"></i> Active</span></label>
                                <label><input type="radio" name="status" value="inactive" <?php echo $editing['status'] !== 'active' ? 'checked' : ''; ?>><span><i class="bi bi-pause-circle"></i> Paused</span></label>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- RIGHT: what they can open -->
                <section class="admin-form-card rk-staff-card">
                    <div class="rk-staff-card__head rk-staff-card__head--split">
                        <div>
                            <h3 class="admin-form-card__title">Access</h3>
                            <p class="admin-form-card__subtitle">Choose the sections this person can open.</p>
                        </div>
                        <span class="rk-access-count" id="rkAccessCount"></span>
                    </div>
                    <div class="admin-form-card__body">
                        <div class="rk-access__modes">
                            <label class="rk-access__mode">
                                <input type="radio" name="access" value="custom" <?php echo $editing['access'] !== 'super' ? 'checked' : ''; ?>>
                                <span class="rk-access__mode-icon"><i class="bi bi-ui-checks-grid"></i></span>
                                <span><strong>Selected sections</strong><small>Only what you tick below</small></span>
                            </label>
                            <label class="rk-access__mode">
                                <input type="radio" name="access" value="super" <?php echo $editing['access'] === 'super' ? 'checked' : ''; ?>>
                                <span class="rk-access__mode-icon rk-access__mode-icon--gold"><i class="bi bi-shield-check"></i></span>
                                <span><strong>Super Admin</strong><small>Everything, including staff</small></span>
                            </label>
                        </div>

                        <div class="rk-access__bar">
                            <button type="button" class="rk-linkbtn" id="rkSelectAll"><i class="bi bi-check2-all"></i> Select all</button>
                            <button type="button" class="rk-linkbtn" id="rkClearAll"><i class="bi bi-x-lg"></i> Clear</button>
                        </div>

                        <div class="rk-access__grid" id="rkAccessGrid">
                            <?php foreach ($groups as $key => $g): ?>
                                <label class="rk-perm">
                                    <input type="checkbox" name="groups[]" value="<?php echo $h($key); ?>" <?php echo in_array($key, (array)$editing['picked'], true) ? 'checked' : ''; ?>>
                                    <span class="rk-perm__box">
                                        <span class="rk-perm__icon"><i class="bi bi-<?php echo $h($group_icons[$key] ?? 'circle'); ?>"></i></span>
                                        <span class="rk-perm__text"><strong><?php echo $h($g[0]); ?></strong><small><?php echo $h($g[1]); ?></small></span>
                                        <span class="rk-perm__tick"><i class="bi bi-check-lg"></i></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="rk-access__super-note" id="rkSuperNote"><i class="bi bi-info-circle"></i> Super Admins can open every section and manage staff, so no ticks are needed.</p>
                        <p class="admin-form-hint" style="margin-top: 12px;"><i class="bi bi-person-gear"></i> Everyone can always open their own Admin Settings (profile and password).</p>
                    </div>
                </section>
            </div>

            <div class="rk-staff-form__actions">
                <a href="staff-users" class="admin-btn admin-btn--secondary">Cancel</a>
                <button type="submit" class="admin-btn admin-btn--primary"><i class="bi bi-check2-circle"></i> <span><?php echo $is_new ? 'Create sign-in' : 'Save changes'; ?></span></button>
            </div>
        </form>
        <?php endif; ?>

        <!-- TEAM LIST -->
        <div class="admin-table-card">
            <div class="rk-report-card__head">
                <div>
                    <h3 class="rk-report-card__title">Your team</h3>
                    <p class="rk-report-card__note">Pause a sign-in to block it straight away; it can be allowed again later.</p>
                </div>
            </div>
            <div class="admin-table-responsive">
                <table class="admin-table rk-team-table">
                    <thead>
                        <tr>
                            <th>Team member</th>
                            <th>Role</th>
                            <th>Can open</th>
                            <th>Status</th>
                            <th>Last sign-in</th>
                            <th class="admin-text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff as $row):
                            $is_super = $row['role'] === RK_SUPER_ADMIN_ROLE;
                            $picked   = json_decode((string)$row['permissions'], true) ?: [];
                            $is_me    = (int)$row['id'] === $me_id;
                        ?>
                        <tr class="<?php echo $row['status'] !== 'active' ? 'is-paused' : ''; ?>">
                            <td>
                                <div class="rk-member">
                                    <span class="rk-avatar<?php echo $is_super ? ' rk-avatar--gold' : ''; ?>"><?php echo $h($initials($row['name'])); ?></span>
                                    <div class="admin-user-info">
                                        <span class="admin-user-name"><strong><?php echo $h($row['name']); ?></strong><?php echo $is_me ? ' <span class="rk-chip rk-chip--soft">You</span>' : ''; ?></span>
                                        <span class="admin-user-email"><?php echo $h($row['email']); ?> &bull; <?php echo $h($row['phone']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo $is_super ? '<span class="rk-chip rk-chip--gold"><i class="bi bi-shield-check"></i> Super Admin</span>' : '<span class="rk-chip">' . $h($row['role']) . '</span>'; ?></td>
                            <td>
                                <?php if ($is_super): ?>
                                    <span class="rk-muted">Everything</span>
                                <?php elseif (!$picked): ?>
                                    <span class="rk-muted">Nothing yet</span>
                                <?php else: ?>
                                    <div class="rk-chips">
                                        <?php foreach ($picked as $gk): if (isset($groups[$gk])): ?>
                                            <span class="rk-chip rk-chip--soft"><i class="bi bi-<?php echo $h($group_icons[$gk] ?? 'circle'); ?>"></i> <?php echo $h($groups[$gk][0]); ?></span>
                                        <?php endif; endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="rk-status rk-status--<?php echo $row['status'] === 'active' ? 'on' : 'off'; ?>"><?php echo $row['status'] === 'active' ? 'Active' : 'Paused'; ?></span>
                            </td>
                            <td class="rk-nowrap"><?php echo $row['last_login'] ? $h(date('d M Y, h:i A', strtotime($row['last_login']))) : '<span class="rk-muted">Never</span>'; ?></td>
                            <td class="admin-text-right">
                                <div class="rk-row-actions">
                                    <a href="staff-users?edit=<?php echo (int)$row['id']; ?>" class="admin-action-btn" title="Edit details and access"><i class="bi bi-pencil-square"></i></a>
                                    <?php if (!$is_me): ?>
                                        <form method="POST" action="staff-users">
                                            <input type="hidden" name="csrf_token" value="<?php echo $h($csrf_token); ?>">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" class="admin-action-btn" title="<?php echo $row['status'] === 'active' ? 'Pause sign-in' : 'Allow sign-in'; ?>">
                                                <i class="bi bi-<?php echo $row['status'] === 'active' ? 'pause-circle' : 'play-circle'; ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="staff-users" data-confirm-message="Delete <?php echo $h($row['name']); ?>'s sign-in? This cannot be undone.">
                                            <input type="hidden" name="csrf_token" value="<?php echo $h($csrf_token); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" class="admin-action-btn admin-action-btn--delete" title="Delete sign-in"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<script>
(function () {
    var grid = document.getElementById('rkAccessGrid');
    if (!grid) { return; }
    var boxes   = grid.querySelectorAll('input[type="checkbox"]');
    var count   = document.getElementById('rkAccessCount');
    var note    = document.getElementById('rkSuperNote');
    var bar     = document.querySelector('.rk-access__bar');

    // Super Admin needs no ticks; otherwise show "3 of 9 sections"
    function sync() {
        var isSuper = document.querySelector('input[name="access"]:checked').value === 'super';
        grid.classList.toggle('is-disabled', isSuper);
        bar.classList.toggle('is-hidden', isSuper);
        note.classList.toggle('is-visible', isSuper);
        boxes.forEach(function (cb) { cb.disabled = isSuper; });
        var n = Array.prototype.filter.call(boxes, function (cb) { return cb.checked; }).length;
        count.textContent = isSuper ? 'Full access' : n + ' of ' + boxes.length + ' sections';
        count.classList.toggle('is-full', isSuper);
    }
    document.querySelectorAll('input[name="access"]').forEach(function (r) { r.addEventListener('change', sync); });
    boxes.forEach(function (cb) { cb.addEventListener('change', sync); });
    document.getElementById('rkSelectAll').addEventListener('click', function () { boxes.forEach(function (cb) { cb.checked = true; }); sync(); });
    document.getElementById('rkClearAll').addEventListener('click', function () { boxes.forEach(function (cb) { cb.checked = false; }); sync(); });
    sync();

    // Live initials in the avatar
    var nameInput = document.getElementById('sName');
    var avatar    = document.getElementById('rkAvatarPreview');
    nameInput.addEventListener('input', function () {
        var parts = nameInput.value.trim().split(/\s+/).filter(Boolean);
        avatar.textContent = parts.length ? (parts[0][0] + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase() : '+';
    });

    // Password: show/hide and a strong generated password
    var pass = document.getElementById('sPass');
    var eye  = document.getElementById('rkPassToggle');
    eye.addEventListener('click', function () {
        var show = pass.type === 'password';
        pass.type = show ? 'text' : 'password';
        eye.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
    document.getElementById('rkPassGen').addEventListener('click', function () {
        var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789@#$%';
        var bytes = new Uint32Array(12);
        crypto.getRandomValues(bytes);
        pass.value = Array.prototype.map.call(bytes, function (b) { return chars[b % chars.length]; }).join('');
        pass.type = 'text';
        eye.innerHTML = '<i class="bi bi-eye-slash"></i>';
        pass.focus();
        pass.select();
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
