<?php
/**
 * CLOTHING STORE — CORE PHP SMTP MAILER & SOCKET CLIENT
 * 
 * Standalone, zero-dependency SMTP socket engine supporting SSL, STARTTLS,
 * AUTH LOGIN, MIME 1.0 multipart HTML emails, and real-time handshake diagnostics.
 * 
 * Complies with RFC 5321 (SMTP) and RFC 5322 (Internet Message Format).
 */

require_once __DIR__ . '/../admin/includes/db.php';

class RKSmtpMailer {
    private $host;
    private $port;
    private $encryption; // 'tls', 'ssl', or 'none'
    private $auth;       // boolean
    private $username;
    private $password;
    private $fromEmail;
    private $fromName;
    private $replyTo;
    private $timeout;
    private $socket = null;
    private $logs = [];

    public function __construct(array $config = []) {
        $this->host       = trim($config['smtp_host'] ?? 'smtp.gmail.com');
        $this->port       = (int)($config['smtp_port'] ?? 587);
        $this->encryption = strtolower(trim($config['smtp_encryption'] ?? 'tls'));
        $this->auth       = !empty($config['smtp_auth']);
        $this->username   = trim($config['smtp_username'] ?? '');
        $this->password   = trim($config['smtp_password'] ?? '');
        $this->fromEmail  = trim($config['from_email'] ?? 'orders@clothingstore.com');
        $this->fromName   = trim($config['from_name'] ?? 'Clothing Store');
        $this->replyTo    = trim($config['reply_to_email'] ?? $this->fromEmail);
        $this->timeout    = (int)($config['timeout'] ?? 15);
    }

    /**
     * Appends a log line with timestamp
     */
    private function log($direction, $message) {
        $this->logs[] = [
            'time'      => date('H:i:s'),
            'direction' => $direction, // 'CLIENT', 'SERVER', 'INFO', 'ERROR'
            'message'   => $message
        ];
    }

    public function getLogs() {
        return $this->logs;
    }

