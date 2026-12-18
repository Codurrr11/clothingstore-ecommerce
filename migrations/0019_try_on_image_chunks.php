<?php
return function (PDO $pdo) {
    $pdo->exec('CREATE TABLE IF NOT EXISTS try_on_image_chunks (
        gallery_id BIGINT UNSIGNED NOT NULL,
        position INT UNSIGNED NOT NULL,
        image_data MEDIUMBLOB NOT NULL,
        PRIMARY KEY (gallery_id, position),
        FOREIGN KEY (gallery_id) REFERENCES customer_try_on_gallery(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
};
