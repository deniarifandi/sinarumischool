<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds a THIRD chapter test slot (ct3 + ct3_remedial) to gradebook_scores.
 *
 * The even-term (Term 2 / Term 4) gradebook now shows three editable CT
 * columns for the current term (CT 3, CT 4, CT 5) alongside the two raw
 * CT columns of the paired odd term (Term 1).
 *
 * NOTE: this table already existed and was altered directly on the dev DB
 * (the migration runner is out of sync), so guard with fieldExists().
 */
class AddCt3ToGradebookScores extends Migration
{
    public function up()
    {
        $fields = [];

        if (! $this->db->fieldExists('ct3', 'gradebook_scores')) {
            $fields['ct3'] = [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => true,
                'after'      => 'ct2_remedial',
            ];
        }

        if (! $this->db->fieldExists('ct3_remedial', 'gradebook_scores')) {
            $fields['ct3_remedial'] = [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => true,
                'after'      => 'ct3',
            ];
        }

        if ($fields) {
            $this->forge->addColumn('gradebook_scores', $fields);
        }
    }

    public function down()
    {
        $drop = array_values(array_filter(
            ['ct3', 'ct3_remedial'],
            fn ($col) => $this->db->fieldExists($col, 'gradebook_scores')
        ));

        if ($drop) {
            $this->forge->dropColumn('gradebook_scores', $drop);
        }
    }
}