    /**
     * Reads line(s) from SMTP server
     */
    private function getResponse() {
        $response = '';
        while ($line = fgets($this->socket, 515)) {
            $response .= $line;
            // In SMTP, multiline replies have a hyphen after the status code (e.g. 250-STARTTLS)
            // The last line has a space (e.g. 250 OK)
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        $this->log('SERVER', trim($response));
        return $response;
    }

    /**
     * Sends a command to the SMTP server
     */
    private function sendCommand($cmd, $mask_in_log = false) {
        $log_msg = $mask_in_log ? '******** [MASKED]' : $cmd;
        $this->log('CLIENT', $log_msg);
        fwrite($this->socket, $cmd . "\r\n");
        return $this->getResponse();
    }

    /**
     * Opens socket connection and executes handshake
     */
    public function connect() {
        $this->logs = [];
        $target_host = $this->host;

        if ($this->encryption === 'ssl') {
            $target_host = 'ssl://' . $this->host;
        }

        $this->log('INFO', "Initiating TCP socket connection to {$target_host}:{$this->port} (Timeout: {$this->timeout}s)...");

        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true
            ]
        ]);

        $errno = 0;
        $errstr = '';
        $this->socket = @stream_socket_client(
            $target_host . ':' . $this->port,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$this->socket) {
            $err = "Connection failed: [{$errno}] {$errstr}";
            $this->log('ERROR', $err);
            throw new Exception($err);
        }

        stream_set_timeout($this->socket, $this->timeout);

        // Read initial server banner (220)
        $banner = $this->getResponse();
        if (substr($banner, 0, 3) !== '220') {
            throw new Exception("Unexpected server banner: " . trim($banner));
        }

        // Send EHLO
        $client_domain = isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost';
        $ehlo_resp = $this->sendCommand("EHLO {$client_domain}");

        // Handle STARTTLS crypto upgrade
        if ($this->encryption === 'tls') {
            $this->log('INFO', "Server supports STARTTLS. Requesting cryptographic upgrade...");
            $tls_resp = $this->sendCommand("STARTTLS");
            if (substr($tls_resp, 0, 3) !== '220') {
                throw new Exception("STARTTLS failed: " . trim($tls_resp));
            }

            // Upgrade connection to TLS
            $crypto_ok = @stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if (!$crypto_ok) {
                throw new Exception("TLS negotiation failed with {$this->host}.");
            }
            $this->log('INFO', "TLS negotiation successful. Secure cryptographic channel established.");

            // Must re-issue EHLO after TLS handshake according to RFC 3207
            $ehlo_resp = $this->sendCommand("EHLO {$client_domain}");
        }

        // AUTH LOGIN if enabled
        if ($this->auth && !empty($this->username)) {
            $this->log('INFO', "Authenticating via AUTH LOGIN with username {$this->username}...");
            $auth_resp = $this->sendCommand("AUTH LOGIN");
            if (substr($auth_resp, 0, 3) !== '334') {
                throw new Exception("AUTH LOGIN rejected: " . trim($auth_resp));
            }

            // Send Username (Base64)
            $user_resp = $this->sendCommand(base64_encode($this->username));
            if (substr($user_resp, 0, 3) !== '334') {
                throw new Exception("Username rejected: " . trim($user_resp));
            }

            // Send Password (Base64)
            $pass_resp = $this->sendCommand(base64_encode($this->password), true);
            if (substr($pass_resp, 0, 3) !== '235') {
                throw new Exception("Authentication failed: " . trim($pass_resp));
            }
            $this->log('INFO', "SMTP Authentication successful (Code 235).");
        }

        return true;
    }

    /**
     * Sends an email via current SMTP connection
     */
    public function send($toEmail, $subject, $htmlContent, $plainContent = '') {
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid recipient email: {$toEmail}");
        }

        if (!$this->socket) {
            $this->connect();
        }

        // MAIL FROM
        $mail_from_resp = $this->sendCommand("MAIL FROM:<{$this->fromEmail}>");
        if (substr($mail_from_resp, 0, 3) !== '250') {
            throw new Exception("MAIL FROM rejected: " . trim($mail_from_resp));
        }

        // RCPT TO
        $rcpt_resp = $this->sendCommand("RCPT TO:<{$toEmail}>");
        if (substr($rcpt_resp, 0, 3) !== '250' && substr($rcpt_resp, 0, 3) !== '251') {
            throw new Exception("RCPT TO rejected for {$toEmail}: " . trim($rcpt_resp));
        }

        // DATA
        $data_resp = $this->sendCommand("DATA");
        if (substr($data_resp, 0, 3) !== '354') {
            throw new Exception("DATA command rejected: " . trim($data_resp));
        }

        // Construct MIME Multipart message
        $boundary = "==_RK_MAIL_" . md5(uniqid(time(), true));
        $encoded_subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encoded_from_name = '=?UTF-8?B?' . base64_encode($this->fromName) . '?=';

        if (empty($plainContent)) {
            $plainContent = strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $htmlContent));
        }

        $headers = [];
        $headers[] = "Date: " . date('r');
        $headers[] = "From: {$encoded_from_name} <{$this->fromEmail}>";
        $headers[] = "To: <{$toEmail}>";
        if (!empty($this->replyTo)) {
            $headers[] = "Reply-To: <{$this->replyTo}>";
        }
        $headers[] = "Subject: {$encoded_subject}";
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: multipart/alternative; boundary=\"{$boundary}\"";
        $headers[] = "X-Mailer: clothingstore-Mailer/1.0";

        $body = [];
        $body[] = "--{$boundary}";
        $body[] = "Content-Type: text/plain; charset=UTF-8";
        $body[] = "Content-Transfer-Encoding: base64";
        $body[] = "";
        $body[] = chunk_split(base64_encode($plainContent));
        $body[] = "--{$boundary}";
        $body[] = "Content-Type: text/html; charset=UTF-8";
        $body[] = "Content-Transfer-Encoding: base64";
        $body[] = "";
        $body[] = chunk_split(base64_encode($htmlContent));
        $body[] = "--{$boundary}--";
        $body[] = "";

        $payload = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $body);

        // In SMTP, lines starting with a period must be escaped with an extra period
        $payload = preg_replace('/^\./m', '..', $payload);

        $this->log('INFO', "Streaming message headers and MIME payload (" . strlen($payload) . " bytes)...");
        fwrite($this->socket, $payload . "\r\n.\r\n");

        $send_resp = $this->getResponse();
        if (substr($send_resp, 0, 3) !== '250') {
            throw new Exception("Failed to send message: " . trim($send_resp));
        }

        $this->log('INFO', "Message delivered successfully to {$toEmail} (Queue ID: " . trim($send_resp) . ")");
        return true;
    }

    /**
     * Gracefully closes socket
     */
    public function close() {
        if ($this->socket) {
            try {
                $this->sendCommand("QUIT");
            } catch (Exception $e) {
                // Ignore errors during disconnect
            }
            @fclose($this->socket);
            $this->socket = null;
            $this->log('INFO', "Socket connection closed gracefully.");
        }
    }

    public function __destruct() {
        $this->close();
    }
}

