<?php
/**
 * CLOTHING STORE — DATABASE MIGRATIONS
 *
 * Each numbered file in this folder returns a function that takes the PDO
 * connection. get_db_connection() loads this runner only when the version in
 * rk_meta differs from RK_SCHEMA_VERSION. A finished migration is recorded in
 * rk_meta as 'migration:<file name>' and never runs again.
 *
 * To change the schema: add the next numbered file, then set RK_SCHEMA_VERSION
 * in admin/includes/db.php to its number. Never edit a file that has shipped.
 * MySQL cannot roll back table changes, so write each migration to be safe to
 * run again: a failed run repeats from the migration that failed.
 */

/**
 * Databases at this version already ran the old setup code, which is now
 * migrations 0001 to 0005. They skip those files, because seeding again would
 * add demo orders and reviews to a local store that has none.
 */
const RK_MIGRATION_BASELINE_VERSION = '2026.11.01-4';
const RK_MIGRATION_BASELINE_THROUGH = '0005';

/** Every migration file, oldest first. */
function rk_migration_files(): array {
    $files = glob(__DIR__ . '/[0-9][0-9][0-9][0-9]_*.php') ?: [];
    sort($files);
    return $files;
}

/** Names of the migrations already recorded in rk_meta. */
function rk_applied_migrations(PDO $pdo): array {
    $keys = $pdo->query("SELECT `meta_key` FROM `rk_meta` WHERE `meta_key` LIKE 'migration:%'")->fetchAll(PDO::FETCH_COLUMN);
    return array_map(function ($key) { return substr($key, strlen('migration:')); }, $keys);
}

function rk_record_migration(PDO $pdo, string $name): void {
    $pdo->prepare("REPLACE INTO `rk_meta` (`meta_key`, `meta_value`) VALUES (:k, :v)")
        ->execute([':k' => 'migration:' . $name, ':v' => date('Y-m-d H:i:s')]);
}

/** Records the baseline migrations as done on a database the old setup code already built. */
function rk_adopt_existing_install(PDO $pdo): void {
    if (rk_applied_migrations($pdo)) {
        return;
    }
    $version = $pdo->query("SELECT `meta_value` FROM `rk_meta` WHERE `meta_key` = 'schema_version' LIMIT 1")->fetchColumn();
    if ($version !== RK_MIGRATION_BASELINE_VERSION) {
        return;
    }
    foreach (rk_migration_files() as $file) {
        $name = basename($file, '.php');
        if (substr($name, 0, 4) <= RK_MIGRATION_BASELINE_THROUGH) {
            rk_record_migration($pdo, $name);
        }
    }
}

/**
 * Runs every pending migration, then marks the schema current. A lock keeps two
 * first visitors from migrating at once; a request that cannot get the lock
 * returns false and carries on without running anything.
 */
function rk_run_migrations(PDO $pdo): bool {
    $lock = $pdo->quote('rk_migrate_' . md5(DB_NAME));
    if (!(int)$pdo->query("SELECT GET_LOCK($lock, 30)")->fetchColumn()) {
        return false;
    }
    try {
        if (rk_schema_is_current($pdo)) {
            return true; // another request finished while this one waited
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `rk_meta` (
                `meta_key` VARCHAR(64) NOT NULL PRIMARY KEY,
                `meta_value` VARCHAR(255) NOT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        rk_adopt_existing_install($pdo);
        $applied = rk_applied_migrations($pdo);

        foreach (rk_migration_files() as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $applied, true)) {
                continue;
            }
            $migrate = require $file;
            $migrate($pdo);
            rk_record_migration($pdo, $name);
        }

        rk_mark_schema_current($pdo);
        return true;
    } finally {
        $pdo->query("SELECT RELEASE_LOCK($lock)")->fetchAll();
    }
}
