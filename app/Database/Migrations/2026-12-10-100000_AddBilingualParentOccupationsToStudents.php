<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBilingualParentOccupationsToStudents extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('father_occupation_id', 'students')) {
            $this->forge->addColumn('students', [
                'father_occupation_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'father_occupation',
                ],
            ]);
        }

        if (! $this->db->fieldExists('mother_occupation_id', 'students')) {
            $this->forge->addColumn('students', [
                'mother_occupation_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'mother_occupation',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('father_occupation_id', 'students')) {
            $this->forge->dropColumn('students', 'father_occupation_id');
        }
        if ($this->db->fieldExists('mother_occupation_id', 'students')) {
            $this->forge->dropColumn('students', 'mother_occupation_id');
        }
    }
}