/**
 * Public base URL of the storefront for links and images inside emails, with
 * a trailing slash. Email clients cannot load "localhost", so set RK_SITE_URL
 * in config.php on the live server and the logo will show for recipients.
 */
function rk_mail_site_url() {
    if (defined('RK_SITE_URL') && RK_SITE_URL !== '') {
        return rtrim(RK_SITE_URL, '/') . '/';
    }
    $root = basename(dirname(__DIR__));
    if (!empty($_SERVER['HTTP_HOST'])) {
        $https  = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $host   = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $_SERVER['HTTP_HOST']);
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
        // Everything up to and including the project folder ("/clothingstore/")
        $pos    = strpos($script, '/' . $root . '/');
        $folder = $pos !== false ? substr($script, 0, $pos + strlen($root) + 2) : '/';
        return ($https ? 'https' : 'http') . '://' . $host . $folder;
    }
    return 'http://localhost/' . $root . '/';
}

/**
 * Branded HTML email: logo header, title, message, optional button, the
 * store's contact details and social links. Contact details come from
 * Admin › Site Branding, so they stay in step with the website.
 *
 * Built for email clients: table layout, inline styles, no web fonts or
 * background images, and blocks that stack on phones without media queries.
 *
 * $options (all optional):
 *   eyebrow     small label above the title, e.g. "Order confirmed"
 *   preheader   the preview line inboxes show next to the subject
 *   footer_note why the reader received this email
 */
