<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `event_categories` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `event_id` INT UNSIGNED NOT NULL,
                `category_id` INT UNSIGNED NOT NULL,
                `quota_per_region` SMALLINT UNSIGNED DEFAULT NULL,
                `min_age_override` TINYINT UNSIGNED DEFAULT NULL,
                `max_age_override` TINYINT UNSIGNED DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_event_categories_pair` (`event_id`, `category_id`),
                KEY `idx_event_categories_event_active` (`event_id`, `is_active`),
                KEY `idx_event_categories_category_id` (`category_id`),
                CONSTRAINT `chk_event_categories_age_override`
                    CHECK (`max_age_override` IS NULL OR `min_age_override` IS NULL OR `max_age_override` >= `min_age_override`),
                CONSTRAINT `fk_event_categories_event_id`
                    FOREIGN KEY (`event_id`) REFERENCES `events` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_event_categories_category_id`
                    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE `event_judges` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `event_id` INT UNSIGNED NOT NULL,
                `judge_id` INT UNSIGNED NOT NULL,
                `branch_id` SMALLINT UNSIGNED DEFAULT NULL,
                `role_title` VARCHAR(80) DEFAULT NULL,
                `decree_number` VARCHAR(120) DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_event_judges_pair` (`event_id`, `judge_id`),
                KEY `idx_event_judges_event_active` (`event_id`, `is_active`),
                KEY `idx_event_judges_judge_id` (`judge_id`),
                KEY `idx_event_judges_branch_id` (`branch_id`),
                CONSTRAINT `fk_event_judges_event_id`
                    FOREIGN KEY (`event_id`) REFERENCES `events` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_event_judges_judge_id`
                    FOREIGN KEY (`judge_id`) REFERENCES `judges` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_event_judges_branch_id`
                    FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `event_judges`');
        $pdo->exec('DROP TABLE IF EXISTS `event_categories`');
    },
];

