<?php
/**
 * RK ADMIN — CATEGORY HELPERS (subcategories)
 * Used by categories.php, products.php and product-form.php.
 */

// --------------------------------------------------------------------------
// SUBCATEGORY HELPERS
// Two levels only: a top-level category (parent_id NULL) may hold
// subcategories; a subcategory cannot hold its own.
// --------------------------------------------------------------------------

/** All categories in tree order (each parent followed by its subcategories), with product counts. */
function rk_categories_tree($pdo) {
    $rows = $pdo->query("
        SELECT c.*, (SELECT COUNT(*) FROM `products` p WHERE p.`category_id` = c.`id`) AS product_count,
               (SELECT COUNT(*) FROM `categories` k WHERE k.`parent_id` = c.`id`) AS child_count
        FROM `categories` c ORDER BY c.`name` ASC
    ")->fetchAll();
    $by_parent = [];
    $ids = array_column($rows, 'id');
    foreach ($rows as $r) {
        // A child whose parent no longer exists is shown as top-level
        $pid = ($r['parent_id'] && in_array($r['parent_id'], $ids)) ? (int)$r['parent_id'] : 0;
        $by_parent[$pid][] = $r;
    }
    $tree = [];
    foreach ($by_parent[0] ?? [] as $top) {
        $top['depth'] = 0;
        $top['parent_name'] = '';
        $tree[] = $top;
        foreach ($by_parent[(int)$top['id']] ?? [] as $child) {
            $child['depth'] = 1;
            $child['parent_name'] = $top['name'];
            $tree[] = $child;
        }
    }
    return $tree;
}

/** Top-level categories that can hold subcategories: [[id, name], ...] */
function rk_category_parent_options($pdo) {
    return $pdo->query("SELECT `id`, `name` FROM `categories` WHERE `parent_id` IS NULL ORDER BY `name` ASC")->fetchAll(PDO::FETCH_ASSOC);
}

/** URL slug for a category, unique across all categories (subcategories have their own page). */
function rk_category_unique_slug($pdo, $name, $exclude_id = 0) {
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$name)), '-') ?: 'category';
    $slug = $base;
    $n = 2;
    $chk = $pdo->prepare("SELECT COUNT(*) FROM `categories` WHERE `slug` = :s AND `id` <> :id");
    while (true) {
        $chk->execute([':s' => $slug, ':id' => (int)$exclude_id]);
        if ((int)$chk->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $n++;
    }
}

/**
 * Validate a chosen parent for category $id (0 = new). Returns [parent_id|null, error|''].
 */
function rk_category_check_parent($pdo, $parent_id, $id = 0) {
    $parent_id = (int)$parent_id;
    if ($parent_id <= 0) {
        return [null, ''];
    }
    if ($id > 0 && $parent_id === (int)$id) {
        return [null, 'A category cannot be its own parent.'];
    }
    $st = $pdo->prepare("SELECT `id`, `parent_id` FROM `categories` WHERE `id` = :id");
    $st->execute([':id' => $parent_id]);
    $parent = $st->fetch();
    if (!$parent) {
        return [null, 'The chosen parent category no longer exists.'];
    }
    if (!empty($parent['parent_id'])) {
        return [null, 'Subcategories can only sit under a top-level category (two levels).'];
    }
    if ($id > 0) {
        $kids = $pdo->prepare("SELECT COUNT(*) FROM `categories` WHERE `parent_id` = :id");
        $kids->execute([':id' => (int)$id]);
        if ((int)$kids->fetchColumn() > 0) {
            return [null, 'This category has its own subcategories, so it must stay top-level.'];
        }
    }
    return [$parent_id, ''];
}

/**
 * <option> list in tree order for a category picker: main categories, each
 * followed by its subcategories (indented). $value picks what each option's
 * value is: 'id' or 'name' (lower-case, for client-side filters).
 */
function rk_category_options_html($pdo, $selected = null, $value = 'id') {
    $html = '';
    foreach (rk_categories_tree($pdo) as $c) {
        $val   = $value === 'name' ? strtolower($c['name']) : (int)$c['id'];
        $label = ($c['depth'] ? "\u{00A0}\u{00A0}\u{00A0}\u{21B3} " : '') . $c['name'];
        $sel   = ($selected !== null && (string)$selected === (string)$val) ? ' selected' : '';
        $html .= '<option value="' . htmlspecialchars((string)$val) . '"' . $sel . '>' . htmlspecialchars($label) . '</option>';
    }
    return $html;
}