function rk_build_luxury_email_template($title, $content_html, $action_url = '', $action_label = '', array $options = []) {
    $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };

    $brand    = function_exists('get_site_settings') ? (get_site_settings() ?: []) : [];
    $base     = rk_mail_site_url();
    $logo     = !empty($brand['header_logo']) ? $brand['header_logo'] : 'assets/images/logo/clothingstore-logo.webp';
    $logo_url = preg_match('#^https?://#i', $logo) ? $logo : $base . ltrim($logo, '/');
    $phone    = !empty($brand['contact_phone']) ? $brand['contact_phone'] : '+91 77374 74404';
    $email    = !empty($brand['contact_email']) ? $brand['contact_email'] : 'info@clothingstore.in';
    $wa       = !empty($brand['social_whatsapp']) ? $brand['social_whatsapp'] : 'https://wa.me/917737474404';
    $address  = !empty($brand['primary_address']) ? $brand['primary_address'] : 'S-30 II Floor Paliwal Complex Gumanpura';
    $hours    = !empty($brand['store_hours']) ? $brand['store_hours'] : '';
    $tel      = preg_replace('/[^0-9+]/', '', $phone);

    $eyebrow   = $options['eyebrow'] ?? '';
    $preheader = $options['preheader'] ?? '';
    $note      = $options['footer_note'] ?? 'You are receiving this email because of activity on your Clothing Store account.';

    // Palette: maroon, antique gold and ivory, matching the website
    $maroon = '#5a141b';
    $gold   = '#b88a37';
    $ink    = '#3a2925';
    $muted  = '#7a6a62';
    $ivory  = '#faf6ef';
    $line   = '#eadfce';
    $sans   = "'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
    $serif  = "Georgia, 'Times New Roman', serif";

    $button_html = '';
    if ($action_url !== '' && $action_label !== '') {
        $button_html = '
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0 8px;">
                                <tr>
                                    <td align="center" bgcolor="' . $maroon . '" style="border-radius: 999px; background: ' . $maroon . ';">
                                        <a href="' . $e($action_url) . '" target="_blank" style="display: inline-block; padding: 15px 34px; font-family: ' . $sans . '; font-size: 14px; font-weight: 600; letter-spacing: 0.04em; color: #fce7bb; text-decoration: none; border-radius: 999px;">' . $e($action_label) . ' &rarr;</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 14px 0 0; font-family: ' . $sans . '; font-size: 12px; line-height: 1.6; color: ' . $muted . ';">
                                Button not working? Copy this link into your browser:<br>
                                <a href="' . $e($action_url) . '" style="color: ' . $gold . '; word-break: break-all;">' . $e($action_url) . '</a>
                            </p>';
    }

    // One contact tile; tiles sit three across and wrap on narrow screens
    $tile = function ($label, $value, $href) use ($e, $sans, $gold, $ink, $line) {
        return '<div style="display: inline-block; width: 100%; max-width: 172px; vertical-align: top; margin: 0 0 10px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                        <tr>
                            <td style="padding: 14px 12px; border: 1px solid ' . $line . '; border-radius: 12px; background: #ffffff; text-align: center;">
                                <div style="font-family: ' . $sans . '; font-size: 10px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: ' . $gold . ';">' . $e($label) . '</div>
                                <a href="' . $e($href) . '" style="display: block; margin-top: 6px; font-family: ' . $sans . '; font-size: 13px; font-weight: 600; color: ' . $ink . '; text-decoration: none; word-break: break-word;">' . $e($value) . '</a>
                            </td>
                        </tr>
                    </table>
                </div>';
    };

    $socials = [];
    foreach (['social_instagram' => 'Instagram', 'social_facebook' => 'Facebook', 'social_youtube' => 'YouTube', 'social_pinterest' => 'Pinterest'] as $key => $label) {
        if (!empty($brand[$key])) {
            $socials[] = '<a href="' . $e($brand[$key]) . '" style="color: #f5c877; text-decoration: none;">' . $label . '</a>';
        }
    }

    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <title>' . $e($title) . '</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3ece1; -webkit-font-smoothing: antialiased;">
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0; font-size: 1px; line-height: 1px; color: #f3ece1;">' . $e($preheader) . '</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f3ece1" style="background-color: #f3ece1;">
        <tr>
            <td align="center" style="padding: 32px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 600px;">

                    <!-- Gold rule -->
                    <tr><td height="4" bgcolor="' . $gold . '" style="height: 4px; line-height: 4px; font-size: 0; background: ' . $gold . '; border-radius: 16px 16px 0 0;">&nbsp;</td></tr>

                    <!-- Logo -->
                    <tr>
                        <td align="center" bgcolor="' . $ivory . '" style="background: ' . $ivory . '; padding: 30px 24px 22px;">
                            <a href="' . $e($base) . '" target="_blank" style="text-decoration: none;">
                                <img src="' . $e($logo_url) . '" width="190" alt="Clothing Store — Pure Silks &amp; Fancy Sarees" style="display: block; width: 190px; max-width: 70%; height: auto; border: 0; margin: 0 auto; font-family: ' . $serif . '; font-size: 22px; color: ' . $maroon . ';">
                            </a>
                            <div style="margin-top: 12px; font-family: ' . $sans . '; font-size: 10.5px; letter-spacing: 0.24em; text-transform: uppercase; color: ' . $muted . ';">Pure Silks &middot; Fancy Sarees &middot; Kota</div>
                        </td>
                    </tr>

                    <!-- Message -->
                    <tr>
                        <td bgcolor="#ffffff" style="background: #ffffff; padding: 38px 36px 34px; border-left: 1px solid ' . $line . '; border-right: 1px solid ' . $line . ';">
                            ' . ($eyebrow !== '' ? '<div style="margin: 0 0 10px; font-family: ' . $sans . '; font-size: 11px; font-weight: 700; letter-spacing: 0.2em; text-transform: uppercase; color: ' . $gold . ';">' . $e($eyebrow) . '</div>' : '') . '
                            <h1 style="margin: 0 0 18px; font-family: ' . $serif . '; font-size: 26px; font-weight: normal; line-height: 1.25; color: ' . $maroon . ';">' . $e($title) . '</h1>
                            <div style="font-family: ' . $sans . '; font-size: 15px; line-height: 1.7; color: ' . $ink . ';">
                                ' . $content_html . '
                            </div>
                            ' . $button_html . '
                            <p style="margin: 30px 0 0; padding-top: 22px; border-top: 1px solid ' . $line . '; font-family: ' . $sans . '; font-size: 14px; line-height: 1.6; color: ' . $ink . ';">
                                Warm regards,<br>
                                <strong style="color: ' . $maroon . ';">Team Clothing Store</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- Contact -->
                    <tr>
                        <td align="center" bgcolor="' . $ivory . '" style="background: ' . $ivory . '; padding: 28px 18px 18px; border-left: 1px solid ' . $line . '; border-right: 1px solid ' . $line . ';">
                            <div style="margin: 0 0 16px; font-family: ' . $serif . '; font-size: 17px; color: ' . $maroon . ';">We are here to help</div>
                            ' . $tile('Call us', $phone, 'tel:' . $tel) . '
                            ' . $tile('WhatsApp', 'Chat with us', $wa) . '
                            ' . $tile('Email', $email, 'mailto:' . $email) . '
                            <p style="margin: 8px 12px 0; font-family: ' . $sans . '; font-size: 12.5px; line-height: 1.7; color: ' . $muted . ';">
                                ' . $e($address) . ($hours !== '' ? '<br>Store hours: ' . $e($hours) : '') . '
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" bgcolor="' . $maroon . '" style="background: ' . $maroon . '; padding: 24px 24px 26px; border-radius: 0 0 16px 16px;">
                            ' . ($socials ? '<div style="margin: 0 0 12px; font-family: ' . $sans . '; font-size: 12.5px; font-weight: 600; letter-spacing: 0.06em; color: #f5c877;">' . implode(' &nbsp;&middot;&nbsp; ', $socials) . '</div>' : '') . '
                            <div style="font-family: ' . $sans . '; font-size: 12px; line-height: 1.6; color: #e9d8c4;">
                                <a href="' . $e($base) . '" style="color: #fbf3e6; text-decoration: none; font-weight: 600;">Visit our store</a>
                                &nbsp;&middot;&nbsp;
                                <a href="' . $e($base) . 'policies" style="color: #fbf3e6; text-decoration: none;">Shipping &amp; returns</a>
                            </div>
                            <div style="margin-top: 14px; font-family: ' . $sans . '; font-size: 11px; line-height: 1.6; color: #c9b39c;">
                                ' . $e($note) . '<br>
                                &copy; ' . date('Y') . ' Clothing Store. All rights reserved.
                            </div>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
}

