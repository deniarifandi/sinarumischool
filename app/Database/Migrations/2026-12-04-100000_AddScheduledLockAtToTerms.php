<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds terms.scheduled_lock_at — a pending automatic lock for the term.
 *
 * There is no cron in this project, so `TermModel::applyDueScheduledLocks()`
 * is called lazily (gradebook index/save/saveObjective, academic-year detail,
 * lock screens): any term whose scheduled time has passed is locked and the
 * schedule cleared.
 *
 * The column was first added directly on the dev DB (migration runner is out
 * of sync with reality), so guard with fieldExists().
 */
class AddScheduledLockAtToTerms extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('scheduled_lock_at', 'terms')) {
            $this->forge->addColumn('terms', [
                'scheduled_lock_at' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'report_date',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('scheduled_lock_at', 'terms')) {
            $this->forge->dropColumn('terms', 'scheduled_lock_at');
        }
    }
}
