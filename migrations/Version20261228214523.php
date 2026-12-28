<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228214523 extends AbstractMigration {
    public function getDescription(): string {
        return 'Add surrogate id to solv_events and link termine/solv_results via foreign keys';
    }

    public function up(Schema $schema): void {
        // Surrogate primary key for solv_events. `solv_uid` remains as an
        // indexed attribute (legacy numeric id); `solv_id` becomes unique.
        $this->addSql('ALTER TABLE solv_events ADD id INT NOT NULL AUTO_INCREMENT, ADD UNIQUE KEY `id_index` (`id`)');
        $this->addSql('ALTER TABLE solv_events DROP PRIMARY KEY, ADD PRIMARY KEY (`id`)');
        $this->addSql('ALTER TABLE solv_events DROP INDEX `id_index`');
        $this->addSql('CREATE INDEX solv_uid_index ON solv_events (solv_uid)');
        $this->addSql('CREATE UNIQUE INDEX solv_id_index ON solv_events (solv_id)');

        // Link solv_results to solv_events.id, backfilling from the legacy
        // numeric reference (`event` == solv_uid). Unmapped rows stay NULL.
        $this->addSql('ALTER TABLE solv_results ADD solv_event_id INT DEFAULT NULL');
        $this->addSql('UPDATE solv_results sr JOIN solv_events se ON se.solv_uid = sr.event SET sr.solv_event_id = se.id');
        $this->addSql('ALTER TABLE solv_results ADD CONSTRAINT FK_2D8673344A2BEDD4 FOREIGN KEY (solv_event_id) REFERENCES solv_events (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_2D8673344A2BEDD4 ON solv_results (solv_event_id)');

        // Link termine to solv_events.id, backfilling from `solv_uid`.
        $this->addSql('ALTER TABLE termine ADD solv_event_id INT DEFAULT NULL');
        $this->addSql('UPDATE termine t JOIN solv_events se ON se.solv_uid = t.solv_uid SET t.solv_event_id = se.id');
        $this->addSql('ALTER TABLE termine ADD CONSTRAINT FK_168C0A8F4A2BEDD4 FOREIGN KEY (solv_event_id) REFERENCES solv_events (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_168C0A8F4A2BEDD4 ON termine (solv_event_id)');
    }

    public function down(Schema $schema): void {
        $this->addSql('DROP INDEX solv_uid_index ON solv_events');
        $this->addSql('DROP INDEX solv_id_index ON solv_events');
        $this->addSql('ALTER TABLE solv_events MODIFY id INT NOT NULL');
        $this->addSql('ALTER TABLE solv_events DROP PRIMARY KEY, ADD PRIMARY KEY (`solv_uid`)');
        $this->addSql('ALTER TABLE solv_events DROP `id`');
        $this->addSql('ALTER TABLE solv_results DROP FOREIGN KEY FK_2D8673344A2BEDD4');
        $this->addSql('DROP INDEX IDX_2D8673344A2BEDD4 ON solv_results');
        $this->addSql('ALTER TABLE solv_results DROP solv_event_id');
        $this->addSql('ALTER TABLE termine DROP FOREIGN KEY FK_168C0A8F4A2BEDD4');
        $this->addSql('DROP INDEX IDX_168C0A8F4A2BEDD4 ON termine');
        $this->addSql('ALTER TABLE termine DROP solv_event_id');
    }
}
