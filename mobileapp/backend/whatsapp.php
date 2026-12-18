<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/cashfree.php';

const RK_WA_ENDPOINT = 'https://wa.shineing.digital/api/qr/rest/send_message';

function rk_wa_config(PDO $pdo): array {
    return $pdo->query('SELECT sender, token, enabled FROM rk_whatsapp_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC)
        ?: ['sender' => '', 'token' => '', 'enabled' => 0];
}

function rk_wa_phone(string $phone): ?string {
    $digits = preg_replace('/[^0-9]/', '', $phone);
    if (preg_match('/^0?[6-9][0-9]{9}$/D', $digits)) $digits = '91' . substr($digits, -10);
    return preg_match('/^[1-9][0-9]{10,14}$/D', $digits) ? '+' . $digits : null;
}

function rk_wa_save(PDO $pdo, string $sender, string $token, bool $enabled): void {
    $sender = rk_wa_phone($sender);
    if (!$sender || ($token !== '' && !preg_match('/^[A-Za-z0-9_.-]{20,1024}$/D', $token))) {
        throw new InvalidArgumentException('Enter the connected sender number and a valid API token.');
    }
    $stored = $token === '' ? rk_wa_config($pdo)['token'] : rk_cf_encrypt($token);
    if ($enabled && $stored === '') throw new InvalidArgumentException('Save the API token before enabling notifications.');
    $pdo->prepare('INSERT INTO rk_whatsapp_settings (id,sender,token,enabled) VALUES (1,?,?,?) ON DUPLICATE KEY UPDATE sender=VALUES(sender),token=VALUES(token),enabled=VALUES(enabled)')
        ->execute([$sender, $stored, (int)$enabled]);
}

function rk_wa_text(array $row): string {
    $ref    = $row[‘reference’];
    $amount = ‘₹’ . rk_wallet_money((int)$row[‘amount_paise’]);
    return match ($row[‘event’]) {
        ‘order’ =>
            "🛍️ *Order Confirmed!*\n\n" .
            "Namaste! Your Clothing Store order *#{$ref}* has been received.\n\n" .
            "We are carefully packing your saree and will update you once it ships. 🙏\n\n" .
            "📦 Track your order: clothingstore.in/orders\n\n" .
            "_Thank you for shopping with us!_\n— *Clothing Store, Gumanpura*",

        ‘payment’ =>
            "✅ *Payment Received!*\n\n" .
            "We have confirmed your payment for order *#{$ref}*.\n\n" .
            "Your saree is now being prepared for dispatch. We will notify you once it ships. 🚚\n\n" .
            "📦 View order: clothingstore.in/orders\n\n" .
            "_— Clothing Store, Gumanpura_",

        ‘registered’ =>
            "🎉 *Welcome to Clothing Store!*\n\n" .
            "Your account is ready. We are delighted to have you in our family of saree lovers. 🥻\n\n" .
            "Explore our latest collection:\n" .
            "🔗 clothingstore.in\n\n" .
            "Need help? Just reply to this message.\n\n" .
            "_— Clothing Store, Gumanpura_",

        ‘login’ =>
            "🔐 *Sign-in Alert*\n\n" .
            "A new sign-in was recorded on your *Clothing Store* account.\n\n" .
            "If this was you, no action needed. ✅\n\n" .
            "⚠️ *Not you?* Contact us immediately:\n" .
            "📞 clothingstore.in/contact\n\n" .
            "_— Clothing Store Security Team_",

        ‘profile’ =>
            "📝 *Profile Updated*\n\n" .
            "Your *Clothing Store* account details were recently updated.\n\n" .
            "If you made this change, all is well. ✅\n\n" .
            "⚠️ *Did not make this change?* Contact us:\n" .
            "📞 clothingstore.in/contact\n\n" .
            "_— Clothing Store_",

        ‘password’ =>
            "🔒 *Password Changed*\n\n" .
            "Your *Clothing Store* account password was just changed.\n\n" .
            "⚠️ *If this was NOT you*, contact us immediately to secure your account:\n" .
            "📞 clothingstore.in/contact\n\n" .
            "_— Clothing Store Security Team_",

        ‘refund’ =>
            "💸 *Refund Initiated!*\n\n" .
            "Your refund of *{$amount}* for order *#{$ref}* has been processed.\n\n" .
            "⏳ Amount will reflect in your original payment source within *5–7 working days*.\n\n" .
            "Questions? We are here to help: clothingstore.in/contact\n\n" .
            "_— Clothing Store_",

        ‘wallet’ =>
            "👛 *RK Wallet Credited!*\n\n" .
            "*{$amount}* has been added to your RK Wallet.\n\n" .
            "💡 Use it instantly at checkout on your next order!\n\n" .
            "🔗 Shop now: clothingstore.in\n\n" .
            "_— Clothing Store_",

        ‘wishlist’ =>
            "🥻 *Your Saved Sarees Are Waiting!*\n\n" .
            "Items in your wishlist are still available:\n\n" .
            "{$ref}\n\n" .
            "✨ Prices and stock can change — grab them before they’re gone!\n\n" .
            "👉 clothingstore.in/wishlist\n\n" .
            "_— Clothing Store_",
    };
}
