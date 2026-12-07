<?php

namespace App\Controllers;

use App\Models\StudentScoreModel;
use App\Models\GradebookScoreModel;

class StudentDashboardController extends BaseController
{
    protected $studentModel;
    protected $gradebookScoreModel;

    public function __construct()
    {
        $this->studentModel = new \App\Models\StudentModel();
        $this->gradebookScoreModel = new \App\Models\GradebookScoreModel();
    }

    public function directory()
    {   

        $division = $this->request->getGet('division');

        $students = $this->studentModel
            ->select('students.*, classes.class_name')
            ->join('classes', 'classes.id = students.class_id', 'left')
            // ->where('students.deleted_at', null)
            ->where('students.division_id',$division)
            ->orderBy('students.name', 'ASC')
            ->findAll();

        return view('student/report/directory', ['students' => $students]);
    }

public function dashboard($studentId)
{
    $student = $this->studentModel
        ->select('students.*, classes.class_name, classes.grade')
        ->join('classes', 'classes.id = students.class_id', 'left')
        ->where('students.id', $studentId)
        ->first();

    if (!$student) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException('Murid tidak ditemukan.');
    }

    // 1. Tangkap parameter filter subject dari URL (GET request)
    $selectedSubjectId = $this->request->getGet('subject_id');

    $gradeHistory = $this->gradebookScoreModel->getGradeHistory((int) $studentId, 'asc', (int) ($student['class_id'] ?? null));

        // 2. Kumpulkan daftar unik semua mata pelajaran untuk dropdown filter
    $availableSubjects = [];
    foreach ($gradeHistory as $row) {
        $availableSubjects[$row['subject_id']] = $row['subject_name'];
    }
    asort($availableSubjects); // Urutkan nama pelajaran secara alfabetis

    // 3. Group by term & Terapkan Filter
    $byTerm = [];
    foreach ($gradeHistory as $row) {
        // Jika filter aktif dan subject_id tidak cocok, lewati baris ini
        if (!empty($selectedSubjectId) && $row['subject_id'] != $selectedSubjectId) {
            continue;
        }

        if (!isset($byTerm[$row['term_id']])) {
            $byTerm[$row['term_id']] = [
                            'term_name'          => $row['term_name'],
                            'term_number'        => $row['term_number'] ?? null,
                            'semester_name'      => $row['semester_name'],
                'academic_year_name' => $row['academic_year_name'],
                'class_name'         => $row['class_name'],
                'subjects'           => []
            ];
        }
        $byTerm[$row['term_id']]['subjects'][] = $row;
    }

    // 4. Chart data: average score per term
   // 4. Chart data: average score per term
    $chartLabels   = [];
    $chartAverages = [];
    $allScores     = [];
    $subjectIds    = [];

    foreach ($byTerm as $termId => $term) {
        $termScores = [];

        // Gunakan $index agar kita bisa memodifikasi array aslinya
        foreach ($term['subjects'] as $index => $s) {
            $subjectIds[$s['subject_id']] = true;

            $effectiveCt1 = $this->resolveScore($s['ct1'], $s['ct1_remedial']);
            $effectiveCt2 = $this->resolveScore($s['ct2'], $s['ct2_remedial']);
            $effectiveCt3 = $this->resolveScore($s['ct3'] ?? null, $s['ct3_remedial'] ?? null);

            $rowScores = []; // Array sementara untuk menghitung rata-rata per mata pelajaran

            foreach ([$effectiveCt1, $effectiveCt2, $effectiveCt3] as $val) {
                if ($val !== null) {
                    $termScores[] = $val;
                    $allScores[]  = $val;
                    $rowScores[]  = $val;
                }
            }

            foreach (['individual_project', 'group_project'] as $field) {
                if (is_numeric($s[$field])) {
                    $termScores[] = (float) $s[$field];
                    $allScores[]  = (float) $s[$field];
                    $rowScores[]  = (float) $s[$field];
                }
            }

            // Hitung rata-rata per mata pelajaran dan simpan ke dalam array byTerm
            $byTerm[$termId]['subjects'][$index]['subject_average'] = !empty($rowScores) 
                ? (int) round(array_sum($rowScores) / count($rowScores), 0, PHP_ROUND_HALF_UP) 
                : null;
        }

        // Hitung rata-rata per term.
        // Keep the term block visible even when no scores are entered yet
        // (values null) so the subject list, Extracurricular button, and
        // Teacher's Note form remain accessible for filling.
        if (!empty($termScores)) {
            $chartLabels[]   = $term['term_name'] . ' (' . $term['academic_year_name'] . ')';
            $chartAverages[] = (int) round(array_sum($termScores) / count($termScores), 0, PHP_ROUND_HALF_UP);
        }
    }

