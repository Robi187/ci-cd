<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261108203236 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__mitarbeiter AS SELECT id, name FROM mitarbeiter');
        $this->addSql('DROP TABLE mitarbeiter');
        $this->addSql('CREATE TABLE mitarbeiter (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, benutzername VARCHAR(180) NOT NULL, roles CLOB NOT NULL --(DC2Type:json)
        , password VARCHAR(255) NOT NULL)');
        $this->addSql('INSERT INTO mitarbeiter (id, name) SELECT id, name FROM __temp__mitarbeiter');
        $this->addSql('DROP TABLE __temp__mitarbeiter');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B075170C2F6B2088 ON mitarbeiter (benutzername)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__mitarbeiter AS SELECT id, name FROM mitarbeiter');
        $this->addSql('DROP TABLE mitarbeiter');
        $this->addSql('CREATE TABLE mitarbeiter (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL)');
        $this->addSql('INSERT INTO mitarbeiter (id, name) SELECT id, name FROM __temp__mitarbeiter');
        $this->addSql('DROP TABLE __temp__mitarbeiter');
    }
}
