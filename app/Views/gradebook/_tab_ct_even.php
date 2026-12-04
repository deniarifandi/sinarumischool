<?php
/**
 * EVEN-TERM (Term 2/4) CT TAB — comparison layout.
 *
 * Columns (per student):
 *   Chapter Test:  CT 1 | CT 2   (Term 1, read-only raw)
 *                  CT 3 | CT 4   (Term 2, editable raw)
 *   Individual Project: T1 (read-only) | T2 (editable)
 *   Group Project:      T1 (read-only) | T2 (editable)
 *   Report Score (average of the category averages) + Grade conversion.
 *
 * Term 1 = paired odd-term gradebook ($pairedScores), shown as RAW values
 * (not averaged). Term 2 = editable raw fields saved by save().
 *
 * Expected vars: $termId,$classId,$subjectId,$students,$scores,$pairedScores,
 *                $pairedTerm,$oldInput,$isLocked,$isReligionSubject,
 *                $subjectReligion,$religionMap,$kkm,$religions
 */

$termId            = $termId            ?? null;
$classId           = $classId           ?? null;
$subjectId         = $subjectId         ?? null;
$students          = $students          ?? [];
$scores            = $scores            ?? [];
$pairedScores      = $pairedScores      ?? [];
$oldInput          = $oldInput          ?? null;
$isLocked          = $isLocked          ?? false;
$isReligionSubject = $isReligionSubject ?? false;
$subjectReligion   = $subjectReligion   ?? null;
$religionMap       = $religionMap       ?? [];
$kkm               = $kkm               ?? 75;
$religions         = $religions         ?? [];
$pairedTerm        = $pairedTerm        ?? null;

if (!function_exists('evenNum')) {
    function evenNum($v) {
        return is_numeric($v) ? (float) $v : null;
    }
}
if (!function_exists('evenFmt')) {
    function evenFmt($v) {
        if ($v === null || $v === '') return '';
        // Bilangan bulat: 0.5 ke atas dibulatkan ke atas.
        return (string) (int) round((float) $v, 0, PHP_ROUND_HALF_UP);
    }
}
if (!function_exists('evenGrade')) {
    function evenGrade($v) {
        if ($v === null || $v === '') return '';
        $s = round((float) $v);
        if ($s >= 91) return 'A';
        if ($s >= 83) return 'B';
        if ($s >= 75) return 'C';
        return 'D';
    }
}
$term1Name = $pairedTerm['name'] ?? 'Term 1';
$term2Name = $term['name'] ?? 'Term 2';
?>

<style>
/* Make this wide table scroll horizontally instead of squeezing columns. */
.even-scroll {
    width: 100%;
    overflow-x: auto;
    overflow-y: auto;
    max-height: 74vh;
    border: 1px solid #d0d7de;
    border-radius: 8px;
    background: #fff;
}
.even-ct-table {
    width: max-content;
    min-width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.85rem;
}
/* Wide table: right columns (Report/Grade) start off-screen and require horizontal scroll.
   A fixed large min-width guarantees the table exceeds the container so columns stay wide. */
.gradebook-screen #gradebookTable.even-ct-table {
    width: max-content !important;
    min-width: 2100px !important;
    table-layout: auto !important;
}
.even-ct-table td, .even-ct-table th {
    white-space: nowrap !important;
    padding: 6px 10px !important;
    vertical-align: middle;
}
.even-ct-table thead th {
    background: #edf1f5;
    font-size: 0.8rem;
    box-shadow: inset 0 -1px 0 #aeb8c2;
}
/* Sticky header as one unit (per-row top offsets caused a visible gap).
   z-index MUST stay above the body's sticky name cells (6) or student names
   paint over the header and the "Student" title looks like it scrolls away. */
