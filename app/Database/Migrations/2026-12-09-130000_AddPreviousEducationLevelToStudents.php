<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPreviousEducationLevelToStudents extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('previous_education_level', 'students')) {
            $this->forge->addColumn('students', [
                'previous_education_level' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'nisn',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('previous_education_level', 'students')) {
            $this->forge->dropColumn('students', 'previous_education_level');
        }
    }
}