/**
 * Universal mail dispatch function with database settings fallback
 */
function rk_send_mail($toEmail, $subject, $htmlBody, $altBody = '') {
    $settings = get_smtp_settings();
    if (!$settings || ($settings['status'] ?? '') !== 'active') {
        // Fallback to PHP native mail() if SMTP is not active
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $from     = !empty($settings['from_email']) ? $settings['from_email'] : 'orders@clothingstore.com';
        $fromName = !empty($settings['from_name']) ? $settings['from_name'] : 'Clothing Store';
        $headers .= "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$from}>\r\n";
        return @mail($toEmail, $subject, $htmlBody, $headers);
    }

    try {
        $mailer = new RKSmtpMailer($settings);
        $mailer->connect();
        $res = $mailer->send($toEmail, $subject, $htmlBody, $altBody);
        $mailer->close();
        return $res;
    } catch (Exception $e) {
        error_log("RK Mailer Error: " . $e->getMessage());
        return false;
    }
}

/* ==========================================================================
   CUSTOMER EMAILS
   Each builder returns ['subject', 'html', 'text'] so the same code renders
   the real email and any preview; the rk_email_* wrappers send it.
   ========================================================================== */

/** Absolute URL for an image path stored in the database. */
function rk_mail_asset_url($path) {
    $path = (string)$path;
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return rk_mail_site_url() . ltrim(preg_replace('#^\.\./#', '', $path), '/');
}

function rk_mail_rupees($amount) {
    return '&#8377;' . number_format((float)$amount, 0);
}

