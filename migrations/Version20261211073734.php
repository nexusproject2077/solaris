<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211073734 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE creneau (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(150) NOT NULL, description LONGTEXT NOT NULL, date_heure DATETIME NOT NULL, capacite_max INT NOT NULL, places_restantes INT NOT NULL, max_enfants_par_adulte INT NOT NULL, prix_adulte DOUBLE PRECISION NOT NULL, prix_enfant DOUBLE PRECISION NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation_creneau (id INT AUTO_INCREMENT NOT NULL, nb_adultes INT NOT NULL, nb_enfants INT NOT NULL, prix_total DOUBLE PRECISION NOT NULL, reduction_appliquee DOUBLE PRECISION NOT NULL, created_at DATETIME NOT NULL, creneau_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_9EF330DA7D0729A9 (creneau_id), INDEX IDX_9EF330DAA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE reservation_creneau ADD CONSTRAINT FK_9EF330DA7D0729A9 FOREIGN KEY (creneau_id) REFERENCES creneau (id)');
        $this->addSql('ALTER TABLE reservation_creneau ADD CONSTRAINT FK_9EF330DAA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reservation_creneau DROP FOREIGN KEY FK_9EF330DA7D0729A9');
        $this->addSql('ALTER TABLE reservation_creneau DROP FOREIGN KEY FK_9EF330DAA76ED395');
        $this->addSql('DROP TABLE creneau');
        $this->addSql('DROP TABLE reservation_creneau');
    }
}
