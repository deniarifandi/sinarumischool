<?= $this->extend('main') ?>
<?= $this->section('content') ?>

<?php
$class        = $class ?? null;
$term         = $term ?? null;
$pairedTerm   = $pairedTerm ?? null;
$students     = $students ?? [];
$academicYear = $academicYear ?? null;

// Flatten subjects (preserving order) as [code, name] for column headers.
$subjectColumns = [];
foreach ($students as $row) {
    foreach ($row['subjects'] as $s) {
        $code = $s['subjectCode'] ?? null;
        if ($code === null || $code === '') {
            $code = $s['subject'];
        }
        $found = false;
        foreach ($subjectColumns as &$col) {
            if ($col['name'] === $s['subject']) {
                $found = true;
                break;
            }
        }
        unset($col);
        if (!$found) {
            $subjectColumns[] = ['code' => $code, 'name' => $s['subject']];
        }
    }
}

$academicYearName = $academicYear['name'] ?? '';
// Tampilkan dengan tanda pisah: "2026/2027" -> "2026-2027".
$academicYearDisplay = preg_replace('#(\d{4})/(\d{2,4})#', '$1-$2', $academicYearName) ?: $academicYearName;
$classLabel = $class['class_name'] ?? '';
$semesterName = 'Semester 1';

$schoolName = 'SD My Little Island Malang';
$logoUrl = base_url('logo mli.png');

// Nilai di bawah 75 ditandai merah di rekap.
function rekapScoreCell($score, $isOverall = false)
{
    $cls = 'text-center' . ($isOverall ? ' fw-bold' : '');
    $style = [];
    if ($isOverall) { $style[] = 'background:#eff6ff'; }

    if ($score === null) {
        return '<td class="' . $cls . '"' . ($style ? ' style="' . implode('; ', $style) . '"' : '') . '>-</td>';
    }

    $rounded = (int) round($score);
    if ($rounded < 75) {
        $style[] = 'color:#c62828';
        $style[] = 'font-weight:700';
        if ($isOverall) { $style[] = 'background:#fdecea !important'; }
    }

    $attr = $style ? ' style="' . implode('; ', $style) . '"' : '';
    return '<td class="' . $cls . '"' . $attr . '>' . $rounded . '</td>';
}

// Rata-rata kelas satu kolom: null bila semua kosong.
function rekapClassAverage(array $scores)
{
    $valid = array_filter($scores, static fn ($v) => $v !== null);
    if (empty($valid)) { return null; }
    return (float) (array_sum($valid) / count($valid));
}

// Satu sel footer rata-rata kelas.
function rekapAverageCell($average, $isOverall = false)
{
    $cls = 'text-center' . ($isOverall ? ' fw-bold' : '');
    $style = [];
    if ($isOverall) { $style[] = 'background:#e2e8f0'; }

    if ($average === null) {
        return '<td class="' . $cls . '"' . ($style ? ' style="' . implode('; ', $style) . '"' : '') . '>-</td>';
    }

    $value = (int) round($average);
    if ($value < 75) {
        $style[] = 'color:#c62828';
        $style[] = 'font-weight:700';
        if ($isOverall) { $style[] = 'background:#fdecea !important'; }
    }

    $attr = $style ? ' style="' . implode('; ', $style) . '"' : '';
    return '<td class="' . $cls . '"' . $attr . '>' . $value . '</td>';
}

?>

<style>
    /* Only the rekap content prints; hide the app chrome (sidebar/topbar/buttons). */
    @media print {
        /* Hide the whole app (sidebar/topbar/overlay) so only the rekap prints. */
        .sidebar,
        .topbar,
        .overlay,
        .no-print {
            display: none !important;
        }
        /* Neutralize the app layout wrappers so content spans the page. */
        .app,
        .content,
        main,
        .main,
        .container-fluid {
            display: block !important;
            position: static !important;
            transform: none !important;
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            overflow: visible !important;
        }
        body {
            background: #fff !important;
        }
        /* Remove the scroll/height cap so all rows print. */
                #rekapTableWrap {
                    max-height: none !important;
                    overflow: visible !important;
                    border: 0 !important;
                }
        .glass-card {
            box-shadow: none !important;
            border: 0 !important;
            padding: 0 !important;
            margin: 0 0 12px 0 !important;
        }
        a.btn,
        button,
        .no-print {
            display: none !important;
        }
        tr,
        td,
        th {
            page-break-inside: avoid;
        }
        .rekap-signatures { margin-top: 34px !important; }
        thead {
            display: table-header-group;
        }
    }
