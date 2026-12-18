# Clothing Store

PHP + MySQL e-commerce storefront and admin panel for **Clothing Store** (shirts, t-shirts, pants, jackets, and combos).

## Tech Stack
- **Backend:** Core PHP, PDO (MySQL / MariaDB)
- **Frontend:** HTML5, CSS3 (central theme tokens in `assets/css/theme.css`), Vanilla JS, Bootstrap 5, jQuery, GSAP
- **Database:** `clothingstore`
- **Location:** S-30 II Floor Paliwal Complex, Gumanpura, Kota, Rajasthan

## Local Setup (XAMPP)
1. Place the project in `htdocs/clothingstore`.
2. Copy `config.sample.php` to `config.php` (ignored by Git) and set your database credentials (`clothingstore`).
3. Create the `clothingstore` database in MySQL / phpMyAdmin and import `database/clothingstore_db.sql` (and optionally `database/seed_clothing_demo.sql` for demo catalog data).
4. Start Apache and MySQL in XAMPP and open `http://localhost/clothingstore/`.
5. For first-time admin setup (when `admin_users` is empty), open `http://localhost/clothingstore/admin/register` to create the admin account.

## Project Structure
- `/` — Storefront pages (`index.php`, `shop.php`, `product-details.php`, `cart.php`, `checkout.php`, `profile.php`, `about.php`, `contact.php`, `blog.php`, `policies.php`, `login.php`)
- `includes/` — Shared storefront header, footer, mega menu, SEO, inventory, and mailer helpers
- `assets/` — Stylesheets (`theme.css`, `core.css`, `shop.css`, `pages.css`), scripts, and product/banner images
- `admin/` — Admin dashboard, product/category/tag management, orders, returns, site branding, FAQs, policies, blogs, and settings
- `database/` — SQL schema/dump (`clothingstore_db.sql`) and demo catalog seed (`seed_clothing_demo.sql`)
- `mobileapp/` — Companion mobile/Next.js frontend & backend endpoints (see `mobileapp/README.md`)
