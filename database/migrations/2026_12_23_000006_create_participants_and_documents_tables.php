<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE `participants` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `registration_code` VARCHAR(32) NOT NULL,
                `event_id` INT UNSIGNED NOT NULL,
                `region_id` SMALLINT UNSIGNED NOT NULL,
                `category_id` INT UNSIGNED NOT NULL,
                `nik` CHAR(16) DEFAULT NULL,
                `full_name` VARCHAR(150) NOT NULL,
                `gender` ENUM('L', 'P') NOT NULL,
                `birth_place` VARCHAR(100) DEFAULT NULL,
                `birth_date` DATE DEFAULT NULL,
                `phone` VARCHAR(25) DEFAULT NULL,
                `status` ENUM('pending', 'verified', 'revision', 'rejected') NOT NULL DEFAULT 'pending',
                `verification_notes` VARCHAR(500) DEFAULT NULL,
                `verified_by` INT UNSIGNED DEFAULT NULL,
                `verified_at` DATETIME DEFAULT NULL,
                `created_by` INT UNSIGNED DEFAULT NULL,
                `deleted_at` DATETIME DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_participants_reg_code` (`registration_code`),
                UNIQUE KEY `uq_participants_event_nik_category` (`event_id`, `nik`, `category_id`),
                KEY `idx_participants_event_status_created` (`event_id`, `status`, `created_at` DESC),
                KEY `idx_participants_event_category_status` (`event_id`, `category_id`, `status`),
                KEY `idx_participants_event_region_status` (`event_id`, `region_id`, `status`),
                KEY `idx_participants_full_name` (`full_name`),
                KEY `idx_participants_deleted_at` (`deleted_at`),
                KEY `idx_participants_verified_by` (`verified_by`),
                KEY `idx_participants_created_by` (`created_by`),
                CONSTRAINT `fk_participants_event_id`
                    FOREIGN KEY (`event_id`) REFERENCES `events` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_participants_region_id`
                    FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_participants_category_id`
                    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_participants_verified_by`
                    FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk_participants_created_by`
                    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE `participant_documents` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `participant_id` BIGINT UNSIGNED NOT NULL,
                `document_type` ENUM('ktp', 'kk', 'akta_lahir', 'foto', 'surat_tugas', 'lainnya') NOT NULL,
                `original_name` VARCHAR(255) NOT NULL,
                `storage_path` VARCHAR(500) NOT NULL,
                `mime_type` VARCHAR(100) NOT NULL,
                `file_size_bytes` INT UNSIGNED NOT NULL,
                `review_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
                `review_notes` VARCHAR(500) DEFAULT NULL,
                `reviewed_by` INT UNSIGNED DEFAULT NULL,
                `reviewed_at` DATETIME DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_participant_doc_type` (`participant_id`, `document_type`),
                KEY `idx_participant_docs_review_status` (`review_status`),
                KEY `idx_participant_docs_reviewed_by` (`reviewed_by`),
                CONSTRAINT `fk_participant_docs_participant_id`
                    FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_participant_docs_reviewed_by`
                    FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS `participant_documents`');
        $pdo->exec('DROP TABLE IF EXISTS `participants`');
    },
];