</style>

<style>
    /* Sticky header: the subject-name row stays pinned while scrolling the table.
       The names column can be hidden with the "Sembunyikan Nama" button. */
    #rekapTableWrap {
        scroll-behavior: auto;
    }
    #rekapTableWrap table {
        min-width: 100%;
    }
    #rekapTableWrap thead th {
        position: sticky;
        top: 0;
        z-index: 5;
        background: #edf1f5; /* solid, not translucent: names must not bleed through */
        box-shadow: inset 0 -1px 0 #aeb8c2;
        white-space: nowrap;
        text-align: center;
        vertical-align: middle;
    }
    /* First two columns also stay put when scrolling sideways (and stack above the header). */
    #rekapTableWrap thead th:first-child {
        left: 0;
        z-index: 7;
        background: #edf1f5;
    }
    #rekapTableWrap thead th:nth-child(2) {
        left: 50px;
        z-index: 7;
        background: #edf1f5;
        text-align: left;
    }
    /* Hidden names: the column stays (width/alignment intact) and shows dots. */
    #rekapTableWrap.table-names-hidden td:nth-child(2) {
        letter-spacing: 0.35em;
        color: #334155;
    }
    #rekapTableWrap.table-names-hidden td:nth-child(2) .dots-mask {
        letter-spacing: 0.35em;
    }
    /* Floating class-average row: pinned to the bottom of the scroll area while
       you scroll up/down through the students. */
    #rekapTableWrap tfoot.rekap-average-foot {
        position: sticky;
        bottom: 0;
        z-index: 6;
        background: #e2e8f0; /* solid: student rows must not show through */
        box-shadow: 0 -1px 0 #aeb8c2;
    }
    #rekapTableWrap tfoot.rekap-average-foot th,
    #rekapTableWrap tfoot.rekap-average-foot td {
        background: transparent !important; /* keep the row background from the tr */
        font-size: 0.8rem;
        padding-top: 0.4rem;
        padding-bottom: 0.4rem;
    }
    #rekapTableWrap tfoot.rekap-average-foot tr {
        background: #e2e8f0;
    }
</style>

