<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\AcademicYearModel;
use App\Models\SemesterModel;
use App\Models\TermModel;
use App\Models\ClassModel;
use App\Models\SubjectModel;
use App\Models\GradebookModel;
use App\Models\UserSubjectModel;
use App\Models\GradebookScoreModel;
use App\Models\GradebookObjectiveScoreModel;
use App\Models\OutcomeModel;
use App\Models\ObjectiveModel;
use App\Models\StudentModel;
use App\Models\GradeModel;

class GradebookController extends BaseController
{
    protected $userSubjectModel;
    protected $classModel;
    protected $subjectModel;
    protected $academicYearModel;
    protected $semesterModel;
    protected $termModel;
    protected $gradebookModel;
    protected $studentModel;
    protected $gradebookScoreModel;
        protected $gradebookObjectiveScoreModel;
        protected $outcomeModel;
        protected $objectiveModel;
        protected $gradeModel;

        public function __construct()
        {
            $this->userSubjectModel    = new UserSubjectModel();
            $this->subjectModel        = new SubjectModel();
            $this->classModel          = new ClassModel();
            $this->academicYearModel   = new AcademicYearModel();
            $this->semesterModel       = new SemesterModel();
            $this->termModel           = new TermModel();
            $this->gradebookModel      = new GradebookModel();
            $this->studentModel        = new StudentModel();
            $this->gradebookScoreModel = new GradebookScoreModel();
            $this->gradebookObjectiveScoreModel = new GradebookObjectiveScoreModel();
            $this->outcomeModel        = new OutcomeModel();
            $this->objectiveModel      = new ObjectiveModel();
            $this->gradeModel          = new GradeModel();
        }

    /** Authorize using the current user record, including remember-me sessions. */
    private function assertSubjectAccess($subjectId)
    {
        $userId = session()->get('id') ?? session()->get('user_id');
        $user = $userId ? (new \App\Models\UserModel())->find($userId) : null;

        if (!session()->get('logged_in') || !$user || !$subjectId) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Anda tidak memiliki akses ke subject ini.');
        }

        if ($user['role'] === 'superadmin') {
            return;
        }

        $hasAccess = $this->userSubjectModel
            ->where('user_id', $userId)
            ->where('subject_id', $subjectId)
            ->first();

