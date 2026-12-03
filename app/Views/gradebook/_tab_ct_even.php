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
        return rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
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
    min-width: 1500px !important;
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
/* Sticky header as one unit (per-row top offsets caused a visible gap) */
.even-ct-table thead { position: sticky; top: 0; z-index: 5; background: #edf1f5; }
.even-ct-table .grp { font-weight: 700; }
.even-ct-table .grp-ct { background: #e3ebf3 !important; }
.even-ct-table .sub { font-weight: 600; color: #4b5563; font-size: 0.76rem; }
.even-ct-table .sub .tag { color: #94a3b8; font-weight: 500; font-size: 0.7rem; }
.even-ct-table .rem-h { color: #94a3b8; font-weight: 500; font-style: italic; }
.even-ct-table .term-tier { font-weight: 700; font-size: 0.74rem; letter-spacing: .02em; }
.even-ct-table .term-t1 { background: #eef3f8 !important; color: #475569; }
.even-ct-table .term-t2 { background: #e6f0fb !important; color: #1d4ed8; }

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
.even-ct-table .t1-readonly { color: #374151; font-weight: 600; }
.even-ct-table .muted-dash { color: #cbd5e1; }

.even-ct-table .report-col { background: #eff6ff !important; }
.even-ct-table .report-col .val-cell { color: #1d4ed8; font-size: 1.05rem; }
.even-ct-table .grade-col { background: #eff6ff !important; }
.even-ct-table .grade-badge {
    display: inline-block; min-width: 38px; padding: 5px 12px; border-radius: 8px;
    font-weight: 800; color: #fff; font-size: 1rem;
}
.even-ct-table .grade-ok  { background: #15803d; }
.even-ct-table .grade-mid { background: #d97706; }
.even-ct-table .grade-low { background: #a8626b; }

.even-ct-table .student-name-cell {
    position: sticky; left: 0; z-index: 6; background: #fff;
    min-width: 170px; max-width: 170px; overflow: hidden; text-overflow: ellipsis;
}
.even-ct-table thead .student-name-cell { z-index: 16; }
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
                    <th colspan="8" class="text-center grp grp-ct">Chapter Test</th>
                    <th colspan="2" class="text-center grp">Individual Project</th>
                    <th colspan="2" class="text-center grp">Group Project</th>
                    <th rowspan="3" class="text-center report-col" style="min-width:96px; line-height:1.15;">Report<br>Score</th>
                    <th rowspan="3" class="text-center grade-col" style="min-width:70px;">Grade</th>
                </tr>
                <tr>
                    <th colspan="4" class="text-center term-tier term-t1">Term 1</th>
                    <th colspan="4" class="text-center term-tier term-t2">Term 2</th>
                    <th rowspan="2" class="text-center sub">T1</th>
                    <th rowspan="2" class="text-center sub">T2</th>
                    <th rowspan="2" class="text-center sub">T1</th>
                    <th rowspan="2" class="text-center sub">T2</th>
                </tr>
                <tr>
                    <th class="text-center sub">CT 1</th>
                    <th class="text-center sub rem-h">Rem</th>
                    <th class="text-center sub">CT 2</th>
                    <th class="text-center sub rem-h">Rem</th>
                    <th class="text-center sub">CT 3</th>
                    <th class="text-center sub rem-h">Rem</th>
                    <th class="text-center sub">CT 4</th>
                    <th class="text-center sub rem-h">Rem</th>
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
                        data-t1ct1="<?= $t1_ct1 === null ? '' : esc($t1_ct1) ?>"
                        data-t1ct1r="<?= $t1_ct1r === null ? '' : esc($t1_ct1r) ?>"
                        data-t1ct2="<?= $t1_ct2 === null ? '' : esc($t1_ct2) ?>"
                        data-t1ct2r="<?= $t1_ct2r === null ? '' : esc($t1_ct2r) ?>"
                        data-t1indiv="<?= $t1_indiv === null ? '' : esc($t1_indiv) ?>"
                        data-t1group="<?= $t1_group === null ? '' : esc($t1_group) ?>">
                        <td class="text-center text-muted"><?= $index + 1 ?></td>

                        <td class="student-name-cell">
                            <input type="hidden" name="student_id[]" value="<?= esc($studentId) ?>">
                            <div class="fw-semibold text-truncate" title="<?= esc($student['name']) ?>">
                                <?= esc($student['name']) ?>
                            </div>
                        </td>

                        <!-- ==== Chapter Test: CT1, Rem, CT2, Rem (Term 1 raw) ==== -->
                        <td class="text-center"><span class="t1-readonly"><?= $t1_ct1 === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_ct1)) ?></span></td>
                        <td class="text-center"><span class="t1-readonly rem-val"><?= $t1_ct1r === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_ct1r)) ?></span></td>
                        <td class="text-center"><span class="t1-readonly"><?= $t1_ct2 === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_ct2)) ?></span></td>
                        <td class="text-center"><span class="t1-readonly rem-val"><?= $t1_ct2r === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_ct2r)) ?></span></td>

                        <!-- ==== Chapter Test: CT3, Rem, CT4, Rem (Term 2 editable) ==== -->
                        <td class="text-center">
                            <input type="text" inputmode="decimal" title="CT 3 (<?= esc($term2Name) ?>)"
                                   name="ct1[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct1', $studentId, $studentScore['ct1'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct1" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center">
                            <input type="text" inputmode="decimal" title="CT1 Remedial (<?= esc($term2Name) ?>)"
                                   name="ct1_remedial[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct1_remedial', $studentId, $studentScore['ct1_remedial'] ?? null)) ?>"
                                   class="form-control form-control-sm even-rem <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct1_remedial" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center">
                            <input type="text" inputmode="decimal" title="CT 4 (<?= esc($term2Name) ?>)"
                                   name="ct2[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct2', $studentId, $studentScore['ct2'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct2" autocomplete="off" <?= $roAttr ?>>
                        </td>
                        <td class="text-center">
                            <input type="text" inputmode="decimal" title="CT2 Remedial (<?= esc($term2Name) ?>)"
                                   name="ct2_remedial[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'ct2_remedial', $studentId, $studentScore['ct2_remedial'] ?? null)) ?>"
                                   class="form-control form-control-sm even-rem <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="ct2_remedial" autocomplete="off" <?= $roAttr ?>>
                        </td>

                        <!-- ==== Individual Project: T1 read-only | T2 editable ==== -->
                        <td class="text-center"><span class="t1-readonly"><?= $t1_indiv === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_indiv)) ?></span></td>
                        <td class="text-center">
                            <input type="text" inputmode="decimal"
                                   name="individual_project[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'individual_project', $studentId, $studentScore['individual_project'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="individual_project" autocomplete="off" <?= $roAttr ?>>
                        </td>

                        <!-- ==== Group Project: T1 read-only | T2 editable ==== -->
                        <td class="text-center"><span class="t1-readonly"><?= $t1_group === null ? '<span class="muted-dash">—</span>' : esc(evenFmt($t1_group)) ?></span></td>
                        <td class="text-center">
                            <input type="text" inputmode="decimal"
                                   name="group_project[<?= esc($studentId) ?>]"
                                   value="<?= esc(fieldValue($oldInput, 'group_project', $studentId, $studentScore['group_project'] ?? null)) ?>"
                                   class="form-control form-control-sm even-score <?= $readOnly ? 'bg-light text-muted' : '' ?>"
                                   data-role="group_project" autocomplete="off" <?= $roAttr ?>>
                        </td>

                        <!-- ==== Report Score & Grade ==== -->
                        <td class="text-center report-col"><span class="val-cell" data-out="report">—</span></td>
                        <td class="text-center grade-col"><span class="grade-badge" data-out="grade" style="display:none;"></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="16" class="text-center py-5 text-muted">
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
        if (g === 'A' || g === 'B') return 'grade-ok';
        if (g === 'C') return 'grade-mid';
        return 'grade-low';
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
        const indiv2 = num(valByRole(row, 'individual_project'));
        const group2 = num(valByRole(row, 'group_project'));

        const ctAvg    = avg([t1ct1, t1ct2, ct3, ct4]);
        const indivAvg = avg([t1indiv, indiv2]);
        const groupAvg = avg([t1group, group2]);
        const report   = avg([ctAvg, indivAvg, groupAvg]);
        const g = grade(report);

        const out = row.querySelector('[data-out="report"]');
        if (out) out.textContent = (report === null ? '—' : (Math.round(report * 10) / 10));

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
        el.addEventListener('input', function () {
            paintKkm(el, el.value);
            recomputeRow(el.closest('tr'));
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
})();
</script>
