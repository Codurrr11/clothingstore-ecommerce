<?php
/**
 * RK ADMIN — RESET AN ADMIN PASSWORD FROM THE COMMAND LINE
 *
 * For when an admin is locked out. Run it on the machine that hosts the site:
 *
 *   XAMPP:  C:\xampp\php\php.exe tools\reset-admin-password.php
 *   Linux:  php tools/reset-admin-password.php
 *
 * Optional: pass the admin email as the first argument to skip the prompt.
 * Also re-activates the account, signs it out everywhere (clears the
 * remember-me token) and clears its failed-login lockout.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../admin/includes/db.php';

function ask($label) {
    echo $label;
    return trim((string)fgets(STDIN));
}

// Hide typed characters where the terminal supports it (Linux / macOS / Git Bash)
function ask_secret($label) {
    $can_hide = DIRECTORY_SEPARATOR === '/' && trim((string)@shell_exec('stty -g 2>/dev/null')) !== '';
    if ($can_hide) {
        shell_exec('stty -echo');
    }
    $value = ask($label);
    if ($can_hide) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }
    return $value;
}

$pdo = get_db_connection();
if (!$pdo) {
    fwrite(STDERR, "Could not connect to the database. Check config.php / DB settings.\n");
    exit(1);
}

$admins = $pdo->query("SELECT `id`, `name`, `email`, `status` FROM `admin_users` ORDER BY `id`")->fetchAll(PDO::FETCH_ASSOC);
if (!$admins) {
    fwrite(STDERR, "There are no admin accounts. Open /admin/register.php in the browser to create the first one.\n");
    exit(1);
}

echo "Admin accounts:\n";
foreach ($admins as $a) {
    printf("  %-35s %s (%s)\n", $a['email'], $a['name'], $a['status']);
}
echo "\n";

$email = strtolower(trim($argv[1] ?? ''));
if ($email === '') {
    $email = strtolower(ask(count($admins) === 1 ? "Email [{$admins[0]['email']}]: " : 'Email: '));
    if ($email === '' && count($admins) === 1) {
        $email = strtolower($admins[0]['email']);
    }
}

$stmt = $pdo->prepare("SELECT `id`, `email` FROM `admin_users` WHERE LOWER(`email`) = :email LIMIT 1");
$stmt->execute([':email' => $email]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$admin) {
    fwrite(STDERR, "No admin account with email '$email'.\n");
    exit(1);
}

$password = ask_secret('New password (min 8 characters): ');
if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters. Nothing was changed.\n");
    exit(1);
}
if (ask_secret('Type it again: ') !== $password) {
    fwrite(STDERR, "Passwords do not match. Nothing was changed.\n");
    exit(1);
}

$pdo->prepare("
    UPDATE `admin_users`
    SET `password` = :pwd, `status` = 'active', `remember_token` = NULL, `updated_at` = NOW()
    WHERE `id` = :id
")->execute([':pwd' => password_hash($password, PASSWORD_BCRYPT), ':id' => (int)$admin['id']]);

$pdo->prepare("DELETE FROM `login_attempts` WHERE `scope` = 'admin' AND `identity` = :email")
    ->execute([':email' => strtolower($admin['email'])]);

echo "\nPassword updated for {$admin['email']}. You can sign in at /admin/login.php\n";
