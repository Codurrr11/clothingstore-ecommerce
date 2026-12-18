<?php
/**
 * CLOTHING STORE — EDITORIAL CONTACT PAGE
 *
 * The boutique addresses come from the store_locations table (admin > Contact
 * Page > Store Locations) and the form posts back to this same file, storing
 * each submission in contact_enquiries for admin > Contact Page > Enquiries.
 */

require_once __DIR__ . '/includes/auth.php'; // before any session_start below, so the cookie gets its security flags
require_once __DIR__ . '/includes/products-data.php';

/* --------------------------------------------------------------------------
   FORM SUBMISSION — answers JSON to the page's own fetch, and falls back to a
   Post-Redirect-Get for a browser with scripting turned off.
   -------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

    $c_name    = trim($_POST['name'] ?? '');
    $c_email   = trim($_POST['email'] ?? '');
    $c_phone   = trim($_POST['phone'] ?? '');
    $c_subject = trim($_POST['subject'] ?? '');
    $c_message = trim($_POST['message'] ?? '');

    $result = ['success' => false, 'message' => ''];

    if ($c_name === '' || $c_email === '' || $c_message === '') {
        $result['message'] = 'Please fill in your name, email and message.';
    } elseif (!filter_var($c_email, FILTER_VALIDATE_EMAIL)) {
        $result['message'] = 'Please enter a valid email address.';
    } elseif (mb_strlen($c_name) > 150 || mb_strlen($c_email) > 190
              || mb_strlen($c_phone) > 40 || mb_strlen($c_subject) > 190) {
        $result['message'] = 'One of your details is too long. Please shorten it and try again.';
    } elseif (mb_strlen($c_message) > 5000) {
        $result['message'] = 'Your message is too long. Please keep it under 5000 characters.';
    } else {
        try {
            $c_pdo = get_db_connection();
            $stmt  = $c_pdo->prepare("
                INSERT INTO `contact_enquiries` (`name`, `email`, `phone`, `subject`, `message`)
                VALUES (:name, :email, :phone, :subject, :message)
            ");
            $stmt->execute([
                ':name'    => $c_name,
                ':email'   => $c_email,
                ':phone'   => $c_phone,
                ':subject' => $c_subject,
                ':message' => $c_message
            ]);
            $result['success'] = true;
            $result['message'] = 'Thank you for reaching out. Our team will contact you within 24 hours.';
        } catch (Exception $e) {
            error_log('Contact enquiry save failed: ' . $e->getMessage());
            $result['message'] = 'Something went wrong on our side. Please try again, or call us directly.';
        }
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
        exit;
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['contact_flash']      = $result['message'];
    $_SESSION['contact_flash_ok']   = $result['success'];
    header('Location: contact.php#contactForm');
    exit;
}

/* Boutique addresses, in the order set in the admin */
$rk_stores = [];
try {
    $store_pdo = get_db_connection();
    if ($store_pdo) {
        $rk_stores = $store_pdo->query(
            "SELECT * FROM `store_locations` ORDER BY `sort_order` ASC, `id` ASC"
        )->fetchAll();
    }
} catch (Exception $e) {
    error_log('Store locations fetch failed: ' . $e->getMessage());
}

$site_contact = get_site_settings($store_pdo ?? null);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$contact_flash    = $_SESSION['contact_flash'] ?? '';
$contact_flash_ok = !empty($_SESSION['contact_flash_ok']);
unset($_SESSION['contact_flash'], $_SESSION['contact_flash_ok']);

$page_title       = 'Contact Clothing Store | Store in Gumanpura, Kota';
$page_description = 'Visit or contact Clothing Store at S-30 II Floor Paliwal Complex Gumanpura: store address, phone (+91 77374 74404), WhatsApp and email.';
$page_css   = ['assets/css/pages.css', 'assets/css/contact-redesign.css'];
$page_js    = ['assets/js/contact.js'];
require_once __DIR__ . '/includes/seo.php';
$rk_logo     = rk_site_logo_url($site_contact['header_logo'] ?? 'assets/images/logo/clothingstore-logo.webp');
$page_schema = array_merge([rk_schema_site($rk_logo, $site_contact)[0]], rk_schema_stores($rk_stores, $rk_logo),
    [rk_schema_breadcrumbs([['Home', ''], ['Contact Us', 'contact']])]);

include 'includes/header.php';
?>

