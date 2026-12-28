<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228120000 extends AbstractMigration {
    public function getDescription(): string {
        return 'Migrate SOLV events to the new Swiss Orienteering fixtures';
    }

    public function up(Schema $schema): void {
        // Store all fields of the new fixtures CSV export. The legacy numeric
        // uid stays the primary key (`solv_uid`); the new UUID is `solv_id`.
        // The NOT NULL columns are added as nullable, backfilled, and only then
        // made NOT NULL, so that this also works on populated tables.
        $this->addSql('ALTER TABLE solv_events'
            .' ADD `solv_id` VARCHAR(36) DEFAULT NULL FIRST,'
            .' ADD `end_date` DATE DEFAULT NULL AFTER `date`,'
            .' ADD `fixture_type` LONGTEXT DEFAULT NULL AFTER `duration`,'
            .' ADD `distance` LONGTEXT DEFAULT NULL AFTER `kind`,'
            .' ADD `terrain` LONGTEXT DEFAULT NULL AFTER `distance`,'
            .' ADD `format` LONGTEXT DEFAULT NULL AFTER `terrain`,'
            .' ADD `championship` LONGTEXT DEFAULT NULL AFTER `type`,'
            .' ADD `is_ranking` INT DEFAULT NULL AFTER `championship`,'
            .' ADD `grouped_with` LONGTEXT DEFAULT NULL AFTER `is_ranking`,'
            .' ADD `sponsors` LONGTEXT DEFAULT NULL AFTER `club`,'
            .' ADD `start_lists` LONGTEXT DEFAULT NULL AFTER `start_link`,'
            .' ADD `result_lists` LONGTEXT DEFAULT NULL AFTER `rank_link`');
        $this->addSql('UPDATE solv_events SET'
            ." fixture_type = COALESCE(fixture_type, ''),"
            ." distance = COALESCE(distance, ''),"
            ." terrain = COALESCE(terrain, ''),"
            ." format = COALESCE(format, ''),"
            ." championship = COALESCE(championship, ''),"
            .' is_ranking = COALESCE(is_ranking, 0),'
            ." grouped_with = COALESCE(grouped_with, ''),"
            ." sponsors = COALESCE(sponsors, ''),"
            ." result_lists = COALESCE(result_lists, ''),"
            ." start_lists = COALESCE(start_lists, '')");
        $this->addSql('ALTER TABLE solv_events'
            .' MODIFY `fixture_type` LONGTEXT NOT NULL,'
            .' MODIFY `distance` LONGTEXT NOT NULL,'
            .' MODIFY `terrain` LONGTEXT NOT NULL,'
            .' MODIFY `format` LONGTEXT NOT NULL,'
            .' MODIFY `championship` LONGTEXT NOT NULL,'
            .' MODIFY `is_ranking` INT NOT NULL,'
            .' MODIFY `grouped_with` LONGTEXT NOT NULL,'
            .' MODIFY `sponsors` LONGTEXT NOT NULL,'
            .' MODIFY `result_lists` LONGTEXT NOT NULL,'
            .' MODIFY `start_lists` LONGTEXT NOT NULL');

        // Migrate the old region codes to the new region slugs.
        $this->addSql("UPDATE solv_events SET region = CASE region
            WHEN 'SR' THEN 'sr'
            WHEN 'ZH/SH' THEN 'zhsh'
            WHEN 'NWS' THEN 'nws'
            WHEN 'AG' THEN 'ag'
            WHEN 'GL/GR' THEN 'glgr'
            WHEN 'NOS' THEN 'nos'
            WHEN 'BE/SO' THEN 'beso'
            WHEN 'ZS' THEN 'zs'
            WHEN 'TI' THEN 'ti'
            WHEN 'AUSL.' THEN 'ausl'
            ELSE region
        END");

        // The entry portal used to be an int (1 = GO2OL, 2 = picoTIMING,
        // 3 = other). It now stores the new portal slug.
        $this->addSql('ALTER TABLE solv_events MODIFY `entryportal` LONGTEXT NOT NULL');
        $this->addSql("UPDATE solv_events SET entryportal = CASE entryportal
            WHEN '1' THEN 'ol-events'
            WHEN '2' THEN 'pico-events'
            ELSE ''
        END");
    }

    public function down(Schema $schema): void {
        $this->addSql("UPDATE solv_events SET entryportal = CASE entryportal
            WHEN 'ol-events' THEN '1'
            WHEN 'pico-events' THEN '2'
            ELSE '3'
        END");
        $this->addSql('ALTER TABLE solv_events MODIFY `entryportal` INT NOT NULL');
        $this->addSql('ALTER TABLE solv_events'
            .' DROP `solv_id`,'
            .' DROP `fixture_type`,'
            .' DROP `end_date`,'
            .' DROP `distance`,'
            .' DROP `terrain`,'
            .' DROP `format`,'
            .' DROP `championship`,'
            .' DROP `is_ranking`,'
            .' DROP `grouped_with`,'
            .' DROP `sponsors`,'
            .' DROP `result_lists`,'
            .' DROP `start_lists`');
    }
}
