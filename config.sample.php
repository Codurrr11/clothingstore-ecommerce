<?php
/**
 * CLOTHING STORE — SERVER CONFIGURATION
 *
 * Copy this file to config.php (same folder) on the live server and fill in
 * the database details from your hosting panel (cPanel › MySQL Databases).
 * config.php is never committed; without it the site uses the local XAMPP
 * defaults (root, no password, clothingstore).
 */

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'cpaneluser_clothingstore');
define('DB_USER', 'cpaneluser_rkuser');
define('DB_PASS', 'change-me');

// Public address of the site, used in password-reset emails. Set it so a
// forged Host header can never point a reset link at another domain.
// Include the sub-folder if the site lives in one; no trailing slash.
define('RK_SITE_URL', 'https://www.yourdomain.com');
