<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentModel extends Model
{
    protected $table          = 'students';
    protected $primaryKey     = 'id';

    protected $allowedFields = [
    'division_id',
    'class_id',
    'name',
    'student_code',
    'nisn',
    'previous_education_level',
    'gender',
    'birthdate',
    'address',
    'murid_agama',

    'nickname',
    'birth_place',
    'nationality',
    'child_order',
    'family_status',
    'language',

    'father_name',
    'father_education',
    'father_occupation',
    'father_occupation_id',

    'mother_name',
    'mother_education',
    'mother_occupation',
    'mother_occupation_id',

    'guardian_name',
    'guardian_relationship',
    'parent_address',
    'parent_phone',

    'blood_type',
    'weight',
    'height',

    'medical_history',
    'immunization_history',
    'speech_development',
    'physical_condition',

    'admission_date',
    'admission_age',
    'group_name',

    'exit_date',
    'exit_reason',
    'next_school',

    'achievements',
    'development_notes',
    'remarks',
    'photo',
];

    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;

    public function byDivision(int $divisionId): array
    {
        return $this->where('division_id', $divisionId)
                    ->orderBy('name', 'ASC')
                    ->findAll();
    }

   public function studentDetail($divisionId, $classId = null)
{
    $builder = $this->select('students.*, classes.class_name')
                    ->join('classes', 'classes.id = students.class_id', 'left')
                    ->where('students.division_id', $divisionId);

    if ($classId !== null) {
        $builder->where('students.class_id', $classId);
    }

        return $builder->groupBy('students.id')
                       ->orderBy('name', 'ASC')
                       ->findAll();
    }

    public function getByClass($class_id)
    {
        return $this->where('class_id', $class_id)
                    ->where('deleted_at', null)
                    ->findAll();
    }

    public function getStudentsWithScores($classId, $gradebookId)
{
    return $this->select('students.id, students.name, students.student_code,
                           gs.id as score_id, gs.ct1, gs.ct1_remedial,
                           gs.ct2, gs.ct2_remedial,
                           gs.individual_project, gs.group_project')
        ->join('gradebook_scores gs', "gs.student_id = students.id AND gs.gradebook_id = {$gradebookId}", 'left')
        ->where('students.class_id', $classId)
        ->where('students.deleted_at', null)
        ->orderBy('students.name', 'ASC')
        ->findAll();
}

public function getAttendanceSummary(int $studentId, int $classId, string $startDate, string $endDate): array
{
    $totalMeetings = $this->db->table('absensi')
        ->select('tanggal')
        ->where('murid_id', $studentId)
        ->where('tanggal >=', $startDate)
        ->where('tanggal <=', $endDate)
        ->groupBy('tanggal')
        ->countAllResults();

    $rows = $this->db->table('absensi')
        ->select('status, COUNT(*) as total')
        ->where('murid_id', $studentId)
        ->where('tanggal >=', $startDate)
        ->where('tanggal <=', $endDate)
        ->where('deleted_at', null)
        ->groupBy('status')
        ->get()
        ->getResultArray();

    $counts = ['sickness' => 0, 'authorized' => 0, 'unauthorized' => 0];

    foreach ($rows as $row) {
        switch ((int) $row['status']) {
            case 2: $counts['authorized']   = (int) $row['total']; break; // Izin
            case 3: $counts['sickness']     = (int) $row['total']; break; // Sakit
            case 4: $counts['unauthorized'] = (int) $row['total']; break; // Alpha
        }
    }

    return [
        'sickness'       => $counts['sickness'],
        'authorized'     => $counts['authorized'],
        'unauthorized'   => $counts['unauthorized'],
        'total_meetings' => $totalMeetings,
    ];
}
}