    $overallAverage = !empty($allScores) ? (int) round(array_sum($allScores) / count($allScores), 0, PHP_ROUND_HALF_UP) : null;
    $totalSubjects  = count($subjectIds);
    
    // Gunakan jumlah term yang sudah disaring agar akurat saat difilter
    $totalTerms = count($byTerm);

    // Attendance (across all recorded terms — simple lifetime summary)
    $attendanceModel = $this->studentModel; 
    $lifetimeAttendance = null;

    if (!empty($byTerm)) {
        // Karena filter dapat mengubah jumlah data, kita ambil range tanggal asli dari $gradeHistory
        $allDates = array_column($gradeHistory, 'start_date');
        if (!empty($allDates)) {
            $earliest = min($allDates);
            $latest   = max($allDates);

            $lifetimeAttendance = $this->studentModel->getAttendanceSummary(
                (int) $studentId,
                (int) $student['class_id'], 
                $earliest,
                $latest
            );
        }
    }

    $noteModel = new \App\Models\StudentTermNoteModel();
        $notes = [];
        foreach ($noteModel->where('student_id', $studentId)->findAll() as $note) {
            $notes[$note['term_id']] = [
                'note'    => $note['note'],
                'note_en' => $note['note_en'],
            ];
        }

        // Attach each term's note to its block in the grade history.
        foreach ($byTerm as $termId => $term) {
            $byTerm[$termId]['teacher_note']     = $notes[$termId]['note'] ?? '';
            $byTerm[$termId]['teacher_note_en']  = $notes[$termId]['note_en'] ?? '';
        }

        // ---- extracurriculars + this student's grades per term (for inline modal) ----
                $divisionId = $student['division_id'] ?? null;
                $extracurriculars = [];
                $extracurricularGrades = [];

                if ($divisionId) {
                    $extracurriculars = (new \App\Models\ExtracurricularModel())
                        ->where('division_id', $divisionId)
                        ->where('is_active', 1)
                        ->orderBy('name', 'ASC')
                        ->findAll();

                    foreach ((new \App\Models\ExtracurricularGradeModel())
                                 ->where('student_id', $studentId)
                                 ->findAll() as $eg) {
                        $extracurricularGrades[$eg['term_id']][$eg['extracurricular_id']] = $eg['grade'];
                    }
                }

                $byTermReversed = array_reverse($byTerm, true);

