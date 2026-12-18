<?php
/** Customers, carts, orders and reviews. Demo rows and the demo admin are seeded on a local machine only. */
return function (PDO $pdo) {
    // Ensure customers table exists
    $cust_table_sql = "
        CREATE TABLE IF NOT EXISTS `customers` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `full_name` VARCHAR(150) NOT NULL,
            `email` VARCHAR(190) NOT NULL UNIQUE,
            `phone` VARCHAR(25) NOT NULL,
            `password` VARCHAR(255) NOT NULL,
            `gender` VARCHAR(20) DEFAULT NULL,
            `dob` DATE DEFAULT NULL,
            `preferred_weave` VARCHAR(255) DEFAULT 'Kanjivaram & Banarasi Pure Silk',
            `city` VARCHAR(100) DEFAULT NULL,
            `state` VARCHAR(100) DEFAULT NULL,
            `membership` VARCHAR(100) DEFAULT 'ROYAL HERITAGE MEMBER',
            `points` INT NOT NULL DEFAULT 1250,
            `avatar` VARCHAR(255) DEFAULT NULL,
            `status` ENUM('active', 'inactive', 'blocked') NOT NULL DEFAULT 'active',
            `remember_token` VARCHAR(100) DEFAULT NULL,
            `last_login` DATETIME DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`email`),
            INDEX (`phone`),
            INDEX (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($cust_table_sql);

    // Ensure customer_addresses table exists
    $cust_addr_sql = "
        CREATE TABLE IF NOT EXISTS `customer_addresses` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `customer_id` INT UNSIGNED NOT NULL,
            `tag` VARCHAR(50) NOT NULL DEFAULT 'PRIMARY RESIDENCE',
            `name` VARCHAR(150) NOT NULL,
            `phone` VARCHAR(25) NOT NULL,
            `street` TEXT NOT NULL,
            `city` VARCHAR(100) NOT NULL,
            `state` VARCHAR(100) NOT NULL,
            `pincode` VARCHAR(20) NOT NULL,
            `is_default` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`customer_id`),
            INDEX (`is_default`),
            CONSTRAINT `fk_customer_addresses_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($cust_addr_sql);

    // Ensure customer_wishlist table exists
    $cust_wishlist_sql = "
        CREATE TABLE IF NOT EXISTS `customer_wishlist` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `customer_id` INT UNSIGNED NOT NULL,
            `product_id` INT UNSIGNED NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uk_customer_product` (`customer_id`, `product_id`),
            INDEX (`customer_id`),
            INDEX (`product_id`),
            CONSTRAINT `fk_customer_wishlist_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($cust_wishlist_sql);

    // Ensure customer_cart table exists
    $cust_cart_sql = "
        CREATE TABLE IF NOT EXISTS `customer_cart` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `customer_id` INT UNSIGNED NOT NULL,
            `product_id` INT UNSIGNED NOT NULL,
            `color` VARCHAR(100) DEFAULT NULL,
            `blouse` VARCHAR(100) DEFAULT 'Unstitched Included',
            `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`customer_id`),
            INDEX (`product_id`),
            CONSTRAINT `fk_customer_cart_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($cust_cart_sql);

    try {
        $cust_cols = $pdo->query("SHOW COLUMNS FROM `customers`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('state', $cust_cols, true)) {
            $pdo->exec("ALTER TABLE `customers` ADD COLUMN `state` VARCHAR(100) DEFAULT NULL AFTER `city`");
        }
    } catch (PDOException $e) {
        // ignore if column exists
    }

    // Seed demo customer if table is empty (local development only)
    $cust_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `customers`")->fetchColumn();
    if ($cust_cnt === 0 && rk_is_local_env()) {
        $seed_cust = $pdo->prepare("
            INSERT INTO `customers` 
                (`full_name`, `email`, `phone`, `password`, `gender`, `dob`, `preferred_weave`, `city`, `membership`, `points`, `avatar`, `status`)
            VALUES 
                (:name, :email, :phone, :password, :gender, :dob, :weave, :city, :membership, :points, :avatar, 'active')
        ");
        $seed_cust->execute([
            ':name'       => 'Ananya Reddy',
            ':email'      => 'ananya.reddy@example.com',
            ':phone'      => '+91 98765 43210',
            ':password'   => password_hash('password123', PASSWORD_BCRYPT),
            ':gender'     => 'Female',
            ':dob'        => '1994-10-14',
            ':weave'      => 'Kanjivaram & Banarasi Pure Silk',
            ':city'       => 'Kota, Rajasthan',
            ':membership' => 'ROYAL HERITAGE MEMBER',
            ':points'     => 1250,
            ':avatar'     => 'assets/images/collections/kalanjali-silk-saree.jpg'
        ]);
        $demo_cust_id = (int)$pdo->lastInsertId();

        if ($demo_cust_id > 0) {
            $seed_addr = $pdo->prepare("
                INSERT INTO `customer_addresses` 
                    (`customer_id`, `tag`, `name`, `phone`, `street`, `city`, `state`, `pincode`, `is_default`)
                VALUES 
                    (:cid, :tag, :name, :phone, :street, :city, :state, :pincode, :is_default)
            ");
            $seed_addr->execute([
                ':cid'        => $demo_cust_id,
                ':tag'        => 'PRIMARY RESIDENCE',
                ':name'       => 'Ananya Reddy',
                ':phone'      => '+91 98765 43210',
                ':street'     => 'Plot No. 42, Road No. 12, Jubilee Hills',
                ':city'       => 'Kota',
                ':state'      => 'Rajasthan',
                ':pincode'    => '500033',
                ':is_default' => 1
            ]);
            $seed_addr->execute([
                ':cid'        => $demo_cust_id,
                ':tag'        => 'WORK / STUDIO',
                ':name'       => 'Ananya Reddy',
                ':phone'      => '+91 98765 43210',
                ':street'     => 'RK Heritage Arcade, Floor 3, Banjara Hills',
                ':city'       => 'Kota',
                ':state'      => 'Rajasthan',
                ':pincode'    => '500034',
                ':is_default' => 0
            ]);
        }
    }

    // Ensure orders table exists
    $orders_table_sql = "
        CREATE TABLE IF NOT EXISTS `orders` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `order_number` VARCHAR(50) NOT NULL UNIQUE,
            `customer_id` INT UNSIGNED DEFAULT NULL,
            `customer_name` VARCHAR(150) NOT NULL,
            `customer_email` VARCHAR(150) NOT NULL,
            `customer_phone` VARCHAR(25) NOT NULL,
            `shipping_street` TEXT NOT NULL,
            `shipping_city` VARCHAR(100) NOT NULL,
            `shipping_state` VARCHAR(100) NOT NULL,
            `shipping_pincode` VARCHAR(20) NOT NULL,
            `payment_method` VARCHAR(50) NOT NULL DEFAULT 'cod',
            `payment_status` ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
            `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `status` ENUM('placed', 'pending', 'confirmed', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'placed',
            `notes` TEXT DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`order_number`),
            INDEX (`customer_id`),
            INDEX (`status`),
            INDEX (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($orders_table_sql);

    // Ensure order_items table exists
    $order_items_sql = "
        CREATE TABLE IF NOT EXISTS `order_items` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `order_id` INT UNSIGNED NOT NULL,
            `product_id` INT UNSIGNED DEFAULT NULL,
            `product_title` VARCHAR(255) NOT NULL,
            `product_sku` VARCHAR(100) DEFAULT NULL,
            `product_image` VARCHAR(255) DEFAULT NULL,
            `color` VARCHAR(100) DEFAULT NULL,
            `blouse` VARCHAR(100) DEFAULT NULL,
            `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
            `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `total_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (`order_id`),
            INDEX (`product_id`),
            CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($order_items_sql);

    // Seed demo orders if empty (local development only)
    $orders_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `orders`")->fetchColumn();
    if ($orders_cnt === 0 && rk_is_local_env()) {
        $sample_prod = $pdo->query("SELECT * FROM `products` ORDER BY `id` ASC LIMIT 2")->fetchAll();
        $p1 = $sample_prod[0] ?? ['id' => 1, 'title' => 'Pure Kanjivaram Crimson Bridal Silk Saree', 'sku' => 'KAN-GLD-0042', 'price' => 38500, 'primary_image' => 'assets/images/collections/kalanjali-silk-saree.jpg'];
        $p2 = $sample_prod[1] ?? ['id' => 2, 'title' => 'Banarasi Katan Pure Silk Shikargah Saree', 'sku' => 'BAN-JAN-0019', 'price' => 28000, 'primary_image' => 'assets/images/collections/tussar-handloom-saree.jpg'];

        // Order 1: Status = Placed
        $seed_o1 = $pdo->prepare("
            INSERT INTO `orders` 
                (`order_number`, `customer_id`, `customer_name`, `customer_email`, `customer_phone`, `shipping_street`, `shipping_city`, `shipping_state`, `shipping_pincode`, `payment_method`, `payment_status`, `subtotal`, `tax_amount`, `total_amount`, `status`, `notes`, `created_at`)
            VALUES 
                (:num, :cid, :cname, :cemail, :cphone, :street, :city, :state, :pin, :pm, :pstatus, :sub, :tax, :tot, 'placed', :notes, NOW() - INTERVAL 2 HOUR)
        ");
        $seed_o1->execute([
            ':num'     => 'RK-ORD-8821',
            ':cid'     => 1,
            ':cname'   => 'Ananya Reddy',
            ':cemail'  => 'ananya.reddy@example.com',
            ':cphone'  => '+91 98765 43210',
            ':street'  => 'Plot No. 42, Road No. 12, Jubilee Hills',
            ':city'    => 'Kota',
            ':state'   => 'Rajasthan',
            ':pin'     => '500033',
            ':pm'      => 'UPI (Google Pay)',
            ':pstatus' => 'paid',
            ':sub'     => 38500.00,
            ':tax'     => 1925.00,
            ':tot'     => 40425.00,
            ':notes'   => 'Please ensure heavy gold tassel fall stitching on the pallu drape.'
        ]);
        $o1_id = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO `order_items` (`order_id`, `product_id`, `product_title`, `product_sku`, `product_image`, `color`, `blouse`, `quantity`, `unit_price`, `total_price`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$o1_id, $p1['id'], $p1['title'], $p1['sku'] ?? 'KAN-0042', $p1['primary_image'] ?? null, 'Crimson & Gold', '0.8m Unstitched Brocade', 1, 38500.00, 38500.00]);

        // Order 2: Status = Pending
        $seed_o2 = $pdo->prepare("
            INSERT INTO `orders` 
                (`order_number`, `customer_id`, `customer_name`, `customer_email`, `customer_phone`, `shipping_street`, `shipping_city`, `shipping_state`, `shipping_pincode`, `payment_method`, `payment_status`, `subtotal`, `tax_amount`, `total_amount`, `status`, `notes`, `created_at`)
            VALUES 
                (:num, :cid, :cname, :cemail, :cphone, :street, :city, :state, :pin, :pm, :pstatus, :sub, :tax, :tot, 'pending', :notes, NOW() - INTERVAL 1 DAY)
        ");
        $seed_o2->execute([
            ':num'     => 'RK-ORD-8819',
            ':cid'     => 4,
            ':cname'   => 'Amit',
            ':cemail'  => 'amit@gmail.com',
            ':cphone'  => '9057137074',
            ':street'  => 'Civil Lines, Near Circuit House',
            ':city'    => 'Jaipur',
            ':state'   => 'Rajasthan',
            ':pin'     => '302006',
            ':pm'      => 'Cash on Delivery',
            ':pstatus' => 'pending',
            ':sub'     => 28000.00,
            ':tax'     => 1400.00,
            ':tot'     => 29400.00,
            ':notes'   => 'Awaiting phone confirmation before packaging.'
        ]);
        $o2_id = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO `order_items` (`order_id`, `product_id`, `product_title`, `product_sku`, `product_image`, `color`, `blouse`, `quantity`, `unit_price`, `total_price`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$o2_id, $p2['id'], $p2['title'], $p2['sku'] ?? 'BAN-0019', $p2['primary_image'] ?? null, 'Antique Gold', 'Unstitched Included', 1, 28000.00, 28000.00]);

        // Order 3: Status = Cancelled
        $seed_o3 = $pdo->prepare("
            INSERT INTO `orders` 
                (`order_number`, `customer_id`, `customer_name`, `customer_email`, `customer_phone`, `shipping_street`, `shipping_city`, `shipping_state`, `shipping_pincode`, `payment_method`, `payment_status`, `subtotal`, `tax_amount`, `total_amount`, `status`, `notes`, `created_at`)
            VALUES 
                (:num, :cid, :cname, :cemail, :cphone, :street, :city, :state, :pin, :pm, :pstatus, :sub, :tax, :tot, 'cancelled', :notes, NOW() - INTERVAL 3 DAY)
        ");
        $seed_o3->execute([
            ':num'     => 'RK-ORD-8802',
            ':cid'     => 1,
            ':cname'   => 'Ananya Reddy',
            ':cemail'  => 'ananya.reddy@example.com',
            ':cphone'  => '+91 98765 43210',
            ':street'  => 'RK Heritage Arcade, Floor 3, Banjara Hills',
            ':city'    => 'Kota',
            ':state'   => 'Rajasthan',
            ':pin'     => '500034',
            ':pm'      => 'Credit Card',
            ':pstatus' => 'refunded',
            ':sub'     => 28000.00,
            ':tax'     => 1400.00,
            ':tot'     => 29400.00,
            ':notes'   => 'Customer requested cancellation due to change of date.'
        ]);
        $o3_id = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO `order_items` (`order_id`, `product_id`, `product_title`, `product_sku`, `product_image`, `color`, `blouse`, `quantity`, `unit_price`, `total_price`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$o3_id, $p2['id'], $p2['title'], $p2['sku'] ?? 'BAN-0019', $p2['primary_image'] ?? null, 'Deep Maroon', 'Unstitched Included', 1, 28000.00, 28000.00]);
    }

    // First admin is created through admin/register.php when admin_users is empty.

    // Ensure product_reviews table exists
    $reviews_table_sql = "
        CREATE TABLE IF NOT EXISTS `product_reviews` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `product_id` INT UNSIGNED NOT NULL,
            `customer_id` INT UNSIGNED NOT NULL,
            `customer_name` VARCHAR(150) NOT NULL,
            `customer_email` VARCHAR(150) NOT NULL,
            `customer_city` VARCHAR(100) DEFAULT 'India',
            `order_id` INT UNSIGNED DEFAULT NULL,
            `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
            `review_text` TEXT NOT NULL,
            `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            `admin_note` VARCHAR(255) DEFAULT NULL,
            `reviewed_by` INT UNSIGNED DEFAULT NULL,
            `reviewed_at` DATETIME DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`product_id`),
            INDEX (`customer_id`),
            INDEX (`order_id`),
            INDEX (`status`),
            INDEX (`created_at`),
            CONSTRAINT `fk_product_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_product_reviews_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($reviews_table_sql);

    // Ensure reviewed_by and reviewed_at exist on already-created tables
    try {
        $has_rev_at = (int)$pdo->query("
            SELECT COUNT(*) FROM information_schema.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_reviews' AND COLUMN_NAME = 'reviewed_at'
        ")->fetchColumn();
        if ($has_rev_at === 0) {
            $pdo->exec("ALTER TABLE `product_reviews` ADD COLUMN `reviewed_by` INT UNSIGNED DEFAULT NULL AFTER `admin_note`, ADD COLUMN `reviewed_at` DATETIME DEFAULT NULL AFTER `reviewed_by`");
        }
    } catch (Exception $e) {
        // Ignore if already present
    }


    // Seed sample approved reviews if empty (local development only: on a
    // live site they would show as fake star ratings in Google results)
    $revs_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews`")->fetchColumn();
    if ($revs_cnt === 0 && rk_is_local_env()) {
        $sample_p = $pdo->query("SELECT `id` FROM `products` ORDER BY `id` ASC LIMIT 1")->fetchColumn();
        $sample_c = $pdo->query("SELECT `id` FROM `customers` ORDER BY `id` ASC LIMIT 1")->fetchColumn();
        $sample_o = $pdo->query("SELECT `id` FROM `orders` ORDER BY `id` ASC LIMIT 1")->fetchColumn();
        if ($sample_p && $sample_c) {
            $seed_rev = $pdo->prepare("
                INSERT INTO `product_reviews` 
                    (`product_id`, `customer_id`, `customer_name`, `customer_email`, `customer_city`, `order_id`, `rating`, `review_text`, `status`, `created_at`)
                VALUES 
                    (:pid, :cid, :cname, :cemail, :ccity, :oid, :rating, :text, 'approved', :created_at)
            ");

            $sample_revs = [
                [
                    'name' => 'Ananya Iyer', 'email' => 'ananya.iyer@example.com', 'city' => 'Chennai', 'rating' => 5,
                    'text' => 'The zari work is far richer in person than on screen. I wore it for my sister\'s muhurtham and three people asked where it was woven. The fall and piku were already done, which saved me a trip to the tailor.',
                    'created_at' => date('Y-m-d H:i:s', strtotime('-18 days'))
                ],
                [
                    'name' => 'Meera Raghavan', 'email' => 'meera.r@example.com', 'city' => 'Bengaluru', 'rating' => 5,
                    'text' => 'Beautifully packed in a muslin wrap with a silk mark tag. The drape is soft without losing its body — it holds pleats properly all evening.',
                    'created_at' => date('Y-m-d H:i:s', strtotime('-28 days'))
                ],
                [
                    'name' => 'Shalini Deshmukh', 'email' => 'shalini.d@example.com', 'city' => 'Pune', 'rating' => 4,
                    'text' => 'Gorgeous saree and the colour is true to the photographs. Took a star off only because delivery ran two days past the estimate, but the quality made up for it.',
                    'created_at' => date('Y-m-d H:i:s', strtotime('-40 days'))
                ],
                [
                    'name' => 'Divya Nair', 'email' => 'divya.nair@example.com', 'city' => 'Kochi', 'rating' => 5,
                    'text' => 'My second purchase from Clothing Store. The blouse piece matches exactly and the pallu motif is hand-drawn, not printed. Worth every rupee.',
                    'created_at' => date('Y-m-d H:i:s', strtotime('-55 days'))
                ],
            ];

            foreach ($sample_revs as $sr) {
                $seed_rev->execute([
                    ':pid'        => (int)$sample_p,
                    ':cid'        => (int)$sample_c,
                    ':cname'      => $sr['name'],
                    ':cemail'     => $sr['email'],
                    ':ccity'      => $sr['city'],
                    ':oid'        => $sample_o ? (int)$sample_o : null,
                    ':rating'     => $sr['rating'],
                    ':text'       => $sr['text'],
                    ':created_at' => $sr['created_at']
                ]);
            }
        }
    }
};
