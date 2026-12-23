<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `branches` (
                `id` SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(24) NOT NULL,
                `name` VARCHAR(120) NOT NULL,
                `description` TEXT DEFAULT NULL,
                `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_branches_code` (`code`),
                KEY `idx_branches_active_order` (`is_active`, `sort_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE `categories` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` SMALLINT UNSIGNED NOT NULL,
                `code` VARCHAR(32) NOT NULL,
                `name` VARCHAR(140) NOT NULL,
                `gender_scope` ENUM('putra', 'putri', 'campuran') NOT NULL DEFAULT 'campuran',
                `min_age` TINYINT UNSIGNED DEFAULT NULL,
                `max_age` TINYINT UNSIGNED DEFAULT NULL,
                `team_size` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_categories_code` (`code`),
                KEY `idx_categories_branch_active` (`branch_id`, `is_active`),
                CONSTRAINT `chk_categories_age_range`
                    CHECK (`max_age` IS NULL OR `min_age` IS NULL OR `max_age` >= `min_age`),
                CONSTRAINT `chk_categories_team_size`
                    CHECK (`team_size` >= 1),
                CONSTRAINT `fk_categories_branch_id`
                    FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `categories`');
        $pdo->exec('DROP TABLE IF EXISTS `branches`');
    },
];

