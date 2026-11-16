<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261108201901 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE abwesenheit (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, mitarbeiter_id INTEGER NOT NULL, von DATE NOT NULL --(DC2Type:date_immutable)
        , bis DATE NOT NULL --(DC2Type:date_immutable)
        , grund VARCHAR(255) DEFAULT NULL, CONSTRAINT FK_D36402054AB73DC1 FOREIGN KEY (mitarbeiter_id) REFERENCES mitarbeiter (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_D36402054AB73DC1 ON abwesenheit (mitarbeiter_id)');
        $this->addSql('CREATE TABLE mitarbeiter (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE abwesenheit');
        $this->addSql('DROP TABLE mitarbeiter');
    }
}
