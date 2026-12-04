<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\AcademicYearModel;
use App\Models\SemesterModel;
use App\Models\TermModel;
use App\Models\ClassModel;
use App\Models\SubjectModel;
use App\Models\StudentModel;
use App\Models\GradebookModel;
use App\Models\GradebookScoreModel;
use App\Models\GradebookObjectiveScoreModel;
use App\Models\ExtracurricularModel;
use App\Models\ExtracurricularGradeModel;

class ReportCardController extends BaseController
{
     protected $academicYearModel;
    protected $semesterModel;
    protected $termModel;
    protected $classModel;
    protected $subjectModel;
    protected $studentModel;
    protected $gradebookModel;
    protected $gradebookScoreModel;
    protected $gradebookObjectiveScoreModel;

    public function __construct()
    {
        $this->academicYearModel   = new AcademicYearModel();
        $this->semesterModel       = new SemesterModel();
        $this->termModel           = new TermModel();
        $this->classModel          = new ClassModel();
        $this->subjectModel        = new SubjectModel();
        $this->studentModel        = new StudentModel();
        $this->gradebookModel      = new GradebookModel();
        $this->gradebookScoreModel = new GradebookScoreModel();
        $this->gradebookObjectiveScoreModel = new GradebookObjectiveScoreModel();
    }

   public function class($classId)
{
    $class = $this->classModel
            ->select('classes.*, grades.grade_name, grades.division_id')
            ->join('grades', 'grades.id = classes.grade')
            ->where('classes.id', $classId)
            ->first();

    if (!$class) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException('Class not found.');
    }

    $userId = session()->get('id') ?? session()->get('user_id');
    $user = $userId ? (new \App\Models\UserModel())->find($userId) : null;
    $canSelectClass = session()->get('logged_in') && $user
        && in_array($user['role'], ['superadmin', 'teacher_admin'], true);
    $printClasses = [];
    if ($canSelectClass) {
        $printClasses = $this->classModel
            ->select('classes.id, classes.class_name, grades.grade_name, divisions.division_name')
            ->join('grades', 'grades.id = classes.grade')
            ->join('divisions', 'divisions.id = grades.division_id')
            ->where('grades.deleted_at', null)
            ->where('grades.division_id', $class['division_id'])
            ->orderBy('divisions.division_name', 'ASC')
            ->orderBy('grades.sort_order', 'ASC')
            ->orderBy('classes.class_name', 'ASC')
            ->findAll();
    }

    $students = $this->studentModel
        ->where('class_id', $classId)
        ->where('deleted_at', null)
        ->orderBy('name', 'ASC')
        ->findAll();

    // Academic years milik divisi kelas ini saja
    $academicYears = $this->academicYearModel
        ->getByDivision($class['division_id']);

    $divisionAyIds = array_column($academicYears, 'id');

    // Term juga dibatasi ke academic years divisi yang sama
    $termQuery = $this->termModel
        ->select('terms.*, semesters.academic_year_id, semesters.name as semester_name')
        ->join('semesters', 'semesters.id = terms.semester_id');

    if (!empty($divisionAyIds)) {
        $termQuery->whereIn('semesters.academic_year_id', $divisionAyIds);
    } else {
        $termQuery->where('1 = 0');
    }

    $terms = $termQuery
        ->orderBy('terms.start_date', 'DESC')
        ->findAll();

