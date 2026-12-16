<?php
declare(strict_types=1);
namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216090000 extends AbstractMigration
{
    public function getDescription(): string { return 'Add stable attraction identifiers and reservation itinerary snapshots'; }
    public function isTransactional(): bool { return false; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE attraction ADD public_slug VARCHAR(60) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_SOLARIS_PUBLIC_SLUG ON attraction (public_slug)');
        $this->addSql('ALTER TABLE `order` ADD family_plan JSON DEFAULT NULL');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_SOLARIS_PUBLIC_SLUG ON attraction');
        $this->addSql('ALTER TABLE attraction DROP public_slug');
        $this->addSql('ALTER TABLE `order` DROP family_plan');
    }
}
