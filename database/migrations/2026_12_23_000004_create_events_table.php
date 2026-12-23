<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `events` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(120) NOT NULL,
                `name` VARCHAR(160) NOT NULL,
                `host_region_id` SMALLINT UNSIGNED DEFAULT NULL,
                `year` SMALLINT UNSIGNED NOT NULL,
                `starts_on` DATE NOT NULL,
                `ends_on` DATE NOT NULL,
                `registration_opens_at` DATETIME DEFAULT NULL,
                `registration_closes_at` DATETIME DEFAULT NULL,
                `status` ENUM('draft', 'registration', 'ongoing', 'completed', 'archived') NOT NULL DEFAULT 'draft',
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_events_slug` (`slug`),
                KEY `idx_events_status_year` (`status`, `year`),
                KEY `idx_events_host_region_id` (`host_region_id`),
                CONSTRAINT `chk_events_dates` CHECK (`ends_on` >= `starts_on`),
                CONSTRAINT `fk_events_host_region_id`
                    FOREIGN KEY (`host_region_id`) REFERENCES `regions` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `events`');
    },
];

