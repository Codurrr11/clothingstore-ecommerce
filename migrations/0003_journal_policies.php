<?php
/** Journal articles and policy pages, with their first content. */
return function (PDO $pdo) {
    // Journal / Blogs Table
    $blogs_sql = "
        CREATE TABLE IF NOT EXISTS `blogs` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `slug` VARCHAR(255) NOT NULL UNIQUE,
            `category` VARCHAR(100) NOT NULL DEFAULT 'AUTHENTICITY GUIDE',
            `cat_slug` VARCHAR(100) NOT NULL DEFAULT 'authenticity',
            `date` VARCHAR(50) NOT NULL DEFAULT '',
            `date_iso` DATE NOT NULL,
            `author` VARCHAR(100) NOT NULL DEFAULT 'RADHIKA SHARMA',
            `author_role` VARCHAR(150) NOT NULL DEFAULT 'Senior Handloom Archivist',
            `author_bio` TEXT NULL,
            `image` VARCHAR(255) NOT NULL DEFAULT '',
            `read_time` VARCHAR(50) NOT NULL DEFAULT '6 MIN READ',
            `tags` VARCHAR(255) NOT NULL DEFAULT '',
            `excerpt` TEXT NOT NULL,
            `quote` TEXT NOT NULL,
            `content_p1` TEXT NOT NULL,
            `content_p2` TEXT NOT NULL,
            `content_p3` TEXT NOT NULL,
            `is_published` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`date_iso`),
            INDEX (`cat_slug`),
            INDEX (`is_published`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($blogs_sql);

    // Seed blogs if table is empty
    $blog_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `blogs`")->fetchColumn();
    if ($blog_cnt === 0) {
        $blog_data_file = dirname(__DIR__) . '/includes/blog-data.php';
        if (file_exists($blog_data_file)) {
            require_once $blog_data_file;
        }

        $author_bios_map = [
            'RADHIKA SHARMA' => 'Radhika Sharma is a senior saree archivist and heritage curator at Clothing Store. She specializes in handloom Banarasi silk authentication, silver zari inspection, and royal bridal trousseau styling.',
            'MEERA IYER'     => 'Meera Iyer is a drape stylist working between our Chennai and Varanasi studios. She has dressed brides across four generations of the same families and teaches regional drape workshops each season.',
            'ANANYA RAO'     => 'Ananya Rao reports from the weaving clusters of Andhra Pradesh, Gujarat and Uttar Pradesh, documenting the artisans and techniques behind every weave we stock.',
        ];

        if (!empty($rk_blog_articles) && is_array($rk_blog_articles)) {
            $stmt_ins_blog = $pdo->prepare("
                INSERT INTO `blogs`
                    (`id`, `title`, `slug`, `category`, `cat_slug`, `date`, `date_iso`, `author`, `author_role`, `author_bio`, `image`, `read_time`, `tags`, `excerpt`, `quote`, `content_p1`, `content_p2`, `content_p3`, `is_published`)
                VALUES
                    (:id, :title, :slug, :category, :cat_slug, :date, :date_iso, :author, :author_role, :author_bio, :image, :read_time, :tags, :excerpt, :quote, :content_p1, :content_p2, :content_p3, 1)
            ");

            foreach ($rk_blog_articles as $art) {
                $tags_str = is_array($art['tags'] ?? null) ? implode(', ', $art['tags']) : ($art['tags'] ?? '');
                $slug_val = function_exists('rk_slugify') ? rk_slugify($art['title']) : strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $art['title']), '-'));
                $author_name = $art['author'] ?? 'RADHIKA SHARMA';
                $bio_val = $author_bios_map[$author_name] ?? $author_bios_map['RADHIKA SHARMA'];

                $stmt_ins_blog->execute([
                    ':id'          => (int)$art['id'],
                    ':title'       => $art['title'] ?? '',
                    ':slug'        => $slug_val,
                    ':category'    => $art['category'] ?? 'AUTHENTICITY GUIDE',
                    ':cat_slug'    => $art['cat_slug'] ?? 'authenticity',
                    ':date'        => $art['date'] ?? '',
                    ':date_iso'    => !empty($art['date_iso']) ? $art['date_iso'] : date('Y-m-d'),
                    ':author'      => $author_name,
                    ':author_role' => $art['author_role'] ?? 'Senior Handloom Archivist',
                    ':author_bio'  => $bio_val,
                    ':image'       => $art['image'] ?? '',
                    ':read_time'   => $art['read_time'] ?? '6 MIN READ',
                    ':tags'        => $tags_str,
                    ':excerpt'     => $art['excerpt'] ?? '',
                    ':quote'       => $art['quote'] ?? '',
                    ':content_p1'  => $art['content_p1'] ?? '',
                    ':content_p2'  => $art['content_p2'] ?? '',
                    ':content_p3'  => $art['content_p3'] ?? '',
                ]);
            }
        }
    }

    // Ensure policies_meta and policy_sections tables exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `policies_meta` (
            `id` INT UNSIGNED PRIMARY KEY DEFAULT 1,
            `eyebrow` VARCHAR(150) NOT NULL DEFAULT 'Good to know',
            `title` VARCHAR(150) NOT NULL DEFAULT 'Policies',
            `help_text` VARCHAR(255) NOT NULL DEFAULT 'Still unsure about something?',
            `help_link_text` VARCHAR(100) NOT NULL DEFAULT 'Talk to us →',
            `help_link_url` VARCHAR(255) NOT NULL DEFAULT 'contact',
            `last_updated` VARCHAR(100) NOT NULL DEFAULT '05 September 2026',
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $meta_count = (int)$pdo->query("SELECT COUNT(*) FROM `policies_meta`")->fetchColumn();
    if ($meta_count === 0) {
        $pdo->exec("
            INSERT INTO `policies_meta` (`id`, `eyebrow`, `title`, `help_text`, `help_link_text`, `help_link_url`, `last_updated`)
            VALUES (1, 'Good to know', 'Policies', 'Still unsure about something?', 'Talk to us →', 'contact', '05 September 2026')
        ");
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `policy_sections` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `slug` VARCHAR(60) NOT NULL UNIQUE,
            `label` VARCHAR(150) NOT NULL,
            `lead` TEXT NOT NULL,
            `body` MEDIUMTEXT NOT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`slug`),
            INDEX (`is_active`),
            INDEX (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $policy_count = (int)$pdo->query("SELECT COUNT(*) FROM `policy_sections`")->fetchColumn();
    if ($policy_count === 0) {
        $default_policies = [
            [
                'slug'       => 'shipping',
                'label'      => 'Shipping & Returns',
                'lead'       => 'Every saree is inspected, folded in muslin and dispatched from our Kota atelier.',
                'sort_order' => 1,
                'body'       => "Domestic orders are dispatched within 24 working hours and delivered in 3–5 business days by express courier. International orders ship via DHL or FedEx Express and arrive within 5–7 business days, with duties payable by the recipient.\n\nComplimentary Fall & Piku finishing is applied to every saree before dispatch unless you ask us to skip it. Sarees sent for custom blouse stitching add 7–10 working days to the dispatch window.\n\nUnstitched sarees may be exchanged within 7 days of delivery, provided the Silk Mark tag is intact and the saree has not been worn, washed or altered. Fall & Piku finishing does not affect exchange eligibility; blouse stitching does, as the fabric has been cut.\n\nIf a saree reaches you damaged in transit, send us photographs within 48 hours of delivery and we will arrange a replacement or a full refund at your preference, including return pickup at our cost."
            ],
            [
                'slug'       => 'payments',
                'label'      => 'Payment Methods',
                'lead'       => 'All prices are listed in Indian Rupees and are inclusive of GST.',
                'sort_order' => 2,
                'body'       => "We accept UPI, all major credit and debit cards, net banking from every major Indian bank, and wallet payments. International customers may pay by card or bank transfer.\n\nCash on Delivery is available on domestic orders up to ₹15,000, with a nominal handling fee collected at the door.\n\nFor bridal trousseau commissions we accept a 40% advance against the loom booking, with the balance due before dispatch. Advance payments on commissioned weaves are non-refundable once the warp has been set.\n\nWe never store card details. Payments are processed by our PCI-DSS compliant payment gateway, and refunds return to the original payment method within 5–7 working days of approval."
            ],
            [
                'slug'       => 'terms',
                'label'      => 'Terms & Conditions',
                'lead'       => 'The terms under which we sell handloom sarees through this website.',
                'sort_order' => 3,
                'body'       => "Every saree listed is a handloom or handcrafted piece. Slight irregularities in weave density, motif placement and colour are inherent to hand weaving and are not treated as defects. Where a listing carries a Silk Mark reference, that certification travels with the physical saree.\n\nProduct photographs are shot in natural daylight without colour retouching. Screen calibration still varies, so the saree you receive may differ marginally in tone from the image on your device.\n\nPrices, offers and availability may change without notice. An order is confirmed only once payment is received and we have sent a dispatch confirmation.\n\nAll imagery, written descriptions and journal articles on this site are the property of Clothing Store and may not be reproduced without written permission."
            ],
            [
                'slug'       => 'privacy',
                'label'      => 'Privacy Policy',
                'lead'       => 'What we collect, why we collect it, and what we never do with it.',
                'sort_order' => 4,
                'body'       => "We collect only what an order requires: your name, delivery address, phone number and email. Bridal commissions additionally involve measurements and event dates, held solely for the duration of the commission.\n\nYour details are shared with our courier partners and payment gateway strictly to fulfil your order. We do not sell, rent or trade customer data to anyone, for any purpose.\n\nJournal subscribers may unsubscribe from every email with a single click, and doing so removes the address from our mailing list entirely.\n\nYou may request a copy of the data we hold about you, or ask us to delete it, by writing to care@clothingstore.com. We respond within 30 days."
            ],
            [
                'slug'       => 'cookies',
                'label'      => 'Cookies Policy',
                'lead'       => 'A short list, because we use very few.',
                'sort_order' => 5,
                'body'       => "Essential cookies keep your shopping bag and wishlist intact as you move between pages. The site cannot function without them.\n\nPreference cookies remember small conveniences such as your last-used shop filters, so you do not have to reapply them on every visit.\n\nAnalytics cookies tell us which sarees and journal articles are being read, in aggregate. They do not identify you personally.\n\nYou can clear or block cookies from your browser settings at any time. Blocking essential cookies will prevent the bag and wishlist from working."
            ]
        ];

        $seed_policy_stmt = $pdo->prepare("
            INSERT INTO `policy_sections` (`slug`, `label`, `lead`, `body`, `sort_order`, `is_active`)
            VALUES (:slug, :label, :lead, :body, :sort_order, 1)
        ");

        foreach ($default_policies as $dp) {
            $seed_policy_stmt->execute([
                ':slug'       => $dp['slug'],
                ':label'      => $dp['label'],
                ':lead'       => $dp['lead'],
                ':body'       => $dp['body'],
                ':sort_order' => $dp['sort_order']
            ]);
        }
    }
};
