<?php
/**
 * RK ADMIN — CONTACT PAGE / STORE LOCATIONS
 *
 * Drives the "Our Store Locations" grid on contact.php. Add, edit and delete
 * all run over AJAX against this same file, with a Post-Redirect-Get fallback
 * so a refresh never resubmits the form.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// HELPER: RENDER STORES TABLE HTML
// --------------------------------------------------------------------------
function render_stores_table_content($stores) {
    ob_start();
    if (empty($stores)): ?>
        <div class="admin-table-empty">
            <div class="admin-table-empty__icon">
                <i class="bi bi-geo-alt" aria-hidden="true"></i>
            </div>
            <h4 class="admin-table-empty__title">No Stores Yet</h4>
            <p class="admin-table-empty__desc">Add your first boutique to fill the store grid on the contact page.</p>
            <button type="button" class="admin-btn admin-btn--primary" id="emptyAddStoreBtn">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Add First Store</span>
            </button>
        </div>
    <?php else: ?>
        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="admin-col-id">#ID</th>
                        <th class="admin-col-details">Boutique &amp; Address</th>
                        <th class="admin-col-phone">Phone</th>
                        <th class="admin-col-map">Map</th>
                        <th class="admin-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="storeTableBody">
                    <?php foreach ($stores as $store): ?>
                        <tr id="storeRow_<?php echo (int)$store['id']; ?>">
                            <td class="admin-col-id">
                                <span class="admin-cat-id-badge">#<?php echo (int)$store['id']; ?></span>
                            </td>
                            <td class="admin-col-details">
                                <span class="admin-cat-name"><?php echo htmlspecialchars($store['name']); ?></span>
                                <?php if (!empty($store['city'])): ?>
                                    <span class="admin-store-city"><?php echo htmlspecialchars($store['city']); ?></span>
                                <?php endif; ?>
                                <p class="admin-store-address"><?php echo htmlspecialchars($store['address']); ?></p>
                            </td>
                            <td class="admin-col-phone">
                                <?php if (!empty($store['phone'])): ?>
                                    <a class="admin-store-phone" href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $store['phone'])); ?>"><?php echo htmlspecialchars($store['phone']); ?></a>
                                <?php else: ?>
                                    <span class="admin-store-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-col-map">
                                <?php if (!empty($store['map_url'])): ?>
                                    <a class="admin-store-map" href="<?php echo htmlspecialchars($store['map_url']); ?>" target="_blank" rel="noopener" title="Open in Google Maps">
                                        <i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Open
                                    </a>
                                <?php else: ?>
                                    <span class="admin-store-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-col-actions admin-text-right">
                                <div class="admin-table-actions admin-actions-end">
                                    <button type="button"
                                            class="admin-btn admin-btn--secondary admin-btn--sm js-edit-store"
                                            data-id="<?php echo (int)$store['id']; ?>"
                                            data-city="<?php echo htmlspecialchars($store['city'], ENT_QUOTES); ?>"
                                            data-name="<?php echo htmlspecialchars($store['name'], ENT_QUOTES); ?>"
                                            data-address="<?php echo htmlspecialchars($store['address'], ENT_QUOTES); ?>"
                                            data-phone="<?php echo htmlspecialchars($store['phone'], ENT_QUOTES); ?>"
                                            data-map="<?php echo htmlspecialchars($store['map_url'], ENT_QUOTES); ?>"
                                            title="Edit Store">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> <span>Edit</span>
                                    </button>
                                    <button type="button"
                                            class="admin-btn admin-btn--danger admin-btn--sm js-delete-store"
                                            data-id="<?php echo (int)$store['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($store['name'], ENT_QUOTES); ?>"
                                            title="Delete Store">
                                        <i class="bi bi-trash3" aria-hidden="true"></i> <span>Delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif;
    return ob_get_clean();
}

// --------------------------------------------------------------------------
// AJAX TABLE FETCH ENDPOINT
// --------------------------------------------------------------------------
if (isset($_GET['fetch_table']) && $_GET['fetch_table'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    $stores = $pdo->query("SELECT * FROM `store_locations` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();
    echo json_encode([
        'success' => true,
        'html'    => render_stores_table_content($stores),
        'count'   => count($stores)
    ]);
    exit;
}

// --------------------------------------------------------------------------
// PROCESS FORM SUBMISSIONS (AJAX & PRG FALLBACK)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = $_POST['action'] ?? '';

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($action === 'add' || $action === 'edit') {
        $id      = (int)($_POST['store_id'] ?? 0);
        $city    = trim($_POST['city'] ?? '');
        $name    = trim($_POST['name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $map_url = trim($_POST['map_url'] ?? '');

        $existing = null;
        if ($action === 'edit') {
            $chk = $pdo->prepare("SELECT * FROM `store_locations` WHERE `id` = :id LIMIT 1");
            $chk->execute([':id' => $id]);
            $existing = $chk->fetch();
        }

        // A pasted map link must be a real http(s) URL — the storefront opens
        // it in a new tab, so anything else would be a broken or unsafe link.
        $map_valid = ($map_url === '' || filter_var($map_url, FILTER_VALIDATE_URL) !== false)
                     && (0 === preg_match('/^\s*javascript:/i', $map_url));

        if ($name === '') {
            $response['message'] = 'Please provide the boutique name.';
        } elseif (mb_strlen($name) > 150 || mb_strlen($city) > 150) {
            $response['message'] = 'Boutique name and city must not exceed 150 characters.';
        } elseif ($address === '') {
            $response['message'] = 'Please provide the street address.';
        } elseif (mb_strlen($phone) > 40) {
            $response['message'] = 'Phone number must not exceed 40 characters.';
        } elseif (!$map_valid || mb_strlen($map_url) > 500) {
            $response['message'] = 'Enter a valid map link starting with http:// or https://.';
        } elseif ($action === 'edit' && !$existing) {
            $response['message'] = 'Store not found.';
        } else {
            if ($action === 'add') {
                $next_order = (int)$pdo->query("SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `store_locations`")->fetchColumn();
                $stmt = $pdo->prepare("
                    INSERT INTO `store_locations` (`city`, `name`, `address`, `phone`, `map_url`, `sort_order`)
                    VALUES (:city, :name, :address, :phone, :map, :sort)
                ");
                $ok = $stmt->execute([
                    ':city' => $city, ':name' => $name, ':address' => $address,
                    ':phone' => $phone, ':map' => $map_url, ':sort' => $next_order
                ]);
                $done = 'Store "' . $name . '" added successfully!';
            } else {
                $stmt = $pdo->prepare("
                    UPDATE `store_locations`
                    SET `city` = :city, `name` = :name, `address` = :address,
                        `phone` = :phone, `map_url` = :map
                    WHERE `id` = :id
                ");
                $ok = $stmt->execute([
                    ':city' => $city, ':name' => $name, ':address' => $address,
                    ':phone' => $phone, ':map' => $map_url, ':id' => $id
                ]);
                $done = 'Store "' . $name . '" updated successfully!';
            }

            if ($ok) {
                $response['success'] = true;
                $response['message'] = $done;
            } else {
                $response['message'] = 'Database error while saving the store.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['store_id'] ?? 0);

        if ($id <= 0) {
            $response['message'] = 'Invalid store ID.';
        } else {
            $chk = $pdo->prepare("SELECT * FROM `store_locations` WHERE `id` = :id LIMIT 1");
            $chk->execute([':id' => $id]);
            $existing = $chk->fetch();

            if (!$existing) {
                $response['message'] = 'Store not found or already deleted.';
            } else {
                $del = $pdo->prepare("DELETE FROM `store_locations` WHERE `id` = :id");
                if ($del->execute([':id' => $id])) {
                    $response['success'] = true;
                    $response['message'] = 'Store "' . $existing['name'] . '" deleted successfully.';
                } else {
                    $response['message'] = 'Database error while deleting the store.';
                }
            }
        }
    } else {
        $response['message'] = 'Unknown request action.';
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }

    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: store-locations');
    exit;
}

// --------------------------------------------------------------------------
// LOAD STORES FOR INITIAL PAGE VIEW
// --------------------------------------------------------------------------
$stores = $pdo->query("SELECT * FROM `store_locations` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();

$admin_title    = 'Store Locations';
$admin_subtitle = 'Manage the boutique addresses shown on the contact page.';
$admin_page     = 'store-locations';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-contact.css?v=<?php echo rk_asset_v('assets/css/admin-contact.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Store Locations</h2>
        <p class="admin-page-header__subtitle">Add, edit or remove the boutiques listed in the contact page store grid.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="button" class="admin-btn admin-btn--primary" id="openAddStoreBtn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Store</span>
        </button>
    </div>
</div>

<!-- STORES TABLE -->
<div class="admin-table-card">
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="storeCountValue"><?php echo count($stores); ?> Stores</span>
        </div>
        <div class="admin-table-toolbar__right">
            <div class="admin-search-box">
                <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                <input type="search"
                       id="storeSearchInput"
                       class="admin-search-box__input"
                       placeholder="Filter stores..."
                       aria-label="Filter stores">
            </div>
        </div>
    </div>

    <div id="storeTableContainer">
        <?php echo render_stores_table_content($stores); ?>
    </div>
</div>

<!-- Unified Popup Modal Form for Add & Edit & Delete -->
<div class="admin-modal-overlay" id="storeModalOverlay" role="dialog" aria-modal="true" aria-labelledby="storeModalTitle">
    <div class="admin-modal">

        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" id="storeModalTitle">Add New Store</h3>
                <p class="admin-modal__subtitle" id="storeModalSubtitle">Enter the boutique address and contact details.</p>
            </div>
            <button type="button" class="admin-modal__close" data-close-store-modal title="Close modal" aria-label="Close modal">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="admin-modal__body">
            <form id="storeForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                <input type="hidden" name="action" id="storeAction" value="add">
                <input type="hidden" name="store_id" id="storeId" value="">

                <div class="admin-form-grid-2">
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="storeName">
                            Boutique Name <span class="req">*</span>
                        </label>
                        <input type="text"
                               id="storeName"
                               name="name"
                               class="admin-form-input"
                               placeholder="e.g. Paliwal Complex, Gumanpura"
                               required
                               maxlength="150"
                               autocomplete="off">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="storeCity">City Label</label>
                        <input type="text"
                               id="storeCity"
                               name="city"
                               class="admin-form-input"
                               placeholder="e.g. Kota (Gumanpura)"
                               maxlength="150"
                               autocomplete="off">
                    </div>
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label" for="storeAddress">
                        Street Address <span class="req">*</span>
                    </label>
                    <textarea id="storeAddress"
                              name="address"
                              class="admin-form-textarea"
                              rows="3"
                              required
                              placeholder="Full postal address including pin code."></textarea>
                </div>

                <div class="admin-form-grid-2">
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="storePhone">Phone</label>
                        <input type="text"
                               id="storePhone"
                               name="phone"
                               class="admin-form-input"
                               placeholder="e.g. +91 88970 59175"
                               maxlength="40"
                               autocomplete="off">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="storeMap">Map Link</label>
                        <input type="url"
                               id="storeMap"
                               name="map_url"
                               class="admin-form-input"
                               placeholder="https://maps.google.com/?q=..."
                               maxlength="500"
                               autocomplete="off">
                    </div>
                </div>
                <p class="admin-form-hint">The map link powers the &ldquo;Get Directions&rdquo; button on each store card.</p>
            </form>
        </div>

        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left">
                <button type="button"
                        class="admin-btn admin-btn--danger admin-btn--sm admin-is-hidden"
                        id="storeModalDeleteBtn"
                        title="Delete this store">
                    <i class="bi bi-trash3" aria-hidden="true"></i> Delete Store
                </button>
            </div>
            <div class="admin-modal__footer-right">
                <button type="button" class="admin-btn admin-btn--secondary" data-close-store-modal>
                    Cancel
                </button>
                <button type="submit" form="storeForm" class="admin-btn admin-btn--primary" id="storeModalSubmitBtn">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span class="btn-text">Save Store</span>
                </button>
            </div>
        </div>

    </div>
</div>

<!-- Non-AJAX Flash Message Data Element -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <div id="adminFlashMessage"
         data-message="<?php echo htmlspecialchars($_SESSION['flash_msg']); ?>"
         data-type="<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?>"
         hidden></div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<script src="assets/js/admin-store-locations.js?v=<?php echo rk_asset_v('assets/js/admin-store-locations.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
