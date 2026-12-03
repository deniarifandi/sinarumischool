<?php

namespace App\Models;

use CodeIgniter\Model;

class GradebookScoreModel extends Model
{
    protected $table = 'gradebook_scores';
    protected $allowedFields = [
        'gradebook_id', 'student_id', 'ct1', 'ct1_remedial',
        'ct2', 'ct2_remedial', 'ct3', 'ct3_remedial', 'individual_project', 'group_project'
    ];

    public function upsertBatch(array $data)
    {
        // builder()->upsertBatch pakai ON DUPLICATE KEY UPDATE
        // WAJIB ada UNIQUE KEY(gradebook_id, student_id) di tabel
        return $this->builder()->upsertBatch($data);
    }

    public function getGradeHistory(int $studentId, string $par = 'asc', ?int $currentClassId = null): array
        {
            // Fall back to the student's current class if not provided.
            if (!$currentClassId) {
                $stu = $this->db->table('students')
                    ->select('class_id')
                    ->where('id', (int) $studentId)
                    ->get()->getRowArray();
                $currentClassId = (int) ($stu['class_id'] ?? 0);
            }

            // Resolve the student's religion so Religion subjects are filtered to
            // only the one matching the student (same map/logic as the report).
            $studentReligion = null;
            $religionMap = [
                'islam' => 'islam', 'christian' => 'christian', 'kristen' => 'christian',
                'catholic' => 'catholic', 'katolik' => 'catholic',
                'buddhist' => 'buddhist', 'buddha' => 'buddhist', 'budha' => 'buddhist',
                'hindu' => 'hindu', 'konghucu' => 'konghucu',
            ];
            $srel = $this->db->table('students')
                ->select('murid_agama')->where('id', (int) $studentId)
                ->get()->getRowArray();
            if ($srel) {
                $studentReligion = $religionMap[strtolower(trim((string) ($srel['murid_agama'] ?? '')))] ?? null;
            }

            $classId = (int) $currentClassId;
            if ($classId <= 0) {
                return [];
            }

            // ---- All gradebooks the class has across every term/year ----
            $gbs = $this->db->table('gradebooks gb')
                ->select('
                    gb.id as gradebook_id, gb.term_id, gb.subject_id,
                    t.number as term_number, t.start_date, t.semester_id,
                    s.name as semester_name, s.academic_year_id,
                    ay.name as academic_year_name
                ')
                ->join('terms t', 't.id = gb.term_id')
                ->join('semesters s', 's.id = t.semester_id')
                ->join('academic_years ay', 'ay.id = s.academic_year_id')
                ->where('gb.class_id', $classId)
                ->get()->getResultArray();

            if (!$gbs) {
                return [];
            }

            // ---- Term metadata map: term_id => attributes (from its class gradebooks) ----
            $terms = [];   // term_id => attrs
            // Academic-year subject set: year_id => [subject_id => true]
            $yearSubjects = [];
            // Term -> its academic year
            $termYear = [];

            foreach ($gbs as $gb) {
                $tid = (int) $gb['term_id'];
                if (!isset($terms[$tid])) {
                    $terms[$tid] = [
                        'term_id'           => $tid,
                        'term_number'       => $gb['term_number'] ?? null,
                        'start_date'        => $gb['start_date'] ?? null,
                        'semester_name'     => $gb['semester_name'] ?? '',
                        'academic_year_name' => $gb['academic_year_name'] ?? '',
                        'term_name'         => $this->termName((int) $tid),
                    ];
                    $terms[$tid]['class_name'] = $this->className($classId);
                }
                $yid = (int) ($gb['academic_year_id'] ?? 0);
                $yearSubjects[$yid][(int) $gb['subject_id']] = true;
                $termYear[$tid] = $yid;
            }

            // ---- Subject name map ----
            $subjectNames = [];
            $subRows = $this->db->table('subjects')->select('id, subject_name')->get()->getResultArray();
            foreach ($subRows as $sr) {
                $subjectNames[(int) $sr['id']] = $sr['subject_name'];
            }

            // ---- Student's scores keyed by "term_id|subject_id" ----
            $scoreMap = [];
            $scoreRows = $this->db->table('gradebook_scores gs')
                            ->select('gs.*, gb.term_id, gb.subject_id')
                ->join('gradebooks gb', 'gb.id = gs.gradebook_id')
                ->where('gb.class_id', $classId)
                ->where('gs.student_id', (int) $studentId)
                ->get()->getResultArray();
            foreach ($scoreRows as $sr) {
                $scoreMap[$sr['term_id'] . '|' . $sr['subject_id']] = $sr;
            }

            // ---- Build the rows: every term x its academic year's subject set ----
            $rows = [];
            foreach ($terms as $tid => $term) {
                $yid = $termYear[$tid] ?? 0;
                $subjects = array_keys($yearSubjects[$yid] ?? []);

                foreach ($subjects as $sid) {
                    $subjectId = (int) $sid;
                    $subjectName = $subjectNames[$subjectId] ?? '';

                    // religion filter: keep only the student's religion subject
                    if (preg_match('/^Religion\s*:\s*(.+)$/i', $subjectName, $matches)) {
                        $subjectReligion = $religionMap[strtolower(trim($matches[1]))] ?? null;
                        if (!$studentReligion || $subjectReligion !== $studentReligion) {
                            continue;
                        }
                    }

                    $sc = $scoreMap[$tid . '|' . $subjectId] ?? null;

                    $rows[] = [
                        'score_id'          => $sc['id'] ?? null,
                        'gradebook_id'      => $sc['gradebook_id'] ?? null,
                        'student_id'        => $sc['student_id'] ?? null,
                        'ct1'               => $sc['ct1'] ?? null,
                        'ct1_remedial'      => $sc['ct1_remedial'] ?? null,
                        'ct2'               => $sc['ct2'] ?? null,
                        'ct2_remedial'      => $sc['ct2_remedial'] ?? null,
                        'ct3'               => $sc['ct3'] ?? null,
                        'ct3_remedial'      => $sc['ct3_remedial'] ?? null,
                        'individual_project'=> $sc['individual_project'] ?? null,
                        'group_project'     => $sc['group_project'] ?? null,
                        'term_id'           => $tid,
                        'term_number'       => $term['term_number'],
                        'term_name'         => $term['term_name'],
                        'start_date'        => $term['start_date'],
                        'semester_name'     => $term['semester_name'],
                        'academic_year_name' => $term['academic_year_name'],
                        'subject_id'        => $subjectId,
                        'subject_name'      => $subjectName,
                        'class_id'          => $classId,
                        'class_name'        => $term['class_name'],
                    ];
                }
            }

            // Sort terms by start_date (asc/desc), subjects alphabetically within a term.
            usort($rows, function (array $a, array $b) use ($par) {
                $d = strcmp((string) ($a['start_date'] ?? ''), (string) ($b['start_date'] ?? ''));
                if ($d === 0) {
                    return strcmp($a['subject_name'], $b['subject_name']);
                }
                return ($par === 'desc') ? -$d : $d;
            });

            return $rows;
        }

        /** Minimal term display name: "Term N"; delegates to the TermModel if available. */
        protected function termName(int $termId): string
        {
            $row = $this->db->table('terms')->select('name')->where('id', $termId)->get()->getRowArray();
            return $row['name'] ?? ('Term ' . $termId);
        }

        protected function className(int $classId): string
                {
                    $row = $this->db->table('classes')->select('class_name')->where('id', $classId)->get()->getRowArray();
                    return $row['class_name'] ?? '';
                }
        }