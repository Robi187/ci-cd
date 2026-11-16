<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261108202841 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE verfuegbarkeit (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, mitarbeiter_id INTEGER NOT NULL, tag DATE NOT NULL --(DC2Type:date_immutable)
        , status VARCHAR(20) NOT NULL, CONSTRAINT FK_619FA6624AB73DC1 FOREIGN KEY (mitarbeiter_id) REFERENCES mitarbeiter (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_619FA6624AB73DC1 ON verfuegbarkeit (mitarbeiter_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_619FA6624AB73DC1389B783 ON verfuegbarkeit (mitarbeiter_id, tag)');
        $this->addSql('DROP TABLE abwesenheit');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE abwesenheit (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, mitarbeiter_id INTEGER NOT NULL, von DATE NOT NULL --(DC2Type:date_immutable)
        , bis DATE NOT NULL --(DC2Type:date_immutable)
        , grund VARCHAR(255) DEFAULT NULL COLLATE "BINARY", CONSTRAINT FK_D36402054AB73DC1 FOREIGN KEY (mitarbeiter_id) REFERENCES mitarbeiter (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_D36402054AB73DC1 ON abwesenheit (mitarbeiter_id)');
        $this->addSql('DROP TABLE verfuegbarkeit');
    }
}
