<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            ALTER TABLE `categories`
                ADD COLUMN `display_userid` VARCHAR(60) DEFAULT NULL AFTER `rules_json`,
                ADD COLUMN `display_password_hash` VARCHAR(255) DEFAULT NULL AFTER `display_userid`,
                ADD UNIQUE KEY `uq_categories_display_userid` (`display_userid`)
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec("
            ALTER TABLE `categories`
                DROP INDEX `uq_categories_display_userid`,
                DROP COLUMN `display_password_hash`,
                DROP COLUMN `display_userid`
        ");
    },
];

