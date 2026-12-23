<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `maqras` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(32) NOT NULL,
                `branch_id` SMALLINT UNSIGNED DEFAULT NULL,
                `category_id` INT UNSIGNED DEFAULT NULL,
                `title` VARCHAR(160) NOT NULL,
                `display_mode` ENUM('mushaf_page', 'verse_range', 'audio_cue', 'question_card', 'theme_prompt', 'hidden') NOT NULL DEFAULT 'mushaf_page',
                `surah_name` VARCHAR(100) DEFAULT NULL,
                `juz_number` TINYINT UNSIGNED DEFAULT NULL,
                `page_number` SMALLINT UNSIGNED DEFAULT NULL,
                `verse_range` VARCHAR(40) DEFAULT NULL,
                `content` TEXT DEFAULT NULL,
                `notes` VARCHAR(255) DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_maqras_code` (`code`),
                KEY `idx_maqras_branch_mode` (`branch_id`, `display_mode`),
                KEY `idx_maqras_category_active` (`category_id`, `is_active`),
                CONSTRAINT `fk_maqras_branch_id`
                    FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk_maqras_category_id`
                    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `maqras`');
    },
];

