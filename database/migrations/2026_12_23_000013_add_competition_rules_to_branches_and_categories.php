<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            ALTER TABLE `branches`
                ADD COLUMN `rounds_count` TINYINT UNSIGNED NOT NULL DEFAULT 2 AFTER `maqra_display_mode`,
                ADD COLUMN `draw_order_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 30 AFTER `rounds_count`,
                ADD COLUMN `signal_type` ENUM('lamp', 'bell', 'lamp_and_bell', 'timer_only', 'none') NOT NULL DEFAULT 'lamp' AFTER `draw_order_minutes`,
                ADD COLUMN `rules_json` JSON DEFAULT NULL AFTER `signal_type`
        ");

        $pdo->exec("
            ALTER TABLE `categories`
                ADD COLUMN `duration_prelim_label` VARCHAR(40) DEFAULT NULL AFTER `team_size`,
                ADD COLUMN `duration_final_label` VARCHAR(40) DEFAULT NULL AFTER `duration_prelim_label`,
                ADD COLUMN `maqra_draw_lead_minutes` SMALLINT UNSIGNED DEFAULT NULL AFTER `duration_final_label`,
                ADD COLUMN `maqra_draw_final_lead_minutes` SMALLINT UNSIGNED DEFAULT NULL AFTER `maqra_draw_lead_minutes`,
                ADD COLUMN `rules_json` JSON DEFAULT NULL AFTER `maqra_draw_final_lead_minutes`
        ");
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('
            ALTER TABLE `categories`
                DROP COLUMN `rules_json`,
                DROP COLUMN `maqra_draw_final_lead_minutes`,
                DROP COLUMN `maqra_draw_lead_minutes`,
                DROP COLUMN `duration_final_label`,
                DROP COLUMN `duration_prelim_label`
        ');

        $pdo->exec('
            ALTER TABLE `branches`
                DROP COLUMN `rules_json`,
                DROP COLUMN `signal_type`,
                DROP COLUMN `draw_order_minutes`,
                DROP COLUMN `rounds_count`
        ');
    },
];