.even-ct-table thead { position: sticky; top: 0; z-index: 10; background: #edf1f5; }
.even-ct-table .grp { font-weight: 700; }
.even-ct-table .grp-ct { background: #fde2e2 !important; color: #9f1239; }
.even-ct-table .sub { font-weight: 600; color: #4b5563; font-size: 0.76rem; }
.even-ct-table .sub .tag { color: #94a3b8; font-weight: 500; font-size: 0.7rem; }
.even-ct-table .rem-h { color: #94a3b8; font-weight: 500; font-style: italic; }
.even-ct-table .term-tier { font-weight: 700; font-size: 0.74rem; letter-spacing: .02em; }
.even-ct-table .term-t1 { background: #eef3f8 !important; color: #475569; }
.even-ct-table .term-t2 { background: #e6f0fb !important; color: #1d4ed8; }

/* Individual Project group — light blue tint so it reads apart from Chapter Test */
.even-ct-table thead th.grp-indiv { background: #dbeafe !important; color: #1e40af; }
.even-ct-table thead th.indiv-h { background: #eaf2fe !important; color: #1e40af; }
.even-ct-table td.indiv-col { background: #eff6ff !important; }
/* Group Project group — slight yellow tint; its Ave column stays green */
.even-ct-table thead th.grp-group { background: #fef3c7 !important; color: #92400e; }
.even-ct-table thead th.group-h { background: #fffaeb !important; color: #92400e; }
.even-ct-table td.group-col { background: #fffdf0 !important; }
.even-ct-table td.group-col.avg-col { background: #ecfdf5 !important; }
.even-ct-table td.group-col input.even-score { background: #ffffff; }
/* Chapter Test group — slight red tint; its Ave columns stay green */
.even-ct-table thead th.ct-h { background: #fee9e9 !important; color: #9f1239; }
.even-ct-table td.ct-col { background: #fff5f5 !important; }
.even-ct-table td.ct-col.avg-col { background: #ecfdf5 !important; }
.even-ct-table td.ct-col input.even-score { background: #ffffff; }
.even-ct-table td.indiv-col.avg-col { background: #ecfdf5 !important; }
.even-ct-table td.indiv-col input.even-score { background: #ffffff; }

.even-ct-table input.even-score {
    width: 84px; padding: 5px 6px; text-align: center;
    font-size: 0.9rem; height: 34px;
}
.even-ct-table input.even-rem {
    width: 72px; padding: 5px 6px; text-align: center;
    font-size: 0.85rem; height: 34px; color: #6b7280;
    background: #fbfbfd;
}
.even-ct-table .rem-val { color: #6b7280; font-weight: 500; font-style: italic; }
.even-ct-table .val-cell { font-weight: 700; color: #111827; font-size: 0.95rem; }
.even-ct-table .computed-val { font-weight: 700; color: #0f766e; font-size: 0.95rem; }
.even-ct-table .avg-col { background: #ecfdf5 !important; }
.even-ct-table thead th.avg-col { background: #d1fae5 !important; color: #065f46; }
.even-ct-table .t1-readonly { color: #374151; font-weight: 600; }
.even-ct-table .muted-dash { color: #cbd5e1; }

.even-ct-table .report-col { background: #eff6ff !important; }
.even-ct-table .report-col .val-cell { color: #1d4ed8; font-size: 1.05rem; }
.even-ct-table .grade-col { background: #eff6ff !important; }
.even-ct-table .grade-badge {
    display: inline-block; min-width: 38px; padding: 5px 12px; border-radius: 8px;
    font-weight: 800; color: #fff; font-size: 1rem;
}
.even-ct-table .grade-a { background: #22c55e; }  /* A - bright green */
.even-ct-table .grade-b { background: #a3c93a; }  /* B - yellow-green */
.even-ct-table .grade-c { background: #f97316; }  /* C - orange-red */
.even-ct-table .grade-d { background: #dc2626; }  /* D - vivid red */

.even-ct-table .student-name-cell {
    position: sticky; left: 0; z-index: 6; background: #fff;
    min-width: 170px; max-width: 170px; overflow: hidden; text-overflow: ellipsis;
}
/* The Student header cell is sticky left for horizontal pinning, but with only
   `left` set its vertical position followed the header rows and scrolled away
   while the sticky <thead> stayed put. Pin it on both axes so the title never
   slides up when scrolling down. */
.even-ct-table thead .student-name-cell {
    position: sticky;
    left: 0;
    top: 0;
    z-index: 16;
}
.even-ct-table tbody tr:nth-child(even) td { background-color: #f8fafc; }
.even-ct-table tbody tr:nth-child(even) .student-name-cell { background-color: #f8fafc; }
</style>

<!-- FILTER -->
<div class="row g-2 mb-3 align-items-center">
    <div class="col-auto">
        <label class="form-label mb-0 small text-secondary fw-semibold">Religion:</label>
    </div>
    <div class="col-auto">
        <select id="religionFilter" class="form-select form-select-sm shadow-none" style="width: 150px;">
            <option value="">All</option>
            <?php foreach ($religions as $religion): ?>
                <option value="<?= esc(strtolower($religion)) ?>"><?= esc($religion) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <span class="badge bg-info bg-opacity-25 text-dark border px-3 py-2 rounded-pill">
            <i class="bi bi-columns-gap me-1"></i>
            <?= esc($term1Name) ?> vs <?= esc($term2Name) ?> comparison
        </span>
    </div>
    <div class="col text-end">
        <span class="badge bg-secondary px-3 py-2 rounded-pill">
            <span id="studentCount"><?= count($students) ?></span> Students
        </span>
    </div>
</div>

<form method="post" action="<?= base_url('gradebook/save') ?>" id="gradebookForm">
    <?= csrf_field() ?>
    <input type="hidden" name="term_id" value="<?= esc($termId) ?>">
    <input type="hidden" name="class_id" value="<?= esc($classId) ?>">
    <input type="hidden" name="subject_id" value="<?= esc($subjectId) ?>">

    <div class="even-scroll">
        <table class="table table-sm table-bordered align-middle mb-0 even-ct-table"
               id="gradebookTable"
               data-kkm="<?= esc($kkm) ?>">
            <thead>
                <tr>
                    <th rowspan="3" class="text-center" style="min-width:44px;">No</th>
                    <th rowspan="3" class="student-name-cell">Student</th>
                    <th colspan="12" class="text-center grp grp-ct">Chapter Test</th>
                    <th colspan="3" class="text-center grp grp-indiv">Individual Project</th>
                    <th colspan="3" class="text-center grp grp-group">Group Project</th>
                    <th rowspan="3" class="text-center report-col" style="min-width:96px; line-height:1.15;">Report<br>Score</th>
                    <th rowspan="3" class="text-center grade-col" style="min-width:70px;">Grade</th>
                </tr>
                <tr>
                    <th colspan="5" class="text-center term-tier term-t1">Term 1</th>
                    <th colspan="7" class="text-center term-tier term-t2">Term 2</th>
                    <th rowspan="2" class="text-center sub indiv-h">T1</th>
                    <th rowspan="2" class="text-center sub indiv-h">T2</th>
                    <th rowspan="2" class="text-center sub avg-col indiv-h">Ave</th>
                    <th rowspan="2" class="text-center sub group-h">T1</th>
                    <th rowspan="2" class="text-center sub group-h">T2</th>
                    <th rowspan="2" class="text-center sub avg-col">Ave</th>
                </tr>
                <tr>
                    <th class="text-center sub ct-h">CT 1</th>
                    <th class="text-center sub rem-h ct-h">Rem</th>
                    <th class="text-center sub ct-h">CT 2</th>
                    <th class="text-center sub rem-h ct-h">Rem</th>
                    <th class="text-center sub avg-col">Ave</th>
                    <th class="text-center sub ct-h">CT 3</th>
                    <th class="text-center sub rem-h ct-h">Rem</th>
                    <th class="text-center sub ct-h">CT 4</th>
                    <th class="text-center sub rem-h ct-h">Rem</th>
                    <th class="text-center sub ct-h">CT 5</th>
                    <th class="text-center sub rem-h ct-h">Rem</th>
                    <th class="text-center sub avg-col">Ave</th>
                </tr>
            </thead>

            <tbody>
            <?php if (!empty($students)): ?>
                <?php foreach ($students as $index => $student): ?>
                    <?php
                    $studentId    = $student['id'];
                    $studentScore = $scores[$studentId] ?? [];
                    $pScore       = $pairedScores[$studentId] ?? [];
                    $religion     = trim($student['murid_agama'] ?? '');

                    $normalizedStudentReligion = strtolower($religion);
                    $normalizedStudentReligion = $religionMap[$normalizedStudentReligion] ?? null;

                    $religionMismatch = (
                        $isReligionSubject &&
                        $subjectReligion !== null &&
                        $normalizedStudentReligion !== $subjectReligion
                    );

                    $rowClass = $religionMismatch ? 'student-row religion-disabled bg-light' : 'student-row';
                    $readOnly = ($isLocked || $religionMismatch);
                    $roAttr   = $readOnly ? 'readonly' : '';

                    // ---- Term 1 RAW values (read-only, not averaged) ----
                    $t1_ct1   = evenNum($pScore['ct1'] ?? null);
                    $t1_ct1r  = evenNum($pScore['ct1_remedial'] ?? null);
                    $t1_ct2   = evenNum($pScore['ct2'] ?? null);
                    $t1_ct2r  = evenNum($pScore['ct2_remedial'] ?? null);
                    $t1_indiv = evenNum($pScore['individual_project'] ?? null);
                    $t1_group = evenNum($pScore['group_project'] ?? null);
                    ?>

                    <tr class="<?= $rowClass ?>"
                        data-religion="<?= esc(strtolower($religion)) ?>"
                        data-t1ct1="<?= $t1_ct1 === null ? '' : esc(evenFmt($t1_ct1)) ?>"
                        data-t1ct1r="<?= $t1_ct1r === null ? '' : esc(evenFmt($t1_ct1r)) ?>"
                        data-t1ct2="<?= $t1_ct2 === null ? '' : esc(evenFmt($t1_ct2)) ?>"
                        data-t1ct2r="<?= $t1_ct2r === null ? '' : esc(evenFmt($t1_ct2r)) ?>"
                        data-t1indiv="<?= $t1_indiv === null ? '' : esc(evenFmt($t1_indiv)) ?>"
                        data-t1group="<?= $t1_group === null ? '' : esc(evenFmt($t1_group)) ?>">
                        <td class="text-center text-muted"><?= $index + 1 ?></td>

                        <td class="student-name-cell">
                            <input type="hidden" name="student_id[]" value="<?= esc($studentId) ?>">
                            <div class="fw-semibold text-truncate" title="<?= esc($student['name']) ?>">
                                <?= esc($student['name']) ?>
                            </div>
                        </td>

                        <!-- ==== Chapter Test: CT1, Rem, CT2, Rem (Term 1 raw) ==== -->
                        <td class="text-center ct-col"><span class="t1-readonly" data-cell="t1_ct1"><?= $t1_ct1 === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_ct1)) ?></span></td>
                        <td class="text-center ct-col"><span class="t1-readonly rem-val"><?= $t1_ct1r === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_ct1r)) ?></span></td>
                        <td class="text-center ct-col"><span class="t1-readonly" data-cell="t1_ct2"><?= $t1_ct2 === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_ct2)) ?></span></td>
                        <td class="text-center ct-col"><span class="t1-readonly rem-val"><?= $t1_ct2r === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_ct2r)) ?></span></td>
                        <td class="text-center avg-col"><span class="computed-val" data-out="ct1ave">—</span></td>

                        <!-- ==== Chapter Test: CT3, Rem, CT4, Rem (Term 2 editable) ==== -->
                        <td class="text-center ct-col">
                            <input type="text" inputmode="numeric" title="CT 3 (<?= esc($term2Name) ?>)"
                                   name="ct1[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct1', $studentId, $studentScore['ct1'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct1" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center ct-col">
                            <input type="text" inputmode="numeric" title="CT1 Remedial (<?= esc($term2Name) ?>)"
                                   name="ct1_remedial[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct1_remedial', $studentId, $studentScore['ct1_remedial'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score even-rem <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct1_remedial" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center ct-col">
                            <input type="text" inputmode="numeric" title="CT 4 (<?= esc($term2Name) ?>)"
                                   name="ct2[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct2', $studentId, $studentScore['ct2'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct2" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center ct-col">
                            <input type="text" inputmode="numeric" title="CT2 Remedial (<?= esc($term2Name) ?>)"
                                   name="ct2_remedial[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct2_remedial', $studentId, $studentScore['ct2_remedial'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score even-rem <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct2_remedial" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center ct-col">
                            <input type="text" inputmode="numeric" title="CT 5 (<?= esc($term2Name) ?>)"
                                   name="ct3[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct3', $studentId, $studentScore['ct3'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct3" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center ct-col">
                            <input type="text" inputmode="numeric" title="CT 5 Remedial (<?= esc($term2Name) ?>)"
                                   name="ct3_remedial[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct3_remedial', $studentId, $studentScore['ct3_remedial'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score even-rem <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct3_remedial" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center avg-col"><span class="computed-val" data-out="ct2ave">—</span></td>

                        <!-- ==== Individual Project: T1 read-only | T2 editable | Ave ==== -->
                        <td class="text-center indiv-col"><span class="t1-readonly" data-cell="t1_indiv"><?= $t1_indiv === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_indiv)) ?></span></td>
                        <td class="text-center indiv-col">
                            <input type="text" inputmode="numeric"
                                   name="individual_project[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'individual_project', $studentId, $studentScore['individual_project'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="individual_project" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center avg-col indiv-col"><span class="computed-val" data-out="indivave">—</span></td>

                        <!-- ==== Group Project: T1 read-only | T2 editable | Ave ==== -->
                        <td class="text-center group-col"><span class="t1-readonly" data-cell="t1_group"><?= $t1_group === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_group)) ?></span></td>
                        <td class="text-center group-col">
                            <input type="text" inputmode="numeric"
                                   name="group_project[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'group_project', $studentId, $studentScore['group_project'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="group_project" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center avg-col group-col"><span class="computed-val" data-out="groupave">—</span></td>

                        <!-- ==== Report Score & Grade ==== -->
                        <td class="text-center report-col"><span class="val-cell" data-out="report">—</span></td>
                        <td class="text-center grade-col"><span class="grade-badge" data-out="grade" style="display:none;"></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="22" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                        No students found in this class.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- FOOTER -->
    <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
        <div class="text-secondary small fw-medium">
            <?php if ($isLocked): ?>
                <i class="bi bi-lock-fill me-1 text-warning"></i> Read-only mode.
            <?php else: ?>
                <i class="bi bi-info-circle me-1 text-primary"></i>
                Valid scores: 0-100. <strong>CT 1 / CT 2</strong> and <strong>project T1</strong> are read-only (from <?= esc($term1Name) ?>); <strong>CT 3 / CT 4</strong> and <strong>project T2</strong> are editable.
            <?php endif; ?>
        </div>
        <div>
            <?php if (!$isLocked): ?>
                <button type="submit" id="saveBtn" class="btn btn-primary rounded-pill px-4 shadow-sm">
                    <i class="bi bi-save me-1"></i> Save Changes
                </button>
            <?php else: ?>
                <span class="btn btn-warning rounded-pill px-4" style="cursor: not-allowed;">
                    <i class="bi bi-lock-fill me-1"></i> Locked
                </span>
            <?php endif; ?>
        </div>
    </div>
</form>

<script>
(function () {
    const table = document.getElementById('gradebookTable');
    if (!table) return;
    const kkm = parseFloat(table.getAttribute('data-kkm')) || <?= (float) $kkm ?>;

    function num(v) { return (v === '' || v === null || v === undefined || isNaN(parseFloat(v))) ? null : parseFloat(v); }

    // Clamp a raw input value to its allowed range. Remedial fields max 75,
    // all other score fields max 100 (all min 0).
    function clampValue(el, raw) {
        if (raw === '' || raw === null || raw === undefined) return raw;
        const cleaned = String(raw).trim().replace(',', '.');
        if (cleaned === '' || cleaned === '-' || isNaN(parseFloat(cleaned))) return cleaned;
        const isRem = el.classList.contains('even-rem');
        const max = isRem ? Math.min(kkm, 75) : 100;
        let v = parseFloat(cleaned);
        if (v < 0) v = 0;
        if (v > max) v = max;
        // Integer saja: 0.5 ke atas dibulatkan ke atas.
        return String(Math.round(v));
    }
    function avg(arr) {
        const v = arr.filter(x => x !== null);
        if (!v.length) return null;
        return v.reduce((a, b) => a + b, 0) / v.length;
    }
    function grade(v) {
        if (v === null) return null;
        const s = Math.round(v);
        if (s >= 91) return 'A';
        if (s >= 83) return 'B';
        if (s >= 75) return 'C';
        return 'D';
    }
    function gradeClass(g) {
        return { A: 'grade-a', B: 'grade-b', C: 'grade-c', D: 'grade-d' }[g] || 'grade-d';
    }

    function valByRole(row, role) {
        const el = row.querySelector('[data-role="' + role + '"]');
        return el ? el.value : '';
    }
    function eff(orig, rem) {
        const o = num(orig), r = num(rem);
        if (o !== null && r !== null) return Math.max(o, Math.min(r, kkm));
        if (o !== null) return o;
        if (r !== null) return Math.min(r, kkm);
        return null;
    }

    function recomputeRow(row) {
        const t1ct1 = eff(row.getAttribute('data-t1ct1'), row.getAttribute('data-t1ct1r'));
        const t1ct2 = eff(row.getAttribute('data-t1ct2'), row.getAttribute('data-t1ct2r'));
        const t1indiv = num(row.getAttribute('data-t1indiv'));
        const t1group = num(row.getAttribute('data-t1group'));

        const ct3 = eff(valByRole(row, 'ct1'), valByRole(row, 'ct1_remedial'));
        const ct4 = eff(valByRole(row, 'ct2'), valByRole(row, 'ct2_remedial'));
        const ct5 = eff(valByRole(row, 'ct3'), valByRole(row, 'ct3_remedial'));
        const indiv2 = num(valByRole(row, 'individual_project'));
        const group2 = num(valByRole(row, 'group_project'));

        const ct1Ave   = avg([t1ct1, t1ct2]);
        const ct2Ave   = avg([ct3, ct4, ct5]);
        const indivAvg = avg([t1indiv, indiv2]);
        const groupAvg = avg([t1group, group2]);
        // Report = average of all the category averages (CT T1, CT T2, Indiv, Group)
        const report   = avg([ct1Ave, ct2Ave, indivAvg, groupAvg]);
        const g = grade(report);

        const out = row.querySelector('[data-out="report"]');
        if (out) out.textContent = (report === null ? '—' : Math.round(report));

        const setOut = (key, val) => {
            const el = row.querySelector('[data-out="' + key + '"]');
            if (el) el.textContent = (val === null ? '—' : Math.round(val));
        };
        setOut('ct1ave', ct1Ave);
        setOut('ct2ave', ct2Ave);
        setOut('indivave', indivAvg);
        setOut('groupave', groupAvg);

        const badge = row.querySelector('[data-out="grade"]');
        if (badge) {
            if (g) { badge.textContent = g; badge.className = 'grade-badge ' + gradeClass(g); badge.style.display = ''; }
            else   { badge.textContent = ''; badge.style.display = 'none'; }
        }
    }

    function paintKkm(el, rawValue) {
        const isRem = el.classList.contains('even-rem') || el.classList.contains('rem-val');
        const v = num(rawValue);
        if (!isRem && v !== null && v < kkm) {
            el.classList.add('text-danger', 'fw-bold');
        } else {
            el.classList.remove('text-danger', 'fw-bold');
        }
    }

    function paintAllKkm() {
        table.querySelectorAll('.even-score').forEach(function (el) { paintKkm(el, el.value); });
        table.querySelectorAll('.t1-readonly').forEach(function (el) { paintKkm(el, el.textContent.trim()); });
    }

    function recomputeAll() {
        table.querySelectorAll('.student-row').forEach(recomputeRow);
    }

    // initial paint + compute
    paintAllKkm();
    recomputeAll();

    // live: typing + recompute
    table.querySelectorAll('.even-score').forEach(function (el) {
        // Hard max for this cell (remedial 75, others 100)
        function cellMax() {
            return el.classList.contains('even-rem') ? Math.min(kkm, 75) : 100;
        }

        // LIVE PREVENT: block a keystroke that would push the value over the max.
        el.addEventListener('beforeinput', function (e) {
            if (e.inputType && e.inputType.indexOf('insert') !== 0) return; // allow delete etc.
            const data = e.data;
            if (data === null || data === undefined) return; // paste handled separately
            // Integer saja: tolak titik/koma/huruf.
            if (/[^0-9]/.test(data)) { e.preventDefault(); return; }
            const start = el.selectionStart, end = el.selectionEnd;
            const next = el.value.slice(0, start) + data + el.value.slice(end);
            const cleaned = next.replace(',', '.').trim();
            if (cleaned === '' || cleaned === '-' || cleaned === '.') return;
            const v = parseFloat(cleaned);
            if (!isNaN(v) && (v > cellMax() || v < 0)) {
                e.preventDefault();
            }
        });

        // Clamp as a safety net (paste, IME, spinner) — snaps to max immediately.
        el.addEventListener('input', function () {
            const clamped = clampValue(el, el.value);
            if (clamped !== el.value) el.value = clamped;
            paintKkm(el, el.value);
            recomputeRow(el.closest('tr'));
        });

        // Also clamp on blur for any lingering state.
        el.addEventListener('blur', function () {
            const clamped = clampValue(el, el.value);
            if (clamped !== el.value) {
                el.value = clamped;
                paintKkm(el, el.value);
                recomputeRow(el.closest('tr'));
            }
        });

        // ---- Paste from Excel (tab-separated grid) ----
        el.addEventListener('paste', function (e) {
            const cd = e.clipboardData || window.clipboardData;
            const text = cd ? cd.getData('text') : '';
            if (!text) return;

            // Roles in on-screen column order (editable Term 2 columns)
            const roles = ['ct1', 'ct1_remedial', 'ct2', 'ct2_remedial', 'ct3', 'ct3_remedial', 'individual_project', 'group_project'];
            const startRole = el.getAttribute('data-role');
            const startCol  = roles.indexOf(startRole);
            if (startCol === -1) return; // not an editable score cell

            e.preventDefault();

            // If religion filter is active, warn (paste skips hidden rows incorrectly).
            if (filter && (filter.value || '') !== '') {
                const proceed = confirm(
                    'Filter Religion sedang aktif ("' +
                    filter.options[filter.selectedIndex].text +
                    '"). Paste akan melompati baris tersembunyi dan bisa salah menempatkan nilai.\n\n' +
                    'Reset filter dan lanjutkan paste?'
                );
                if (!proceed) return;
                filter.value = '';
                filter.dispatchEvent(new Event('change'));
            }

            let rows = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n');
            if (rows.length && rows[rows.length - 1] === '') rows.pop();

            const firstCols = rows[0] ? rows[0].split('\t').length : 0;
            if (firstCols > (roles.length - startCol)) {
                const proceed = confirm(
                    'Data yang di-paste punya ' + firstCols +
                    ' kolom, tapi hanya ' + (roles.length - startCol) +
                    ' kolom nilai tersedia mulai dari sel ini.\n\n' +
                    'Kolom berlebih akan diabaikan. Lanjutkan?'
                );
                if (!proceed) return;
            }

            // visible student rows in DOM order, starting from the pasted row
            const allRows = Array.prototype.slice.call(table.querySelectorAll('.student-row'));
            const visibleRows = allRows.filter(function (r) { return r.style.display !== 'none'; });
            let rowPtr = visibleRows.indexOf(el.closest('tr'));
            if (rowPtr === -1) rowPtr = 0;

            rows.forEach(function (line) {
                const rowEl = visibleRows[rowPtr];
                if (!rowEl) return;
                const cols = line.split('\t');
                cols.forEach(function (val, ci) {
                    const role = roles[startCol + ci];
                    if (!role) return;
                    const target = rowEl.querySelector('[data-role="' + role + '"]');
                    if (!target || target.hasAttribute('readonly')) return;
                    target.value = clampValue(target, val.trim());
                    paintKkm(target, target.value);
                });
                recomputeRow(rowEl);
                rowPtr++;
            });
        });
    });

    // religion filter
    const filter = document.getElementById('religionFilter');
    if (filter) {
        filter.addEventListener('change', function () {
            const sel = (filter.value || '').toLowerCase();
            let visible = 0;
            table.querySelectorAll('.student-row').forEach(function (row) {
                const r = (row.getAttribute('data-religion') || '').toLowerCase();
                if (sel === '' || r === sel) { row.style.display = ''; visible++; }
                else { row.style.display = 'none'; }
            });
            const cnt = document.getElementById('studentCount');
            if (cnt) cnt.textContent = visible;
        });
    }

    // ---- BLOCK SUBMIT if any value is out of range ----
    const form = document.getElementById('gradebookForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            const problems = [];
            let firstBad = null;

            table.querySelectorAll('.even-score').forEach(function (el) {
                const raw = (el.value || '').trim();
                if (raw === '' || raw === '-' || raw === '.') return;

                const isRem = el.classList.contains('even-rem');
                const max = isRem ? Math.min(kkm, 75) : 100;
                const cleaned = raw.replace(',', '.');
                const v = parseFloat(cleaned);

                if (isNaN(v)) {
                    problems.push('Nilai tidak valid: "' + raw + '"');
                    if (!firstBad) firstBad = el;
                    return;
                }
                if (v < 0 || v > max) {
                    // auto-correct so the user isn't stuck; flag it
                    const fixed = v < 0 ? 0 : max;
                    el.value = String(fixed);
                    paintKkm(el, el.value);
                    recomputeRow(el.closest('tr'));
                    problems.push('Nilai "' + raw + '" melebihi batas ' + max + ', dikoreksi ke ' + fixed + '.');
                }
            });

            if (problems.length) {
                e.preventDefault();
                e.stopImmediatePropagation();
                if (firstBad) { firstBad.focus(); firstBad.select(); }
                alert('Sebagian nilai di luar batas:\n\n' + problems.slice(0, 8).join('\n')
                    + (problems.length > 8 ? '\n...' : '')
                    + '\n\nNilai sudah dikoreksi otomatis. Klik Save lagi untuk menyimpan.');
                return false;
            }
        });
    }
})();
</script>