/** Welcome email for a newly registered customer. */
function rk_welcome_email_content(array $customer) {
    $e     = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
    $name  = trim((string)($customer['full_name'] ?? '')) ?: 'there';
    $first = strtok($name, ' ');
    $base  = rk_mail_site_url();

    // Promises below match the live site: Silk Mark, free shipping, Fall & Piku
    // and WhatsApp video shopping (see Admin › Policies and the homepage FAQ)
    $perks = [
        ['Silk Mark certified', 'Every pure silk saree carries its official Silk Mark tag.'],
        ['Free express shipping', 'Delivered across India at no extra cost.'],
        ['Fall &amp; Piku included', 'Finished and ready to drape when it reaches you.'],
        ['Live video shopping', 'See any weave up close on a WhatsApp video call before you buy.'],
    ];
    $perk_rows = '';
    foreach ($perks as $p) {
        $perk_rows .= '<tr>'
            . '<td width="28" valign="top" style="padding:0 0 14px;font-size:15px;line-height:1.5;color:#b88a37;">&#10022;</td>'
            . '<td valign="top" style="padding:0 0 14px;font-size:14px;line-height:1.55;color:#3a2925;"><strong style="color:#5a141b;">' . $p[0] . '</strong><br><span style="color:#7a6a62;">' . $p[1] . '</span></td>'
            . '</tr>';
    }

    $html = '<p style="margin:0 0 14px;">Dear ' . $e($first) . ',</p>'
        . '<p style="margin:0 0 14px;">Thank you for joining Clothing Store. Your account is ready, and we are delighted to welcome you to our family of saree lovers.</p>'
        . '<p style="margin:0 0 22px;">From festive pattu and organza silks to everyday cotton and office wear, every piece in our collection is hand-picked by our team in Kota.</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 6px;">'
        . '<tr><td style="padding:20px 20px 6px;background:#faf6ef;border:1px solid #eadfce;border-radius:12px;">'
        . '<div style="margin:0 0 14px;font-size:11px;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:#b88a37;">What you can look forward to</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $perk_rows . '</table>'
        . '</td></tr></table>'
        . '<p style="margin:20px 0 0;">Your account keeps your wishlist, bag, saved addresses and order history in one place. You can sign in any time with <strong>' . $e($customer['email'] ?? '') . '</strong>.</p>';

    $text = "Dear $first,\n\nThank you for joining Clothing Store. Your account is ready.\n\n"
        . "- Silk Mark certified pure silks\n- Free express shipping across India\n- Fall & Piku included\n- Live video shopping on WhatsApp\n\n"
        . "Start exploring: {$base}shop\n\nWarm regards,\nTeam Clothing Store";

    return [
        'subject' => 'Welcome to Clothing Store, ' . $first,
        'html'    => rk_build_luxury_email_template('Welcome to Clothing Store', $html, $base . 'shop', 'Explore the collection', [
            'eyebrow'     => 'Your account is ready',
            'preheader'   => 'Your account is ready. Discover Silk Mark certified sarees with free shipping across India.',
            'footer_note' => 'You are receiving this email because you created an account at Clothing Store.',
        ]),
        'text'    => $text,
    ];
}

