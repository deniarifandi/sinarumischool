<?= $this->extend('main') ?>
<?= $this->section('content') ?>

<div class="container-fluid px-0 py-3">

    <!-- HEADER -->
    <div class="glass-card p-4 mb-4">

        <div class="d-flex justify-content-between align-items-center">

            <div>
                <h4 class="fw-bold text-light mb-2">
                    <i class="bi bi-journal-bookmark-fill text-primary me-2"></i>
                    Curriculum Gradebook
                </h4>

                <div class="d-flex flex-wrap gap-2">

                    <span class="badge bg-primary">
                        <i class="bi bi-people-fill me-1"></i>
                        <?= esc($class['class_name']) ?>
                    </span>

                    <span class="badge bg-secondary">
                        <i class="bi bi-mortarboard-fill me-1"></i>
                        <?= esc($class['grade_name']) ?>
                    </span>

                    <span class="badge bg-info">
                        <?= esc($term['name']) ?>
                    </span>

                    <span class="badge bg-dark border">
                        <?= esc($academicYear['name']) ?>
                    </span>

                </div>
            </div>

            <div>
                <form method="get" action="<?= base_url('gradebook/curriculum') ?>" id="curriculumFilterForm" class="row g-2 justify-content-end mb-3">
                    <div class="col-12 col-md-auto">
                        <select name="class_id" id="curriculumClass" class="form-select form-select-sm" required>
                            <?php foreach ($classes as $optionClass): ?>
                                <option value="<?= esc($optionClass['id']) ?>" <?= (string)$optionClass['id'] === (string)$classId ? 'selected' : '' ?>>
                                    <?= esc(($optionClass['grade_name'] ?? '') . ' - ' . $optionClass['class_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-auto">
                        <select name="academic_year_id" id="curriculumAcademicYear" class="form-select form-select-sm" required>
                            <?php foreach ($academicYears as $optionYear): ?>
                                <option value="<?= esc($optionYear['id']) ?>" <?= (string)$optionYear['id'] === (string)$academicYearId ? 'selected' : '' ?>>
                                    <?= esc($optionYear['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-auto">
                        <select name="term_id" id="curriculumTerm" class="form-select form-select-sm" required>
                            <?php foreach ($terms as $optionTerm): ?>
                                <option value="<?= esc($optionTerm['id']) ?>" data-ay="<?= esc($optionTerm['academic_year_id']) ?>" <?= (string)$optionTerm['id'] === (string)$termId ? 'selected' : '' ?>>
                                    <?= esc(($optionTerm['semester_name'] ?? '') . ' - ' . $optionTerm['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
                <button
                    type="button"
                    onclick="window.close();"
                    class="btn btn-outline-light rounded-pill px-4">
                    <i class="bi bi-x-lg me-1"></i>
                    Close
                </button>

                 <button type="button" onclick="exportGradebookToExcel()" class="btn btn-success rounded-pill px-4">
                    <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                </button>

<?php if (!empty($hasPairedTerm)): ?>
                <a
                    href="<?= base_url('gradebook/rekap') . '?' . http_build_query([
                        'class_id'        => $classId,
                        'academic_year_id' => $academicYearId,
                        'term_id'         => $termId,
                    ]) ?>"
                    class="btn btn-warning rounded-pill px-4"
                >
                    <i class="bi bi-calculator me-1"></i> Rekap
                </a>
<?php endif; ?>
            </div>

        </div>

        <br>

        <button type="button" onclick="toggleStudentNames()" id="toggleNameBtn" class="btn btn-outline-warning rounded-pill px-4">
            <i class="bi bi-eye-slash me-1"></i> Hide Names
        </button>

    </div>


    <?php
    // Helper: nice label for a term, preferring "Term 1"/"Term 2" by order
    // within its semester (the stored `name` may be a bare "2").
    if (!function_exists('curriculum_term_label')) {
        function curriculum_term_label(?array $term, array $allTerms): string
        {
            if (empty($term)) {
                return 'Term';
            }
            $semesterId = (int) ($term['semester_id'] ?? 0);
            $sameSem = array_values(array_filter($allTerms, fn ($t) => (int) ($t['semester_id'] ?? 0) === $semesterId));
            if (count($sameSem) >= 2) {
                $sorted = $sameSem;
                usort($sorted, fn ($a, $b) => strtotime($a['start_date'] ?? '0') <=> strtotime($b['start_date'] ?? '0'));
                $pos = null;
                foreach ($sorted as $i => $t) {
                    if ((int) $t['id'] === (int) $term['id']) { $pos = $i + 1; break; }
                }
                if ($pos !== null) {
                    return 'Term ' . $pos;
                }
            }
            return $term['name'] ?? 'Term';
        }
    }
    // Short label "T1"/"T2"/... based on the term's numeric name.
    if (!function_exists('curriculum_term_short')) {
        function curriculum_term_short(?array $term): string
        {
            if (empty($term)) {
                return 'T?';
            }
            if (preg_match('/(\d+)/', (string) ($term['name'] ?? ''), $m)) {
                return 'T' . (int) $m[1];
            }
            return 'T';
        }
    }
    $allTermsForLabels = $terms ?? [];
    ?>

    <!-- SUBJECT CARDS -->

    <?php if (empty($subjects)): ?>

        <div class="alert alert-warning">
            No subjects found for this division.
        </div>

    <?php else: ?>

        <?php foreach ($subjects as $subjectData): ?>

            <?php
            // =====================================================
            // SUBJECT DATA
            // =====================================================

            $subject = $subjectData['subject'];
            $scores  = $subjectData['scores'];
            $objectives = $subjectData['objectives'] ?? [];
            $objectiveScores = $subjectData['objectiveScores'] ?? [];

            $subjectName = trim($subject['subject_name'] ?? '');


            // =====================================================
            // CT3 COLUMNS (only when this subject actually has ct3)
            // =====================================================

            // CT3 columns shown when EITHER term has a ct3 value.
            $hasCt3 = false;

            $hasCt3Values = function (array $rows) {
                foreach ($rows as $scoreRow) {
                    if (
                        isset($scoreRow['ct3']) &&
                        $scoreRow['ct3'] !== null &&
                        $scoreRow['ct3'] !== ''
                    ) {
                        return true;
                    }
                }
                return false;
            };

            foreach ($scores as $scoreRow) {
                if ($hasCt3Values([$scoreRow])) {
                    $hasCt3 = true;
                    break;
                }
            }

            if (!$hasCt3) {
                foreach ($subjectData['pairedScores'] ?? [] as $scoreRow) {
                    if ($hasCt3Values([$scoreRow])) {
                        $hasCt3 = true;
                        break;
                    }
                }
            }


            // =====================================================
            // RELIGION MAPPING
            // =====================================================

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


            // =====================================================
            // DETECT RELIGION SUBJECT
            // =====================================================

            $isReligionSubject = false;
            $subjectReligion   = null;

            if (
                preg_match(
                    '/^Religion\s*:\s*(.+)$/i',
                    $subjectName,
                    $matches
                )
            ) {

                $isReligionSubject = true;

                $subjectReligion = strtolower(
                    trim($matches[1])
                );

                $subjectReligion =
                    $religionMap[$subjectReligion] ?? null;
            }
            ?>

            <div class="glass-card p-3 mb-4">

                <!-- SUBJECT HEADER -->
                <?php $kkm = $subject['kkm'] ?? 75; ?>

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold text-light mb-1">

                            <i class="bi bi-book-half text-warning me-2"></i>

                            <?= esc($subjectName) ?>

                        </h5>

                        <?php if (!empty($subject['subject_code'])): ?>

                            <small class="text-white-50">
                                <?= esc($subject['subject_code']) ?>
                            </small>

                        <?php endif; ?>

                    </div>

                </div>


                <?php $subjectTabId = 'subject-' . (int) $subject['id']; ?>
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#<?= $subjectTabId ?>-scores" type="button" role="tab">CT / Project</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#<?= $subjectTabId ?>-objectives" type="button" role="tab">Objective Based</button>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="<?= $subjectTabId ?>-scores" role="tabpanel">

                <div class="table-responsive">

                    <table class="table table-sm table-bordered align-middle mb-0">

                        <thead class="table-light">
<?php $indivCols = $hasPairedTerm ? 3 : 1; ?>

<tr>

    <th rowspan="2" class="text-center">
        No
    </th>

    <th rowspan="2" style="min-width:180px;">
        Student
    </th>

<?php if ($hasPairedTerm): ?>
    <th colspan="<?= $hasCt3 ? 6 : 4 ?>" class="text-center bg-light">
        <i class="bi bi-journal-arrow-up"></i> <?= esc(curriculum_term_label($pairedTerm, $allTermsForLabels)) ?>
        <small class="fw-normal d-block">(paired)</small>
    </th>
<?php endif; ?>

    <th colspan="<?= $hasCt3 ? 6 : 4 ?>" class="text-center" style="background:#dbeafe;">
        <i class="bi bi-journal-arrow-down"></i> <?= esc(curriculum_term_label($currentTerm, $allTermsForLabels)) ?>
        <small class="fw-normal d-block">(current)</small>
    </th>

    <th colspan="<?= $indivCols ?>" class="text-center bg-light">
        Individual Project
    </th>

    <th colspan="<?= $indivCols ?>" class="text-center" style="background:#fef3c7;">
        Group Project
    </th>

    <th rowspan="2" class="text-center" style="background:#eff6ff;">
        Average<br>
        <small class="fw-normal"><?= $hasPairedTerm ? '(T1+T2)' : '(single term)' ?></small>
    </th>

    <th rowspan="2" class="text-center" style="background:#eff6ff;">
        Grade
    </th>

</tr>

<tr>

<?php if ($hasPairedTerm): ?>
    <th class="text-center bg-light">CT1</th>
    <th class="text-center bg-light">Rem.</th>
    <th class="text-center bg-light">CT2</th>
    <th class="text-center bg-light">Rem.</th>
    <?php if ($hasCt3): ?>
    <th class="text-center bg-light">CT3</th>
    <th class="text-center bg-light">Rem.</th>
    <?php endif; ?>
<?php endif; ?>

    <th class="text-center" style="background:#dbeafe;">CT1</th>
    <th class="text-center" style="background:#dbeafe;">Rem.</th>
    <th class="text-center" style="background:#dbeafe;">CT2</th>
    <th class="text-center" style="background:#dbeafe;">Rem.</th>
    <?php if ($hasCt3): ?>
    <th class="text-center" style="background:#dbeafe;">CT3</th>
    <th class="text-center" style="background:#dbeafe;">Rem.</th>
    <?php endif; ?>

<?php if ($hasPairedTerm): ?>
    <th class="text-center bg-light"><?= esc(curriculum_term_short($pairedTerm)) ?></th>
    <th class="text-center" style="background:#dbeafe;"><?= esc(curriculum_term_short($currentTerm)) ?></th>
    <th class="text-center bg-light">Ave</th>

    <th class="text-center" style="background:#fef3c7;"><?= esc(curriculum_term_short($pairedTerm)) ?></th>
    <th class="text-center" style="background:#fef3c7;"><?= esc(curriculum_term_short($currentTerm)) ?></th>
    <th class="text-center bg-light">Ave</th>
<?php else: ?>
    <th class="text-center bg-light"><?= esc(curriculum_term_short($currentTerm)) ?></th>
    <th class="text-center" style="background:#fef3c7;"><?= esc(curriculum_term_short($currentTerm)) ?></th>
<?php endif; ?>

</tr>

</thead>


                        <tbody>

                        <?php if (empty($students)): ?>

                            <tr>

                                <td
                                    colspan="<?= $hasPairedTerm ? ($hasCt3 ? 22 : 18) : ($hasCt3 ? 12 : 10) ?>"
                                    class="text-center text-muted"
                                >
                                    No students found.
                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($students as $index => $student): ?>

                                <?php
                                // =================================================
                                // STUDENT
                                // =================================================

                                $studentId = $student['id'];

                                $score = $scores[$studentId] ?? [];

                                // Paired (Term 1) raw scores for this student.
                                $paired = $subjectData['pairedScores'][$studentId] ?? [];


                                // =================================================
                                // STUDENT RELIGION
                                // =================================================

                                $studentReligion = strtolower(
                                    trim(
                                        $student['murid_agama'] ?? ''
                                    )
                                );

                                $studentReligion =
                                    $religionMap[$studentReligion] ?? null;


                                // =================================================
                                // RELIGION MISMATCH
                                // =================================================

                                $religionMismatch = (
                                    $isReligionSubject &&
                                    $subjectReligion !== null &&
                                    $studentReligion !== $subjectReligion
                                );


                                // Grey row
                                $rowClass = $religionMismatch
                                    ? 'table-secondary text-muted'
                                    : '';
                                ?>

                                <tr class="<?= $rowClass ?>">

                                    <!-- NUMBER -->

                                    <td class="text-center">

                                        <?= $index + 1 ?>

                                    </td>


                                    <!-- STUDENT -->

                                    <td>

                                        <strong>
                                            <?= esc($student['name']) ?>
                                        </strong>

                                    </td>


<?php
                                    $scoreCell = function ($value, $showKkmColor = true) use ($kkm) {
                                        $v = $value ?? null;
                                        $cls = '';
                                        if ($showKkmColor && is_numeric($v) && (float) $v < (float) $kkm) {
                                            $cls = 'text-danger fw-bold';
                                        }
                                        return '<td class="text-center ' . $cls . '">' . esc($v ?? '-') . '</td>';
                                    };
                                    ?>

<?php if ($hasPairedTerm): ?>
                                    <!-- PAIRED TERM: <?= esc($pairedTerm['name'] ?? '') ?> -->
<?= $scoreCell($paired['ct1'] ?? null) ?>
<?= $scoreCell($paired['ct1_remedial'] ?? null) ?>
<?= $scoreCell($paired['ct2'] ?? null) ?>
<?= $scoreCell($paired['ct2_remedial'] ?? null) ?>
<?php if ($hasCt3): ?>
<?= $scoreCell($paired['ct3'] ?? null) ?>
<?= $scoreCell($paired['ct3_remedial'] ?? null) ?>
<?php endif; ?>
<?php endif; ?>

<!-- CURRENT TERM: <?= esc($currentTerm['name'] ?? '') ?> -->
<?= $scoreCell($score['ct1'] ?? null) ?>
<?= $scoreCell($score['ct1_remedial'] ?? null) ?>
<?= $scoreCell($score['ct2'] ?? null) ?>
<?= $scoreCell($score['ct2_remedial'] ?? null) ?>
<?php if ($hasCt3): ?>
<?= $scoreCell($score['ct3'] ?? null) ?>
<?= $scoreCell($score['ct3_remedial'] ?? null) ?>
<?php endif; ?>

<?php if ($hasPairedTerm): ?>
                                    <?= $scoreCell($paired['individual_project'] ?? null, false) ?>
<?php endif; ?>
                                    <?= $scoreCell($score['individual_project'] ?? null, false) ?>
<?php if ($hasPairedTerm): ?>
                                    <?php
                                    $indVals = array_filter(
                                        [$paired['individual_project'] ?? null, $score['individual_project'] ?? null],
                                        function ($v) { return $v !== null && $v !== ''; }
                                    );
                                    $indAve = $indVals ? array_sum($indVals) / count($indVals) : null;
                                    ?>
                                    <td class="text-center fw-bold bg-light"><?= $indAve === null ? '-' : esc((string) (int) round($indAve)) ?></td>
<?php endif; ?>

                                    <!-- GROUP PROJECT -->
<?php if ($hasPairedTerm): ?>
                                    <?= $scoreCell($paired['group_project'] ?? null, false) ?>
<?php endif; ?>
                                    <?= $scoreCell($score['group_project'] ?? null, false) ?>
<?php if ($hasPairedTerm): ?>
                                    <?php
                                    $grpVals = array_filter(
                                        [$paired['group_project'] ?? null, $score['group_project'] ?? null],
                                        function ($v) { return $v !== null && $v !== ''; }
                                    );
                                    $grpAve = $grpVals ? array_sum($grpVals) / count($grpVals) : null;
                                    ?>
                                    <td class="text-center fw-bold bg-light"><?= $grpAve === null ? '-' : esc((string) (int) round($grpAve)) ?></td>
<?php endif; ?>

                                    <?php
                                    // Per-subject final scores (attached in the controller as
                                    // $subjectData['finalScores'][student_id] = ['score'=>?, 'grade'=>?]).
                                    $finalEntry = $subjectData['finalScores'][$studentId] ?? null;
                                    $finalScore = $finalEntry['score'] ?? null;
                                    $finalGrade = $finalEntry['grade'] ?? null;
                                    ?>

                                    <td class="text-center fw-bold" style="background:#eff6ff;">
                                        <?= $finalScore === null ? '-' : esc((string) round($finalScore)) ?>
                                    </td>

                                    <td class="text-center">
                                        <?php if ($finalGrade !== null): ?>
                                            <span class="badge text-white <?= $finalGrade === 'A' ? 'bg-success' : ($finalGrade === 'B' ? 'bg-primary' : ($finalGrade === 'C' ? 'bg-warning text-dark' : 'bg-danger')) ?>">
                                                <?= esc($finalGrade) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>
                    </div>

                    <div class="tab-pane fade" id="<?= $subjectTabId ?>-objectives" role="tabpanel">
                        <?php if (empty($objectives)): ?>
                            <div class="alert alert-info mb-0">No objectives have been added for this subject and term.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center">No</th>
                                            <th style="min-width:200px;">Student</th>
                                            <?php foreach ($objectives as $objective): ?>
                                                <th class="text-center" style="min-width:150px;"><?= esc($objective['objective_name'] ?? '-') ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $index => $student): ?>
                                            <tr>
                                                <td class="text-center"><?= $index + 1 ?></td>
                                                <td><strong><?= esc($student['name']) ?></strong></td>
                                                <?php foreach ($objectives as $objective):
                                                    $objectiveScore = $objectiveScores[$objective['objective_id']][$student['id']] ?? '-';
                                                ?>
                                                    <td class="text-center <?= (is_numeric($objectiveScore) && $objectiveScore < $kkm) ? 'text-danger fw-bold' : '' ?>"><?= esc($objectiveScore) ?></td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('curriculumFilterForm');
    const classSelect = document.getElementById('curriculumClass');
    const year = document.getElementById('curriculumAcademicYear');
    const term = document.getElementById('curriculumTerm');

    function submitFilters() {
        if (form) form.submit();
    }

    function filterTerms() {
        Array.from(term.options).forEach(function (option) {
            option.hidden = option.dataset.ay !== year.value;
        });
        const selected = term.options[term.selectedIndex];
        if (selected && selected.hidden) {
            const first = Array.from(term.options).find(option => !option.hidden);
            term.value = first ? first.value : '';
        }
    }

    classSelect.addEventListener('change', submitFilters);
    term.addEventListener('change', submitFilters);
    year.addEventListener('change', function () {
        filterTerms();
        submitFilters();
    });
    filterTerms();
});
</script>

<?= $this->endSection() ?>

<?= $this->section('script') ?>

<script>
function exportGradebookToExcel() {
    const wb = XLSX.utils.book_new();

    document.querySelectorAll('.glass-card').forEach(card => {
        const titleEl = card.querySelector('h5');
        const table = card.querySelector('table');

        if (!titleEl || !table) return;

        let sheetName = titleEl.innerText.trim().replace(/[:\\\/\?\*\[\]]/g, '-').substring(0, 31);
        if (!sheetName) sheetName = 'Subject';

        const ws = XLSX.utils.table_to_sheet(table, { raw: false });

        // ---- Auto-fit column widths ----
        const range = XLSX.utils.decode_range(ws['!ref']);
        const colWidths = [];

        for (let col = range.s.c; col <= range.e.c; col++) {
            let maxLen = 5; // minimum width

            for (let row = range.s.r; row <= range.e.r; row++) {
                const cellRef = XLSX.utils.encode_cell({ r: row, c: col });
                const cell = ws[cellRef];

                if (cell && cell.v != null) {
                    const len = String(cell.v).length;
                    if (len > maxLen) maxLen = len;
                }
            }

            colWidths.push({ wch: maxLen + 2 }); // padding
        }

        ws['!cols'] = colWidths;

        XLSX.utils.book_append_sheet(wb, ws, sheetName);
    });

    const className = document.querySelector('.badge.bg-primary')?.innerText.trim() || 'Class';
    const termName  = document.querySelector('.badge.bg-info')?.innerText.trim() || 'Term';

    XLSX.writeFile(wb, `Gradebook_${className}_${termName}.xlsx`.replace(/\s+/g, '_'));
}
</script>

<script>
const STORAGE_KEY = 'gradebook_names_hidden';
let namesHidden = localStorage.getItem(STORAGE_KEY) === 'true';

function applyNameVisibility() {
    document.querySelectorAll('table tbody tr').forEach(row => {
        const nameCell = row.children[1]; // 2nd column = Student
        if (!nameCell) return;

        const strongEl = nameCell.querySelector('strong');
        if (!strongEl) return;

        if (!strongEl.dataset.originalName) {
            strongEl.dataset.originalName = strongEl.innerText;
        }

        strongEl.innerText = namesHidden ? '••••••••' : strongEl.dataset.originalName;
    });

    const btn = document.getElementById('toggleNameBtn');
    if (btn) {
        btn.innerHTML = namesHidden
            ? '<i class="bi bi-eye me-1"></i> Show Names'
            : '<i class="bi bi-eye-slash me-1"></i> Hide Names';
    }
}

function toggleStudentNames() {
    namesHidden = !namesHidden;
    localStorage.setItem(STORAGE_KEY, namesHidden);
    applyNameVisibility();
}

// Run on page load, before user clicks anything
document.addEventListener('DOMContentLoaded', applyNameVisibility);
</script>

<?= $this->endSection() ?>
