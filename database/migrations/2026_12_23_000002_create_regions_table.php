<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `regions` (
                `id` SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(16) NOT NULL,
                `name` VARCHAR(120) NOT NULL,
                `type` ENUM('kabupaten', 'kota', 'provinsi') NOT NULL DEFAULT 'kabupaten',
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_regions_code` (`code`),
                KEY `idx_regions_active_type_name` (`is_active`, `type`, `name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `regions`');
    },
];

