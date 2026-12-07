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
    /* Hidden-names mode: empty, non-selectable name cells */
    #rekapTableWrap.table-names-hidden th:nth-child(2),
    #rekapTableWrap.table-names-hidden td:nth-child(2) {
        position: sticky;
        left: 50px;
        width: 0 !important;
        min-width: 0 !important;
        max-width: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        overflow: hidden;
        color: transparent !important;
        background: transparent !important;
        text-shadow: none !important;
        font-size: 0;
    }
    #rekapTableWrap.table-names-hidden thead th:nth-child(2) {
        left: 0;
        background: #edf1f5;
    }
    #rekapTableWrap.table-names-hidden tbody tr:hover td:nth-child(2) {
        background: transparent !important;
    }
</style>

<div id="rekapContent" class="container-fluid px-0 py-3">

    <!-- TOOLBAR: sits above the title/header so it is always the first thing on screen -->
    <div class="d-flex gap-2 mb-3 no-print">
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
                <div class="text-uppercase fw-bold mb-1" style="font-size:1.4rem; letter-spacing:.5px;">
                    Rekapitulasi Nilai Akhir Semester 1
                </div>
                <div class="fw-semibold">
                    KELAS <?= esc($classLabel) ?> (<?= esc($academicYearDisplay) ?>)
                </div>
                <div class="text-secondary small">
                    <?= esc($schoolName) ?>
                </div>
            </div>

        </div>
    </div>

    <?php if (empty($students)): ?>
        <div class="alert alert-info">Tidak ada data siswa untuk kelas ini.</div>
    <?php else: ?>

    <div id="rekapTableWrap" class="table-responsive" style="max-height:75vh; overflow:auto;">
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
                            <td class="text-center">
                                <?= $score === null ? '-' : esc((string) (int) round($score)) ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="text-center fw-bold" style="background:#eff6ff;">
                            <?= $row['overall'] === null ? '-' : esc((string) (int) round($row['overall'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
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
// Hide/show the student-name column. The IDs are kept in the DOM (screenshots /
// records), only the visible cell is collapsed, so Excel export still has names.
function toggleRekapNames() {
    const wrap = document.getElementById('rekapTableWrap');
    const btn  = document.getElementById('btnToggleNames');
    if (!wrap || !btn) { return; }

    const hidden = wrap.classList.toggle('table-names-hidden');
    btn.innerHTML = hidden
        ? '<i class="bi bi-eye me-1"></i> Tampilkan Nama'
        : '<i class="bi bi-eye-slash me-1"></i> Sembunyikan Nama';
    // Filled red while hiding, white with red border while showing.
    btn.style.background = hidden ? '#c62828' : '#ffffff';
    btn.style.color = hidden ? '#ffffff' : '#c62828';
    btn.style.borderColor = '#c62828';
}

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