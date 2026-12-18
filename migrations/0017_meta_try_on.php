<?php
return function (PDO $pdo) {
    $pdo->exec('CREATE TABLE IF NOT EXISTS meta_try_on_settings (
        id TINYINT UNSIGNED PRIMARY KEY,
        api_key TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
};