        if (!$hasAccess) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Anda tidak memiliki akses ke subject ini.');
        }
    }

    /** Resolve the destination before any gradebook or score write. */
    private function validateScoreContext($subjectId, $classId, $termId): array
    {
        $subject = $this->subjectModel->find($subjectId);
        $class = $this->classModel->find($classId);
        $grade = $class ? $this->gradeModel->find($class['grade']) : null;
        $term = $this->termModel->find($termId);
        $semester = $term ? $this->semesterModel->find($term['semester_id']) : null;
        $year = $semester ? $this->academicYearModel->find($semester['academic_year_id']) : null;

        if (!$subject || !$class || !$grade || !$year
            || (int) $grade['division_id'] !== (int) $subject['division_id']
            || (int) $year['division_id'] !== (int) $subject['division_id']) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Subject, kelas, dan term tidak sesuai.');
        }
        return $subject;
    }

    /** Reject foreign/deleted students; ignore religion rows rendered read-only. */
    private function validateScoreStudents($studentIds, $classId, array $subject): array
    {
        if (!is_array($studentIds)) {
            throw new \InvalidArgumentException('Daftar siswa tidak valid.');
        }
        $students = $this->studentModel->where('class_id', $classId)
            ->where('deleted_at', null)->findAll();
        $byId = array_column($students, null, 'id');
        $allowed = [];
        $religion = null;
        $map = ['kristen' => 'christian', 'katolik' => 'catholic', 'buddhist' => 'buddhist', 'buddha' => 'buddhist'];
        if (preg_match('/^religion\s*:\s*(buddhist|buddha|catholic|katolik|christian|kristen|hindu|konghucu|islam)\s*$/i', trim($subject['subject_name'] ?? ''), $matches)) {
            $religion = strtolower($matches[1]);
            $religion = $map[$religion] ?? $religion;
        }
        foreach ($studentIds as $id) {
            if ((!is_int($id) && !is_string($id)) || !ctype_digit((string) $id)
                || !isset($byId[(int) $id])) {
                throw new \CodeIgniter\Exceptions\PageNotFoundException('Siswa tidak terdaftar di kelas gradebook ini.');
            }
            $studentReligion = strtolower(trim($byId[(int) $id]['murid_agama'] ?? ''));
            $studentReligion = $map[$studentReligion] ?? $studentReligion;
            if ($religion === null || $studentReligion === $religion) {
                $allowed[(int) $id] = (int) $id;
            }
        }
        return array_values($allowed);
    }

    /** Reject the entire request if any objective is outside this gradebook. */
    private function validateScoreObjectives($objectiveIds, array $gradebook): array
    {
        if (!is_array($objectiveIds)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Daftar objective tidak valid.');
        }
        $ids = [];
        foreach ($objectiveIds as $id) {
            if ((!is_int($id) && !is_string($id)) || !ctype_digit((string) $id) || (int) $id < 1) {
                throw new \CodeIgniter\Exceptions\PageNotFoundException('Objective tidak valid.');
            }
            $ids[(int) $id] = (int) $id;
        }
        if (!$ids) {
            return [];
        }
        $class = $this->classModel->find($gradebook['class_id']);
        if (!$class) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Kelas tidak ditemukan.');
        }
        $objectives = $this->objectiveModel
            ->select('objectives.id')
            ->join('outcomes', 'outcomes.id = objectives.outcome_id')
            ->where('outcomes.subject_id', $gradebook['subject_id'])
            ->where('outcomes.grade_id', $class['grade'])
            ->where('objectives.term_id', $gradebook['term_id'])
            ->whereIn('objectives.id', array_values($ids))
            ->findAll();
        $validIds = array_map('intval', array_column($objectives, 'id'));
        if (array_diff(array_values($ids), $validIds)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Objective tidak sesuai dengan subject, tingkat kelas, atau term gradebook.');
        }
        return array_values($ids);
    }

    public function index()
{
    // Apply scheduled term locks whose time has passed (no cron in this project).
    $this->termModel->applyDueScheduledLocks();

    $subjectId          = $this->request->getGet('subject_id');
    $classId            = $this->request->getGet('class_id');
    $academicYearIdParam = $this->request->getGet('academic_year_id');
    $termIdParam        = $this->request->getGet('term_id');

    if (!$subjectId) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'subject_id wajib diisi.'
        );
    }

    $this->assertSubjectAccess($subjectId);

    // ============================================================
    // SUBJECT
    // ============================================================

    $subjectDetail = $this->subjectModel
        ->where('id', $subjectId)
        ->get()
        ->getResult();

    if (empty($subjectDetail)) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Subject not found'
        );
    }

    $subject = $subjectDetail[0];

    // ============================================================
    // 1. BELUM PILIH CLASS
    // ============================================================

    if (!$classId) {

        $classes = $this->classModel
            ->select('classes.*, grades.grade_name')
            ->join('grades', 'grades.id = classes.grade')
            ->where('grades.division_id', $subject->division_id)
            ->where('grades.deleted_at', null)
            ->orderBy('grades.grade_name')
            ->orderBy('class_name')
            ->findAll();

        $academicYears = $this->academicYearModel
            ->getByDivision($subject->division_id);

        $terms = $this->termModel
            ->select('
                terms.*,
                semesters.academic_year_id,
                semesters.name as semester_name
            ')
            ->join('semesters', 'semesters.id = terms.semester_id')
            ->join('academic_years', 'academic_years.id = semesters.academic_year_id')
            ->where('academic_years.division_id', $subject->division_id)
            ->orderBy('terms.start_date', 'DESC')
            ->findAll();

        $activeTerm = $this->termModel
            ->getActiveTerm($subject->division_id);

        $selectedAcademicYearId =
            $academicYearIdParam
            ?: ($activeTerm['academic_year_id'] ?? null);

        $selectedTermId =
            $termIdParam
            ?: ($activeTerm['id'] ?? null);

        return view('gradebook/select_class', [
            'classes'                => $classes,
            'subjectId'              => $subjectId,
            'academicYears'          => $academicYears,
            'terms'                  => $terms,
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'selectedTermId'         => $selectedTermId,
            'subjectDetailc'         => $subjectDetail,
        ]);
    }

    // ============================================================
    // 2. DETERMINE TERM
    // ============================================================

    if ($termIdParam) {

        $term = $this->termModel->find($termIdParam);

        if (!$term) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException(
                'Term not found'
            );
        }

    } else {

        $term = $this->termModel
            ->getActiveTerm($subject->division_id);

        if (!$term) {
            return redirect()->back()->with(
                'error',
                'Tidak ada term aktif saat ini. Hubungi admin.'
            );
        }
    }

    $termId = $term['id'];

    // ============================================================
    // 3. SEMESTER
    // ============================================================

    $semester = $this->semesterModel
        ->find($term['semester_id']);

    if (!$semester) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Semester not found'
        );
    }

    $semesterId     = $semester['id'];
    $academicYearId = $semester['academic_year_id'];

    // ============================================================
    // 4. CLASS
    // ============================================================

    $class = $this->classModel
        ->select('classes.*, grades.grade_name, grades.division_id')
        ->join('grades', 'grades.id = classes.grade')
        ->where('classes.id', $classId)
        ->first();

    if (!$class) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Class not found.'
        );
    }

    // Optional but recommended:
    // make sure class belongs to the same division as subject
    if ((int) $class['division_id'] !== (int) $subject->division_id) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Subject and class division do not match.'
        );
    }

    // ============================================================
    // 5. ACADEMIC YEAR
    // ============================================================

    $academicYear = $this->academicYearModel
        ->find($academicYearId);

    if (!$academicYear) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Academic year not found.'
        );
    }

    // ============================================================
    // 6. GET / CREATE GRADEBOOK
    // ============================================================

    $gradebook = $this->gradebookModel->firstOrCreate([
        'term_id'    => $termId,
        'class_id'   => $classId,
        'subject_id' => $subjectId,
    ]);

    if (!$gradebook) {
        return redirect()
            ->to(base_url('gradebook') . '?' . http_build_query([
                'subject_id' => $subjectId,
            ]))
            ->with(
                'error',
                'Term tidak valid atau sudah tidak tersedia.'
            );
    }

    // ============================================================
    // 7. STUDENTS
    // ============================================================

    $students = $this->studentModel
        ->where('class_id', $classId)
        ->where('deleted_at', null)
        ->orderBy('name', 'ASC')
        ->findAll();

    // ============================================================
    // 8. SCORES
    // ============================================================

    $rawScores = $this->gradebookScoreModel
        ->where('gradebook_id', $gradebook['id'])
        ->findAll();

    $scores = [];

    foreach ($rawScores as $row) {
        $scores[$row['student_id']] = $row;
    }

    // ============================================================
    // 8b. EVEN-TERM (Term 2/4) — also load the PAIRED odd term scores
    // ============================================================
    // For the second term of a semester (Term 2 or 4) the CT tab shows a
    // comparison layout: Term 1 values (read-only) + Term 2 values (editable)
    // + averages + a final report score/grade. The paired term is the odd
    // term in the SAME semester (number-1).
    $isEvenTerm   = in_array((int) ($term['number'] ?? 0), [2, 4], true);
    $pairedTerm   = null;
    $pairedScores = [];

    if ($isEvenTerm) {
        $pairedTerm = $this->termModel
            ->where('semester_id', $semesterId)
            ->where('number', (int) $term['number'] - 1)
            ->first();

        if ($pairedTerm) {
            $pairedGradebook = $this->gradebookModel
                ->where('term_id', $pairedTerm['id'])
                ->where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->first();

            if ($pairedGradebook) {
                foreach ($this->gradebookScoreModel
                             ->where('gradebook_id', $pairedGradebook['id'])
                             ->findAll() as $prow) {
                    $pairedScores[$prow['student_id']] = $prow;
                }
            }
        }
    }

    // ============================================================
    // 9. DETECT RELIGION SUBJECT
    // ============================================================
    //
    // Examples:
    //
    // Religion : Buddhist
    // Religion : Catholic
    // Religion : Christian
    // Religion : Hindu
    // Religion : Islam
    //
    // $religionSubject will contain the normalized religion.
    //
    // For normal subjects:
    // $religionSubject = null
    //

    $subjectName = trim($subject->subject_name ?? '');

    $religionSubject = null;

    if (preg_match(
        '/^religion\s*:\s*(buddhist|buddha|catholic|katolik|christian|kristen|hindu|konghucu|islam)\s*$/i',
        $subjectName,
        $matches
    )) {
        $religionSubject = strtolower(trim($matches[1]));

        // Normalize database variations
        $religionMap = [
            'islam'     => 'islam',
            'christian' => 'christian',
            'kristen'   => 'christian',
            'catholic'  => 'catholic',
            'katolik'   => 'catholic',
                'hindu'     => 'hindu',
                'konghucu'  => 'konghucu',
            'buddhist'  => 'buddhist',
            'buddha'    => 'buddhist',
        ];

        $religionSubject = $religionMap[$religionSubject]
            ?? $religionSubject;
    }

    // ============================================================
    // 10. ADD RELIGION MATCH STATUS TO STUDENTS
    // ============================================================

    foreach ($students as &$student) {

        $studentReligion = strtolower(
            trim($student['murid_agama'] ?? '')
        );

        // Normalize student's religion
        $studentReligionMap = [
            'islam'     => 'islam',
            'christian' => 'christian',
            'kristen'   => 'christian',
            'catholic'  => 'catholic',
            'katolik'   => 'catholic',
            'hindu'     => 'hindu',
            'konghucu'  => 'konghucu',
            'buddhist'  => 'buddhist',
            'buddha'    => 'buddhist',
        ];

        $studentReligion = $studentReligionMap[$studentReligion]
            ?? $studentReligion;

        if ($religionSubject !== null) {

            $student['religion_match'] =
                ($studentReligion === $religionSubject);

        } else {

            // Normal subject: everybody can edit
            $student['religion_match'] = true;
        }
    }

    unset($student);

        // ============================================================
        // 11. OBJECTIVE-BASED (TAB 2) DATA
        // ============================================================
        //
        // Kolom objektif AUTO-generate dari objectives:
        //   - subject  : via outcome.subject_id
        //   - term     : objective.term_id == term gradebook (NULL = tidak muncul)
        // Guru tidak perlu memilih/menambah kolom lagi.

        $objectives = $this->objectiveModel
            ->select(
                'objectives.id as objective_id,
                 objectives.objective_name,
                 outcomes.id as outcome_id,
                 outcomes.outcome_name'
            )
            ->join('outcomes', 'outcomes.id = objectives.outcome_id')
            ->join('terms', 'terms.id = objectives.term_id')
            ->where('outcomes.subject_id', $subjectId)
            ->where('outcomes.grade_id', $class['grade'])
            // Filter berdasarkan ID term yang dipilih, bukan nama term.
            // Nama term dapat berulang pada academic year yang berbeda.
            ->where('objectives.term_id', (int) $termId)
            // Urutan harus sama dengan halaman Objective: urutan input/ID objective.
            ->orderBy('objectives.id', 'ASC')
            ->findAll();

        $objectiveScores = $this->gradebookObjectiveScoreModel
            ->getByGradebook($gradebook['id']);

        // Outcomes untuk quick-add objective (subject + grade deze klas)
        $outcomes = $this->outcomeModel
            ->where('subject_id', $subjectId)
            ->where('grade_id', $class['grade'])
            ->orderBy('outcome_name', 'ASC')
            ->findAll();

        // ============================================================
        // 12. RETURN VIEW
        // ============================================================

        return view('gradebook/edit', [

            'termId'         => $termId,
            'classId'        => $classId,
            'subjectId'      => $subjectId,

            'gradebookId'    => $gradebook['id'],

            'academicYear'   => $academicYear,
            'semester'       => $semester,
            'term'           => $term,
            'class'          => $class,

            'subject'        => (array) $subject,

            'students'       => $students,
            'scores'         => $scores,

            // Objective-based (TAB 2) — kolom AUTO dari objectives (term + subject)
            'objectives'        => $objectives,
            'objectiveScores'   => $objectiveScores,
            'outcomes'          => $outcomes,

            'isLocked'       => (bool) $gradebook['is_locked'],

            // Important for the view
            'religionSubject' => $religionSubject,

            // Even-term (Term 2/4) comparison layout
            'isEvenTerm'      => $isEvenTerm,
            'pairedTerm'      => $pairedTerm,
            'pairedScores'    => $pairedScores,
        ]);
    }

    public function indexOLD()
    {
        $subjectId           = $this->request->getGet('subject_id');
        $classId              = $this->request->getGet('class_id');
        $academicYearIdParam  = $this->request->getGet('academic_year_id');
        $termIdParam          = $this->request->getGet('term_id');

        if (!$subjectId) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('subject_id wajib diisi.');
        }

        $this->assertSubjectAccess($subjectId);

        $subjectDetail = $this->subjectModel->where('id', $subjectId)->get()->getResult();
        if (empty($subjectDetail)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Subject not found');
        }
        $subject = $subjectDetail[0];

        // ============================================================
        // 1. Belum pilih kelas -> tampilkan pilihan Academic Year / Term / Kelas
        // ============================================================
        if (!$classId) {
            $classes = $this->classModel
                ->select('classes.*, grades.grade_name')
                ->join('grades', 'grades.id = classes.grade')
                ->where('grades.division_id', $subject->division_id)
                ->where('grades.deleted_at', null)
                ->orderBy('grades.grade_name')
                ->orderBy('class_name')
                ->findAll();

            // Academic years & terms discope ke divisi subject ini saja
            $academicYears = $this->academicYearModel->getByDivision($subject->division_id);

            $terms = $this->termModel
                ->select('terms.*, semesters.academic_year_id, semesters.name as semester_name')
                ->join('semesters', 'semesters.id = terms.semester_id')
                ->join('academic_years', 'academic_years.id = semesters.academic_year_id')
                ->where('academic_years.division_id', $subject->division_id)
                ->orderBy('terms.start_date', 'DESC')
                ->findAll();

            // Default dropdown ke term aktif divisi ini, kecuali user sudah pilih sendiri
            $activeTerm = $this->termModel->getActiveTerm($subject->division_id);
            $selectedAcademicYearId = $academicYearIdParam ?: ($activeTerm['academic_year_id'] ?? null);
            $selectedTermId         = $termIdParam ?: ($activeTerm['id'] ?? null);

            return view('gradebook/select_class', [
                'classes'                => $classes,
                'subjectId'              => $subjectId,
                'academicYears'          => $academicYears,
                'terms'                  => $terms,
                'selectedAcademicYearId' => $selectedAcademicYearId,
                'selectedTermId'         => $selectedTermId,
                'subjectDetailc'         => $subjectDetail
            ]);
        }

        // ============================================================
        // 2. Kelas sudah dipilih -> tentukan term yang dipakai
        // ============================================================
        if ($termIdParam) {
            $term = $this->termModel->find($termIdParam);
            if (!$term) {
                throw new \CodeIgniter\Exceptions\PageNotFoundException('Term not found');
            }
        } else {
            $term = $this->termModel->getActiveTerm($subject->division_id);
            if (!$term) {
                return redirect()->back()->with('error', 'Tidak ada term aktif saat ini. Hubungi admin.');
            }
        }

        $termId = $term['id'];

        // academic_year_id & semester_id TIDAK dipercaya dari GET/POST —
        // selalu diturunkan dari term_id lewat semesters, supaya tidak pernah
        // terjadi kombinasi academic_year_id/term_id yang tidak konsisten
        // (ini akar masalah gradebook duplikat yang pernah terjadi di P1A).
        $semester = $this->semesterModel->find($term['semester_id']);
        if (!$semester) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Semester not found');
        }
        $semesterId     = $semester['id'];
        $academicYearId = $semester['academic_year_id'];

        $gradebook = $this->gradebookModel->firstOrCreate([
            
            'term_id'          => $termId,
            'class_id'         => $classId,
            'subject_id'       => $subjectId,
        ]);

        if (!$gradebook) {
            return redirect()->to(base_url('gradebook') . '?subject_id=' . $subjectId)
                ->with('error', 'Term tidak valid atau sudah tidak tersedia.');
        }

        $students = $this->studentModel
            ->where('class_id', $classId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->findAll();

        /*
        |--------------------------------------------------------------------------
        | Religion Subject Filter
        |--------------------------------------------------------------------------
        |
        | If the subject is:
        |   Religion : Islam
        |   Religion : Christian
        |   Religion : Catholic
        |   Religion : Buddhist
        |   Religion : Hindu
        |
        | Only students with the corresponding religion are shown.
        |
        */

        $subjectName = trim($subject->subject_name ?? '');

        if (preg_match('/^Religion\s*:\s*(.+)$/i', $subjectName, $matches)) {

            $subjectReligion = strtolower(trim($matches[1]));

            // Normalize religion names
            $religionMap = [
                'islam'     => 'islam',

                'christian' => 'christian',
                'kristen'   => 'christian',

                'catholic'  => 'catholic',
                'katolik'   => 'catholic',

                'buddhist'  => 'buddhist',
            'buddha'    => 'buddhist',
                'budha'     => 'buddhist',

            'hindu'     => 'hindu',
            'konghucu'  => 'konghucu',
            ];

            $subjectReligion = $religionMap[$subjectReligion] ?? null;

            if ($subjectReligion) {

                $students = array_values(array_filter(
                    $students,
                    function ($student) use ($subjectReligion, $religionMap) {

                        $studentReligion = strtolower(
                            trim($student['murid_agama'] ?? '')
                        );

                        $studentReligion = $religionMap[$studentReligion] ?? null;

                        return $studentReligion === $subjectReligion;
                    }
                ));
            }
        }

        $rawScores = $this->gradebookScoreModel
            ->where('gradebook_id', $gradebook['id'])
            ->findAll();

        $scores = [];
        foreach ($rawScores as $row) {
            $scores[$row['student_id']] = $row;
        }

        return view('gradebook/edit', [
            
            'termId'         => $termId,
            'classId'        => $classId,
            'subjectId'      => $subjectId,
            'academicYear'   => $this->academicYearModel->find($academicYearId),
            'semester'       => $semester,
            'term'           => $term,
            'class'          => $this->classModel->find($classId),
            'subject'        => (array) $subject,
            'students'       => $students,
            'scores'         => $scores,
            'isLocked'       => (bool) $gradebook['is_locked'],
        ]);
    }

    public function save()
    {
        // A scheduled lock that expired must block this save too.
        $this->termModel->applyDueScheduledLocks();

        $req = $this->request;

        $classId    = $req->getPost('class_id');
        $subjectId  = $req->getPost('subject_id');
        $termIdPost = $req->getPost('term_id');
        $studentIds = $req->getPost('student_id') ?? [];

        $this->assertSubjectAccess($subjectId);

        if (!$termIdPost) {
            session()->setFlashdata('error', 'Term tidak valid.');
            return redirect()->to(base_url('gradebook') . '?subject_id=' . $subjectId);
        }

        // Sama seperti index(): academic_year_id & semester_id diturunkan
        // dari term_id di server, BUKAN dipercaya dari hidden input form.
        $term = $this->termModel->find($termIdPost);
        if (!$term) {
            session()->setFlashdata('error', 'Term tidak ditemukan.');
            return redirect()->to(base_url('gradebook') . '?subject_id=' . $subjectId);
        }

        $semester = $this->semesterModel->find($term['semester_id']);
        if (!$semester) {
            session()->setFlashdata('error', 'Semester tidak ditemukan.');
            return redirect()->to(base_url('gradebook') . '?subject_id=' . $subjectId);
        }

        $termId         = $term['id'];
        $semesterId     = $semester['id'];
        

        $backUrl = base_url('gradebook') . '?' . http_build_query([
            'subject_id'       => $subjectId,
            'class_id'         => $classId,
            
            'term_id'          => $termId,
        ]);

        $subject = $this->validateScoreContext($subjectId, $classId, $termId);
        $studentIds = $this->validateScoreStudents($studentIds, $classId, $subject);

        $gradebook = $this->gradebookModel->firstOrCreate([
          
            'term_id'          => $termId,
            'class_id'         => $classId,
            'subject_id'       => $subjectId,
        ]);

        if (!$gradebook) {
            session()->setFlashdata('error', 'Term tidak valid, nilai tidak tersimpan.');
            return redirect()->to(base_url('gradebook') . '?subject_id=' . $subjectId);
        }

        if ($gradebook['is_locked']) {
            session()->setFlashdata('error', 'Gradebook ini sudah terkunci.');
            return redirect()->to($backUrl);
        }

        $fields = ['ct1', 'ct1_remedial', 'ct2', 'ct2_remedial', 'ct3', 'ct3_remedial', 'individual_project', 'group_project'];

        $posted = [];
        foreach ($fields as $f) {
            $posted[$f] = $req->getPost($f) ?? [];
        }

        // 1. Validasi dulu - reject-all kalau ada yang invalid
        $errors = [];
        $studentNames = $studentIds ? $this->studentModel->whereIn('id', $studentIds)->findAll() : [];
        $nameMap = array_column($studentNames, 'name', 'id');

        foreach ($studentIds as $studentId) {
            foreach ($fields as $f) {
                $raw = trim($posted[$f][$studentId] ?? '');
                if ($raw === '' || $raw === '-') continue; // kosong = boleh

                $normalized = str_replace(',', '.', $raw);
                if (!is_numeric($normalized) || $normalized < 0 || $normalized > 100) {
                    $errors[] = ($nameMap[$studentId] ?? "ID {$studentId}") . " - " . strtoupper(str_replace('_', ' ', $f)) . ": \"{$raw}\"";
                }
            }
        }

        if (!empty($errors)) {
            session()->setFlashdata('error', 'Beberapa nilai tidak valid (0-100), tidak ada yang tersimpan.');
            session()->setFlashdata('validation_errors', $errors);
            session()->setFlashdata('old_input', $req->getPost());
            return redirect()->to($backUrl);
        }

        // 2. Semua valid -> simpan
        $remFields = ['ct1_remedial', 'ct2_remedial', 'ct3_remedial'];
        $data = [];
        foreach ($studentIds as $studentId) {
            $row = ['gradebook_id' => $gradebook['id'], 'student_id' => $studentId];
            foreach ($fields as $f) {
                $raw = trim($posted[$f][$studentId] ?? '');
                if ($raw === '' || $raw === '-') {
                    $row[$f] = null;
                    continue;
                }
                $val = (float) str_replace(',', '.', $raw);
                // Remedial fields are capped at KKM (75); all other scores at 100.
                $max = in_array($f, $remFields, true) ? min((float) ($subject['kkm'] ?? 75), 75) : 100;
                if ($val < 0) $val = 0;
                if ($val > $max) $val = $max;
                // Nilai disimpan sebagai bilangan bulat (0.5 ke atas dibulatkan ke atas).
                $row[$f] = (int) round($val, 0, PHP_ROUND_HALF_UP);
            }
            $data[] = $row;
        }

        if ($data) {
            $this->gradebookScoreModel->upsertBatch($data);
        }

        session()->setFlashdata('success', 'Nilai berhasil disimpan.');
    return redirect()->to($backUrl);
    }

    // ============================================================
    // OBJECTIVE-BASED GRADEBOOK (TAB 2)
    // ============================================================

    /**
     * Helper: back-url gradebook
     */
    private function objectiveBackUrl($subjectId, $classId, $termId)
    {
        return base_url('gradebook') . '?' . http_build_query([
            'subject_id' => $subjectId,
            'class_id'   => $classId,
            'term_id'    => $termId,
        ]);
    }

    /**
     * Simpan score objektif semua student per kolom (per objective_id).
     * Kolom objektif AUTO dari objectives, jadi cukup score[objective_id][student_id].
     * OPT: POST gradebook_id, subject_id, class_id, term_id,
     *      student_id[], objective_id[], score[objective_id][student_id]
     */
    public function saveObjective()
    {
        $this->termModel->applyDueScheduledLocks();

        $req = $this->request;

        $gradebookId = (int) $req->getPost('gradebook_id');
        $subjectId   = $req->getPost('subject_id');
        $classId     = $req->getPost('class_id');
        $termId      = $req->getPost('term_id');

        $studentIds = $req->getPost('student_id') ?? [];

        // Kolom objektif yang dirender di form (per objektif)
        $objectiveIds = $req->getPost('objective_id') ?? [];

        $backUrl = $this->objectiveBackUrl($subjectId, $classId, $termId);

        $gradebook = $this->gradebookModel->find($gradebookId);

        if (!$gradebook) {
            session()->setFlashdata('error', 'Gradebook tidak ditemukan.');
            return redirect()->to($backUrl);
        }

        $term = $this->termModel->find($termId);
        if (!$term) {
            session()->setFlashdata('error', 'Term tidak ditemukan.');
            return redirect()->to($backUrl);
        }

        $this->assertSubjectAccess($gradebook['subject_id']);
        if ((int) $subjectId !== (int) $gradebook['subject_id']
            || (int) $classId !== (int) $gradebook['class_id']
            || (int) $termId !== (int) $gradebook['term_id']) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Gradebook tidak sesuai.');
        }

        $subject = $this->validateScoreContext($gradebook['subject_id'], $gradebook['class_id'], $gradebook['term_id']);
        $studentIds = $this->validateScoreStudents($studentIds, $gradebook['class_id'], $subject);

        if ($gradebook['is_locked']) {
            session()->setFlashdata('error', 'Gradebook ini sudah terkunci.');
            return redirect()->to($backUrl);
        }

        // Resolve against the persisted gradebook, using the same scope as index().
        $objectiveIds = $this->validateScoreObjectives($objectiveIds, $gradebook);

        $posted    = $req->getPost('score') ?? [];

        $studentNames = $studentIds ? $this->studentModel->whereIn('id', $studentIds)->findAll() : [];
        $nameMap      = array_column($studentNames, 'name', 'id');

        // ---- Validate 0-100 all columns x students ----
        $errors = [];

        foreach ($objectiveIds as $oid) {

            $postedCol = $posted[$oid] ?? [];

            foreach ($studentIds as $studentId) {

                $raw = trim($postedCol[$studentId] ?? '');

                if ($raw === '' || $raw === '-') {
                    continue;
                }

                $normalized = str_replace(',', '.', $raw);

                if (!is_numeric($normalized) || $normalized < 0 || $normalized > 100) {

                    $errors[] = ($nameMap[$studentId] ?? "ID {$studentId}")
                        . " - \"{$raw}\"";
                }
            }
        }

        if (!empty($errors)) {
            session()->setFlashdata('error', 'Beberapa nilai tidak valid (0-100), tidak ada yang tersimpan.');
            session()->setFlashdata('validation_errors', $errors);
            session()->setFlashdata('old_input', $req->getPost());
            return redirect()->to($backUrl);
        }

        // ---- Save per kolom objektif ----
        foreach ($objectiveIds as $oid) {

            $postedCol = $posted[$oid] ?? [];

            $data = [];

            foreach ($studentIds as $studentId) {

                $raw = trim($postedCol[$studentId] ?? '');

                $data[] = [
                    'gradebook_id' => $gradebookId,
                    'objective_id' => (int) $oid,
                    'student_id'   => $studentId,
                    'score'        => ($raw === '' || $raw === '-')
                        ? null
                        : (int) round((float) str_replace(',', '.', $raw), 0, PHP_ROUND_HALF_UP),
                ];
            }

            if (!empty($data)) {
                $this->gradebookObjectiveScoreModel->upsertBatch($data);
            }
        }

        session()->setFlashdata('success', 'Nilai objektif berhasil disimpan.');
        return redirect()->to($backUrl);
    }


    /**
     * Quick-add objective rechtstreeks vanuit gradebook (TAB 2).
     * POST: gradebook_id, subject_id, class_id, term_id, outcome_id, objective_name
     *
     * Huidige term_id van de gradebook wordt aan objective.term_id toegewezen,
     * zodat de nieuwe kolomm je direct verschijnt in de objective-tab.
     */
    public function addObjective()
    {
        $req = $this->request;

        $subjectId      = $req->getPost('subject_id');
        $classId        = $req->getPost('class_id');
        $termId         = (int) $req->getPost('term_id');
        $gradebookId    = (int) $req->getPost('gradebook_id');
        $outcomeId      = (int) $req->getPost('outcome_id');
        $objectiveName  = trim($req->getPost('objective_name') ?? '');

        $backUrl = $this->objectiveBackUrl($subjectId, $classId, $termId);

        if ($objectiveName === '' || !$outcomeId) {
            session()->setFlashdata('error', 'Objective name en Outcome zijn verplicht.');
            return redirect()->to($backUrl);
        }

        $gradebook = $this->gradebookModel->find($gradebookId);

        if (!$gradebook) {
            session()->setFlashdata('error', 'Gradebook niet gevonden.');
            return redirect()->to($backUrl);
        }

        $this->assertSubjectAccess($gradebook['subject_id']);
        if ((int) $subjectId !== (int) $gradebook['subject_id']
            || (int) $classId !== (int) $gradebook['class_id']
            || (int) $termId !== (int) $gradebook['term_id']) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Gradebook tidak sesuai.');
        }

        if ($gradebook['is_locked']) {
            session()->setFlashdata('error', 'Gradebook is vergrendeld, objective kan niet worden toegevoegd.');
            return redirect()->to($backUrl);
        }

        $class = $this->classModel->find($classId);

        if (!$class) {
            session()->setFlashdata('error', 'Klas niet gevonden.');
            return redirect()->to($backUrl);
        }

        // Waarborg dat outcome bij subject + grade van deze klas hoort
        $outcome = $this->outcomeModel
            ->where('id', $outcomeId)
            ->where('subject_id', $subjectId)
            ->where('grade_id', $class['grade'])
            ->first();

        if (!$outcome) {
            session()->setFlashdata('error', 'Outcome niet geldig voor dit subject/klas.');
            return redirect()->to($backUrl);
        }

        $this->objectiveModel->insert([
            'outcome_id'     => $outcomeId,
            'term_id'        => $termId,
            'objective_name' => $objectiveName,
        ]);

        session()->setFlashdata('success', 'Objective "' . $objectiveName . '" succesvol toegevoegd.');
        return redirect()->to($backUrl);
    }

    /**
     * Hapus objective dari gradebook (hapus kolom beserta semua nilai siswa).
     * POST: gradebook_id, subject_id, class_id, term_id, objective_id
     * Hanya boleh hapus kalau gradebook belum terkunci.
     */
    public function deleteObjective()
    {
        $req = $this->request;

        $subjectId      = $req->getPost('subject_id');
        $classId        = $req->getPost('class_id');
        $termId         = (int) $req->getPost('term_id');
        $gradebookId    = (int) $req->getPost('gradebook_id');
        $objectiveId    = (int) $req->getPost('objective_id');

        $backUrl = $this->objectiveBackUrl($subjectId, $classId, $termId);

        if (!$objectiveId) {
            session()->setFlashdata('error', 'Objective tidak ditemukan.');
            return redirect()->to($backUrl);
        }

        $gradebook = $this->gradebookModel->find($gradebookId);

        if (!$gradebook) {
            session()->setFlashdata('error', 'Gradebook tidak ditemukan.');
            return redirect()->to($backUrl);
        }

        $this->assertSubjectAccess($gradebook['subject_id']);
        if ((int) $subjectId !== (int) $gradebook['subject_id']
            || (int) $classId !== (int) $gradebook['class_id']
            || (int) $termId !== (int) $gradebook['term_id']) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Gradebook tidak sesuai.');
        }

        if ($gradebook['is_locked']) {
            session()->setFlashdata('error', 'Gradebook terkunci, tidak bisa menghapus objective.');
            return redirect()->to($backUrl);
        }

        $objective = $this->objectiveModel
            ->select('objectives.id')
            ->join('outcomes', 'outcomes.id = objectives.outcome_id')
            ->where('objectives.id', $objectiveId)
            ->where('outcomes.subject_id', $gradebook['subject_id'])
            ->where('objectives.term_id', $gradebook['term_id'])
            ->first();
        if (!$objective) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Objective tidak sesuai.');
        }

        $this->objectiveModel->delete($objectiveId);

        session()->setFlashdata('success', 'Objective berhasil dihapus.');
        return redirect()->to($backUrl);
    }


    public function curriculum()
    {
    $divisionId    = $this->request->getGet('division');
    $classId      = $this->request->getGet('class_id');
    $academicYearId = $this->request->getGet('academic_year_id');
    $termId       = $this->request->getGet('term_id');
    $userId       = session('id') ?? session('user_id');
    $role         = session()->get('role');

    // Role tidak selalu disimpan oleh proses login lama; ambil dari DB sebagai fallback.
    if (!$role && $userId) {
        $role = db_connect()->table('users')
            ->select('role')
            ->where('id', $userId)
            ->get()
            ->getRow('role');
    }

    // ============================================================
    // STEP 1: BELUM PILIH CLASS
    // Show Academic Year / Term / Grade / Class selection
    // ============================================================

    if (!$classId) {

        // Classes
        $classQuery = $this->classModel
            ->select('classes.*, grades.grade_name, grades.division_id')
            ->join('grades', 'grades.id = classes.grade')
            ->where('grades.deleted_at', null)
            ->where('classes.division_id', $divisionId);

        if (!in_array($role, ['superadmin', 'admin', 'teacher_admin'], true)) {
            $classQuery->groupStart()
                    ->where('classes.classteacher_id', $userId)
                    ->orWhere('classes.assclassteacher_id', $userId)
                    ->groupEnd();
        }

        $classes = $classQuery
            ->orderBy('grades.grade_name')
            ->orderBy('classes.class_name')
            ->findAll();

        // Academic Years
        $academicYears = $this->academicYearModel
            ->where('academic_years.division_id', $divisionId)
            ->orderBy('start_date', 'DESC')
            ->findAll();

        // Terms + Academic Year
        $terms = $this->termModel
            ->select('
                terms.*,
                semesters.academic_year_id,
                semesters.name as semester_name
            ')
            ->join('semesters', 'semesters.id = terms.semester_id')
            ->join(
                'academic_years',
                'academic_years.id = semesters.academic_year_id'
            )
            ->where('academic_years.division_id', $divisionId)
            ->orderBy('terms.start_date', 'DESC')
            ->findAll();

        return view('gradebook/curriculum_select', [
            'classes'                => $classes,
            'academicYears'          => $academicYears,
            'terms'                  => $terms,
            'selectedAcademicYearId' => $academicYearId,
            'selectedTermId'         => $termId,
        ]);
    }


    // ============================================================
    // STEP 2: CLASS SUDAH DIPILIH
    // ============================================================

    if (!$termId) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'term_id wajib diisi.'
        );
    }


    // ============================================================
    // CLASS
    // ============================================================

    if (!in_array($role, ['superadmin', 'admin', 'teacher_admin'], true)) {
        $hasClassAccess = $this->classModel
            ->groupStart()
                ->where('classteacher_id', $userId)
                ->orWhere('assclassteacher_id', $userId)
            ->groupEnd()
            ->where('id', $classId)
            ->where('deleted_at', null)
            ->first();

        if (!$hasClassAccess) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Anda hanya dapat melihat kelas sendiri.');
        }
    }

    $class = $this->classModel
        ->select('classes.*, grades.grade_name, grades.division_id')
        ->join('grades', 'grades.id = classes.grade')
        ->where('classes.id', $classId)
        ->first();

    if (!$class) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Class not found.'
        );
    }


    // ============================================================
    // TERM
    // ============================================================

    $term = $this->termModel->find($termId);

    if (!$term) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Term not found.'
        );
    }


    // ============================================================
    // SEMESTER
    // ============================================================

    $semester = $this->semesterModel->find($term['semester_id']);

    if (!$semester) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Semester not found.'
        );
    }


    // ============================================================
    // ACADEMIC YEAR
    // Always derive from semester
    // ============================================================

    $academicYearId = $semester['academic_year_id'];

    $academicYear = $this->academicYearModel->find($academicYearId);

    if (!$academicYear) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Academic Year not found.'
        );
    }


    // ============================================================
    // STUDENTS
    // ============================================================

    $students = $this->studentModel
        ->where('class_id', $classId)
        ->where('deleted_at', null)
        ->orderBy('name', 'ASC')
        ->findAll();


    // ============================================================
    // SUBJECTS
    // ============================================================

    $subjects = $this->subjectModel
        ->where('division_id', $class['division_id'])
        ->where('deleted_at', null)
        ->orderBy('subject_name', 'ASC')
        ->findAll();


    // ============================================================
    // GRADEBOOKS
    // ============================================================

    $gradebooks = $this->gradebookModel
        ->where('class_id', $classId)
        ->where('term_id', $termId)
        ->findAll();

    $gradebookMap = [];
    $gradebookMapById = [];

    foreach ($gradebooks as $gradebook) {
        $gradebookMap[$gradebook['subject_id']] = $gradebook;
        $gradebookMapById[$gradebook['id']] = $gradebook;
    }

    // Objective-based columns and scores used by the verification page.
    $objectiveModel = new \App\Models\ObjectiveModel();
    $objectivesBySubject = [];
    $objectiveRows = $objectiveModel
        ->select('objectives.id as objective_id, objectives.objective_name, outcomes.subject_id')
        ->join('outcomes', 'outcomes.id = objectives.outcome_id')
        ->where('objectives.term_id', (int) $termId)
        ->where('outcomes.grade_id', (int) $class['grade'])
        ->findAll();

    foreach ($objectiveRows as $objective) {
        $objectivesBySubject[$objective['subject_id']][] = $objective;
    }

    $objectiveScores = [];
    if (!empty($gradebooks)) {
        $objectiveScoreRows = $this->gradebookObjectiveScoreModel
            ->whereIn('gradebook_id', array_column($gradebooks, 'id'))
            ->findAll();

        foreach ($objectiveScoreRows as $objectiveScore) {
            $gradebook = $gradebookMapById[$objectiveScore['gradebook_id']] ?? null;
            if ($gradebook) {
                $objectiveScores[$gradebook['subject_id']][$objectiveScore['objective_id']][$objectiveScore['student_id']] = $objectiveScore['score'];
            }
        }
    }


    // ============================================================
    // SCORES
    // ============================================================

    $scores = [];

    if (!empty($gradebooks)) {

        $gradebookIds = array_column($gradebooks, 'id');

        $rawScores = $this->gradebookScoreModel
            ->whereIn('gradebook_id', $gradebookIds)
            ->findAll();

        foreach ($rawScores as $score) {

            $scores[$score['gradebook_id']][$score['student_id']] = $score;
        }
    }

    // ============================================================
    // PAIRED TERM (Term 1) SCORES — for the verification detail columns
    // (CT1/Rem/CT2/Rem + Individual/Group project T1 raw values)
    // ============================================================

    // Preload all gradebooks (any term) for this class so we can pair by subject.
    // Must be defined BEFORE the paired-term block that iterates it.
    $allGradebooks = $this->gradebookModel
        ->where('class_id', $classId)
        ->findAll();

    // Pembeda term adalah NAMA term (1, 2, 3, 4), bukan number/tanggal.
    // Semua term dalam satu semester berpasangan: term bernama "1" adalah
    // term pertama (tidak menampilkan pasangan), sedangkan term bernama > "1"
    // memunculkan term "1" sebagai data paired (untuk perbandingan/rata-rata).
    $pairedTermMap = [];
    $allTermRows = $this->termModel
        ->select('terms.id, terms.semester_id, terms.name, terms.start_date')
        ->orderBy('terms.semester_id', 'ASC')
        ->orderBy('terms.start_date', 'ASC')
        ->findAll();
    $semesterTermsAll = [];
    foreach ($allTermRows as $t) {
        $semesterTermsAll[(int) $t['semester_id']][] = $t;
    }
    // Nama term -> angka (misal "2" -> 2, "Term 2" -> 2, "1" -> 1).
    $termNumber = static function ($name) {
        if (preg_match('/(\d+)/', (string) $name, $m)) {
            return (int) $m[1];
        }
        return null;
    };
    foreach ($semesterTermsAll as $terms) {
        if (count($terms) < 2) {
            continue;
        }
        usort($terms, fn ($a, $b) => $termNumber($a['name']) <=> $termNumber($b['name']));
        $pairedTermMap[(int) $terms[0]['id']] = (int) $terms[1]['id'];
        $pairedTermMap[(int) $terms[1]['id']] = (int) $terms[0]['id'];
    }

    // Term "pertama" (name = 1 / nama terendah) tidak punya pasangan sebelum
    //nya -> view menampilkan hanya nilai term itu sendiri. Term berikutnya
    // (name > 1) menampilkan term "1" sebagai paired.
    $requestedTermRow = null;
    foreach ($allTermRows as $t) {
        if ((int) $t['id'] === (int) $termId) {
            $requestedTermRow = $t;
            break;
        }
    }
    $hasPairedTerm = false;
    if ($requestedTermRow) {
        foreach ($semesterTermsAll[(int) $requestedTermRow['semester_id']] ?? [] as $other) {
            if ((int) $other['id'] === (int) $termId) {
                continue;
            }
            $oNum = $termNumber($other['name']);
            $tNum = $termNumber($requestedTermRow['name']);
            // Ada term lain bernama lebih kecil => ini bukan term pertama.
            if ($oNum !== null && $tNum !== null && $oNum < $tNum) {
                $hasPairedTerm = true;
                break;
            }
        }
    }

    // Gradebook ids for the paired term, per subject (only for a second/even term).
    $pairedGbBySubject = [];
    if ($hasPairedTerm) {
        foreach ($allGradebooks as $gb) {
            $t = (int) $gb['term_id'];
            if (($pairedTermMap[$t] ?? null) === (int) $termId) {
                $pairedGbBySubject[(int) $gb['subject_id']][] = (int) $gb['id'];
            }
        }
    }

    $pairedScoresBySubject = [];
    $allPairedGbIds = [];
    foreach ($pairedGbBySubject as $gbIds) {
        $allPairedGbIds = array_merge($allPairedGbIds, $gbIds);
    }
    $allPairedGbIds = array_values(array_unique($allPairedGbIds));

    // gb_id => subject_id for the paired gradebooks.
    $pairedGbToSubject = [];
    foreach ($pairedGbBySubject as $sid => $gids) {
        foreach ($gids as $gid) {
            $pairedGbToSubject[$gid] = (int) $sid;
        }
    }

    if (!empty($allPairedGbIds)) {
        $rawPaired = $this->gradebookScoreModel
            ->whereIn('gradebook_id', $allPairedGbIds)
            ->findAll();

        foreach ($rawPaired as $score) {
            $gbId = (int) $score['gradebook_id'];
            $subjectId = $pairedGbToSubject[$gbId] ?? null;
            if ($subjectId !== null) {
                $pairedScoresBySubject[$subjectId][$score['student_id']] = $score;
            }
        }
    }


    // ============================================================
    // VERIFICATION: FINAL SCORE PER STUDENT + SUBJECT
    // Computed with the SAME formula as the gradebook even-term tab
    // (`_tab_ct_even.php` -> recomputeRow()) and the report card
    // (`ReportCardController::computeFinalScore()`), via the shared helper.
    // ============================================================

    $gbBySubject = [];
    $gbTermMap = [];
    foreach ($allGradebooks as $gb) {
        $gbBySubject[(int) $gb['subject_id']][] = $gb;
        $gbTermMap[(int) $gb['id']] = (int) $gb['term_id'];
    }

    // Only the terms actually used by the requested term's gradebooks.
    $usedGbIds = array_column($gradebooks, 'id');
    $pairedGbIds = [];
    if ($hasPairedTerm) {
        foreach ($allGradebooks as $gb) {
            if (isset($pairedTermMap[(int) $gb['term_id']])
                && $pairedTermMap[(int) $gb['term_id']] === (int) $termId) {
                $pairedGbIds[] = (int) $gb['id'];
            }
        }
    }
    $allUsedIds = array_values(array_unique(array_merge($usedGbIds, $pairedGbIds)));

    $scoresAll = [];
    if (!empty($allUsedIds)) {
        $rawAll = $this->gradebookScoreModel
            ->whereIn('gradebook_id', $allUsedIds)
            ->findAll();
        foreach ($rawAll as $score) {
            $scoresAll[$score['gradebook_id']][$score['student_id']] = $score;
        }
    }

    // finalScores[subject_id][student_id] = ['score'=>?float,'grade'=>?string]
    $finalScores = [];
    foreach ($gbBySubject as $subjectId => $gbs) {
        $subjectGbs = array_values(array_filter($gbs, function ($gb) use ($termId, $pairedTermMap, $hasPairedTerm) {
            $t = (int) $gb['term_id'];
            // Keep the requested term, plus its paired term only for a second/even term.
            if ($t === (int) $termId) {
                return true;
            }
            return $hasPairedTerm && ($pairedTermMap[$t] ?? null) === (int) $termId;
        }));

        if (!$subjectGbs) {
            continue;
        }

        foreach ($students as $student) {
            $sid = (int) $student['id'];
            $rows = [];
            foreach ($subjectGbs as $member) {
                if (isset($scoresAll[$member['id']][$sid])) {
                    $rows[] = $scoresAll[$member['id']][$sid];
                }
            }
            $finalScores[(int) $subjectId][$sid] = [
                'score' => gbk_final_score($rows, $gbTermMap),
            ];
        }
    }


    // ============================================================
    // SUBJECT + SCORE DATA
    // ============================================================

    $subjectGrades = [];

    foreach ($subjects as $subject) {

        $gradebook = $gradebookMap[$subject['id']] ?? null;

        $subjectGrades[] = [
            'subject'   => $subject,

            'gradebook' => $gradebook,

            'scores'    => $gradebook
                ? ($scores[$gradebook['id']] ?? [])
                : [],

            // Paired (Term 1) raw scores for detail columns.
            'pairedScores' => $pairedScoresBySubject[$subject['id']] ?? [],

            'objectives'      => $objectivesBySubject[$subject['id']] ?? [],
            'objectiveScores' => $objectiveScores[$subject['id']] ?? [],
        ];
    }


    // Attach final score + letter grade to each subject entry.
    foreach ($subjectGrades as $idx => $item) {
        $subjectId = (int) $item['subject']['id'];
        $perStudent = [];
        foreach ($students as $student) {
            $sid = (int) $student['id'];
            $entry = $finalScores[$subjectId][$sid] ?? ['score' => null];
            $perStudent[$sid] = [
                'score' => $entry['score'],
                'grade' => gbk_letter_grade($entry['score']),
            ];
        }
        $subjectGrades[$idx]['finalScores'] = $perStudent;
    }

    // Term yang dipilih (current) dan pasangannya (paired), untuk pelabelan kolom.
    $currentTermId = (int) $termId;
    $pairedTermId  = (int) ($pairedTermMap[$termId] ?? $termId);
    $pairedTermObj = $pairedTermId !== $currentTermId
        ? ($this->termModel->find($pairedTermId) ?? $term)
        : $term;

    // ============================================================
    // RETURN VIEW
    // ============================================================

    // Options untuk berpindah konteks langsung dari halaman hasil.
    $classQuery = $this->classModel
        ->select('classes.*, grades.grade_name')
        ->join('grades', 'grades.id = classes.grade')
        ->where('grades.deleted_at', null)
        ->where('classes.division_id', $class['division_id']);

    if (!in_array($role, ['superadmin', 'admin', 'teacher_admin'], true)) {
        $classQuery->groupStart()
            ->where('classes.classteacher_id', $userId)
            ->orWhere('classes.assclassteacher_id', $userId)
            ->groupEnd();
    }

    $classes = $classQuery
        ->orderBy('grades.grade_name')
        ->orderBy('classes.class_name')
        ->findAll();

    $academicYears = $this->academicYearModel
        ->where('division_id', $class['division_id'])
        ->orderBy('start_date', 'DESC')
        ->findAll();

    $terms = $this->termModel
        ->select('terms.*, semesters.academic_year_id, semesters.name as semester_name')
        ->join('semesters', 'semesters.id = terms.semester_id')
        ->join('academic_years', 'academic_years.id = semesters.academic_year_id')
        ->where('academic_years.division_id', $class['division_id'])
        ->orderBy('terms.start_date', 'DESC')
        ->findAll();

    return view('gradebook/curriculum', [
        'class'          => $class,
        'students'       => $students,
        'subjects'       => $subjectGrades,
        'term'           => $term,
        'semester'       => $semester,
        'academicYear'   => $academicYear,
        'classId'        => $classId,
        'termId'         => $termId,
        'currentTermId'  => $currentTermId,
        'pairedTermId'   => $pairedTermId,
        'currentTerm'    => $term,
        'pairedTerm'     => $pairedTermObj,
        'hasPairedTerm'  => $hasPairedTerm,
        'academicYearId' => $academicYearId,
        'classes'        => $classes,
        'academicYears'  => $academicYears,
        'terms'          => $terms,
    ]);
}

    // ============================================================
    // REKAPITULASI NILAI AKHIR (SEMESTER)
    // Class-wide summary: no | nama | per-subject final average
    // (T1+T2) | rata-rata overall. Only meaningful for a second term.
    // ============================================================
    public function rekap()
    {
        $classId        = (int) ($this->request->getGet('class_id') ?? 0);
        $academicYearId = (int) ($this->request->getGet('academic_year_id') ?? 0);
        $termId         = (int) ($this->request->getGet('term_id') ?? 0);

        $class = $this->classModel
            ->select('classes.*, grades.grade_name, grades.division_id')
            ->join('grades', 'grades.id = classes.grade')
            ->where('classes.id', $classId)
            ->first();

        if (!$class) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Kelas tidak ditemukan.');
        }

        $teacher = !empty($class['classteacher_id'])
            ? (new \App\Models\UserModel())->find((int) $class['classteacher_id'])
            : null;
        $principal = (new \App\Models\UserModel())->find(47);

        $term = $this->termModel->find($termId);
        if (!$term) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Term tidak ditemukan.');
        }

        // Semester 1 = current term + its paired term (T1) in the same semester.
        $pairedTerm = null;
        if (!empty($term['semester_id'])) {
            $pairedTerm = $this->termModel
                ->where('semester_id', $term['semester_id'])
                ->where('id !=', $termId)
                ->orderBy('number', 'ASC')
                ->first();
        }

        $termIds = array_values(array_unique(array_filter([
            (int) $termId,
            $pairedTerm ? (int) $pairedTerm['id'] : null,
        ])));

        $students = $this->studentModel
            ->where('class_id', $classId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->findAll();

        // Subjects for this division (with code, used as the rekap column header).
        $subjects = $this->subjectModel
            ->select('id, subject_code, subject_name')
            ->where('division_id', $class['division_id'])
            ->where('deleted_at', null)
            ->orderBy('subject_name', 'ASC')
            ->findAll();

        // Gradebooks for this class across the semester terms.
        $gradebooks = $this->gradebookModel
            ->where('class_id', $classId)
            ->whereIn('term_id', $termIds)
            ->findAll();

        $gbTermMap = [];
        $gbIdsBySubject = [];
        foreach ($gradebooks as $gb) {
            $gbTermMap[(int) $gb['id']] = (int) $gb['term_id'];
            $gbIdsBySubject[(int) $gb['subject_id']][] = (int) $gb['id'];
        }

        // All scores for those gradebooks, grouped by subject then student.
        $scoresBySubjectStudent = [];
        $allGbIds = array_keys($gbTermMap);
        if ($allGbIds) {
            $allScores = $this->gradebookScoreModel
                ->whereIn('gradebook_id', $allGbIds)
                ->findAll();
            foreach ($allScores as $score) {
                $gbId = (int) $score['gradebook_id'];
                $sid = (int) $score['student_id'];
                foreach ($gbIdsBySubject as $subjectId => $ids) {
                    if (in_array($gbId, $ids, true)) {
                        $scoresBySubjectStudent[$subjectId][$sid][] = $score;
                        break;
                    }
                }
            }
        }

        $religionMap = [
            'islam' => 'islam', 'christian' => 'christian', 'kristen' => 'christian',
            'catholic' => 'catholic', 'katolik' => 'catholic',
            'buddhist' => 'buddhist', 'buddha' => 'buddhist', 'budha' => 'buddhist',
            'hindu' => 'hindu', 'konghucu' => 'konghucu',
        ];

        $rows = [];
        foreach ($students as $student) {
            $studentReligionRaw = strtolower(trim($student['murid_agama'] ?? ''));
            $studentReligion = $religionMap[$studentReligionRaw] ?? null;

            $subjectAverages = [];
            $overallValues = [];

            foreach ($subjects as $subject) {
                $subjectName = trim($subject['subject_name'] ?? '');

                // Religion-subject filter (only show the matching religion subject).
                if (preg_match('/^Religion\s*:\s*(.+)$/i', $subjectName, $m)) {
                    $subjectReligion = $religionMap[strtolower(trim($m[1]))] ?? null;
                    if (!$studentReligion || $subjectReligion !== $studentReligion) {
                        continue;
                    }
                }

                $subjectId = (int) $subject['id'];
                $final = null;
                if (!empty($gbIdsBySubject[$subjectId])
                    && !empty($scoresBySubjectStudent[$subjectId][$student['id']])) {
                    $final = gbk_final_score(
                        $scoresBySubjectStudent[$subjectId][$student['id']],
                        $gbTermMap
                    );
                }

                $subjectAverages[] = [
                    'subject'    => $subjectName,
                    'subjectCode' => $subject['subject_code'] ?? null,
                    'score'      => $final,
                ];
                if ($final !== null) {
                    $overallValues[] = $final;
                }
            }

            $overall = $overallValues ? array_sum($overallValues) / count($overallValues) : null;

            $rows[] = [
                'student'  => $student,
                'subjects' => $subjectAverages,
                'overall'  => $overall,
            ];
        }

        // Academic year name for the header.
        $academicYear = null;
        if (!empty($term['semester_id'])) {
            $sem = $this->semesterModel->find($term['semester_id']);
            if ($sem) {
                $academicYear = $this->academicYearModel->find($sem['academic_year_id']);
            }
        }

        return view('gradebook/rekap', [
            'class'        => $class,
            'term'         => $term,
            'pairedTerm'   => $pairedTerm,
            'termIds'      => $termIds,
            'students'     => $rows,
            'academicYear' => $academicYear,
            'classTeacher' => $teacher,
            'principal'    => $principal,
        ]);
    }

