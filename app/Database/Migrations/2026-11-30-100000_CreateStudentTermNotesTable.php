<?php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStudentTermNotesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'student_id' => ['type' => 'INT', 'unsigned' => true],
            'term_id'    => ['type' => 'INT', 'unsigned' => true],
            'note'       => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['student_id', 'term_id'], false, true);
        $this->forge->createTable('student_term_notes', true);
    }

    public function down()
    {
        $this->forge->dropTable('student_term_notes', true);
    }
}