<?php 
if (!isset($site_branding) && function_exists('get_site_settings')) {
    $site_branding = get_site_settings();
}
$footer_logo_src = isset($site_branding['footer_logo']) ? rk_site_logo_url($site_branding['footer_logo']) : 'assets/images/logo/clothingstore-logo.webp';
$ig_url  = !empty($site_branding['social_instagram']) ? $site_branding['social_instagram'] : 'https://www.instagram.com/clothingstore';
$fb_url  = !empty($site_branding['social_facebook']) ? $site_branding['social_facebook'] : 'https://www.facebook.com/clothingstore';
$wa_url  = !empty($site_branding['social_whatsapp']) ? $site_branding['social_whatsapp'] : 'https://wa.me/917737474404';
$pin_url = !empty($site_branding['social_pinterest']) ? $site_branding['social_pinterest'] : 'https://www.pinterest.com/clothingstore';
$yt_url  = !empty($site_branding['social_youtube']) ? $site_branding['social_youtube'] : '';
$contact_email = !empty($site_branding['contact_email']) ? $site_branding['contact_email'] : 'info@clothingstore.in';
$contact_phone = !empty($site_branding['contact_phone']) ? $site_branding['contact_phone'] : '+91 77374 74404';

// Address and mobile come from Admin > Invoice & GST settings, the same details
// printed on invoices. The site settings above remain the fallback.
$rk_seller = [];
try {
    if ($rk_footer_pdo = get_db_connection()) {
        $rk_seller = $rk_footer_pdo->query("SELECT `address_line`, `city`, `state`, `pincode`, `phone` FROM `invoice_settings` WHERE `id` = 1")->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {
    $rk_seller = [];
}
if (!empty($rk_seller['phone'])) {
    $contact_phone = $rk_seller['phone'];
}
$footer_address = implode(', ', array_filter(array_map('trim', [$rk_seller['address_line'] ?? '', $rk_seller['city'] ?? '', $rk_seller['state'] ?? ''])));
if ($footer_address === '') {
    $footer_address = 'S-30 II Floor Paliwal Complex Gumanpura';
} elseif (!empty($rk_seller['pincode'])) {
    $footer_address .= ' - ' . $rk_seller['pincode'];
}
$contact_phone_href = preg_replace('/[^0-9+]/', '', $contact_phone);
?>
<footer class="saree-footer" id="site-footer">
 <div class="saree-footer__inner">
  <div class="saree-footer__grid">
   <div class="saree-footer__brand">
    <a class="saree-footer__home-link" href="index" aria-label="Clothing Store home"><img class="saree-footer__logo" src="<?= htmlspecialchars($footer_logo_src) ?>" alt="Clothing Store — Pure Silks &amp; Fancy Sarees" loading="lazy" width="280" height="126"></a>
    <p class="saree-footer__tagline">Modern menswear &amp; everyday essentials. S-30 II Floor Paliwal Complex Gumanpura.</p>
    <h3 class="saree-footer__social-title">Follow us</h3>
                        <div class="site-footer__social-links">
                        <?php if (!empty($ig_url)): ?>
                        <a href="<?php echo htmlspecialchars($ig_url); ?>" target="_blank" rel="noopener" class="site-footer__social-icon site-footer__social-icon--instagram" aria-label="Instagram">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                            </svg>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($fb_url)): ?>
                        <a href="<?php echo htmlspecialchars($fb_url); ?>" target="_blank" rel="noopener" class="site-footer__social-icon site-footer__social-icon--facebook" aria-label="Facebook">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path>
                            </svg>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($wa_url)): ?>
                        <a href="<?php echo htmlspecialchars($wa_url); ?>" target="_blank" rel="noopener" class="site-footer__social-icon site-footer__social-icon--whatsapp" aria-label="WhatsApp">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                            </svg>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($pin_url)): ?>
                        <a href="<?php echo htmlspecialchars($pin_url); ?>" target="_blank" rel="noopener" class="site-footer__social-icon site-footer__social-icon--pinterest" aria-label="Pinterest">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9.5"></circle>
                                <path d="M10.6 20.6 12.5 13"></path>
                                <path d="M11.1 15.2c.5.7 1.3 1 2.1 1 2.3 0 3.8-2 3.8-4.6 0-2.6-2.2-4.6-5-4.6-3.1 0-5 2.2-5 4.6 0 1.1.5 2.2 1.3 2.6"></path>
                            </svg>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($yt_url)): ?>
                        <a href="<?php echo htmlspecialchars($yt_url); ?>" target="_blank" rel="noopener" class="site-footer__social-icon site-footer__social-icon--youtube" aria-label="YouTube">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"></path>
                                <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"></polygon>
                            </svg>
                        </a>
                        <?php endif; ?>
                    </div>

   </div>
   <details class="saree-footer__section" open>
    <summary>Shop</summary>
    <ul>
    <?php
     $rk_main_cats = array_filter($shop_categories ?? [], static function ($slug) { return empty($GLOBALS['shop_category_parent'][$slug]); }, ARRAY_FILTER_USE_KEY);
     foreach (array_slice($rk_main_cats, 0, 5, true) as $rk_cat_slug => $rk_cat_name): ?>
     <li><a href="<?= htmlspecialchars(rk_category_href($rk_cat_slug)) ?>"><?= htmlspecialchars($rk_cat_name) ?></a></li>
    <?php endforeach; ?>
     <li><a href="shop">Shop all</a></li>
    </ul>
   </details>
   <details class="saree-footer__section" open>
    <summary>Customer help</summary>
    <ul>
     <li><a href="policies#shipping">Shipping &amp; returns</a></li>
     <li><a href="profile?tab=orders">Your orders</a></li>
     <li><a href="policies#payments">Payment methods</a></li>
     <li><a href="policies#privacy">Privacy policy</a></li>
     <li><a href="policies#terms">Terms &amp; conditions</a></li>
     <li><a href="about">About us</a></li>
     <li><a href="contact">Contact us</a></li>
    </ul>
   </details>
   <section class="saree-footer__section saree-footer__contact" aria-labelledby="footerContactHeading">
    <h3 id="footerContactHeading">Visit &amp; connect</h3>
    <ul class="saree-footer__contact-list">
     <li class="saree-footer__address">
      <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 10c0 5-8 10-8 10S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
      <span><?= htmlspecialchars($footer_address) ?></span>
     </li>
     <li><a href="tel:<?= htmlspecialchars($contact_phone_href) ?>">
      <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M7 3H4a1 1 0 0 0-1 1c0 9.4 7.6 17 17 17a1 1 0 0 0 1-1v-3l-5-2-2 2a14 14 0 0 1-7-7l2-2-2-5Z"/></svg>
      <span><?= htmlspecialchars($contact_phone) ?></span>
     </a></li>
     <li><a href="mailto:<?= htmlspecialchars($contact_email) ?>">
      <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
      <span><?= htmlspecialchars($contact_email) ?></span>
     </a></li>
     <?php if (!empty($site_branding['store_hours'])): ?>
      <li class="saree-footer__hours">
       <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
       <span>Daily · <?= htmlspecialchars($site_branding['store_hours']) ?></span>
      </li>
     <?php endif; ?>
    </ul>
    <div class="saree-footer__actions">
     <a class="saree-footer__whatsapp" href="<?= htmlspecialchars($wa_url) ?>" target="_blank" rel="noopener"><img class="saree-footer__btn-logo" src="assets/images/brand/whatsapp.svg" alt="" width="24" height="24" loading="lazy"> Chat on WhatsApp</a>
     <a class="saree-footer__directions" href="contact#storeLocations"><img class="saree-footer__btn-logo" src="assets/images/brand/google-maps.svg" alt="" width="24" height="24" loading="lazy"> Get directions</a>
    </div>
   </section>
  </div>
  <div class="saree-footer__newsletter-row">
   <div><h3>Get new arrivals on WhatsApp</h3><p>Get updates when new clothing collections arrive.</p></div>
   <form class="saree-footer__newsletter" id="footerNewsletter" action="newsletter-subscribe" method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_customer_csrf_token()) ?>">
    <div class="saree-footer__subscribe-row"><label class="saree-footer__sr-only" for="footerMobile">WhatsApp mobile number</label><input id="footerMobile" type="tel" name="mobile" autocomplete="tel" maxlength="24" placeholder="WhatsApp mobile number" required><button type="submit">Subscribe</button></div>
    <label class="saree-footer__consent"><input type="checkbox" name="whatsapp_consent" value="1" required><span>I agree to receive new collection updates from Clothing Store on WhatsApp.</span></label>
    <p class="saree-footer__newsletter-note">Read our <a href="policies#privacy">privacy policy</a>. To unsubscribe, <a href="contact#contactForm">contact us</a>.</p>
    <p id="footerNewsletterStatus" role="status" aria-live="polite" hidden></p>
   </form>
  </div>
  <div class="saree-footer__bottom">
   <p>© <?= date('Y') ?> Clothing Store. All rights reserved. <a class="saree-footer__credit" href="https://shineing.digital">Design by Shineing.digital</a></p>
   <div class="saree-footer__payments">
    <ul class="site-footer__payment-row" aria-label="Accepted payment methods">
     <li class="site-footer__pay-logo" title="UPI"><img src="assets/images/payments/upi.svg" alt="UPI" width="46" height="24" loading="lazy"></li>
     <li class="site-footer__pay-logo" title="Google Pay"><img src="assets/images/payments/google-pay.svg" alt="Google Pay" width="46" height="24" loading="lazy"></li>
     <li class="site-footer__pay-logo" title="PhonePe"><img src="assets/images/payments/phonepe.svg" alt="PhonePe" width="46" height="24" loading="lazy"></li>
     <li class="site-footer__pay-logo" title="Paytm"><img src="assets/images/payments/paytm.svg" alt="Paytm" width="46" height="24" loading="lazy"></li>
     <li class="site-footer__pay-logo" title="Visa"><svg role="img" aria-label="Visa" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 324.68"><path fill="#1434cb" d="m651.19.5c-70.93,0-134.32,36.77-134.32,104.69,0,77.9,112.42,83.28,112.42,122.42,0,16.48-18.88,31.23-51.14,31.23-45.77,0-79.98-20.61-79.98-20.61l-14.64,68.55s39.41,17.41,91.73,17.41c77.55,0,138.58-38.57,138.58-107.66,0-82.32-112.89-87.54-112.89-123.86,0-12.91,15.5-27.05,47.66-27.05,36.29,0,65.89,14.99,65.89,14.99l14.33-66.2S696.61.5,651.18.5h0ZM2.22,5.5L.5,15.49s29.84,5.46,56.72,16.36c34.61,12.49,37.07,19.77,42.9,42.35l63.51,244.83h85.14L379.93,5.5h-84.94l-84.28,213.17-34.39-180.7c-3.15-20.68-19.13-32.48-38.68-32.48,0,0-135.41,0-135.41,0Zm411.87,0l-66.63,313.53h81L494.85,5.5h-80.76Zm451.76,0c-19.53,0-29.88,10.46-37.47,28.73l-118.67,284.8h84.94l16.43-47.47h103.48l9.99,47.47h74.95L934.12,5.5h-68.27Zm11.05,84.71l25.18,117.65h-67.45l42.28-117.65h0Z"/></svg></li>
     <li class="site-footer__pay-logo" title="Mastercard"><svg role="img" aria-label="Mastercard" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 618">
      <path fill="#EB001B" d="m308,0a309,309 0 1,0 2,0z"/>
      <path fill="#F79E1B" d="m690,0a309,309 0 1,0 2,0z"/>
      <path fill="#FF5F00" d="m500,66a309,309 0 0,0 0,486 309,309 0 0,0 0-486"/>
      </svg></li>
     <li class="site-footer__pay-logo" title="RuPay"><img src="assets/images/payments/rupay.svg" alt="RuPay" width="46" height="24" loading="lazy"></li>
    </ul>
   </div>
  </div>
 </div>
</footer>
<script src="assets/js/footer.js?v=<?= rk_asset_v('assets/js/footer.js') ?>" defer></script>

<div id="rkGlobalToast" class="rk-global-toast" role="status" aria-live="polite"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="assets/js/main.js?v=<?php echo rk_asset_v('assets/js/main.js'); ?>"></script>
<?php if (!empty($page_js)): foreach ((array) $page_js as $rk_js): ?>
<script src="<?php echo htmlspecialchars($rk_js); ?>?v=<?php echo rk_asset_v($rk_js); ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