//     public function curriculum()
// {
//     $divisionId        = $this->request->getGet('division');
//     $classId        = $this->request->getGet('class_id');
//     $academicYearId = $this->request->getGet('academic_year_id');
//     $termId         = $this->request->getGet('term_id');

//     // ============================================================
//     // STEP 1: BELUM PILIH CLASS
//     // Show Academic Year / Term / Grade / Class selection
//     // ============================================================
//     if (!$classId) {

//         // Semua classes
//         $classes = $this->classModel
//             ->select('classes.*, grades.grade_name, grades.division_id')
//             ->join('grades', 'grades.id = classes.grade')
//             ->where('grades.deleted_at', null)
//             ->where('classes.division_id',$divisionId)
//             ->orderBy('grades.grade_name')
//             ->orderBy('classes.class_name')
//             ->findAll();

//         // Semua academic years
//         $academicYears = $this->academicYearModel
//             ->where('academic_years.division_id',$divisionId)
//             ->orderBy('start_date', 'DESC')
//             ->findAll();

//         // Semua terms + academic year
//         $terms = $this->termModel
//             ->select('
//                 terms.*,
//                 semesters.academic_year_id,
//                 semesters.name as semester_name
//             ')
//             ->join('semesters', 'semesters.id = terms.semester_id')
//             ->orderBy('terms.start_date', 'DESC')
//             ->findAll();

