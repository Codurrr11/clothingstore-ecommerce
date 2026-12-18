# Cashfree payment setup

1. Run `C:\xampp\php\php.exe tools/setup-cashfree.php` once on each deployment before opening checkout/admin settings. This creates the payment tables and an encryption key. The local installation is already initialized.
2. Open Admin → Website Settings (`admin/site-branding#cashfree-settings`). Add the Cashfree Test App ID and Secret Key, select Test / Sandbox and enable Cashfree. Test and Live keys are saved separately; blank Secret Key fields keep the existing encrypted key.
3. Set `RK_SITE_URL` in `config.php` to the public HTTPS address including any subdirectory. Whitelist that domain in the Cashfree merchant dashboard.
4. Configure the Payments webhook at `RK_SITE_URL/cashfree-webhook` (POST). Subscribe to payment events. Localhost cannot receive external webhooks; return-page verification still works if the gateway accepts your development domain.
5. Complete a sandbox payment, cancellation and delayed-payment test with your merchant credentials. Then add Live credentials and select Live / Production. No real merchant payment has been tested by this implementation.

The integration uses Cashfree JS v3 hosted checkout and PG API version `2026-01-01`. The backend creates orders from database prices, checks amount/currency/order identity and fetches Cashfree's order status before marking payment paid. Raw-body HMAC validation protects webhooks. Duplicate success callbacks cannot repeat cart removal. Online orders remain pending until verified; COD orders follow the existing order flow.

Keep `includes/cashfree-key.php` backed up securely with the database. It is excluded from Git and direct HTTP access is blocked by the includes rule. Losing it prevents decrypting saved keys; changing merchant keys can also affect verification of existing pending orders. Stored secrets never appear in admin HTML or browser API responses.

Run `C:\xampp\php\php.exe tools/test-cashfree.php` for isolated in-memory SQLite tests. Tests make no real payment requests and never connect to the application database.

Official references:
- https://www.cashfree.com/docs/payments/online/web/redirect
- https://www.cashfree.com/docs/api-reference/payments/latest/orders/create-order
- https://www.cashfree.com/docs/payments/online/webhooks/signature-verification
