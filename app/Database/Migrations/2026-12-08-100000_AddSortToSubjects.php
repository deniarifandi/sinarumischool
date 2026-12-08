<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSortToSubjects extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('sort', 'subjects')) {
            $this->forge->addColumn('subjects', [
                'sort' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                    'null'       => false,
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('sort', 'subjects')) {
            $this->forge->dropColumn('subjects', 'sort');
        }
    }
}