/** Order confirmation, built from the saved order so it always matches the admin. */
function rk_order_email_content(PDO $pdo, $order_id) {
    $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };

    $stmt = $pdo->prepare("SELECT * FROM `orders` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => (int)$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        return null;
    }
    $items_stmt = $pdo->prepare("SELECT * FROM `order_items` WHERE `order_id` = :id ORDER BY `id` ASC");
    $items_stmt->execute([':id' => (int)$order_id]);
    $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

    $base   = rk_mail_site_url();
    $first  = strtok(trim((string)$order['customer_name']) ?: 'there', ' ');
    $num    = $order['order_number'];
    $date   = date('d M Y, h:i A', strtotime($order['created_at']));
    $is_cod = stripos((string)$order['payment_method'], 'cash') !== false;
    $label  = 'margin:0 0 6px;font-size:11px;font-weight:700;letter-spacing:0.16em;text-transform:uppercase;color:#b88a37;';
    $box    = 'padding:16px;background:#faf6ef;border:1px solid #eadfce;border-radius:12px;font-size:13.5px;line-height:1.6;color:#3a2925;';

    $rows = '';
    foreach ($items as $it) {
        $img  = rk_mail_asset_url($it['product_image']);
        $meta = array_filter([
            !empty($it['color']) ? 'Colour: ' . $it['color'] : '',
            !empty($it['blouse']) ? 'Blouse: ' . $it['blouse'] : '',
            'Qty: ' . (int)$it['quantity'],
        ]);
        $rows .= '<tr>'
            . '<td width="76" valign="top" style="padding:14px 14px 14px 0;border-bottom:1px solid #eadfce;">'
            . ($img !== '' ? '<img src="' . $e($img) . '" width="64" height="80" alt="" style="display:block;width:64px;height:80px;object-fit:cover;border-radius:8px;border:0;">' : '')
            . '</td>'
            . '<td valign="top" style="padding:14px 10px 14px 0;border-bottom:1px solid #eadfce;font-size:14px;line-height:1.45;color:#3a2925;">'
            . '<strong style="color:#5a141b;">' . $e($it['product_title']) . '</strong><br>'
            . '<span style="font-size:12.5px;color:#7a6a62;">' . $e(implode(' · ', $meta)) . '</span>'
            . '</td>'
            . '<td valign="top" align="right" style="padding:14px 0;border-bottom:1px solid #eadfce;font-size:14px;font-weight:600;color:#3a2925;white-space:nowrap;">' . rk_mail_rupees($it['total_price']) . '</td>'
            . '</tr>';
    }

    $line = function ($label, $value, $strong = false) {
        $style = $strong
            ? 'padding:12px 0 0;font-size:16px;font-weight:700;color:#5a141b;border-top:1px solid #eadfce;'
            : 'padding:4px 0;font-size:13.5px;color:#5c4a43;';
        return '<tr><td style="' . $style . '">' . $label . '</td><td align="right" style="' . $style . '">' . $value . '</td></tr>';
    };

    $address = $e($order['customer_name']) . '<br>'
        . $e($order['shipping_street']) . '<br>'
        . $e($order['shipping_city']) . ', ' . $e($order['shipping_state']) . ' &ndash; ' . $e($order['shipping_pincode']) . '<br>'
        . 'Phone: ' . $e($order['customer_phone']);

    // No payment gateway yet: the team confirms each order and then shares
    // payment details, or collects cash on delivery
    $payment_note = $order['payment_method'] === 'Wallet' ? 'This order is paid in full from your RK Wallet.' : ($is_cod
        ? 'Please keep the amount ready; you can pay in cash when your saree is delivered.'
        : 'Our team will call or WhatsApp you shortly to confirm your order and share the payment details.');

    $step = function ($n, $text, $last = false) {
        $pad = $last ? '0' : '0 0 10px';
        return '<tr><td width="30" valign="top" style="padding:' . $pad . ';font-family:Georgia,serif;font-size:15px;color:#b88a37;">' . $n . '</td>'
            . '<td style="padding:' . $pad . ';font-size:14px;line-height:1.55;color:#3a2925;">' . $text . '</td></tr>';
    };

    $html = '<p style="margin:0 0 14px;">Dear ' . $e($first) . ',</p>'
        . '<p style="margin:0 0 20px;">Thank you for shopping with Clothing Store. We have received your order and our team is already preparing it with care.</p>'

        // Order number band
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;"><tr>'
        . '<td bgcolor="#5a141b" style="padding:16px 18px;background:#5a141b;border-radius:12px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td style="font-size:11px;letter-spacing:0.16em;text-transform:uppercase;color:#e9d8c4;">Order number<br><span style="font-family:Georgia,serif;font-size:19px;letter-spacing:0.04em;text-transform:none;color:#fce7bb;white-space:nowrap;">' . $e($num) . '</span></td>'
        . '<td align="right" style="font-size:11px;letter-spacing:0.16em;text-transform:uppercase;color:#e9d8c4;">Placed on<br><span style="font-size:13.5px;letter-spacing:0;text-transform:none;color:#ffffff;">' . $e($date) . '</span></td>'
        . '</tr></table></td></tr></table>'

        // Items
        . '<div style="' . $label . '">Your order</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $rows . '</table>'

        // Totals
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:14px 0 24px;">'
        . $line('Subtotal', rk_mail_rupees($order['subtotal']))
        . ((float)($order['discount_amount'] ?? 0) > 0 ? $line('Coupon ' . htmlspecialchars((string)$order['coupon_code']), '− ' . rk_mail_rupees($order['discount_amount'])) : '')
        . $line('GST', rk_mail_rupees($order['tax_amount']))
        . $line('Shipping', '<span style="color:#2f6b3f;font-weight:600;">Free</span>')
        . $line('Total', rk_mail_rupees($order['total_amount']), true)
        . ((int)($order['wallet_paid_paise'] ?? 0) > 0 ? $line('Paid from RK Wallet', rk_mail_rupees($order['wallet_paid_paise'] / 100)) : '')
        . ($is_cod && (int)($order['wallet_paid_paise'] ?? 0) > 0 ? $line('Due on delivery', rk_mail_rupees(max(0, (float)$order['total_amount'] - $order['wallet_paid_paise'] / 100))) : '')
        . '</table>'

        // Delivery + payment: side by side on wide screens, stacked on phones
        . '<div style="font-size:0;line-height:0;">'
        . '<div style="display:inline-block;width:100%;max-width:256px;vertical-align:top;margin:0 12px 12px 0;line-height:normal;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="' . $box . '">'
        . '<div style="' . $label . '">Delivering to</div>' . $address
        . '</td></tr></table></div>'
        . '<div style="display:inline-block;width:100%;max-width:256px;vertical-align:top;margin:0 0 12px;line-height:normal;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="' . $box . '">'
        . '<div style="' . $label . '">Payment</div>'
        . $e($order['payment_method']) . '<br><span style="color:#7a6a62;font-size:13px;">' . $payment_note . '</span>'
        . '</td></tr></table></div>'
        . '</div>'

        // What happens next (timings from the Shipping & Returns policy)
        . '<div style="margin:14px 0 8px;font-size:11px;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:#b88a37;">What happens next</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
        . $step(1, 'We confirm your order and finish your saree with complimentary Fall &amp; Piku.')
        . $step(2, 'It is dispatched within 24 working hours by express courier.')
        . $step(3, 'Delivery usually takes 3&ndash;5 business days within India.', true)
        . '</table>'
        . (!empty($order['notes']) ? '<p style="margin:18px 0 0;font-size:13.5px;color:#7a6a62;"><strong style="color:#5a141b;">Your note to us:</strong> ' . $e($order['notes']) . '</p>' : '');

    $text = "Dear $first,\n\nThank you for your order with Clothing Store.\n\n"
        . "Order number: $num\nPlaced on: $date\n\n";
    foreach ($items as $it) {
        $text .= '- ' . $it['product_title'] . ' x' . (int)$it['quantity'] . ': Rs ' . number_format((float)$it['total_price']) . "\n";
    }
    $text .= "\nTotal (incl. GST, free shipping): Rs " . number_format((float)$order['total_amount']) . "\n"
        . ((int)($order['wallet_paid_paise'] ?? 0) > 0 ? 'Paid from RK Wallet: Rs ' . number_format($order['wallet_paid_paise'] / 100, 2) . "\n" : '')
        . ($is_cod && (int)($order['wallet_paid_paise'] ?? 0) > 0 ? 'Due on delivery: Rs ' . number_format(max(0, (float)$order['total_amount'] - $order['wallet_paid_paise'] / 100), 2) . "\n" : '')
        . 'Payment: ' . $order['payment_method'] . "\n" . $payment_note . "\n\n"
        . "View your order: {$base}profile?tab=orders\n\nWarm regards,\nTeam Clothing Store";

    return [
        'subject' => 'Order confirmed: ' . $num . ' | Clothing Store',
        'html'    => rk_build_luxury_email_template('Thank you for your order', $html, $base . 'profile?tab=orders', 'View your order', [
            'eyebrow'     => 'Order received',
            'preheader'   => 'We have received order ' . $num . ' and are preparing it with care.',
            'footer_note' => 'You are receiving this email because you placed an order at Clothing Store.',
        ]),
        'text'    => $text,
        'to'      => $order['customer_email'],
    ];
}