//         return view('gradebook/curriculum_select', [
//             'classes'                => $classes,
//             'academicYears'          => $academicYears,
//             'terms'                  => $terms,
//             'selectedAcademicYearId' => $academicYearId,
//             'selectedTermId'         => $termId,
//         ]);
//     }

//     // ============================================================
//     // STEP 2: CLASS SUDAH DIPILIH
//     // Show all subjects + grades
//     // ============================================================

//     if (!$termId) {
//         throw new \CodeIgniter\Exceptions\PageNotFoundException(
//             'term_id wajib diisi.'
//         );
//     }

//     // Class
//     $class = $this->classModel
//         ->select('classes.*, grades.grade_name, grades.division_id')
//         ->join('grades', 'grades.id = classes.grade')
//         ->where('classes.id', $classId)
//         ->first();

//     if (!$class) {
//         throw new \CodeIgniter\Exceptions\PageNotFoundException(
//             'Class not found.'
//         );
//     }

//     // Term
//     $term = $this->termModel->find($termId);

//     if (!$term) {
//         throw new \CodeIgniter\Exceptions\PageNotFoundException(
//             'Term not found.'
//         );
//     }

//     // Semester
//     $semester = $this->semesterModel->find($term['semester_id']);

//     if (!$semester) {
//         throw new \CodeIgniter\Exceptions\PageNotFoundException(
//             'Semester not found.'
//         );
//     }

