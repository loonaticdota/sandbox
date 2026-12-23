<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `activity_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED DEFAULT NULL,
                `action` VARCHAR(80) NOT NULL,
                `entity_type` VARCHAR(60) DEFAULT NULL,
                `entity_id` BIGINT UNSIGNED DEFAULT NULL,
                `description` VARCHAR(500) NOT NULL,
                `tone` ENUM('info', 'success', 'warning', 'danger') NOT NULL DEFAULT 'info',
                `ip_address` VARCHAR(45) DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_activity_logs_created_at` (`created_at` DESC),
                KEY `idx_activity_logs_entity` (`entity_type`, `entity_id`),
                KEY `idx_activity_logs_user_created` (`user_id`, `created_at` DESC),
                CONSTRAINT `fk_activity_logs_user_id`
                    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `activity_logs`');
    },
];

