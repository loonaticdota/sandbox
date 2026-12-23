<?php

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec("
            ALTER TABLE `branches`
                ADD COLUMN `maqra_display_mode`
                    ENUM('mushaf_page', 'verse_range', 'audio_cue', 'question_card', 'theme_prompt', 'hidden')
                    NOT NULL DEFAULT 'mushaf_page'
                AFTER `description`
        ");

        $pdo->exec("
            ALTER TABLE `event_categories`
                ADD COLUMN `maqra_display_mode`
                    ENUM('mushaf_page', 'verse_range', 'audio_cue', 'question_card', 'theme_prompt', 'hidden')
                    DEFAULT NULL
                AFTER `max_age_override`
        ");

        // Sensible defaults for seeded MTQ branches
        $defaults = [
            'TIL'  => 'mushaf_page',
            'HIF'  => 'audio_cue',
            'KHT'  => 'theme_prompt',
            'FAH'  => 'question_card',
            'SYR'  => 'theme_prompt',
            'TAF'  => 'question_card',
            'KTIQ' => 'theme_prompt',
        ];
        $stmt = $pdo->prepare('UPDATE `branches` SET `maqra_display_mode` = ? WHERE `code` = ?');
        foreach ($defaults as $code => $mode) {
            $stmt->execute([$mode, $code]);
        }
    },

    'down' => static function (PDO $pdo): void {
        $pdo->exec('ALTER TABLE `event_categories` DROP COLUMN `maqra_display_mode`');
        $pdo->exec('ALTER TABLE `branches` DROP COLUMN `maqra_display_mode`');
    },
];

