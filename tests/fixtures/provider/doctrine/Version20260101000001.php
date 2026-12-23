<?php

namespace TestDoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260101000001 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE doctrine_records (id INTEGER PRIMARY KEY, phinx_id INTEGER REFERENCES phinx_records (id))');
        $this->addSql('INSERT INTO doctrine_records (phinx_id) SELECT id FROM phinx_records');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE doctrine_records');
    }
}
