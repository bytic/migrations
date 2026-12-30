<?php

use Phinx\Migration\AbstractMigration;

class CreatePhinxRecords extends AbstractMigration
{
    public function change(): void
    {
        $this->table('phinx_records')->create();
    }
}
