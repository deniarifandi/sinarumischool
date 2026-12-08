<?php
namespace App\Controllers;

use App\Models\AcademicYearModel;
// use App\Models\SemesterModel;
use App\Models\TermModel;
use App\Models\GradebookModel;

use App\Models\ClassModel;
use App\Models\SubjectModel;
use App\Models\GradeModel;
use App\Models\SemesterModel;

class TermLockController extends BaseController
{
    protected $academicYearModel;
    protected $semesterModel;
    protected $termModel;
    protected $gradebookModel;
    protected $classModel;
    protected $subjectModel;
    protected $gradeModel;

    public function __construct()
    {
        $this->academicYearModel = new AcademicYearModel();
        $this->semesterModel     = new SemesterModel();
        $this->termModel         = new TermModel();
        $this->gradebookModel    = new GradebookModel();
        $this->classModel        = new ClassModel();
        $this->subjectModel      = new SubjectModel();
        $this->gradeModel        = new GradeModel();
    }

    // Daftar semua term + status lock
    public function index()
    {
        $this->termModel->applyDueScheduledLocks();

        $divisionId = $this->request->getGet('division');

        $terms = $this->termModel
            ->select('divisions.division_name,terms.*, semesters.name as semester_name, academic_years.name as academic_year_name')
            ->join('semesters', 'semesters.id = terms.semester_id')
            ->join('academic_years', 'academic_years.id = semesters.academic_year_id')
            ->join('divisions','divisions.id = academic_years.division_id')
            ->where('academic_years.division_id',$divisionId)
            ->orderBy('academic_years.start_date', 'DESC')
            ->orderBy('terms.start_date', 'DESC')
            ->findAll();

        return view('lock/term_list', ['terms' => $terms]);
    }

    /**
     * Lock a term.
     *
     * POST mode = 'now'      -> lock immediately (default, legacy behaviour)
     *            = 'schedule' -> lock automatically at lock_at (datetime-local)
     */
    public function lockTerm($termId)
    {
        $term = $this->termModel->find($termId);

        if (!$term) {
            session()->setFlashdata('error', 'Term tidak ditemukan.');
            return $this->redirectBackSafe(null);
        }

        $mode = (string) ($this->request->getPost('mode') ?: 'now');

        if ($mode === 'schedule') {
            if (! empty($term['is_locked'])) {
                session()->setFlashdata('error', 'Term ini sudah terkunci. Buka dulu sebelum menjadwalkan lock.');
                return $this->redirectBackSafe($term);
            }

            $raw = trim((string) $this->request->getPost('lock_at')); // 2026-12-05T14:30
            $timestamp = $raw !== '' ? strtotime(str_replace('T', ' ', $raw)) : false;

            if ($timestamp === false) {
                session()->setFlashdata('error', 'Tanggal & jam lock tidak valid.');
                return $this->redirectBackSafe($term);
            }

            if ($timestamp <= time()) {
                session()->setFlashdata('error', 'Jadwal lock harus di masa depan.');
                return $this->redirectBackSafe($term);
            }

            $this->termModel->scheduleLock($termId, date('Y-m-d H:i:s', $timestamp));

            session()->setFlashdata('success', 'Term akan otomatis terkunci pada '
                . date('d M Y H:i', $timestamp) . '.');

            return $this->redirectBackSafe($term);
        }

        $this->termModel->cancelScheduledLock($termId);
        $this->termModel->lockTerm($termId);
        session()->setFlashdata('success', 'Term berhasil dikunci. Semua gradebook di term ini ikut terkunci.');
        return $this->redirectBackSafe($term);
    }

    /** Batalkan jadwal lock yang belum berjalan. */
    public function cancelScheduledLock($termId)
    {
        $term = $this->getTermWithDivision((int) $termId);
        $this->termModel->cancelScheduledLock($termId);
        session()->setFlashdata('success', 'Jadwal lock dibatalkan.');
        return $this->redirectBackSafe($term);
    }

    public function unlockTerm($termId)
    {
        $term = $this->getTermWithDivision((int) $termId);
        $this->termModel->cancelScheduledLock($termId);
        $this->termModel->unlockTerm($termId);
        session()->setFlashdata('success', 'Term berhasil dibuka.');
        return $this->redirectBackSafe($term);
    }

