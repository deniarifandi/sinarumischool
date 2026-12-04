<?php

namespace App\Models;

use CodeIgniter\Model;

class TermModel extends Model
{
    protected $table = 'terms';
    protected $allowedFields = ['is_locked','semester_id','name','number','start_date','end_date','report_date','scheduled_lock_at','is_locked'];

public function getBySemester($semesterId)
{
    return $this->where('semester_id', $semesterId)
        ->orderBy('number', 'ASC')
        ->findAll();
}

    public function getActiveTerm($divisionId)
{
    return $this->select('terms.*, semesters.academic_year_id')
        ->join('semesters', 'semesters.id = terms.semester_id')
        ->join('academic_years', 'academic_years.id = semesters.academic_year_id')
        ->where('academic_years.is_active', 1)
        ->where('academic_years.division_id', $divisionId)
        ->where('terms.start_date <=', date('Y-m-d'))
        ->where('terms.end_date >=', date('Y-m-d'))
        ->first();
}

    public function lockTerm($termId)
{
    $db = \Config\Database::connect();
    $db->transStart();

    $this->update($termId, ['is_locked' => 1]);

    $db->table('gradebooks')
        ->where('term_id', $termId)
        ->where('lock_override', 0) // jangan sentuh yang sudah di-override
        ->update(['is_locked' => 1]);

    $db->transComplete();
    return $db->transStatus();
}

/**
     * Schedule an automatic lock (date/time in 'Y-m-d H:i:s').
     */
    public function scheduleLock($termId, string $when)
    {
        return (bool) $this->update($termId, ['scheduled_lock_at' => $when]);
    }

    /**
     * Cancel a pending scheduled lock.
     */
    public function cancelScheduledLock($termId)
    {
        return (bool) $this->update($termId, ['scheduled_lock_at' => null]);
    }

    /**
     * Apply every scheduled lock whose time has passed.
     *
     * There is no cron in this project, so this is called lazily whenever lock
     * state matters (gradebook index/save, academic-year detail, lock screens).
     */
    public function applyDueScheduledLocks(): void
    {
        $now = date('Y-m-d H:i:s');

        $due = $this->where('scheduled_lock_at IS NOT NULL')
            ->where('scheduled_lock_at <=', $now)
            ->findAll();

        foreach ($due as $dueTerm) {
            $this->update($dueTerm['id'], ['scheduled_lock_at' => null]);
            $this->lockTerm($dueTerm['id']);
        }
    }

public function unlockTerm($termId)
{
    $db = \Config\Database::connect();
    $db->transStart();

    $this->update($termId, ['is_locked' => 0]);

    $db->table('gradebooks')
        ->where('term_id', $termId)
        ->where('lock_override', 0)
        ->update(['is_locked' => 0]);

    $db->transComplete();
    return $db->transStatus();
}
}