<main class="site-main contact-page contact-v2" id="contactPage">
    <section class="contact-hero-v2">
        <div class="contact-hero-v2__image" role="img" aria-label="Clothing Store apparel showroom"></div>
        <div class="contact-hero-v2__overlay"></div>
        <div class="contact-hero-v2__content">
            <nav class="contact-breadcrumbs" aria-label="Breadcrumb">
                <a href="index">Home</a><span aria-hidden="true">/</span><span>Contact Us</span>
            </nav>
            <p class="contact-v2__eyebrow">CLOTHING STORE · GUMANPURA</p>
            <h1>We would love<br>to hear from you.</h1>
            <p class="contact-hero-v2__lead">Whether you need sizing guidance, order support or want to visit our store, our team is here to help.</p>
            <div class="contact-hero-v2__actions">
                <a href="#contactForm" class="contact-v2-btn contact-v2-btn--solid">Send an enquiry</a>
                <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $site_contact['contact_phone'])); ?>" class="contact-v2-btn contact-v2-btn--ghost"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5.3 3.8 8 3.2l2.1 5-2 1.6a15 15 0 0 0 6.1 6.1l1.7-2 4.9 2.1-.6 2.7c-.2.9-1 1.5-1.9 1.5A15.5 15.5 0 0 1 3.8 5.7c0-.9.6-1.7 1.5-1.9Z"/></svg> <?php echo htmlspecialchars($site_contact['contact_phone']); ?></a>
            </div>
        </div>
    </section>

    <section class="contact-main-section contact-v2__body">
        <div class="contact-v2__intro">
            <p class="contact-v2__eyebrow">GET IN TOUCH</p>
            <h2>How can we help?</h2>
            <p>Choose the most convenient way to connect with our team.</p>
        </div>

        <div class="contact-support-grid" aria-label="Customer support options">
            <article class="contact-support-card">
                <span class="contact-support-card__icon"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5.3 3.8 8 3.2l2.1 5-2 1.6a15 15 0 0 0 6.1 6.1l1.7-2 4.9 2.1-.6 2.7c-.2.9-1 1.5-1.9 1.5A15.5 15.5 0 0 1 3.8 5.7c0-.9.6-1.7 1.5-1.9Z"/></svg></span>
                <p class="contact-support-card__kicker">Give us a call</p>
                <h3><a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $site_contact['contact_phone'])); ?>"><?php echo htmlspecialchars($site_contact['contact_phone']); ?></a></h3>
                <p class="contact-support-card__meta">Daily · <?php echo htmlspecialchars($site_contact['store_hours']); ?></p>
                <p><?php echo htmlspecialchars($site_contact['call_support_text']); ?></p>
                <a class="contact-support-card__action" href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $site_contact['contact_phone'])); ?>">Call now ↗</a>
            </article>
            <article class="contact-support-card contact-support-card--accent">
                <span class="contact-support-card__icon"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg></span>
                <p class="contact-support-card__kicker">Send an email</p>
                <h3><a href="mailto:<?php echo htmlspecialchars($site_contact['contact_email']); ?>"><?php echo htmlspecialchars($site_contact['contact_email']); ?></a></h3>
                <p class="contact-support-card__meta">Response time · <?php echo htmlspecialchars($site_contact['response_time']); ?></p>
                <p><?php echo htmlspecialchars($site_contact['email_support_text']); ?></p>
                <a class="contact-support-card__action" href="mailto:<?php echo htmlspecialchars($site_contact['contact_email']); ?>">Email us ↗</a>
            </article>
            <article class="contact-support-card">
                <span class="contact-support-card__icon"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                <p class="contact-support-card__kicker">Visit our store</p>
                <h3>Gumanpura, Kota</h3>
                <p class="contact-support-card__meta">Open daily · <?php echo htmlspecialchars($site_contact['store_hours']); ?></p>
                <p><?php echo htmlspecialchars($site_contact['primary_address']); ?></p>
                <a class="contact-support-card__action" href="https://maps.google.com/?q=<?php echo urlencode($site_contact['primary_address']); ?>" target="_blank" rel="noopener">Get directions ↗</a>
            </article>
        </div>

        <section class="contact-v2__form-wrap">
            <div class="contact-v2__form-copy">
                <p class="contact-v2__eyebrow">PERSONAL ASSISTANCE</p>
                <h2>Tell us what<br>you are looking for.</h2>
                <p>Share your requirements and our team will help you with sizing, fabric details, bulk/combo orders, or visiting our Gumanpura store.</p>
                <div class="contact-v2__promise"><span class="contact-v2__promise-icon" aria-hidden="true">✦</span><span><strong>Thoughtful, personal support</strong><small>From product selection to after-sales care.</small></span></div>
            </div>
            <div class="contact-v2__form-card">
                <div class="contact-form-alert<?php echo $contact_flash !== '' ? ' is-visible' : ''; ?><?php echo ($contact_flash !== '' && !$contact_flash_ok) ? ' is-error' : ''; ?>" id="formAlert"><?php echo $contact_flash !== '' ? htmlspecialchars($contact_flash) : 'Thank you for reaching out. Our team will contact you within 24 hours.'; ?></div>
                <form id="contactForm" class="contact-editorial-form" method="post" action="contact">
                    <input type="hidden" name="contact_submit" value="1">
                    <div class="contact-form-row">
                        <div class="contact-form-group"><label for="contactName" class="contact-form-label">Your name *</label><input type="text" id="contactName" name="name" class="contact-form-input" placeholder="Enter your name" required></div>
                        <div class="contact-form-group"><label for="contactEmail" class="contact-form-label">Email address *</label><input type="email" id="contactEmail" name="email" class="contact-form-input" placeholder="you@example.com" required></div>
                    </div>
                    <div class="contact-form-row">
                        <div class="contact-form-group"><label for="contactPhone" class="contact-form-label">Phone number</label><input type="tel" id="contactPhone" name="phone" class="contact-form-input" placeholder="+91 00000 00000"></div>
                        <div class="contact-form-group"><label for="contactSubject" class="contact-form-label">How can we help? *</label><select id="contactSubject" name="subject" class="contact-form-select" required><option value="" disabled selected>Choose an enquiry</option><option value="Product Enquiry">Product enquiry</option><option value="Sizing & Fit">Sizing &amp; fit help</option><option value="Order Support">Order support</option><option value="Bulk / Combo Order">Bulk / combo order</option><option value="Store Visit">Store visit</option><option value="Other">Other</option></select></div>
                    </div>
                    <div class="contact-form-group contact-form-group--full"><label for="contactMessage" class="contact-form-label">Your message *</label><textarea id="contactMessage" name="message" class="contact-form-textarea" placeholder="Tell us how we can assist you..." required></textarea></div>
                    <button type="submit" class="contact-form-submit">Send message →</button>
                </form>
            </div>
        </section>
        
        <!-- Legacy editorial content removed in contact redesign -->
        <div class="contact-v2__legacy" hidden>
        <!-- Breadcrumbs -->
        <nav class="contact-breadcrumbs" aria-label="Breadcrumb">
            <a href="index">Home</a>
            <span aria-hidden="true">/</span>
            <span>Contact Us</span>
        </nav>

        <!-- Giant Bold Statement Title -->
        <span class="rk-script rk-script--lg">say hello</span>
        <h2 class="contact-statement-title">
            <span>Let's</span>
            <span>Contact Us</span>
        </h2>

        <!-- Editorial Grid: Form Left, Model Right -->
        <div class="contact-editorial-grid">
            
            <!-- Left Form Block -->
            <div class="contact-form-column">
                
                <div class="contact-form-alert<?php echo $contact_flash !== '' ? ' is-visible' : ''; ?><?php echo ($contact_flash !== '' && !$contact_flash_ok) ? ' is-error' : ''; ?>" id="formAlert">
                    <?php echo $contact_flash !== ''
                        ? htmlspecialchars($contact_flash)
                        : '✨ Thank you for reaching out. Our team will contact you within 24 hours.'; ?>
                </div>

                <form id="contactForm" class="contact-editorial-form" method="post" action="contact">
                    <input type="hidden" name="contact_submit" value="1">
                    
                    <div class="contact-form-row">
                        <div class="contact-form-group">
                            <label for="contactName" class="contact-form-label">Name</label>
                            <input type="text" id="contactName" name="name" class="contact-form-input" placeholder="Input your name" required>
                        </div>
                        <div class="contact-form-group">
                            <label for="contactEmail" class="contact-form-label">Email</label>
                            <input type="email" id="contactEmail" name="email" class="contact-form-input" placeholder="Input your email" required>
                        </div>
                    </div>

                    <div class="contact-form-row">
                        <div class="contact-form-group">
                            <label for="contactPhone" class="contact-form-label">Phone</label>
                            <input type="tel" id="contactPhone" name="phone" class="contact-form-input" placeholder="Input phone number" required>
                        </div>
                        <div class="contact-form-group">
                            <label for="contactSubject" class="contact-form-label">Category / Inquiry</label>
                            <select id="contactSubject" name="subject" class="contact-form-select" required>
                                <option value="" disabled selected>Select a Category</option>
                                <option value="Shirts">Shirts</option>
                                <option value="T-Shirts">T-Shirts</option>
                                <option value="Pants & Chinos">Pants &amp; Chinos</option>
                                <option value="Jackets">Jackets</option>
                                <option value="Value Combos">Value Combos</option>
                                <option value="Order & Delivery">Order &amp; Delivery</option>
                                <option value="Sizing & Exchange">Sizing &amp; Exchange</option>
                            </select>
                        </div>
                    </div>

                    <div class="contact-form-group contact-form-group--full">
                        <label for="contactMessage" class="contact-form-label">Message</label>
                        <textarea id="contactMessage" name="message" class="contact-form-textarea" placeholder="Input your message here" required></textarea>
                    </div>

                    <button type="submit" class="contact-form-submit">
                        Send Message &rarr;
                    </button>
                </form>
            </div>

            <!-- Right Model Portrait Box -->
            <div class="contact-model-column">
                <div class="contact-model-box">
                    <img src="assets/images/banners/clothing-banner-2.jpg" 
                         alt="Clothing Store Menswear Collection" 
                         class="contact-model-img"
                         loading="eager"
                         decoding="async">
                </div>
            </div>

        </div>

        <!-- Store Locations Block Below — managed in admin > Contact Page -->
        <div class="contact-support-grid" aria-label="Customer support options">
            <article class="contact-support-card">
                <span class="contact-support-card__icon"><i class="bi bi-telephone"></i></span>
                <p class="contact-support-card__kicker">Give us a call</p>
                <h2><a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $site_contact['contact_phone'])); ?>"><?php echo htmlspecialchars($site_contact['contact_phone']); ?></a></h2>
                <p class="contact-support-card__meta">Store Hours: <?php echo htmlspecialchars($site_contact['store_hours']); ?></p>
                <p><?php echo htmlspecialchars($site_contact['call_support_text']); ?></p>
                <a class="contact-support-card__action" href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $site_contact['contact_phone'])); ?>">Contact Us →</a>
            </article>
            <article class="contact-support-card">
                <span class="contact-support-card__icon"><i class="bi bi-envelope"></i></span>
                <p class="contact-support-card__kicker">Shoot us an email</p>
                <h2><a href="mailto:<?php echo htmlspecialchars($site_contact['contact_email']); ?>"><?php echo htmlspecialchars($site_contact['contact_email']); ?></a></h2>
                <p class="contact-support-card__meta">Average Response Time: <?php echo htmlspecialchars($site_contact['response_time']); ?></p>
                <p><?php echo htmlspecialchars($site_contact['email_support_text']); ?></p>
                <a class="contact-support-card__action" href="mailto:<?php echo htmlspecialchars($site_contact['contact_email']); ?>">Email Us →</a>
            </article>
            <article class="contact-support-card">
                <span class="contact-support-card__icon"><i class="bi bi-geo-alt"></i></span>
                <p class="contact-support-card__kicker">Meet us at store</p>
                <h2>Gumanpura, Kota</h2>
                <p class="contact-support-card__meta">Open daily: <?php echo htmlspecialchars($site_contact['store_hours']); ?></p>
                <p><?php echo htmlspecialchars($site_contact['primary_address']); ?></p>
                <a class="contact-support-card__action" href="https://maps.google.com/?q=<?php echo urlencode($site_contact['primary_address']); ?>" target="_blank" rel="noopener">Get Directions →</a>
            </article>
        </div>

        </div>

        <?php if ($rk_stores): ?>
        <div class="contact-stores-block" id="storeLocations">
            <div class="contact-stores-head">
                <div><p class="contact-v2__eyebrow">VISIT CLOTHING STORE</p><h2 class="contact-stores-title">Find a store near you</h2></div>
                <span class="contact-stores-eyebrow">PALIWAL COMPLEX · GUMANPURA</span>
            </div>

            <div class="contact-stores-grid">
                <?php foreach ($rk_stores as $store): ?>
                    <div class="store-item-col">
                        <div class="store-item-map">
                            <iframe
                                src="https://www.google.com/maps?q=<?php echo urlencode($store['address']); ?>&amp;output=embed"
                                title="Map for <?php echo htmlspecialchars($store['name']); ?>"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen></iframe>
                        </div>
                        <div>
                            <?php if (!empty($store['city'])): ?>
                                <div class="store-item-city"><?php echo htmlspecialchars($store['city']); ?></div>
                            <?php endif; ?>
                            <h3 class="store-item-name"><?php echo htmlspecialchars($store['name']); ?></h3>
                            <p class="store-item-address"><span class="store-item-detail-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span><span><?php echo htmlspecialchars($store['address']); ?></span></p>
                            <?php if (!empty($store['phone'])): ?>
                                <div class="store-item-meta">
                                    <div><span class="store-item-detail-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5.3 3.8 8 3.2l2.1 5-2 1.6a15 15 0 0 0 6.1 6.1l1.7-2 4.9 2.1-.6 2.7c-.2.9-1 1.5-1.9 1.5A15.5 15.5 0 0 1 3.8 5.7c0-.9.6-1.7 1.5-1.9Z"/></svg></span><a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $store['phone'])); ?>"><?php echo htmlspecialchars($store['phone']); ?></a></div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($store['map_url'])): ?>
                            <a href="<?php echo htmlspecialchars($store['map_url']); ?>" target="_blank" rel="noopener" class="store-item-link">
                                Get Directions &rarr;
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </section>

</main>

<?php include 'includes/footer.php'; ?>