<div id="rekapContent" class="container-fluid px-0 py-3">

    <!-- TOOLBAR: sits above the title/header so it is always the first thing on screen -->
    <div class="d-flex gap-2 mb-3 no-print flex-wrap">
        <button type="button" id="btnToggleNames" class="btn rounded-pill px-4 fw-semibold shadow-sm" style="background-color:#c62828; border-color:#c62828; color:#fff; font-size:0.95rem; padding-top:.5rem; padding-bottom:.5rem; min-width:215px;" onclick="toggleRekapNames()">
            <i class="bi bi-eye-slash me-1"></i> Sembunyikan Nama
        </button>
    </div>

    <!-- HEADER -->
    <div id="rekapHeader" class="glass-card p-4 mb-4">
        <div class="d-flex align-items-start gap-3 flex-wrap">

            <div style="min-width:120px;">
                <img src="<?= $logoUrl ?>" alt="Logo MLI" style="max-width:110px; width:100%; height:auto;">
            </div>

            <div class="flex-grow-1 text-center">
                <div class="text-uppercase fw-bold mb-1" style="font-size:1.4rem; letter-spacing:.5px; color:#000;">
                    Rekapitulasi Nilai Akhir Semester 1
                </div>
                <div class="fw-semibold" style="color:#000;">
                    KELAS <?= esc($classLabel) ?> (<?= esc($academicYearDisplay) ?>)
                </div>
                <div class="small" style="color:#000;">
                    <?= esc($schoolName) ?>
                </div>
            </div>

        </div>
    </div>

    <?php if (empty($students)): ?>
        <div class="alert alert-info">Tidak ada data siswa untuk kelas ini.</div>
    <?php else: ?>

    <div id="rekapTableWrap" class="table-responsive" style="max-height:75vh; overflow:auto;">
        <?php
        // Rata-rata kelas per kolom subject + overall.
        $classColumnAverages = [];
        foreach ($subjectColumns as $col) {
            $values = [];
            foreach ($students as $row) {
                $map = [];
                foreach ($row['subjects'] as $s) { $map[$s['subject']] = $s['score']; }
                $v = $map[$col['name']] ?? null;
                if ($v !== null) { $values[] = (float) $v; }
            }
            $classColumnAverages[$col['name']] = rekapClassAverage($values);
        }
        $overallValues = [];
        foreach ($students as $row) {
            if ($row['overall'] !== null) { $overallValues[] = (float) $row['overall']; }
        }
        $classOverallAverage = rekapClassAverage($overallValues);
        ?>

        <table class="table table-sm table-bordered align-middle text-center mb-0">
            <thead class="table-light">
                <tr>
                    <th rowspan="2" style="width:50px;">No</th>
                    <th rowspan="2" style="min-width:200px; text-align:left;">Nama</th>
                    <?php foreach ($subjectColumns as $col): ?>
                        <th rowspan="2" style="min-width:70px;" title="<?= esc($col['name']) ?>">
                            <?= esc($col['code']) ?>
                        </th>
                    <?php endforeach; ?>
                    <th rowspan="2" style="min-width:90px; background:#eff6ff;">
                        Rata-rata<br>Overall
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $index => $row): ?>
                    <?php
                    // Map subject => score for this student.
                    $scoreMap = [];
                    foreach ($row['subjects'] as $s) {
                        $scoreMap[$s['subject']] = $s['score'];
                    }
                    ?>
                    <tr>
                        <td class="text-center"><?= $index + 1 ?></td>
                        <td class="text-start"><?= esc($row['student']['name']) ?></td>
                        <?php foreach ($subjectColumns as $col): ?>
                            <?php
                            $score = $scoreMap[$col['name']] ?? null;
                            ?>
                            <?= rekapScoreCell($score) ?>
                        <?php endforeach; ?>
                        <?= rekapScoreCell($row['overall'], true) ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="rekap-average-foot">
                <tr class="rekap-class-average">
                    <th colspan="2" class="text-end pe-3 fw-semibold">Rata-rata Kelas</th>
                    <?php foreach ($subjectColumns as $col): ?>
                        <?= rekapAverageCell($classColumnAverages[$col['name']] ?? null) ?>
                    <?php endforeach; ?>
                    <?= rekapAverageCell($classOverallAverage, true) ?>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="rekap-signatures d-flex justify-content-between mt-5 px-4" style="color:#000;">
        <div class="text-center" style="width:38%;">
            <div class="fw-semibold">Class Teacher</div>
            <div style="height:70px;"></div>
            <div><?= esc($classTeacher['name'] ?? '-') ?></div>
        </div>
        <div class="text-center" style="width:38%;">
            <div class="fw-semibold">Principal</div>
            <div style="height:70px;"></div>
            <div><?= esc($principal['name'] ?? '-') ?></div>
        </div>
    </div>

    <div class="mt-3 d-flex gap-2 no-print">
            <a href="<?= base_url('gradebook/curriculum') . '?' . http_build_query([
                'class_id' => $class['id'] ?? null,
                'academic_year_id' => $academicYear['id'] ?? null,
                'term_id' => $term['id'] ?? null,
            ]) ?>" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Curriculum
        </a>
        <button type="button" class="btn btn-success rounded-pill px-4" onclick="exportRekapExcel()">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
        </button>
        <button type="button" class="btn btn-primary rounded-pill px-4" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print
        </button>
    </div>

    <?php endif; ?>

</div>

