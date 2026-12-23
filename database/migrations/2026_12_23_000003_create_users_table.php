<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `users` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `role_id` TINYINT UNSIGNED NOT NULL,
                `region_id` SMALLINT UNSIGNED DEFAULT NULL,
                `username` VARCHAR(60) NOT NULL,
                `email` VARCHAR(160) DEFAULT NULL,
                `full_name` VARCHAR(120) NOT NULL,
                `password_hash` VARCHAR(255) NOT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `last_login_at` DATETIME DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_users_username` (`username`),
                UNIQUE KEY `uq_users_email` (`email`),
                KEY `idx_users_role_active` (`role_id`, `is_active`),
                KEY `idx_users_region_id` (`region_id`),
                CONSTRAINT `fk_users_role_id`
                    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_users_region_id`
                    FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `users`');
    },
];