//     // Academic year derived from term
//     $academicYearId = $semester['academic_year_id'];

//     $academicYear = $this->academicYearModel->find($academicYearId);

//     // ============================================================
//     // STUDENTS
//     // ============================================================

//     $students = $this->studentModel
//         ->where('class_id', $classId)
//         ->where('deleted_at', null)
//         ->orderBy('name', 'ASC')
//         ->findAll();

//     // ============================================================
//     // SUBJECTS
//     // ============================================================

//     $subjects = $this->subjectModel
//         ->where('division_id', $class['division_id'])
//         ->orderBy('subject_name', 'ASC')
//         ->findAll();

//     // ============================================================
//     // GRADEBOOKS
//     // ============================================================

//     $gradebooks = $this->gradebookModel
//         ->where('class_id', $classId)
//         ->where('term_id', $termId)
//         ->findAll();

//     $gradebookMap = [];

//     foreach ($gradebooks as $gradebook) {
//         $gradebookMap[$gradebook['subject_id']] = $gradebook;
//     }

//     // ============================================================
//     // SCORES
//     // ============================================================

//     $scores = [];

//     if (!empty($gradebooks)) {

//         $gradebookIds = array_column($gradebooks, 'id');

//         $rawScores = $this->gradebookScoreModel
//             ->whereIn('gradebook_id', $gradebookIds)
//             ->findAll();