<script>
// True while the original name markup is still parked in data-plainName.
// Uses Object.prototype.hasOwnProperty: DOMStringMap deletes can leave a key
// present with an undefined value, which would silently skip the restore.
function hasPlainName(td) {
    return td.dataset && Object.prototype.hasOwnProperty.call(td.dataset, 'plainName');
}

// Mask the name column with dots (or collapse it); the real text stays in
// data-plain so Excel export and copy still get the original names.
function maskNameColumn() {
    const wrap = document.getElementById('rekapTableWrap');
    if (!wrap) { return; }
    wrap.querySelectorAll('tbody tr').forEach(tr => {
        const td = tr.children[1];
        if (!td || hasPlainName(td)) { return; }
        td.dataset.plainName = td.innerHTML;
        td.innerHTML = '<span class="dots-mask">&bull;&bull;&bull;&bull;&bull;&bull;</span>';
    });
}

function restoreNameColumn() {
    const wrap = document.getElementById('rekapTableWrap');
    if (!wrap) { return; }
    wrap.querySelectorAll('tbody tr').forEach(tr => {
        const td = tr.children[1];
        if (td && hasPlainName(td)) {
            td.innerHTML = td.dataset.plainName;
            delete td.dataset.plainName;
        }
    });
}

function toggleRekapNames() {
    const wrap = document.getElementById('rekapTableWrap');
    const btn  = document.getElementById('btnToggleNames');
    if (!wrap || !btn) { return; }

    const hidden = !wrap.classList.contains('table-names-hidden');
    wrap.classList.toggle('table-names-hidden', hidden);
    btn.innerHTML = hidden
        ? '<i class="bi bi-eye me-1"></i> Tampilkan Nama'
        : '<i class="bi bi-eye-slash me-1"></i> Sembunyikan Nama';
    if (hidden) {
        maskNameColumn();
    } else {
        restoreNameColumn();
    }
    // Filled red while hiding, white with red border while showing.
    btn.style.background = hidden ? '#c62828' : '#ffffff';
    btn.style.color = hidden ? '#ffffff' : '#c62828';
    btn.style.borderColor = '#c62828';
}

// Blur the whole table to dots (like a password field), or reveal it again.
// - hides every data cell's text but keeps widths/alignment/grid intact
// - does NOT touch the header row, so column labels stay readable
// - values stay in the DOM for Excel export / copy; they are only hidden visually
function exportRekapExcel() {
    if (typeof XLSX === 'undefined') {
        alert('Library Excel belum dimuat.');
        return;
    }

    // Bangun ulang data dari tabel yang terlihat (agar sinkron dengan layar).
    const table = document.querySelector('#rekapTableWrap table');
    if (!table) { return; }

    const rows = [];
    // Header baris 1 (No, Nama, codes..., Rata-rata Overall)
    const headerRow = table.querySelector('thead tr');
    if (headerRow) {
        const cells = Array.from(headerRow.querySelectorAll('th')).map(th => th.innerText.trim());
        rows.push(cells);
    }
    // Body rows (text; '-' tetap)
    table.querySelectorAll('tbody tr').forEach(tr => {
        rows.push(Array.from(tr.querySelectorAll('td')).map(td => td.innerText.trim()));
    });

    const ws = XLSX.utils.aoa_to_sheet(rows);
    // Lebar kolom otomatis sederhana
    const range = XLSX.utils.decode_range(ws['!ref']);
    const cols = [];
    for (let c = range.s.c; c <= range.e.c; c++) {
        let maxLen = 8;
        for (let r = range.s.r; r <= range.e.r; r++) {
            const cell = ws[XLSX.utils.encode_cell({ r, c })];
            if (cell && cell.v != null) {
                const len = String(cell.v).length;
                if (len > maxLen) maxLen = len;
            }
        }
        cols.push({ wch: maxLen + 2 });
    }
    ws['!cols'] = cols;

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Rekap');
    const className = '<?= esc($classLabel) ?>' || 'Kelas';
    const ay = '<?= esc($academicYearDisplay) ?>' || 'AY';
    XLSX.writeFile(wb, `Rekap_Nilai_${className}_${ay}`.replace(/\s+/g, '_') + '.xlsx');
}
</script>

<?= $this->endSection() ?>