/** Send the welcome email. Never throws: a failed email must not block sign-up. */
function rk_email_welcome(array $customer) {
    try {
        if (empty($customer['email'])) {
            return false;
        }
        $mail = rk_welcome_email_content($customer);
        $ok   = rk_send_mail($customer['email'], $mail['subject'], $mail['html'], $mail['text']);
        if (!$ok) {
            error_log('Welcome email could not be sent to ' . $customer['email'] . '. Check Admin › SMTP Settings.');
        }
        return $ok;
    } catch (Throwable $t) {
        error_log('Welcome email failed: ' . $t->getMessage());
        return false;
    }
}

/** Send the order confirmation. Never throws: a failed email must not undo an order. */
function rk_email_order_confirmation(PDO $pdo, $order_id) {
    try {
        $mail = rk_order_email_content($pdo, $order_id);
        if (!$mail || empty($mail['to'])) {
            return false;
        }
        $ok = rk_send_mail($mail['to'], $mail['subject'], $mail['html'], $mail['text']);
        if (!$ok) {
            error_log('Order email for order #' . (int)$order_id . ' could not be sent. Check Admin › SMTP Settings.');
        }
        return $ok;
    } catch (Throwable $t) {
        error_log('Order email failed: ' . $t->getMessage());
        return false;
    }
}
