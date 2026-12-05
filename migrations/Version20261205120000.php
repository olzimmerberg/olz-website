<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205120000 extends AbstractMigration {
    public function getDescription(): string {
        return 'Add documentation to termin_templates';
    }

    public function up(Schema $schema): void {
        $this->addSql('ALTER TABLE termin_templates ADD documentation LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void {
        $this->addSql('ALTER TABLE termin_templates DROP documentation');
    }
}