//         foreach ($rawScores as $score) {

//             $scores[$score['gradebook_id']][$score['student_id']] = $score;
//         }
//     }

//     // ============================================================
//     // SUBJECT + SCORE DATA
//     // ============================================================

//     $subjectGrades = [];

//     foreach ($subjects as $subject) {

//         $gradebook = $gradebookMap[$subject['id']] ?? null;

//         $subjectGrades[] = [
//             'subject'   => $subject,
//             'gradebook' => $gradebook,
//             'scores'    => $gradebook
//                 ? ($scores[$gradebook['id']] ?? [])
//                 : [],
//         ];
//     }
//     exit();
//     return view('gradebook/curriculum', [
//         'class'          => $class,
//         'students'       => $students,
//         'subjects'       => $subjectGrades,
//         'term'           => $term,
//         'semester'       => $semester,
//         'academicYear'   => $academicYear,
//         'classId'        => $classId,
//         'termId'         => $termId,
//         'academicYearId' => $academicYearId,
//     ]);
// }

private function curriculumGradeReport($classId, $academicYearId, $termId)
{
    // ============================================================
    // Validate Class
    // ============================================================

    $class = $this->classModel
        ->select('
            classes.*,
            grades.grade_name
        ')
        ->join('grades', 'grades.id = classes.grade')
        ->where('classes.id', $classId)
        ->first();

    if (!$class) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Class not found.'
        );
    }

    // ============================================================
    // Validate Academic Year
    // ============================================================

    $academicYear = $this->academicYearModel->find($academicYearId);

    if (!$academicYear) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Academic year not found.'
        );
    }

    // ============================================================
    // Validate Term
    // ============================================================

    $term = $this->termModel->find($termId);

    if (!$term) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Term not found.'
        );
    }

    // Make sure term actually belongs to selected academic year
    $semester = $this->semesterModel->find($term['semester_id']);

    if (!$semester || $semester['academic_year_id'] != $academicYearId) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException(
            'Term does not belong to this academic year.'
        );
    }

    // ============================================================
    // Students
    // ============================================================

    $students = $this->studentModel
        ->where('class_id', $classId)
        ->where('deleted_at', null)
        ->orderBy('name', 'ASC')
        ->findAll();

    // ============================================================
    // Subjects
    // ============================================================

    $subjects = $this->subjectModel
        ->orderBy('subject_name', 'ASC')
        ->findAll();

    // ============================================================
    // Gradebooks
    // ============================================================

    $gradebooks = $this->gradebookModel
        ->where('term_id', $termId)
        ->where('class_id', $classId)
        ->findAll();

    // Map:
    // [subject_id] => gradebook
    $gradebookMap = [];

    foreach ($gradebooks as $gradebook) {
        $gradebookMap[$gradebook['subject_id']] = $gradebook;
    }

    // ============================================================
    // Scores
    // ============================================================

    $scores = [];

    if (!empty($gradebooks)) {

        $gradebookIds = array_column($gradebooks, 'id');

        $rawScores = $this->gradebookScoreModel
            ->whereIn('gradebook_id', $gradebookIds)
            ->findAll();

        foreach ($rawScores as $score) {
            $scores[$score['student_id']][$score['gradebook_id']] = $score;
        }
    }

    // ============================================================
    // Build final report
    // ============================================================

    $report = [];

    foreach ($students as $student) {

        $studentId = $student['id'];

        $report[$studentId] = [
            'student' => $student,
            'subjects' => []
        ];

        foreach ($subjects as $subject) {

            $subjectId = $subject['id'];

            $gradebook = $gradebookMap[$subjectId] ?? null;

            $score = null;

            if ($gradebook) {
                $score = $scores[$studentId][$gradebook['id']] ?? null;
            }

            $report[$studentId]['subjects'][$subjectId] = [
                'subject' => $subject,
                'score'   => $score
            ];
        }
    }

    return view('curriculum/grade_report', [
        'class'          => $class,
        'academicYear'   => $academicYear,
        'semester'       => $semester,
        'term'           => $term,
        'students'       => $students,
        'subjects'       => $subjects,
        'gradebooks'     => $gradebookMap,
        'scores'         => $scores,
        'report'         => $report,
    ]);
    }

    public function report()
{
    $academicYearId = $this->request->getGet('academic_year_id');
    $termId         = $this->request->getGet('term_id');
    $classId        = $this->request->getGet('class_id');

    // ============================================================
    // Initial page
    // ============================================================

    $academicYears = $this->academicYearModel
        ->orderBy('start_date', 'DESC')
        ->findAll();

    $terms = $this->termModel
        ->select('
            terms.*,
            semesters.academic_year_id,
            semesters.name as semester_name
        ')
        ->join(
            'semesters',
            'semesters.id = terms.semester_id'
        )
        ->orderBy('terms.start_date', 'DESC')
        ->findAll();

    $classes = $this->classModel
        ->select('
            classes.*,
            grades.grade_name
        ')
        ->join(
            'grades',
            'grades.id = classes.grade'
        )
        ->where('grades.deleted_at', null)
        ->orderBy('grades.grade_name')
        ->orderBy('classes.class_name')
        ->findAll();

    // ============================================================
    // If class is selected, get students
    // ============================================================

    $students = [];

    if ($academicYearId && $termId && $classId) {

        // Validate term
        $term = $this->termModel->find($termId);

        if (!$term) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException(
                'Term not found.'
            );
        }

        // Make sure term belongs to selected academic year
        $semester = $this->semesterModel->find($term['semester_id']);

        if (
            !$semester ||
            $semester['academic_year_id'] != $academicYearId
        ) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException(
                'Invalid academic year / term combination.'
            );
        }

        $students = $this->studentModel
            ->where('class_id', $classId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    return view('gradebook/report', [
        'academicYears'        => $academicYears,
        'terms'                => $terms,
        'classes'              => $classes,

        'students'             => $students,

        'selectedAcademicYearId' => $academicYearId,
        'selectedTermId'         => $termId,
        'selectedClassId'        => $classId,
    ]);
}
}