    // Detail gradebook dalam satu term, untuk override per-gradebook
    public function termDetail($termId)
    {
        $this->termModel->applyDueScheduledLocks();

        $term = $this->termModel->find($termId);
        if (!$term) throw new \CodeIgniter\Exceptions\PageNotFoundException();

        $gradebooks = $this->gradebookModel
                // ->select('gradebooks.*')
            ->select('academic_years.name as academic_year_name, gradebooks.*, classes.class_name, subjects.subject_name')
            ->join('terms','gradebooks.term_id = terms.id')
            ->join('semesters', 'semesters.id = terms.semester_id')
            ->join('academic_years', 'academic_years.id = semesters.academic_year_id')
            ->join('classes', 'classes.id = gradebooks.class_id')
            ->join('subjects', 'subjects.id = gradebooks.subject_id')
            ->where('gradebooks.term_id', $termId)
            ->orderBy('classes.class_name')
            ->orderBy('subjects.subject_name')
            ->findAll();
        // echo json_encode($gradebooks);
        // exit();
        return view('lock/term_detail', [
            'term'       => $term,
            'gradebooks' => $gradebooks,
        ]);
    }

    public function overrideGradebook($gradebookId)
    {
        $action = $this->request->getPost('action'); // 'lock' | 'unlock' | 'reset'

        if ($action === 'reset') {
            $this->gradebookModel->resetOverride($gradebookId);
            session()->setFlashdata('success', 'Override dibatalkan, gradebook kembali mengikuti status term.');
        } else {
            $this->gradebookModel->overrideLock($gradebookId, $action === 'lock');
            session()->setFlashdata('success', 'Status gradebook berhasil di-override.');
        }

        return redirect()->back();
    }

    /**
     * Resolve term to division and ensure term exists.
     */
    private function getTermWithDivision(int $termId): ?array
    {
        return $this->termModel
            ->select('terms.*, semesters.academic_year_id, academic_years.division_id, academic_years.name as academic_year_name')
            ->join('semesters', 'semesters.id = terms.semester_id')
            ->join('academic_years', 'academic_years.id = semesters.academic_year_id')
            ->where('terms.id', $termId)
            ->first();
    }

    /**
     * Redirect back safely. Some environments/browsers lose Referer on POST;
     * fall back to the term's academic-year detail page.
     */
    private function redirectBackSafe(?array $term = null): \CodeIgniter\HTTP\RedirectResponse
    {
        $base = rtrim(base_url(), '/');

        // Prefer explicit return target from the form (most reliable).
        $returnTo = (string) ($this->request->getPost('return_to') ?? '');
        if ($returnTo !== '' && strpos($returnTo, $base) === 0) {
            return redirect()->to($returnTo);
        }

        $ref = (string) ($this->request->getServer('HTTP_REFERER') ?? '');
        if ($ref !== '' && strpos($ref, $base) === 0) {
            return redirect()->to($ref);
        }

        // CI4 may store previous URL in session.
        $prev = function_exists('previous_url') ? (string) previous_url() : '';
        if ($prev !== '' && strpos($prev, $base) === 0 && $prev !== current_url()) {
            return redirect()->to($prev);
        }

        if ($term && !empty($term['academic_year_id'])) {
            return redirect()->to(base_url('academic-year/' . $term['academic_year_id']));
        }

        if ($term && !empty($term['id'])) {
            $joined = $this->getTermWithDivision((int) $term['id']);
            if ($joined && !empty($joined['academic_year_id'])) {
                return redirect()->to(base_url('academic-year/' . $joined['academic_year_id']));
            }
        }

        return redirect()->to(base_url('lock/terms'));
    }

