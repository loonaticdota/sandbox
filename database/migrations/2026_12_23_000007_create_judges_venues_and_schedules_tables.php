<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `judges` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `region_id` SMALLINT UNSIGNED DEFAULT NULL,
                `full_name` VARCHAR(150) NOT NULL,
                `expertise` VARCHAR(160) DEFAULT NULL,
                `phone` VARCHAR(25) DEFAULT NULL,
                `email` VARCHAR(160) DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_judges_active_name` (`is_active`, `full_name`),
                KEY `idx_judges_region_id` (`region_id`),
                CONSTRAINT `fk_judges_region_id`
                    FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE `venues` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `event_id` INT UNSIGNED NOT NULL,
                `name` VARCHAR(140) NOT NULL,
                `location` VARCHAR(255) DEFAULT NULL,
                `capacity` SMALLINT UNSIGNED DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_venues_event_name` (`event_id`, `name`),
                CONSTRAINT `fk_venues_event_id`
                    FOREIGN KEY (`event_id`) REFERENCES `events` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE `schedules` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `event_id` INT UNSIGNED NOT NULL,
                `category_id` INT UNSIGNED NOT NULL,
                `venue_id` INT UNSIGNED NOT NULL,
                `round` ENUM('penyisihan', 'semifinal', 'final') NOT NULL DEFAULT 'penyisihan',
                `starts_at` DATETIME NOT NULL,
                `ends_at` DATETIME DEFAULT NULL,
                `status` ENUM('scheduled', 'ongoing', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled',
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_schedules_event_venue_time` (`event_id`, `venue_id`, `starts_at`),
                KEY `idx_schedules_event_category_round` (`event_id`, `category_id`, `round`),
                KEY `idx_schedules_category_id` (`category_id`),
                KEY `idx_schedules_venue_id` (`venue_id`),
                CONSTRAINT `chk_schedules_times`
                    CHECK (`ends_at` IS NULL OR `ends_at` >= `starts_at`),
                CONSTRAINT `fk_schedules_event_id`
                    FOREIGN KEY (`event_id`) REFERENCES `events` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_schedules_category_id`
                    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_schedules_venue_id`
                    FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE `schedule_judges` (
                `schedule_id` BIGINT UNSIGNED NOT NULL,
                `judge_id` INT UNSIGNED NOT NULL,
                `assignment_role` ENUM('ketua', 'sekretaris', 'anggota', 'panitera') NOT NULL DEFAULT 'anggota',
                `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`schedule_id`, `judge_id`),
                KEY `idx_schedule_judges_judge_id` (`judge_id`),
                CONSTRAINT `fk_schedule_judges_schedule_id`
                    FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_schedule_judges_judge_id`
                    FOREIGN KEY (`judge_id`) REFERENCES `judges` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `schedule_judges`');
        $pdo->exec('DROP TABLE IF EXISTS `schedules`');
        $pdo->exec('DROP TABLE IF EXISTS `venues`');
        $pdo->exec('DROP TABLE IF EXISTS `judges`');
    },
];