                return view('student/report/dashboard', [
        'student'            => $student,
        'byTerm'             => $byTermReversed, 
        'chartLabels'        => $chartLabels,    
        'chartAverages'      => $chartAverages,  
        'overallAverage'     => $overallAverage,
        'totalSubjects'      => $totalSubjects,
        'totalTerms'         => $totalTerms,
        'lifetimeAttendance' => $lifetimeAttendance,
        // Kirim variabel baru ini ke View untuk membuat Dropdown Filter
        'availableSubjects'  => $availableSubjects,
                'selectedSubjectId'  => $selectedSubjectId,
                'extracurriculars'   => $extracurriculars,
                'extracurricularGrades' => $extracurricularGrades,
            ]);
}

    public function saveTermNote($studentId)
{
    $termId = $this->request->getPost('term_id');
    $note   = trim((string) $this->request->getPost('note'));
    $noteEn = trim((string) $this->request->getPost('note_en'));

    if (!$termId) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException('term_id wajib diisi.');
    }

    $noteModel = new \App\Models\StudentTermNoteModel();

    $existing = $noteModel
        ->where('student_id', $studentId)
        ->where('term_id', $termId)
        ->first();

    if ($existing) {
        $noteModel->update($existing['id'], ['note' => $note, 'note_en' => $noteEn]);
    } else {
        $noteModel->insert([
            'student_id' => $studentId,
            'term_id'    => $termId,
            'note'       => $note,
            'note_en'    => $noteEn,
        ]);
    }

    session()->setFlashdata('success', 'Teacher\'s note berhasil disimpan.');
    return redirect()->to(base_url('student/dashboard/' . (int) $studentId));
}

    /**
     * Generate a bilingual teacher's note (English + Indonesian) using the AI service,
     * based on the student's full academic context shown on the dashboard
     * (all terms, per-subject scores, averages, attendance, extracurriculars).
     */
    public function generateTermNote($studentId)
{
    $termId = (int) $this->request->getPost('term_id');

    if (!$termId) {
        return $this->response
            ->setStatusCode(422)
            ->setJSON(['error' => 'term_id wajib diisi.', 'csrf' => csrf_hash()]);
    }

    $student = $this->studentModel
        ->select('students.*, classes.class_name, classes.grade')
        ->join('classes', 'classes.id = students.class_id', 'left')
        ->where('students.id', $studentId)
        ->where('students.deleted_at', null)
        ->first();

    if (!$student) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON(['error' => 'Murid tidak ditemukan.', 'csrf' => csrf_hash()]);
    }

    $termModel = new \App\Models\TermModel();
    $term = $termModel->find($termId);

    if (!$term) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON(['error' => 'Term tidak ditemukan.', 'csrf' => csrf_hash()]);
    }

    // =========================================================
    // Rebuild the same data the dashboard page shows:
    // all terms grouped, per-subject averages, overall average,
    // lifetime attendance, extracurriculars per term.
    // =========================================================
    $gradeHistory = $this->gradebookScoreModel->getGradeHistory((int) $studentId, 'asc', (int) ($student['class_id'] ?? null));

        $byTerm = [];
        $allScores = [];

    foreach ($gradeHistory as $row) {
        if (!isset($byTerm[$row['term_id']])) {
            $byTerm[$row['term_id']] = [
                'term_name'          => $row['term_name'],
                'term_number'        => $row['term_number'] ?? null,
                'semester_name'      => $row['semester_name'],
                'academic_year_name' => $row['academic_year_name'],
                'class_name'         => $row['class_name'],
                'subjects'           => [],
            ];
        }

        $byTerm[$row['term_id']]['subjects'][] = $row;
    }

    // per-subject & per-term averages (same logic as the dashboard)
    foreach ($byTerm as $tid => $termBlock) {
        $termScores = [];

        foreach ($termBlock['subjects'] as $index => $s) {
            $rowScores = [];

            foreach ([$this->resolveScore($s['ct1'], $s['ct1_remedial']),
                      $this->resolveScore($s['ct2'], $s['ct2_remedial']),
                      $this->resolveScore($s['ct3'] ?? null, $s['ct3_remedial'] ?? null)] as $val) {
                if ($val !== null) {
                    $rowScores[] = $val;
                    $termScores[] = $val;
                }
            }

            foreach (['individual_project', 'group_project'] as $field) {
                if (is_numeric($s[$field])) {
                    $rowScores[] = (float) $s[$field];
                    $termScores[] = (float) $s[$field];
                }
            }

            $byTerm[$tid]['subjects'][$index]['subject_average'] = !empty($rowScores)
                ? (int) round(array_sum($rowScores) / count($rowScores), 0, PHP_ROUND_HALF_UP)
                : null;
        }

        $byTerm[$tid]['term_average'] = !empty($termScores)
            ? (int) round(array_sum($termScores) / count($termScores), 0, PHP_ROUND_HALF_UP)
            : null;

        foreach ($termScores as $val) {
            $allScores[] = $val;
        }
    }

    $overallAverage = !empty($allScores)
        ? (int) round(array_sum($allScores) / count($allScores), 0, PHP_ROUND_HALF_UP)
        : null;

    // lifetime attendance (across all recorded terms)
    $attendance = null;
    $allDates = array_column($gradeHistory, 'start_date');
    if (!empty($allDates)) {
        $attendance = $this->studentModel->getAttendanceSummary(
            (int) $studentId,
            (int) $student['class_id'],
            min($allDates),
            max($allDates)
        );
    }

    // extracurriculars joined across all terms
    $extrasByTerm = [];
    if (!empty($student['division_id'])) {
        $extracurriculars = (new \App\Models\ExtracurricularModel())
            ->where('division_id', $student['division_id'])
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        $extraGrades = [];
        foreach ((new \App\Models\ExtracurricularGradeModel())
                     ->where('student_id', $studentId)
                     ->findAll() as $eg) {
            $extraGrades[$eg['term_id']][$eg['extracurricular_id']] = $eg['grade'];
        }

        foreach ($extracurriculars as $ex) {
            foreach ($extraGrades as $etid => $grades) {
                if (!empty($grades[$ex['id']])) {
                    $extrasByTerm[$etid][] = $ex['name'] . ': ' . $grades[$ex['id']];
                }
            }
        }
    }

    // =========================================================
    // Build the text context for the AI
    // =========================================================
    $termLines = [];
    foreach ($byTerm as $tid => $termBlock) {
        $subjectLines = [];
        foreach ($termBlock['subjects'] as $s) {
            $subjectLines[] = sprintf(
                '- %s: CT1 %s / CT2 %s / Indv %s / Group %s / Avg %s',
                $s['subject_name'] ?? '',
                $s['ct1'] ?? '-',
                $s['ct2'] ?? '-',
                $s['individual_project'] ?? '-',
                $s['group_project'] ?? '-',
                $s['subject_average'] !== null ? number_format($s['subject_average']) : '-'
            );
        }

        $termLines[] = sprintf(
            "Term: %s (semester %s, %s) - term average: %s\nSubjects:\n%s\n%s",
            $termBlock['term_name'],
            $termBlock['semester_name'],
            $termBlock['academic_year_name'],
            $termBlock['term_average'] !== null ? number_format($termBlock['term_average']) : 'N/A',
            implode("\n", $subjectLines),
            !empty($extrasByTerm[$tid])
                ? 'Extracurriculars: ' . implode(', ', $extrasByTerm[$tid])
                : 'Extracurriculars: none'
        );
    }

    $systemPrompt = 'You are a helpful elementary-school teacher writing report-card notes. '
        . 'Write in a warm, encouraging, professional tone. Always answer with ONLY valid JSON '
        . 'in exactly this shape: {"note_en": "...", "note": "..."} where note_en is the English '
        . 'version and note is its translation in Bahasa Indonesia (Indonesian language). '
        . 'The note field MUST be written in proper Bahasa Indonesia, not any other language. '
        . 'Do not wrap in markdown fences.';

    $context = sprintf(
        "Student name: %s\nClass: %s\n\n"
        . "Academic performance across ALL terms of this academic year:\n%s\n\n"
        . "Overall average across all terms: %s\n\n"
        . "Lifetime attendance: %s sickness, %s authorized, %s unauthorized absence days\n\n"
        . "Write a brief general 2-3 short sentence, positive, and encouraging report-card comment summarising the student's overall development and progress throughout the academic year. "
        . "progress across all terms (not only the latest one)"
        . "that need improvement, attendance and extracurricular participation. Keep a positive "
        . "and encouraging tone. make sure no grade stated.",
        $student['name'] ?? '',
        $student['class_name'] ?? '',
        implode("\n\n", $termLines),
        $overallAverage !== null ? number_format($overallAverage) : 'N/A',
        (int) ($attendance['sickness'] ?? 0),
        (int) ($attendance['authorized'] ?? 0),
        (int) ($attendance['unauthorized'] ?? 0)
    );

    $ai = new \App\Services\AnthropicService();
    $raw = $ai->chat($systemPrompt, [['role' => 'user', 'content' => $context]]);

    // ---- parse the JSON response ----
    $noteEn = '';
    $note   = '';

    if (preg_match('/\{.*\}/s', $raw, $m)) {
        $decoded = json_decode($m[0], true);
        if (is_array($decoded)) {
            $noteEn = trim((string) ($decoded['note_en'] ?? ''));
            $note   = trim((string) ($decoded['note'] ?? ''));
        }
    }

    if ($noteEn === '' && $note === '') {
        return $this->response
            ->setStatusCode(502)
            ->setJSON(['error' => $raw, 'csrf' => csrf_hash()]);
    }

    return $this->response->setJSON([
        'note_en' => $noteEn,
        'note'    => $note,
        'csrf'    => csrf_hash(),
    ]);
}

    public function dashboardOLD($studentId)
{
    $student = $this->studentModel
        ->select('students.*, classes.class_name, classes.grade')
        ->join('classes', 'classes.id = students.class_id', 'left')
        ->where('students.id', $studentId)
        ->first();

    if (!$student) {
        throw new \CodeIgniter\Exceptions\PageNotFoundException('Murid tidak ditemukan.');
    }

    $gradeHistory = $this->gradebookScoreModel->getGradeHistory((int) $studentId);

    // Group by term
    $byTerm = [];
    foreach ($gradeHistory as $row) {
        $byTerm[$row['term_id']]['term_name']          = $row['term_name'];
        $byTerm[$row['term_id']]['semester_name']       = $row['semester_name'];
        $byTerm[$row['term_id']]['academic_year_name']  = $row['academic_year_name'];
        $byTerm[$row['term_id']]['class_name']          = $row['class_name'];
        $byTerm[$row['term_id']]['subjects'][]          = $row;
    }

    // Chart data: average score per term
   
    // Chart data: average score per term
    $chartLabels   = [];
    $chartAverages = [];
    $allScores     = [];
    $subjectIds    = [];

    foreach ($byTerm as $term) {
        $termScores = [];

        foreach ($term['subjects'] as $s) {
            $subjectIds[$s['subject_id']] = true;

            $effectiveCt1 = $this->resolveScore($s['ct1'], $s['ct1_remedial']);
            $effectiveCt2 = $this->resolveScore($s['ct2'], $s['ct2_remedial']);
            $effectiveCt3 = $this->resolveScore($s['ct3'] ?? null, $s['ct3_remedial'] ?? null);

            foreach ([$effectiveCt1, $effectiveCt2, $effectiveCt3] as $val) {
                if ($val !== null) {
                    $termScores[] = $val;
                    $allScores[]  = $val;
                }
            }

            foreach (['individual_project', 'group_project'] as $field) {
                if (is_numeric($s[$field])) {
                    $termScores[] = (float) $s[$field];
                    $allScores[]  = (float) $s[$field];
                }
            }
        }

        $chartLabels[]   = $term['term_name'] . ' (' . $term['academic_year_name'] . ')';
        $chartAverages[] = !empty($termScores) ? (int) round(array_sum($termScores) / count($termScores), 0, PHP_ROUND_HALF_UP) : null;
    }

    $overallAverage = !empty($allScores) ? (int) round(array_sum($allScores) / count($allScores), 0, PHP_ROUND_HALF_UP) : null;

    $totalSubjects  = count($subjectIds);
    $totalTerms     = count($byTerm);

    // Attendance (across all recorded terms — simple lifetime summary)
    $attendanceModel = $this->studentModel; // getAttendanceSummary lives here per earlier setup
    $lifetimeAttendance = null;

    if (!empty($byTerm)) {
        // Use the earliest and latest term dates across history for a lifetime range
        $allDates = array_column($gradeHistory, 'start_date');
        if (!empty($allDates)) {
            $earliest = min($allDates);
            $latest   = max($allDates);

            $lifetimeAttendance = $this->studentModel->getAttendanceSummary(
                (int) $studentId,
                (int) $student['class_id'], // current class only — see note below
                $earliest,
                $latest
            );
        }
    }

    $byTermReversed = array_reverse($byTerm, true); // true preserves keys (term_id)

    return view('student/report/dashboard', [
        'student'            => $student,
        'byTerm'             => $byTermReversed, // table now uses newest-first
        'chartLabels'        => $chartLabels,     // unaffected — still chronological
        'chartAverages'      => $chartAverages,   // unaffected — still chronological
        'overallAverage'     => $overallAverage,
        'totalSubjects'      => $totalSubjects,
        'totalTerms'         => $totalTerms,
        'lifetimeAttendance' => $lifetimeAttendance,
    ]);
}

/**
 * Resolve the effective score for a subject: takes the higher of
 * the original attempt and its remedial (if remedial exists),
 * otherwise falls back to whichever is present.
 */
private function resolveScore($original, $remedial)
{
    $hasOriginal = is_numeric($original);
    $hasRemedial = is_numeric($remedial);

    if ($hasOriginal && $hasRemedial) {
        return max((float) $original, (float) $remedial);
    }

    if ($hasOriginal) {
        return (float) $original;
    }

    if ($hasRemedial) {
        return (float) $remedial;
    }

    return null; // no score recorded at all
}
}