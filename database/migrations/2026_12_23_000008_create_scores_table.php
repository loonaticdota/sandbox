<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `scores` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `schedule_id` BIGINT UNSIGNED NOT NULL,
                `participant_id` BIGINT UNSIGNED NOT NULL,
                `judge_id` INT UNSIGNED NOT NULL,
                `criteria` VARCHAR(80) NOT NULL,
                `score` DECIMAL(6,2) UNSIGNED NOT NULL,
                `notes` VARCHAR(255) DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_scores_entry` (`schedule_id`, `participant_id`, `judge_id`, `criteria`),
                KEY `idx_scores_participant_schedule` (`participant_id`, `schedule_id`),
                KEY `idx_scores_judge_id` (`judge_id`),
                CONSTRAINT `fk_scores_schedule_id`
                    FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_scores_participant_id`
                    FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_scores_judge_id`
                    FOREIGN KEY (`judge_id`) REFERENCES `judges` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `scores`');
    },
];