    return view('report_card/students', [
        'class'        => $class,
        'canSelectClass' => (bool) $canSelectClass,
        'printClasses' => $printClasses,
        'students'     => $students,
        'academicYears'=> $academicYears,
        'terms'        => $terms,
    ]);
}



    public function student($studentId)
{
    $classId        = $this->request->getGet('class_id');
    $academicYearId = $this->request->getGet('academic_year_id');
    $termId         = $this->request->getGet('term_id');

    if (!$studentId || !$classId || !$termId) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Student, class_id dan term_id wajib diisi.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Student
    |--------------------------------------------------------------------------
    */

    $student = $this->studentModel
        ->where('id', $studentId)
        ->where('deleted_at', null)
        ->first();

    if (!$student) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Student tidak ditemukan.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 2. Class
    |--------------------------------------------------------------------------
    */

    $class = $this->classModel
        ->select('classes.*, grades.grade_name, grades.division_id')
        ->join('grades', 'grades.id = classes.grade')
        ->where('classes.id', $classId)
        ->first();

    if (!$class) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Class tidak ditemukan.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 3. Verify student belongs to this class
    |--------------------------------------------------------------------------
    */

    if ((int) $student['class_id'] !== (int) $classId) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Student tidak berada di class ini.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 4. Term
    |--------------------------------------------------------------------------
    */

    $term = $this->termModel->find($termId);

    if (!$term) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Term tidak ditemukan.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 5. Semester
    |--------------------------------------------------------------------------
    */

    $semester = $this->semesterModel->find($term['semester_id']);

    if (!$semester) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Semester tidak ditemukan.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 6. Academic Year
    |--------------------------------------------------------------------------
    |
    | Do not trust academic_year_id from URL.
    | Derive it from the semester belonging to the term.
    |
    */

    $actualAcademicYearId = $semester['academic_year_id'];

    $academicYear = $this->academicYearModel
        ->find($actualAcademicYearId);

    if (!$academicYear) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Academic year tidak ditemukan.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 6b. Even-term (genap) reports use a different format
    |--------------------------------------------------------------------------
    |
    | For Term 2 / Term 4 the report is an "Academic Progress" layout that
    | merges CT + project scores from BOTH term 1 (ganjil) and term 2 (genap)
    | of the same semester, then grades A/B/C/D and shows the class
    | distribution per subject.
    |
    */

    $termNumber = (int) ($term['number'] ?? 0);

    if ($termNumber === 2 || $termNumber === 4) {
        return $this->evenTermReport($student, $class, $term);
    }


    /*
    |--------------------------------------------------------------------------
    | 7. Get subjects
    |--------------------------------------------------------------------------
    |
    | Subjects are determined by the student's class division.
    |
    */

    $subjects = $this->subjectModel
        ->where('division_id', $class['division_id'])
        ->where('deleted_at', null)
        ->orderBy('subject_name', 'ASC')
        ->findAll();

    // Urutan subject khusus untuk print report card.
    // Subject lain yang tidak tercantum tetap ditampilkan setelah urutan ini.
    $reportCardSubjectOrder = [
        'esl'            => 1,
        'english as second language' => 1,
        'science'        => 2,
        'socioscience'   => 2,
        'math'           => 3,
        'mathematics'    => 3,
        'religion'       => 4,
        'religious'      => 4,
        'pancasila'      => 5,
        'pendidikan pancasila' => 5,
        'bahasa indonesia'=> 6,
        'bahasa indo'    => 6,
        'ict'            => 7,
        'information and communication technology' => 7,
        'chinese'        => 8,
        'chinese language & culture' => 8,
        'pe'             => 9,
        'physical education' => 9,
        'art'            => 10,
        'visual art'     => 10,
    ];

    $subjects = array_values(array_map(
        static fn (array $subject, int $index): array => $subject + ['_report_card_index' => $index],
        $subjects,
        array_keys($subjects)
    ));

    usort($subjects, static function (array $left, array $right) use ($reportCardSubjectOrder): int {
        $leftName  = strtolower(trim($left['subject_name'] ?? ''));
        $rightName = strtolower(trim($right['subject_name'] ?? ''));

        // Religion subjects may be stored as "Religion: Islam", etc.
        // Semua variasi subject Religion (Religion: Islam, Religion: Budha, dll.)
        // tetap dikelompokkan pada posisi Religion.
        $leftKey  = preg_match('/^religion\b/i', $leftName) ? 'religion' : $leftName;
        $rightKey = preg_match('/^religion\b/i', $rightName) ? 'religion' : $rightName;

        $leftOrder  = $reportCardSubjectOrder[$leftKey] ?? 999;
        $rightOrder = $reportCardSubjectOrder[$rightKey] ?? 999;

        return ($leftOrder <=> $rightOrder)
            ?: (($left['_report_card_index'] ?? 0) <=> ($right['_report_card_index'] ?? 0));
    });

    foreach ($subjects as &$subject) {
        unset($subject['_report_card_index']);
    }
    unset($subject);


    /*
    |--------------------------------------------------------------------------
    | 8. Get Gradebooks for this class + term
    |--------------------------------------------------------------------------
    |
    | One gradebook exists for:
    |
    | term + class + subject
    |
    */

    $gradebooks = $this->gradebookModel
        ->where('term_id', $termId)
        ->where('class_id', $classId)
        ->findAll();


    /*
    |--------------------------------------------------------------------------
    | 9. Map gradebook by subject_id
    |--------------------------------------------------------------------------
    */

    $gradebookMap = [];

    foreach ($gradebooks as $gradebook) {
        $gradebookMap[$gradebook['subject_id']] = $gradebook;
    }


    /*
    |--------------------------------------------------------------------------
    | 10. Get student's scores
    |--------------------------------------------------------------------------
    */

    $scores = [];
    $objectiveScores = [];

    // Get all gradebook IDs
    $gradebookIds = array_column($gradebooks, 'id');

    $scoreRows = [];
    $objScoreRows = [];

    if (!empty($gradebookIds)) {
        $scoreRows = $this->gradebookScoreModel
            ->whereIn('gradebook_id', $gradebookIds)
            ->where('student_id', $studentId)
            ->findAll();
        
        $objScoreRows = $this->gradebookObjectiveScoreModel
            ->whereIn('gradebook_id', $gradebookIds)
            ->where('student_id', $studentId)
            ->findAll();
    }

    // Map scores by gradebook_id
    $scoreMap = [];
    foreach ($scoreRows as $row) {
        $scoreMap[$row['gradebook_id']] = $row;
    }

    // Map objective scores: [subject_id][objective_id] => score
    $objScoreMap = [];
    foreach ($objScoreRows as $row) {
        $gb = $this->gradebookModel->find($row['gradebook_id']);
        if ($gb) {
            $objScoreMap[$gb['subject_id']][$row['objective_id']] = $row['score'];
        }
    }

    // Fetch objectives for term & grade
    $objectiveModel = new \App\Models\ObjectiveModel();
    $allObjectives = $objectiveModel
        ->select('objectives.id as objective_id, objectives.objective_name, outcomes.subject_id, outcomes.outcome_name')
        ->join('outcomes', 'outcomes.id = objectives.outcome_id')
        ->join('terms', 'terms.id = objectives.term_id')
        // Filter berdasarkan ID term yang dipilih, bukan nama term.
        // Nama seperti "Term 1" dapat muncul pada beberapa academic year.
        ->where('objectives.term_id', (int) $termId)
        ->where('outcomes.grade_id', $class['grade'])
        ->findAll();
        
    $objectiveMap = [];
    foreach ($allObjectives as $o) {
        $objectiveMap[$o['subject_id']][] = $o;
    }

    // Build score data for EVERY subject
    foreach ($subjects as $subject) {

        $subjectId = $subject['id'];

        // CT Scores
        $scores[$subjectId] = [
            'ct1'               => '-',
            'ct1_remedial'      => '-',
            'ct2'               => '-',
            'ct2_remedial'      => '-',
            'individual_project'=> '-',
            'group_project'     => '-',
        ];

        if (isset($gradebookMap[$subjectId])) {
            $gradebookId = $gradebookMap[$subjectId]['id'];
            if (isset($scoreMap[$gradebookId])) {
                $row = $scoreMap[$gradebookId];
                $scores[$subjectId] = [
                    'ct1'                => $row['ct1'] ?? '-',
                    'ct1_remedial'       => $row['ct1_remedial'] ?? '-',
                    'ct2'                => $row['ct2'] ?? '-',
                    'ct2_remedial'       => $row['ct2_remedial'] ?? '-',
                    'individual_project' => $row['individual_project'] ?? '-',
                    'group_project'      => $row['group_project'] ?? '-',
                ];
            }
        }
        
        // Objective Scores
        $objectiveScores[$subjectId] = $objectiveMap[$subjectId] ?? [];
    }


    /*
    |--------------------------------------------------------------------------
    | 11. Attendance
    |--------------------------------------------------------------------------
    |
    | Adjust this section if your attendance table/model uses
    | different fields.
    |
    */

    $attendance = $this->studentModel->getAttendanceSummary(
    (int) $studentId,
    (int) $classId,
    $term['start_date'],
    $term['end_date']
);


    /*
    |--------------------------------------------------------------------------
    | 12. Teacher / class teacher
    |--------------------------------------------------------------------------
    |
    | For now we try to get the class teacher from the class record.
    | If your classes table uses a different field, adjust this part.
    |
    */

    $teacher = [
        'name' => ''
    ];

    // Class teacher disimpan pada classes.classteacher_id.
    if (!empty($class['classteacher_id'])) {

        $userModel = new \App\Models\UserModel();

        $teacherData = $userModel->find($class['classteacher_id']);

        if ($teacherData) {
            $teacher['name'] = $teacherData['name'] ?? '';
        }
    }


    /*
    |--------------------------------------------------------------------------
    | 13. Render detail.php
    |--------------------------------------------------------------------------
    */

    return view('report_card/detail', [

        'student'      => $student,

        'class'        => $class,

        'academicYear' => $academicYear,

        'semester'     => $semester,

        'term'         => $term,

        'subjects'     => $subjects,

        'scores'          => $scores,
        'objectiveScores' => $objScoreMap, // Scores: [subject_id][objective_id] => score
        'allObjectives'   => $objectiveMap, // Metadata: [subject_id] => array of objectives

        'attendance'   => $attendance,

        'teacher'      => $teacher,

        'gradebooks'   => $gradebookMap,

    ]);
}

    /**
     * Manage extracurricular grades for one student in a term.
     *
     * Unlike the printable report card (student()), this page is an editable
     * management screen. It is only meaningful for the second term of a
     * semester (Term 2 / Term 4) — the View button that reaches it is hidden
     * for other terms.
     */
    public function extracurricular($studentId)
    {
        $classId        = $this->request->getGet('class_id');
        $termId         = $this->request->getGet('term_id');

        if (!$studentId || !$classId || !$termId) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException(
                'Student, class_id dan term_id wajib diisi.'
            );
        }

        $student = $this->studentModel
            ->where('id', $studentId)
            ->where('deleted_at', null)
            ->first();

        if (!$student) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Student tidak ditemukan.');
        }

        $class = $this->classModel
            ->select('classes.*, grades.grade_name, grades.division_id')
            ->join('grades', 'grades.id = classes.grade')
            ->where('classes.id', $classId)
            ->first();

        if (!$class) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Class tidak ditemukan.');
        }

        if ((int) $student['class_id'] !== (int) $classId) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException(
                'Student tidak berada di class ini.'
            );
        }

        $term = $this->termModel->find($termId);

        if (!$term) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Term tidak ditemukan.');
        }

        $semester = $this->semesterModel->find($term['semester_id']);

        if (!$semester) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Semester tidak ditemukan.');
        }

        $actualAcademicYearId = $semester['academic_year_id'];

        $academicYear = $this->academicYearModel->find($actualAcademicYearId);

        if (!$academicYear) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Academic year tidak ditemukan.');
        }

        $records = [];

        // Extracurriculars available for the student's class division.
        $extracurriculars = (new ExtracurricularModel())
            ->where('division_id', $class['division_id'])
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        // This student's existing grades for this term, keyed by extracurricular_id.
        $gradeMap = [];
        $existing = (new ExtracurricularGradeModel())
            ->where('student_id', $studentId)
            ->where('term_id', $termId)
            ->findAll();

        foreach ($existing as $row) {
            $gradeMap[$row['extracurricular_id']] = $row['grade'];
        }

        return view('report_card/extracurricular', [
            'student'           => $student,
            'class'             => $class,
            'academicYear'      => $academicYear,
            'semester'          => $semester,
            'term'              => $term,
            'extracurriculars'  => $extracurriculars,
            'gradeMap'          => $gradeMap,
            'records'           => $records,
        ]);
    }

    /**
     * Save extracurricular grades for one student in a term.
     */
    public function saveExtracurricular($studentId)
    {
        $classId = $this->request->getPost('class_id');
        $termId  = $this->request->getPost('term_id');

        if (!$studentId || !$classId || !$termId) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException(
                'Student, class_id dan term_id wajib diisi.'
            );
        }

        $student = $this->studentModel
            ->where('id', $studentId)
            ->where('deleted_at', null)
            ->first();

        if (!$student) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Student tidak ditemukan.');
        }

        $class = $this->classModel
            ->select('classes.*, grades.grade_name, grades.division_id')
            ->join('grades', 'grades.id = classes.grade')
            ->where('classes.id', $classId)
            ->first();

        if (!$class) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Class tidak ditemukan.');
        }

        if ((int) $student['class_id'] !== (int) $classId) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException(
                'Student tidak berada di class ini.'
            );
        }

        $extracurriculars = (new ExtracurricularModel())
            ->where('division_id', $class['division_id'])
            ->where('is_active', 1)
            ->findAll();

        $gradeModel = new ExtracurricularGradeModel();

        foreach ($extracurriculars as $ex) {
            $gradeInput = $this->request->getPost('grade_' . $ex['id']);
            $grade      = trim((string) $gradeInput);
            $grade      = ($grade === '' ? null : $grade);

            $row = $gradeModel
                ->where('extracurricular_id', $ex['id'])
                ->where('student_id', $studentId)
                ->where('term_id', $termId)
                ->first();

            if ($row) {
                $gradeModel->update($row['id'], ['grade' => $grade]);
            } elseif ($grade !== null) {
                $gradeModel->insert([
                    'extracurricular_id' => $ex['id'],
                    'student_id'         => $studentId,
                    'term_id'            => $termId,
                    'grade'              => $grade,
                ]);
            }
        }

        session()->setFlashdata('success', 'Extracurricular grades saved.');
        return redirect()->to(base_url('student/dashboard/' . (int) $studentId));
    }


    /**
     * Even-term (Term 2 / Term 4) report.
     *
     * Layout is "A. ACADEMIC PROGRESS": one row per subject with the student's
     * final score, letter grade, and the class distribution of A/B/C/D.
     *
     * Scoring merges BOTH terms of the semester (the odd pairing term and the
     * current even term):
     *   - CT : every ct1/ct2 cell across both terms, where remedial is capped
     *          at 75 (KKM); effective = max(ct, min(ct_remedial,75)).
     *   - Individual project : average across both terms.
     *   - Group project     : average across both terms.
     *   - Final score = average of the available component averages.
     *   - Grade   : A (91-100), B (83-90), C (75-82), D (<=74).
     */
    private function evenTermReport(array $student, array $class, array $term)
    {
        // ---- semester + academic year for the header ----
        $semester = $this->semesterModel->find($term['semester_id']);
        $academicYear = $semester ? $this->academicYearModel->find($semester['academic_year_id']) : null;

        // ---- pairing (odd) term in the same semester ----
        $oddTerm = $this->termModel
            ->where('semester_id', $term['semester_id'])
            ->where('number', (int) $term['number'] - 1)
            ->first();

        $termIds = [(int) $term['id']];
        if ($oddTerm) {
            $termIds[] = (int) $oddTerm['id'];
        }

        // ---- subjects for the class division (same order as odd-term report) ----
        $subjects = $this->subjectModel
            ->where('division_id', $class['division_id'])
            ->where('deleted_at', null)
            ->orderBy('subject_name', 'ASC')
            ->findAll();

        $subjects = array_values(array_map(
            static fn (array $subject, int $index): array => $subject + ['_report_card_index' => $index],
            $subjects,
            array_keys($subjects)
        ));

        $reportCardSubjectOrder = [
            'esl' => 1, 'english as second language' => 1,
            'science' => 2, 'socioscience' => 2,
            'math' => 3, 'mathematics' => 3,
            'religion' => 4, 'religious' => 4,
            'pancasila' => 5, 'pendidikan pancasila' => 5,
            'bahasa indonesia' => 6, 'bahasa indo' => 6,
            'ict' => 7, 'information and communication technology' => 7,
            'chinese' => 8, 'chinese language & culture' => 8,
            'pe' => 9, 'physical education' => 9,
            'art' => 10, 'visual art' => 10,
        ];

        usort($subjects, static function (array $left, array $right) use ($reportCardSubjectOrder): int {
            $leftName  = strtolower(trim($left['subject_name'] ?? ''));
            $rightName = strtolower(trim($right['subject_name'] ?? ''));
            $leftKey   = preg_match('/^religion\\b/i', $leftName) ? 'religion' : $leftName;
            $rightKey  = preg_match('/^religion\\b/i', $rightName) ? 'religion' : $rightName;
            $leftOrder  = $reportCardSubjectOrder[$leftKey] ?? 999;
            $rightOrder = $reportCardSubjectOrder[$rightKey] ?? 999;
            return ($leftOrder <=> $rightOrder)
                ?: (($left['_report_card_index'] ?? 0) <=> ($right['_report_card_index'] ?? 0));
        });

        foreach ($subjects as &$subject) {
            unset($subject['_report_card_index']);
        }
        unset($subject);

        // ---- gradebooks for this class across the two terms ----
        $gradebooks = $this->gradebookModel
            ->where('class_id', $class['id'])
            ->whereIn('term_id', $termIds)
            ->findAll();

        // ---- subject religion filter ----
        $studentReligion = strtolower(trim($student['murid_agama'] ?? ''));
        $religionMap = [
            'islam' => 'islam', 'christian' => 'christian', 'kristen' => 'christian',
            'catholic' => 'catholic', 'katolik' => 'catholic',
            'buddhist' => 'buddhist', 'buddha' => 'buddhist', 'budha' => 'buddhist',
            'hindu' => 'hindu', 'konghucu' => 'konghucu',
        ];
        $studentReligion = $religionMap[$studentReligion] ?? null;

        $rows = [];

        foreach ($subjects as $subject) {
            $subjectName = trim($subject['subject_name'] ?? '');

            // religion filter
            if (preg_match('/^Religion\s*:\s*(.+)$/i', $subjectName, $matches)) {
                $subjectReligion = $religionMap[strtolower(trim($matches[1]))] ?? null;
                if (!$studentReligion || $subjectReligion !== $studentReligion) {
                    continue;
                }
            }

            // gradebooks for THIS subject across both terms
            $subjectGradebooks = array_filter(
                $gradebooks,
                static fn (array $gb): bool => (int) $gb['subject_id'] === (int) $subject['id']
            );

            $gbIds = array_map(static fn (array $gb): int => (int) $gb['id'], $subjectGradebooks);

            if (!$gbIds) {
                $rows[] = [
                    'subject'      => $subjectName,
                    'translate'    => $subject['translate'] ?? '',
                    'score'        => null,
                    'grade'        => null,
                    'distribution' => ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0],
                ];
                continue;
            }

            // all students' scores for these gradebooks (for distribution)
            $allScores = (new GradebookScoreModel())
                ->whereIn('gradebook_id', $gbIds)
                ->findAll();

            // group rows by student (across both terms)
            $rowsByStudent = [];
            foreach ($allScores as $scoreRow) {
                $rowsByStudent[$scoreRow['student_id']][] = $scoreRow;
            }

            $perStudentFinal = [];

            // gradebook_id => term_id so CT can be averaged per term
            $gbTermMap = [];
            foreach ($subjectGradebooks as $subjectGradebook) {
                $gbTermMap[(int) $subjectGradebook['id']] = (int) $subjectGradebook['term_id'];
            }

            foreach ($rowsByStudent as $sid => $studentRows) {
                $final = $this->computeFinalScore($studentRows, $gbTermMap);
                if ($final === null) {
                    continue;
                }
                // Round to whole number before grading (avoids gaps like 90.5).
                $perStudentFinal[$sid] = round($final);
            }

            // class distribution
            $distribution = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
            foreach ($perStudentFinal as $final) {
                $g = $this->letterGrade($final);
                if ($g && isset($distribution[$g])) {
                    $distribution[$g]++;
                }
            }

            // this student
            $thisStudentFinal = $perStudentFinal[$student['id']] ?? null;

            $rows[] = [
                'subject'      => $subjectName,
                'translate'    => $subject['translate'] ?? '',
                'score'        => $thisStudentFinal,
                'grade'        => $thisStudentFinal !== null ? $this->letterGrade($thisStudentFinal) : null,
                'distribution' => $distribution,
            ];
        }

        // ---- attendance across the whole semester ----
        $semesterTerms = $this->termModel
            ->select('MIN(start_date) AS semester_start, MAX(end_date) AS semester_end')
            ->where('semester_id', $term['semester_id'])
            ->first();

        $attendance = $this->studentModel->getAttendanceSummary(
            (int) $student['id'],
            (int) $class['id'],
            $semesterTerms['semester_start'] ?? $term['start_date'],
            $semesterTerms['semester_end'] ?? $term['end_date']
        );

        // ---- extracurriculars the student joined this term, with grades ----
        $extracurricularRows = (new ExtracurricularModel())
            ->join('extracurricular_grades', 'extracurricular_grades.extracurricular_id = extracurriculars.id')
            ->where('extracurriculars.division_id', $class['division_id'])
            ->where('extracurricular_grades.student_id', $student['id'])
            ->where('extracurricular_grades.term_id', $term['id'])
            ->where('extracurriculars.is_active', 1)
            ->orderBy('extracurriculars.name', 'ASC')
            ->select('extracurriculars.name, extracurricular_grades.grade')
            ->findAll();

        // ---- teacher's note for this term ----
        $noteRow = (new \App\Models\StudentTermNoteModel())
            ->where('student_id', $student['id'])
            ->where('term_id', $term['id'])
            ->first();
        $teacherNote   = $noteRow['note'] ?? '';
        $teacherNoteEn = $noteRow['note_en'] ?? '';

        // ---- class teacher (from classes.classteacher_id) ----
        $teacher = ['name' => ''];
        if (!empty($class['classteacher_id'])) {
            $teacherData = (new \App\Models\UserModel())->find($class['classteacher_id']);
            if ($teacherData) {
                $teacher['name'] = $teacherData['name'] ?? '';
            }
        }

        // ---- objective-based HOLISTIC PROGRESS data (CURRENT term only) ----
        $objectiveRows = (new \App\Models\ObjectiveModel())
            ->select('objectives.id as objective_id, objectives.objective_name, outcomes.subject_id')
            ->join('outcomes', 'outcomes.id = objectives.outcome_id')
            ->where('objectives.term_id', (int) $term['id'])
            ->where('outcomes.grade_id', (int) $class['grade'])
            ->orderBy('objectives.id', 'ASC')
            ->findAll();

        $objectivesBySubject = [];
        foreach ($objectiveRows as $objectiveRow) {
            $objectivesBySubject[$objectiveRow['subject_id']][] = $objectiveRow;
        }

        // this student's objective scores in THIS (even) term
        $objectiveScoreMap = [];   // [subject_id][objective_id] => score
        $termGradebooks = array_values(array_filter(
            $gradebooks,
            static fn (array $gb): bool => (int) $gb['term_id'] === (int) $term['id']
        ));

        if ($termGradebooks && $objectivesBySubject) {
            $gbSubjects = [];
            foreach ($termGradebooks as $gb) {
                $gbSubjects[(int) $gb['id']] = (int) $gb['subject_id'];
            }

            $objectiveScoreRows = (new \App\Models\GradebookObjectiveScoreModel())
                ->whereIn('gradebook_id', array_keys($gbSubjects))
                ->where('student_id', (int) $student['id'])
                ->findAll();

            foreach ($objectiveScoreRows as $objectiveScoreRow) {
                $objSubjectId = $gbSubjects[(int) $objectiveScoreRow['gradebook_id']] ?? null;
                if ($objSubjectId !== null) {
                    $objectiveScoreMap[$objSubjectId][$objectiveScoreRow['objective_id']] = $objectiveScoreRow['score'];
                }
            }
        }

        $holisticSections = [];

        foreach ($subjects as $subject) {
            $holisticSubjectName = trim($subject['subject_name'] ?? '');

            if (preg_match('/^Religion\s*:\s*(.+)$/i', $holisticSubjectName, $holisticReligionMatch)) {
                $holisticSubjectReligion = $religionMap[strtolower(trim($holisticReligionMatch[1]))] ?? null;
                if (!$studentReligion || $holisticSubjectReligion !== $studentReligion) {
                    continue;
                }
            }

            $objList = $objectivesBySubject[$subject['id']] ?? [];
            if (!$objList) {
                continue;
            }

            $holisticItems = [];
            foreach ($objList as $obj) {
                $objScore = $objectiveScoreMap[$subject['id']][$obj['objective_id']] ?? null;

                $holisticItems[] = [
                    'name'  => $obj['objective_name'] ?? '-',
                    'grade' => is_numeric($objScore) ? $this->letterGrade((float) $objScore) : null,
                ];
            }

            $holisticSections[] = [
                'subject'    => $holisticSubjectName,
                'objectives' => $holisticItems,
            ];
        }

        // ---- report date configured on /academic-year/{id} (terms.report_date) ----
        $reportDate = !empty($term['report_date'])
            ? date('j F Y', strtotime($term['report_date']))
            : date('j F Y');

        return view('report_card/even_term', [
            'student'      => $student,
            'class'        => $class,
            'term'         => $term,
            'semester'     => $semester,
            'academicYear' => $academicYear,
            'rows'         => $rows,
            'extracurricularRows' => $extracurricularRows,
            'attendance'   => $attendance,
            'teacherNote'  => $teacherNote,
            'teacherNoteEn'=> $teacherNoteEn,
            'teacher'      => $teacher,
            'holisticSections' => $holisticSections,
            'reportDate'   => $reportDate,
        ]);
    }

    /**
     * Final score for a student — MUST mirror the gradebook CT even-term tab
     * (`_tab_ct_even.php` -> recomputeRow()).
     *
     * Rules:
     * - CT: per cell effective = max(ct, min(ct_remedial, 75)) (KKM 75).
     * - CT is averaged PER TERM first: each term's CT average is ONE component.
     * - Individual project: average of its available values (one per term).
     * - Group project: average of its available values (one per term).
     * - Final = plain average of the available components — every component
     *   carries the same weight, there is NO weighting.
     * Returns null when no usable score exists.
     *
     * @param array $rows       gradebook_scores rows (both terms)
     * @param array $gbTermMap  gradebook_id => term_id (rows have no term_id)
     */
    private function computeFinalScore(array $rows, array $gbTermMap = []): ?float
    {
        $ctByTerm   = [];   // term_id => list of effective CT values
        $indValues  = [];
        $grpValues  = [];

        foreach ($rows as $row) {
            $termKey = $gbTermMap[(int) ($row['gradebook_id'] ?? 0)] ?? 0;

            foreach (['ct1', 'ct2', 'ct3'] as $cell) {
                $ct       = $row[$cell] ?? null;
                $remedial = $row[$cell . '_remedial'] ?? null;

                $effective = null;

                if ($ct !== null && $ct !== '') {
                    $effective = (float) $ct;
                }

                if ($remedial !== null && $remedial !== '') {
                    $remedialCapped = min((float) $remedial, 75.0);
                    $effective = ($effective === null)
                        ? $remedialCapped
                        : max($effective, $remedialCapped);
                }

                if ($effective !== null) {
                    $ctByTerm[$termKey][] = $effective;
                }
            }

            if (isset($row['individual_project']) && $row['individual_project'] !== '' && $row['individual_project'] !== null) {
                $indValues[] = (float) $row['individual_project'];
            }
            if (isset($row['group_project']) && $row['group_project'] !== '' && $row['group_project'] !== null) {
                $grpValues[] = (float) $row['group_project'];
            }
        }

        // one equally-weighted CT component per term
        ksort($ctByTerm);
        $components = [];
        foreach ($ctByTerm as $ctCells) {
            if ($ctCells) {
                $components[] = array_sum($ctCells) / count($ctCells);
            }
        }

        if ($indValues) {
            $components[] = array_sum($indValues) / count($indValues);
        }
        if ($grpValues) {
            $components[] = array_sum($grpValues) / count($grpValues);
        }

        if (!$components) {
            return null;
        }

        return array_sum($components) / count($components);
    }

    /**
     * Letter grade from a numeric score.
     * A (91-100), B (83-90), C (75-82), D (<=74).
     */
    private function letterGrade(float $score): ?string
    {
        if ($score >= 91 && $score <= 100) {
            return 'A';
        }
        if ($score >= 83 && $score <= 90) {
            return 'B';
        }
        if ($score >= 75 && $score <= 82) {
            return 'C';
        }
        if ($score <= 74) {
            return 'D';
        }
        return null;
    }
}
