<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNisnToStudents extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('nisn', 'students')) {
            $this->forge->addColumn('students', [
                'nisn' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'after'      => 'student_code',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('nisn', 'students')) {
            $this->forge->dropColumn('students', 'nisn');
        }
    }
}