    private function applyBulkForClasses(?array $term, array $classIds, bool $locked): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$term) {
            session()->setFlashdata('error', 'Term tidak ditemukan.');
            return $this->redirectBackSafe(null);
        }

        $classIds = array_values(array_filter(array_map('intval', $classIds)));
        if (empty($classIds)) {
            session()->setFlashdata('error', 'Kelas tidak ditemukan.');
            return $this->redirectBackSafe($term);
        }

        // Validate classes belong to the term's division.
        $validClasses = $this->classModel
            ->select('id, class_name')
            ->whereIn('id', $classIds)
            ->where('division_id', (int) $term['division_id'])
            ->findAll();

        $validIds = array_column($validClasses, 'id');
        if (count($validIds) !== count($classIds)) {
            session()->setFlashdata('error', 'Ada kelas yang tidak valid untuk divisi term ini.');
            return $this->redirectBackSafe($term);
        }

        $affected = $this->gradebookModel->setLockedForClasses((int) $term['id'], $validIds, $locked);

        $label = $locked ? 'dikunci' : 'dibuka';
        if ($affected === 0) {
            session()->setFlashdata('error', "Tidak ada gradebook yang diubah. Pastikan gradebook untuk kelas tersebut sudah ada di term ini.");
        } else {
            session()->setFlashdata('success', "Berhasil: {$affected} gradebook {$label} untuk kelas terpilih.");
        }

        return $this->redirectBackSafe($term);
    }

    public function lockClass($termId = null)
    {
        $termId = $termId ?: $this->request->getPost('term_id');
        $term = $this->getTermWithDivision((int) $termId);
        $classId = (int) $this->request->getPost('class_id');
        return $this->applyBulkForClasses($term, [$classId], true);
    }

    public function unlockClass($termId = null)
    {
        $termId = $termId ?: $this->request->getPost('term_id');
        $term = $this->getTermWithDivision((int) $termId);
        $classId = (int) $this->request->getPost('class_id');
        return $this->applyBulkForClasses($term, [$classId], false);
    }

    public function lockGrade($termId = null)
    {
        $termId = $termId ?: $this->request->getPost('term_id');
        $term = $this->getTermWithDivision((int) $termId);
        if (!$term) {
            session()->setFlashdata('error', 'Term tidak ditemukan.');
            return $this->redirectBackSafe(null);
        }

        $gradeId = (int) $this->request->getPost('grade_id');
        $grade = $this->gradeModel->where('id', $gradeId)->where('division_id', (int) $term['division_id'])->first();
        if (!$grade) {
            session()->setFlashdata('error', 'Grade tidak ditemukan untuk divisi term ini.');
            return $this->redirectBackSafe($term);
        }

        $classIds = array_column(
            $this->classModel->select('id')->where('division_id', (int) $term['division_id'])->where('grade', $gradeId)->findAll(),
            'id'
        );
        return $this->applyBulkForClasses($term, $classIds, true);
    }

    public function unlockGrade($termId = null)
    {
        $termId = $termId ?: $this->request->getPost('term_id');
        $term = $this->getTermWithDivision((int) $termId);
        if (!$term) {
            session()->setFlashdata('error', 'Term tidak ditemukan.');
            return $this->redirectBackSafe(null);
        }

        $gradeId = (int) $this->request->getPost('grade_id');
        $grade = $this->gradeModel->where('id', $gradeId)->where('division_id', (int) $term['division_id'])->first();
        if (!$grade) {
            session()->setFlashdata('error', 'Grade tidak ditemukan untuk divisi term ini.');
            return $this->redirectBackSafe($term);
        }

        $classIds = array_column(
            $this->classModel->select('id')->where('division_id', (int) $term['division_id'])->where('grade', $gradeId)->findAll(),
            'id'
        );
        return $this->applyBulkForClasses($term, $classIds, false);
    }

    public function lockAllGrades($termId = null)
    {
        $termId = $termId ?: $this->request->getPost('term_id');
        $term = $this->getTermWithDivision((int) $termId);
        if (!$term) {
            session()->setFlashdata('error', 'Term tidak ditemukan.');
            return $this->redirectBackSafe(null);
        }

        $classIds = array_column(
            $this->classModel->select('id')->where('division_id', (int) $term['division_id'])->findAll(),
            'id'
        );
        return $this->applyBulkForClasses($term, $classIds, true);
    }

    public function unlockAllGrades($termId = null)
    {
        $termId = $termId ?: $this->request->getPost('term_id');
        $term = $this->getTermWithDivision((int) $termId);
        if (!$term) {
            session()->setFlashdata('error', 'Term tidak ditemukan.');
            return $this->redirectBackSafe(null);
        }

        $classIds = array_column(
            $this->classModel->select('id')->where('division_id', (int) $term['division_id'])->findAll(),
            'id'
        );
        return $this->applyBulkForClasses($term, $classIds, false);
    }

    /**
     * Manage page: term-level lock + bulk per grade/class.
     */
    public function termManage($termId)
    {
        $this->termModel->applyDueScheduledLocks();

        $term = $this->getTermWithDivision((int) $termId);
        if (!$term) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException();
        }

        $divisionId = (int) ($term['division_id'] ?? 0);
        $grades = $divisionId ? $this->gradeModel->byDivision($divisionId) : [];
        $classes = $divisionId ? $this->classModel->byDivision($divisionId) : [];

        $classesByGrade = [];
        foreach ($classes as $c) {
            $gid = (int) ($c['grade'] ?? 0);
            $classesByGrade[$gid][] = $c;
        }

        // Existing gradebook counts per class for context.
        $db = \Config\Database::connect();
        $gbRows = $db->table('gradebooks')
            ->select('class_id, COUNT(*) as total, SUM(CASE WHEN is_locked = 1 THEN 1 ELSE 0 END) as locked_count', false)
            ->where('term_id', (int) $termId)
            ->groupBy('class_id')
            ->get()->getResultArray();

        $gradebookStats = [];
        foreach ($gbRows as $r) {
            $gradebookStats[(int) $r['class_id']] = [
                'total'  => (int) ($r['total'] ?? 0),
                'locked' => (int) ($r['locked_count'] ?? 0),
            ];
        }

        return view('lock/term_manage', [
            'term'           => $term,
            'grades'         => $grades,
            'classesByGrade' => $classesByGrade,
            'gradebookStats' => $gradebookStats,
        ]);
    }
}