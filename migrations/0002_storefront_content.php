<?php
/** Home page, contact page and about page content, with the copy the site shipped with, plus the upload folders. */
return function (PDO $pdo) {
    // Ensure home hero slider table exists — the storefront hero
    //     carousel is driven entirely from these rows.
    $hero_table_sql = "
        CREATE TABLE IF NOT EXISTS `home_hero_slides` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `image` VARCHAR(255) NOT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($hero_table_sql);

    // Ensure home about-section table exists — a single row holding the
    //     storefront's "Clothing Store" editorial block.
    $about_table_sql = "
        CREATE TABLE IF NOT EXISTS `home_about_section` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(150) NOT NULL DEFAULT '',
            `left_label` VARCHAR(100) NOT NULL DEFAULT '',
            `left_text` TEXT,
            `right_label` VARCHAR(100) NOT NULL DEFAULT '',
            `right_text` TEXT,
            `image` VARCHAR(255) DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($about_table_sql);

    // Seed the about section with the copy the storefront shipped with,
    //     so the admin form opens populated rather than blank.
    $about_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `home_about_section`")->fetchColumn();
    if ($about_cnt === 0) {
        $about_seed = $pdo->prepare("
            INSERT INTO `home_about_section`
                (`id`, `title`, `left_label`, `left_text`, `right_label`, `right_text`, `image`)
            VALUES (1, :title, :ll, :lt, :rl, :rt, :image)
        ");
        $about_seed->execute([
            ':title' => 'Clothing Store',
            ':ll'    => 'Heritage',
            ':lt'    => 'Every drape begins at the loom. Motifs kept within weaving families for generations, set thread by thread over weeks of patient work.',
            ':rl'    => 'Elegance',
            ':rt'    => 'Quiet luxury, made to be worn. Sarees that carry you through weddings, festivals, and the ordinary evenings in between.',
            ':image' => 'assets/images/banners/about-image.webp'
        ]);
    }

    // Ensure the testimonials tables exist — one row for the section
    //     heading, one row per published review.
    $testi_head_sql = "
        CREATE TABLE IF NOT EXISTS `home_testimonials_section` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(150) NOT NULL DEFAULT '',
            `subtitle` VARCHAR(400) NOT NULL DEFAULT '',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($testi_head_sql);

    $testi_sql = "
        CREATE TABLE IF NOT EXISTS `home_testimonials` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(150) NOT NULL,
            `location` VARCHAR(150) NOT NULL DEFAULT '',
            `avatar` VARCHAR(255) DEFAULT NULL,
            `quote` TEXT NOT NULL,
            `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
            `review_date` DATE DEFAULT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($testi_sql);

    // Seed the testimonials with the copy the storefront shipped with,
    //     so the admin opens populated rather than blank.
    $testi_head_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `home_testimonials_section`")->fetchColumn();
    if ($testi_head_cnt === 0) {
        $pdo->prepare("
            INSERT INTO `home_testimonials_section` (`id`, `title`, `subtitle`)
            VALUES (1, :title, :subtitle)
        ")->execute([
            ':title'    => 'Words of Appreciation',
            ':subtitle' => 'Cherished experiences from women who celebrate their special moments in Clothing Store sarees'
        ]);
    }

    $testi_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `home_testimonials`")->fetchColumn();
    if ($testi_cnt === 0) {
        $seed_reviews = [
            ['Priya Sharma', 'Mumbai', 'assets/images/banners/about-image.webp', 'The Banarasi Kora silk saree I ordered for my sister’s wedding exceeded all expectations. The zari weave is so rich and surprisingly lightweight!', '2026-02-18'],
            ['Ananya Reddi', 'Kota', 'assets/images/products/banarasi-kora-saree.jpg', 'Clothing Store’s Soft Silk sarees are pure luxury. The drape is effortless and the colors are even more radiant and vibrant in person.', '2026-02-24'],
            ['Meera Iyer', 'Chennai', 'assets/images/collections/soft-silk-saree.jpg', 'Received my Kanjivaram pure silk saree within 3 days. Authentic handloom quality with pure silk mark certification. Truly royal!', '2026-03-02'],
            ['Kavita Patel', 'Ahmedabad', 'assets/images/collections/kuppadam-sico-saree.jpg', 'The Kuppadam Sico saree has such a royal peacock zari border! Got endless compliments at our family festival celebration.', '2026-03-10'],
            ['Sunita Bannerjee', 'Kolkata', 'assets/images/collections/kalanjali-silk-saree.jpg', 'I was hesitant to buy luxury sarees online, but Clothing Store’s customer care and prompt delivery won me over. Superb weaving quality!', '2026-03-15'],
        ];
        $testi_ins = $pdo->prepare("
            INSERT INTO `home_testimonials`
                (`name`, `location`, `avatar`, `quote`, `rating`, `review_date`, `sort_order`)
            VALUES (:name, :loc, :avatar, :quote, 5, :rdate, :sort)
        ");
        foreach ($seed_reviews as $i => $r) {
            $testi_ins->execute([
                ':name'   => $r[0],
                ':loc'    => $r[1],
                ':avatar' => $r[2],
                ':quote'  => $r[3],
                ':rdate'  => $r[4],
                ':sort'   => $i + 1
            ]);
        }
    }

    // Ensure the FAQ tables exist — one row for the section heading,
    //     one row per published question.
    $faq_head_sql = "
        CREATE TABLE IF NOT EXISTS `home_faq_section` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `eyebrow` VARCHAR(150) NOT NULL DEFAULT '',
            `title` VARCHAR(150) NOT NULL DEFAULT '',
            `subtitle` VARCHAR(500) NOT NULL DEFAULT '',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($faq_head_sql);

    $faq_sql = "
        CREATE TABLE IF NOT EXISTS `home_faqs` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `question` VARCHAR(400) NOT NULL,
            `answer` TEXT NOT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($faq_sql);

    // Seed the FAQ with the copy the storefront shipped with, so the
    //     admin opens populated rather than blank.
    $faq_head_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `home_faq_section`")->fetchColumn();
    if ($faq_head_cnt === 0) {
        $pdo->prepare("
            INSERT INTO `home_faq_section` (`id`, `eyebrow`, `title`, `subtitle`)
            VALUES (1, :eyebrow, :title, :subtitle)
        ")->execute([
            ':eyebrow'  => 'Frequently Asked Questions',
            ':title'    => 'Your questions answered',
            ':subtitle' => 'Everything about our handloom weaves, Silk Mark certification, worldwide delivery and custom tailoring — answered by the people who drape them.'
        ]);
    }

    $faq_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `home_faqs`")->fetchColumn();
    if ($faq_cnt === 0) {
        $seed_faqs = [
            ['Are all your sarees 100% authentic handloom with Silk Mark certification?', 'Yes, every pure silk saree from Clothing Store comes with official Silk Mark Organization of India certification, guaranteeing 100% pure silk yarns and authentic handloom zari craftsmanship.'],
            ['Do you offer complimentary Fall & Piku or custom blouse stitching?', 'We provide complimentary Fall and Piku finishing on all orders. Additionally, our master tailors offer bespoke blouse stitching services tailored to your exact measurements.'],
            ['What is the estimated delivery timeframe across India and worldwide?', 'Domestic orders within India are delivered within 3–5 business days via express courier. International orders are shipped via DHL/FedEx Express and reach you within 5–7 business days.'],
            ['Can I schedule a live video call to view saree colors and texture before buying?', 'Absolutely! We invite you to book a 1-on-1 WhatsApp video shopping session with our saree drapers to inspect thread work, zari sheen, and drape fluidity in real-time.'],
            ['What is your return, exchange, and order cancellation policy?', 'We offer a seamless 7-day exchange window for unstitched sarees in original condition with tags intact. If you receive a damaged product, we process instant replacements.'],
        ];
        $faq_ins = $pdo->prepare("
            INSERT INTO `home_faqs` (`question`, `answer`, `sort_order`)
            VALUES (:q, :a, :sort)
        ");
        foreach ($seed_faqs as $i => $f) {
            $faq_ins->execute([':q' => $f[0], ':a' => $f[1], ':sort' => $i + 1]);
        }
    }

    // Ensure the contact page tables exist — the boutique addresses
    //     shown on contact.php, and the enquiries its form collects.
    $stores_sql = "
        CREATE TABLE IF NOT EXISTS `store_locations` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `city` VARCHAR(150) NOT NULL DEFAULT '',
            `name` VARCHAR(150) NOT NULL,
            `address` TEXT NOT NULL,
            `phone` VARCHAR(40) NOT NULL DEFAULT '',
            `map_url` VARCHAR(500) NOT NULL DEFAULT '',
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($stores_sql);

    $enq_sql = "
        CREATE TABLE IF NOT EXISTS `contact_enquiries` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(150) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `phone` VARCHAR(40) NOT NULL DEFAULT '',
            `subject` VARCHAR(190) NOT NULL DEFAULT '',
            `message` TEXT NOT NULL,
            `status` ENUM('new', 'read') NOT NULL DEFAULT 'new',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (`status`),
            INDEX (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($enq_sql);

    // Seed the boutiques the contact page shipped with, so the admin
    //     opens populated rather than blank.
    $stores_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `store_locations`")->fetchColumn();
    if ($stores_cnt === 0) {
        $seed_stores = [
            ['Kota (Gumanpura)', 'Paliwal Complex, Gumanpura', 'S-30 II Floor Paliwal Complex Gumanpura, Kota, Rajasthan - 324007', '+91 88970 59175', 'https://maps.google.com/?q=Lig+67+Rd+Number+2+Gumanpura+Kota'],
            ['Kota (Dilsukhnagar)', 'Dilsukhnagar', '7, 28, beside Konark Theatre, 2nd lane, Dilsukhnagar, Kota, Rajasthan - 500060', '+91 73311 22443', 'https://maps.google.com/?q=Konark+Theatre+Dilsukhnagar+Kota'],
            ['Kota (Kothapet)', 'Kothapet Main Road', '11-8-117/2, Beside Victoria Memorial Metro Station, Kothapet Main Road, Kota - 500035', '+91 91004 72325', 'https://maps.google.com/?q=Victoria+Memorial+Metro+Station+Kothapet+Kota'],
            ['Kota (KPHB Phase 1)', 'KPHB Phase 1', 'MIG-224, NH65, K P H B Phase 1, Gumanpura, Kota, Rajasthan - 324007', '+91 97041 79175', 'https://maps.google.com/?q=MIG+224+KPHB+Phase+1+Kota'],
        ];
        $store_ins = $pdo->prepare("
            INSERT INTO `store_locations` (`city`, `name`, `address`, `phone`, `map_url`, `sort_order`)
            VALUES (:city, :name, :address, :phone, :map, :sort)
        ");
        foreach ($seed_stores as $i => $st) {
            $store_ins->execute([
                ':city'    => $st[0],
                ':name'    => $st[1],
                ':address' => $st[2],
                ':phone'   => $st[3],
                ':map'     => $st[4],
                ':sort'    => $i + 1
            ]);
        }
    }

    // Ensure about page banner table exists — holds the hero banner
    //     for the storefront's about.php page.
    $about_banner_table_sql = "
        CREATE TABLE IF NOT EXISTS `about_banner_section` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `eyebrow` VARCHAR(150) NOT NULL DEFAULT '',
            `script_title` VARCHAR(150) NOT NULL DEFAULT '',
            `title_line1` VARCHAR(150) NOT NULL DEFAULT '',
            `title_line2` VARCHAR(150) NOT NULL DEFAULT '',
            `description` TEXT,
            `image` VARCHAR(255) DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($about_banner_table_sql);

    $banner_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `about_banner_section`")->fetchColumn();
    if ($banner_cnt === 0) {
        $banner_seed = $pdo->prepare("
            INSERT INTO `about_banner_section`
                (`id`, `eyebrow`, `script_title`, `title_line1`, `title_line2`, `description`, `image`)
            VALUES (1, :eyebrow, :script, :t1, :t2, :desc, :image)
        ");
        $banner_seed->execute([
            ':eyebrow' => 'Built on Handloom Heritage',
            ':script'  => 'nine yards of it',
            ':t1'      => 'Clothing Store',
            ':t2'      => 'Handloom Weaves',
            ':desc'    => 'We bring life to pure silk threads, turning simple moments into lasting impressions with our blend of heritage craftsmanship and regal elegance. Join us on a journey where every weave is a testament to our passion for traditional saree artistry.',
            ':image'   => 'assets/images/banners/about-hero.jpg'
        ]);
    }

    // Ensure about pillars & services tables exist
    $pillars_sec_sql = "
        CREATE TABLE IF NOT EXISTS `about_pillars_section` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `heading_line1` VARCHAR(200) NOT NULL DEFAULT '',
            `heading_line2` VARCHAR(200) NOT NULL DEFAULT '',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($pillars_sec_sql);

    $pillars_sql = "
        CREATE TABLE IF NOT EXISTS `about_pillars` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `icon` VARCHAR(50) NOT NULL DEFAULT 'services',
            `label` VARCHAR(100) NOT NULL DEFAULT '',
            `description` TEXT NOT NULL,
            `link_text` VARCHAR(100) NOT NULL DEFAULT '',
            `link_url` VARCHAR(255) NOT NULL DEFAULT '',
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($pillars_sql);

    // Seed pillars section heading if empty
    $p_sec_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `about_pillars_section`")->fetchColumn();
    if ($p_sec_cnt === 0) {
        $pdo->prepare("
            INSERT INTO `about_pillars_section` (`id`, `heading_line1`, `heading_line2`)
            VALUES (1, :h1, :h2)
        ")->execute([
            ':h1' => 'Sourcing & styling beautiful',
            ':h2' => 'sarees for any occasion.'
        ]);
    }

    // Seed the 3 initial pillars if empty
    $p_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `about_pillars`")->fetchColumn();
    if ($p_cnt === 0) {
        $p_ins = $pdo->prepare("
            INSERT INTO `about_pillars` (`icon`, `label`, `description`, `link_text`, `link_url`, `sort_order`)
            VALUES (:icon, :label, :desc, :link_text, :link_url, :sort)
        ");
        $seed_pillars = [
            [
                'services',
                'Services',
                'Explore our bespoke saree services, tailored to add a touch of elegance and artistry to every occasion.',
                'Explore Services',
                'shop',
                1
            ],
            [
                'heritage',
                'Heritage',
                'Discover our authentic weaving techniques — a blend of pure silk, gold zari, and timeless craftsmanship.',
                'Discover Heritage',
                '#aboutIntro',
                2
            ],
            [
                'shop',
                'Shop',
                'Discover a curated selection of handwoven silk sarees, each piece crafted with love for your wardrobe.',
                'Shop Sarees',
                'shop',
                3
            ]
        ];
        foreach ($seed_pillars as $sp) {
            $p_ins->execute([
                ':icon'      => $sp[0],
                ':label'     => $sp[1],
                ':desc'      => $sp[2],
                ':link_text' => $sp[3],
                ':link_url'  => $sp[4],
                ':sort'      => $sp[5]
            ]);
        }
    }

    // About Page Story & Approach Sections (Intro & Approach)
    $story_sec_sql = "
        CREATE TABLE IF NOT EXISTS `about_story_sections` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `section_key` VARCHAR(50) NOT NULL UNIQUE,
            `eyebrow` VARCHAR(100) NOT NULL DEFAULT '',
            `title` VARCHAR(255) NOT NULL DEFAULT '',
            `description` TEXT NOT NULL,
            `image` VARCHAR(255) NOT NULL DEFAULT '',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($story_sec_sql);

    // Seed intro & approach sections if empty
    $story_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `about_story_sections`")->fetchColumn();
    if ($story_cnt === 0) {
        $stmt_story = $pdo->prepare("
            INSERT INTO `about_story_sections` (`section_key`, `eyebrow`, `title`, `description`, `image`)
            VALUES (:key, :eyebrow, :title, :desc, :image)
        ");
        $stmt_story->execute([
            ':key'     => 'intro',
            ':eyebrow' => 'About Clothing Store',
            ':title'   => 'Boutique Weavers, based in the heart of Swadeshi Varanasi.',
            ':desc'    => 'With a commitment to creativity, sustainability, and the finest craftsmanship, we transform natural silk threads into extraordinary heirlooms. Our handloom weavers reflect the dynamic spirit of authentic Indian heritage.',
            ':image'   => 'assets/images/banners/about-craft.jpg'
        ]);
        $stmt_story->execute([
            ':key'     => 'approach',
            ':eyebrow' => 'Our Approach',
            ':title'   => 'Our unique approach is what sets us apart.',
            ':desc'    => 'Our approach marries traditional craftsmanship with contemporary flair, making every creation distinctly unique. Personalization and silk mark purity are at the heart of what we do, ensuring each saree captivates and resonates.',
            ':image'   => 'assets/images/banners/about-artisan.jpg'
        ]);
    }

    // Ensure upload folders exist
    $prod_upload_dir = __DIR__ . '/../uploads/products';
    if (!is_dir($prod_upload_dir)) {
        @mkdir($prod_upload_dir, 0777, true);
    }

    $hero_upload_dir = __DIR__ . '/../uploads/hero';
    if (!is_dir($hero_upload_dir)) {
        @mkdir($hero_upload_dir, 0777, true);
    }

    $about_upload_dir = __DIR__ . '/../uploads/about';
    if (!is_dir($about_upload_dir)) {
        @mkdir($about_upload_dir, 0777, true);
    }

    $testi_upload_dir = __DIR__ . '/../uploads/testimonials';
    if (!is_dir($testi_upload_dir)) {
        @mkdir($testi_upload_dir, 0777, true);
    }

    $blog_upload_dir = __DIR__ . '/../uploads/blog';
    if (!is_dir($blog_upload_dir)) {
        @mkdir($blog_upload_dir, 0777, true);
    }
};
