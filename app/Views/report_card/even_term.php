<?php
// =========================================================
// BASIC DATA
// =========================================================

$studentName = function_exists('mb_strtoupper')
    ? mb_strtoupper($student['name'] ?? '-', 'UTF-8')
    : strtoupper($student['name'] ?? '-');
$className   = $class['class_name'] ?? '-';

$academicYearName = $academicYear['name'] ?? '-';
$termName         = $term['name'] ?? '-';
$semesterName     = $semester['name'] ?? '';
$semesterNumber   = $semester['number'] ?? '';
$semesterLabel    = ($semesterNumber == 1) ? 'Semester 1'
                    : (($semesterNumber == 2) ? 'Semester 2' : $semesterName);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Academic Progress - <?= esc($student['name'] ?? '') ?></title>

    <style>
        @page {
            size: A4;
            margin: 20px;
        }

        @media print {
            .no-print {
                display: none !important;
            }
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            width: 100%;
            margin: 0;
            padding: 0;
            color: #000;
            font-size: 12px;
        }

        table {
            border-collapse: collapse;
        }

        .borderless,
        .borderless td,
        .borderless th {
            border: 0 !important;
        }

        .main-table,
        .main-table th,
        .main-table td {
            border: 1px solid #000;
        }

        .main-table th,
        .main-table td {
            padding: 5px 6px;
            text-align: center;
        }

        .main-table td.subject-cell {
            text-align: left;
        }

        .student-info-table {
            width: 100%;
            table-layout: fixed;
            margin: 12px 0 18px;
            border: 0;
        }

        .student-info-table col.info-label-col { width: 18%; }
        .student-info-table col.info-separator-col { width: 2%; }
        .student-info-table col.info-value-col { width: 30%; }

        .student-info-table td {
            border: 0;
            padding: 3px 7px;
            text-align: left;
            vertical-align: middle;
        }

        .student-info-table .info-label {
            font-weight: bold;
            white-space: normal;
        }

        .student-info-table .info-value {
            overflow-wrap: anywhere;
        }

        .student-info-table .info-separator {
            width: 2%;
            text-align: center;
            font-weight: bold;
        }

        .student-info-table .info-translation {
            font-size: 10px;
            font-style: italic;
        }

        h2, h3 {
            margin: 0;
            padding: 0;
        }

        .center {
            text-align: center;
        }

        .print-button {
            position: fixed;
            top: 15px;
            right: 15px;
            padding: 10px 18px;
            background: #222;
            color: white;
            border: 0;
            border-radius: 5px;
            cursor: pointer;
            z-index: 1000;
        }

        .proficiency-page {
            page-break-before: always;
            break-before: page;
        }

        @media print {
            .proficiency-page {
                page-break-before: always !important;
                break-before: page !important;
                display: block !important;
            }
        }
    </style>
</head>
<body>

<?php $printPart = $printPart ?? 'all'; ?>
<?php if ($printPart === 'nilai'): ?>
<style>
    .holistic-attachment { display: none !important; }
</style>
<?php elseif ($printPart === 'holistic'): ?>
<style>
    .report-main { display: none !important; }
    .holistic-attachment { page-break-before: auto !important; }
    .holistic-attachment > br { display: none; }
</style>
<?php endif; ?>

<div class="no-print" style="position:fixed; top:20px; right:20px; z-index:1000; display:flex; gap:8px; flex-wrap:wrap;">
    <?php if ($printPart === 'all'): ?>
        <a href="<?= esc(current_url() . '?' . http_build_query(array_merge($_GET ?? [], ['part' => 'nilai'])), 'attr') ?>" style="padding:10px 16px; background:#1d4ed8; color:#fff; border-radius:6px; text-decoration:none; font-size:13px; font-weight:600;">Print Raport Nilai</a>
        <a href="<?= esc(current_url() . '?' . http_build_query(array_merge($_GET ?? [], ['part' => 'holistic'])), 'attr') ?>" style="padding:10px 16px; background:#059669; color:#fff; border-radius:6px; text-decoration:none; font-size:13px; font-weight:600;">Print Lampiran (Holistic)</a>
    <?php endif; ?>
    <button class="print-button" style="position:static;" onclick="window.print()">
        <?= $printPart === 'holistic' ? 'Print Lampiran' : ($printPart === 'nilai' ? 'Print Raport Nilai' : 'Print Report') ?>
    </button>
</div>

<!-- ========================================================= -->
<!-- HEADER -->
<!-- ========================================================= -->

<div class="report-main">
<table class="borderless" style="width:100%;">
    <tr>
        <td style="width:18%; vertical-align:middle; text-align:left; border:0;">
            <img
                src="<?= base_url('logo mli.png') ?>"
                style="max-width:110px;"
                alt="Logo"
            >
        </td>
        <td style="vertical-align:middle; text-align:left; border:0;">
            <div style="font-size:20px; font-weight:bold; letter-spacing:1px;">
                MY LITTLE ISLAND PRIMARY SCHOOL
            </div>
            <div style="font-size:12px;">
                NSS &nbsp;:&nbsp; 102056105098 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; NPSN &nbsp;:&nbsp; 20540190
            </div>
            <div style="font-size:12px;">
                Jl. Raya Lembah Dieng No. 7 &nbsp;&nbsp;&nbsp; Telp. (0341) 571886
            </div>
            <div style="font-size:12px;">
                Email : mli_plus@yahoo.com
            </div>
            <div style="font-size:12px;">
                KECAMATAN SUKUN - MALANG
            </div>
        </td>
    </tr>
</table>

<div style="border-bottom:3px solid #000; margin:8px 0 18px 0;"></div>

<table class="student-info-table">
    <colgroup>
        <col class="info-label-col">
        <col class="info-separator-col">
        <col class="info-value-col">
        <col class="info-label-col">
        <col class="info-separator-col">
        <col class="info-value-col">
    </colgroup>
    <tr>
        <td class="info-label">Student's Name</td>
        <td class="info-separator">:</td>
        <td class="info-value"><strong><?= esc($studentName) ?></strong></td>
        <td class="info-label">Semester</td>
        <td class="info-separator">:</td>
        <td class="info-value"><strong><?= esc($semesterLabel) ?></strong></td>
    </tr>
    <tr>
        <td class="info-label info-translation">Nama Siswa</td>
        <td class="info-separator info-translation">:</td>
        <td class="info-value info-translation"><?= esc($studentName) ?></td>
        <td class="info-label info-translation">Semester</td>
        <td class="info-separator info-translation">:</td>
        <td class="info-value info-translation"><?= esc($semesterLabel) ?></td>
    </tr>
    <tr>
        <td class="info-label">Class</td>
        <td class="info-separator">:</td>
        <td class="info-value"><strong><?= esc($className) ?></strong></td>
        <td class="info-label">Academic Year</td>
        <td class="info-separator">:</td>
        <td class="info-value"><strong><?= esc($academicYearName) ?></strong></td>
    </tr>
    <tr>
        <td class="info-label info-translation">Kelas</td>
        <td class="info-separator info-translation">:</td>
        <td class="info-value info-translation"><?= esc($className) ?></td>
        <td class="info-label info-translation">Tahun Ajaran</td>
        <td class="info-separator info-translation">:</td>
        <td class="info-value info-translation"><?= esc($academicYearName) ?></td>
    </tr>
</table>

<p style="margin-top:18px; font-size:15px;">
    <span style="font-weight:bold;">A. ACADEMIC PROGRESS</span>
    <br><span style="font-size:12px; font-style:italic;">Kemajuan Akademik</span>
</p>

<!-- ========================================================= -->
<!-- ACADEMIC PROGRESS TABLE -->
<!-- ========================================================= -->

<table class="main-table" style="width:100%;">

    <thead>
        <tr>
            <th rowspan="2" style="width:6%;">
            No<br><span style="font-size:10px; font-style:italic; font-weight:normal;">Nomor</span>
        </th>
            <th rowspan="2" style="width:34%;">
                <span style="font-weight:bold;">Subject</span>
                <br><span style="font-size:10px; font-style:italic; font-weight:normal;">Mata Pelajaran</span>
            </th>
            <th rowspan="2" style="width:12%;">
                <span style="font-weight:bold;">Score</span>
                <br><span style="font-size:10px; font-style:italic; font-weight:normal;">Nilai</span>
            </th>
            <th rowspan="2" style="width:10%;">
                <span style="font-weight:bold;">Grade</span>
                <br><span style="font-size:10px; font-style:italic; font-weight:normal;">Predikat</span>
            </th>
            <th colspan="4">
                <span style="font-weight:bold;">Number of same-class students achieving the scores</span>
                <br><span style="font-size:10px; font-style:italic; font-weight:normal;">Jumlah siswa dalam kelas yang mencapai nilai:</span>
            </th>
        </tr>
        <tr>
            <th style="width:9%;">A</th>
            <th style="width:9%;">B</th>
            <th style="width:9%;">C</th>
            <th style="width:9%;">D</th>
        </tr>
    </thead>

    <tbody>
        <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $index => $row): ?>
            <tr>
                <td><?= $index + 1 ?></td>
                <td class="subject-cell">
                    <span style="font-weight:bold;"><?= esc($row['subject']) ?></span>
                    <?php if (!empty($row['translate'])): ?>
                        <br><span style="font-size:10px; font-style:italic;"><?= esc($row['translate']) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?= $row['score'] !== null ? esc(number_format($row['score'])) : '-' ?>
                </td>
                <td><?= esc($row['grade'] ?? '-') ?></td>
                <td><?= (int) $row['distribution']['A'] ?: '-' ?></td>
                <td><?= (int) $row['distribution']['B'] ?: '-' ?></td>
                <td><?= (int) $row['distribution']['C'] ?: '-' ?></td>
                <td><?= (int) $row['distribution']['D'] ?: '-' ?></td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="8">No academic data available for this term.</td>
            </tr>
        <?php endif; ?>
    </tbody>

</table>

<p style="margin-top:16px; font-size:11px;">
    Grade: A (91-100) &nbsp;|&nbsp; B (83-90) &nbsp;|&nbsp; C (75-82) &nbsp;|&nbsp; D (&lt;75)
</p>

<p style="margin-top:0; padding-top:0; font-size:15px; font-weight:bold; break-before: page; page-break-before: always;">
    LEVEL OF PROFICIENCY / <span style="font-style:italic;">TINGKAT PENGUASAAN</span>
</p>

    <!-- ========================================================= -->
    <!-- PROFICIENCY TABLE -->
    <!-- ========================================================= -->

    <?php
    $proficiencies = [
        [
            'level_en' => 'Outstanding',
            'level_id' => 'luar biasa',
            'grade'    => 'A (91 - 100)',
            'desc_en'  => 'Student consistently shows exceeding performance in meeting the achievement-standards for the grade level. He/she, with relative ease, is able to grasp, applies, generalize, and extend all or most of the learning key-concepts, processes, and skills in an ongoing and independent manner.',
            'desc_id'  => 'Siswa secara konsisten menunjukkan kinerja yang unggul dalam memenuhi standar capaian materi sesuai tingkatannya. Siswa tidak mengalami kesulitan memahami, menerapkan, menyimpulkan dan menjabarkan semua atau sebagian besar konsep dasar, proses dan ketrampilan pembelajaran secara mandiri dan berkelanjutan.',
        ],
        [
            'level_en' => 'High',
            'level_id' => 'memuaskan',
            'grade'    => 'B (83 - 90)',
            'desc_en'  => 'Student consistently shows proper performance in meeting the achievement-standards for the grade level. He/she, with relative ease, is able to grasp, applies, generalize, and extend many or most of the learning key-concepts, processes, and skills in an ongoing and effective manner.',
            'desc_id'  => 'Siswa secara konsisten menunjukkan kinerja yang layak dalam memenuhi standar capaian materi sesuai tingkatannya. Siswa tidak mengalami kesulitan memahami, menerapkan, menyimpulkan dan menjabarkan banyak atau sebagian besar konsep dasar, proses dan ketrampilan pembelajaran secara efektif dan berkelanjutan.',
        ],
        [
            'level_en' => 'Good',
            'level_id' => 'baik',
            'grade'    => 'C (75 - 82)',
            'desc_en'  => 'Student shows necessary performance in meeting the achievement-standards for the grade level. He/she begins to grasp, applies, generalize, and extend some of the learning key-concepts, processes, and skills, but in somewhat inconsistent and less effective manner.',
            'desc_id'  => 'Siswa menunjukkan kinerja yang dibutuhkan untuk memenuhi standar capaian materi sesuai tingkatannya. Siswa mulai mampu memahami, menerapkan, menyimpulkan dan menjabarkan sebagian konsep dasar, proses dan ketrampilan pembelajaran namun secara kurang konsisten dan efektif.',
        ],
        [
            'level_en' => 'Aspiring',
            'level_id' => 'berupaya',
            'grade'    => 'D (<75)',
            'desc_en'  => 'Student shows considerable lacks of performance in meeting the achievement-standards for the grade level. He/she either demonstrates much difficulty or needs more than the given time to grasp, applies, generalize, and extend the learning key-concepts, processes, and skills, all the while also requiring frequent supports and cares.',
            'desc_id'  => 'Siswa belum atau kurang menunjukkan kinerja yang dibutuhkan untuk memenuhi standar capaian materi sesuai tingkatannya. Siswa sering mengalami kesulitan dan/atau memerlukan lebih banyak waktu dari yang ditetapkan untuk memahami, menerapkan, menyimpulkan dan menjabarkan konsep dasar, proses dan ketrampilan pembelajaran, serta masih memerlukan banyak bimbingan dan perhatian.',
        ],
    ];
    ?>

    <table class="main-table" style="width:100%;">
        <thead>
            <tr>
                <th style="width:13%;">
                    <span style="font-weight:bold;">Level of Proficiency</span><br>
                    <span style="font-style:italic; font-weight:normal;">Tingkat Penguasaan</span>
                </th>
                <th style="width:12%;">
                    <span style="font-weight:bold;">Conversion Grades</span><br>
                    <span style="font-style:italic; font-weight:normal;">Konversi nilai</span>
                </th>
                <th style="width:37%;">Description</th>
                <th style="width:38%; font-style:italic; font-weight:normal;">Uraian Penugasan</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($proficiencies as $p): ?>
            <tr>
                <td>
                    <span style="font-weight:bold;"><?= esc($p['level_en']) ?></span><br>
                    <span style="font-size:10px; font-style:italic; font-weight:normal;"><?= esc($p['level_id']) ?></span>
                </td>
                <td><?= esc($p['grade']) ?></td>
                <td style="text-align:left; font-size:11px;"><span style="font-weight:bold;"><?= esc($p['desc_en']) ?></span></td>
                <td style="text-align:left; font-size:11px;"><span style="font-style:italic; font-weight:normal;"><?= esc($p['desc_id']) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- ========================================================= -->
    <!-- EXTRACURRICULAR (PAGE 2) -->
    <!-- ========================================================= -->

    <div style="page-break-before: always;">

        <br><br><br>

        <p style="margin-top:18px; font-size:15px;">
            <span style="font-weight:bold;">B. EXTRACURRICULAR</span>
            <br><span style="font-size:12px; font-style:italic;">Ekstrakurikuler</span>
        </p>

        <table class="main-table" style="width:100%;">
            <thead>
                <tr>
                    <th style="width:6%;">No</th>
                    <th style="width:34%;">Extracurricular</th>
                    <th style="width:12%;">Grade</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($extracurricularRows)): ?>
                    <?php foreach ($extracurricularRows as $index => $ex): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td style="text-align:left;"><?= esc($ex['name']) ?></td>
                            <td><?= esc($ex['grade'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td>-</td>
                        <td style="text-align:left;">-</td>
                        <td>-</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <p style="margin-top:22px; font-size:15px;">
            <span style="font-weight:bold;">C. ATTENDANCE</span>
            <br><span style="font-size:12px; font-style:italic;">Kehadiran</span>
        </p>

        <?php
        $sickness     = (int) ($attendance['sickness'] ?? 0);
        $authorized   = (int) ($attendance['authorized'] ?? 0);
        $unauthorized = (int) ($attendance['unauthorized'] ?? 0);
        $totalAbsence = $sickness + $authorized + $unauthorized;
        $formatAbsenceDays = static function (int $days): string {
            if ($days === 0) {
                return '-';
            }
            return $days . ' day' . ($days === 1 ? '' : 's');
        };
        ?>

        <table class="main-table" style="width:100%;">
            <tbody>
                <tr>
                    <td style="text-align:left;">
                        <span style="font-weight:bold;">Sickness absence</span>
                        <br><span style="font-size:10px; font-style:italic; font-weight:normal;">Sakit</span>
                    </td>
                    <td style="width:20%;"><?= esc($formatAbsenceDays($sickness)) ?></td>
                </tr>
                <tr>
                    <td style="text-align:left;">
                        <span style="font-weight:bold;">Authorized absence</span>
                        <br><span style="font-size:10px; font-style:italic; font-weight:normal;">Izin</span>
                    </td>
                    <td><?= esc($formatAbsenceDays($authorized)) ?></td>
                </tr>
                <tr>
                    <td style="text-align:left;">
                        <span style="font-weight:bold;">Unauthorized absence</span>
                        <br><span style="font-size:10px; font-style:italic; font-weight:normal;">Tanpa Keterangan</span>
                    </td>
                    <td><?= esc($formatAbsenceDays($unauthorized)) ?></td>
                </tr>
                <tr>
                    <td style="text-align:left; font-weight:bold;">
                        Total absence
                        <br><span style="font-size:10px; font-style:italic; font-weight:normal;">Jumlah Ketidakhadiran</span>
                    </td>
                    <td style="font-weight:bold;"><?= esc($formatAbsenceDays($totalAbsence)) ?></td>
                </tr>
            </tbody>
        </table>

        <p style="margin-top:22px; font-size:15px;">
            <span style="font-weight:bold;">D. TEACHER'S NOTE</span>
            <br><span style="font-size:12px; font-style:italic;">Catatan Guru</span>
        </p>

        <table class="main-table" style="width:100%;">
            <tbody>
                <tr>
                    <td style="text-align:left; vertical-align:top; min-height:80px;">
                        <?php if (trim((string) ($teacherNoteEn ?? '')) !== ''): ?>
                            <span style="font-weight:bold;"><?= nl2br(esc($teacherNoteEn)) ?></span>
                        <?php endif; ?>
                        <?php if (trim((string) ($teacherNoteEn ?? '')) !== '' && trim((string) ($teacherNote ?? '')) !== ''): ?>
                            <br><br>
                        <?php endif; ?>
                        <?php if (trim((string) ($teacherNote ?? '')) !== ''): ?>
                            <span style="font-style:italic; font-weight:normal;"><?= nl2br(esc($teacherNote)) ?></span>
                        <?php elseif (trim((string) ($teacherNoteEn ?? '')) === ''): ?>
                            <span style="color:#888;">Tidak ada catatan guru untuk term ini.</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <?php
        // Report date = terms.report_date (set on /academic-year/{id}); fallback: today
        if (!empty($term['report_date'])) {
            $rdTime = strtotime($term['report_date']);
            $d = (int) date('j', $rdTime);
            $m = (int) date('n', $rdTime);
            $y = date('Y', $rdTime);
        } else {
            $d = (int) date('d');
            $m = (int) date('m');
            $y = date('Y');
        }
        $idMonths = ['', 'January','February','March','April','May','June','July','August','September','October','November','December'];
        $fulldate = $d . ' ' . ($idMonths[$m] ?? '') . ' ' . $y;
        $teacherName = $teacher['name'] ?? '';
        $principalName = $principal['name'] ?? '-';
        ?>
        <!-- SIGNATURES -->
        <table class="main-table" style="width:100%; margin-top:38px; table-layout:fixed;">
            <tbody>
                <tr>
                    <!-- LEFT: Class teacher -->
                    <td style="width:33%; text-align:center; vertical-align:top;">
                        <div style="text-align:center;">Malang, <?= esc($fulldate) ?></div>
                        <div style="text-align:center; margin-top:4px; font-weight:bold;">Class Teacher</div>
                        <div style="height:56px;"></div>
                        <br>
                        <div style="text-align:center;"><?= esc($teacherName) ?></div>
                    </td>
                    <!-- CENTER: Principal -->
                    <td style="width:34%; text-align:center; vertical-align:top;">
                        <br>
                        <div style="text-align:center; margin-top:4px; font-weight:bold;">Principal</div>
                        <div style="height:70px;"></div>
                        <div style="text-align:center;"><?= esc($principalName) ?></div>
                    </td>
                    <!-- RIGHT: Parents -->
                    <td style="width:33%; text-align:center; vertical-align:top;">
                        <br>
                        <div style="text-align:center; margin-top:4px; font-weight:bold;">Parents</div>
                        <div style="height:56px;"></div>
                        <div style="text-align:center;">&nbsp;</div>
                        <div style="text-align:center; border-bottom:1px solid #000; display:inline-block; width:140px; min-height:1.4em;">&nbsp;</div>
                    </td>
                </tr>
            </tbody>
        </table>

    </div>
</div>

<?php if (($printPart ?? 'all') !== 'nilai' && !empty($holisticSections)): ?>
<!-- ========================================================= -->
<!-- HOLISTIC PROGRESS REPORT (objective based) -->
<!-- ========================================================= -->
<div class="holistic-attachment" style="page-break-before: always;">
    <br><br><br>

    <table class="borderless" style="width:100%;">
        <tr>
            <td style="width:18%; vertical-align:middle; text-align:left; border:0;">
                <img
                    src="<?= base_url('logo mli.png') ?>"
                    style="max-width:110px;"
                    alt="Logo"
                >
            </td>
            <td style="vertical-align:middle; text-align:left; border:0;">
                <div style="font-size:20px; font-weight:bold; letter-spacing:1px;">
                    MY LITTLE ISLAND PRIMARY SCHOOL
                </div>
                <div style="font-size:12px;">
                    NSS &nbsp;:&nbsp; 102056105098 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; NPSN &nbsp;:&nbsp; 20540190
                </div>
                <div style="font-size:12px;">
                    Jl. Raya Lembah Dieng No. 7 &nbsp;&nbsp;&nbsp; Telp. (0341) 571886
                </div>
                <div style="font-size:12px;">
                    Email : mli_plus@yahoo.com
                </div>
                <div style="font-size:12px;">
                    KECAMATAN SUKUN - MALANG
                </div>
            </td>
        </tr>
    </table>

    <div style="border-bottom:3px solid #000; margin:8px 0 18px 0;"></div>

    <h2 class="center">Holistic Progress Report</h2>

    <table class="borderless" style="width:100%; margin-top:18px; margin-bottom:20px;">
        <tr>
            <td style="width:20%;">Student's Name</td>
            <td style="width:50%;">: <?= esc($studentName) ?></td>
            <td style="width:30%;"><?= esc($semesterLabel) ?> AY <?= esc($academicYearName) ?></td>
        </tr>
        <tr>
            <td>Class</td>
            <td>: <?= esc($className) ?></td>
            <td>Term : <?= esc($term['number'] ?? '') ?></td>
        </tr>
    </table>

    <?php foreach ($holisticSections as $section): ?>
    <table class="main-table" style="width:100%; margin-top:5px; margin-bottom:20px; page-break-inside:avoid; break-inside:avoid;">
        <thead>
            <tr>
                <th colspan="1" style="text-align:left;">SUBJECT</th>
                <th colspan="4" style="text-align:center;">Formative Assessment</th>
            </tr>
            <tr>
                <th colspan="5" style="text-align:left;"><?= esc(strtoupper($section['subject'])) ?></th>
            </tr>
            <tr>
                <th style="text-align:left;">Learning Outcome</th>
                <th style="width:8%;">A</th>
                <th style="width:8%;">B</th>
                <th style="width:8%;">C</th>
                <th style="width:8%;">D</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($section['objectives'] as $objective): ?>
            <tr>
                <td style="text-align:left;"><?= esc($objective['name']) ?></td>
                <td class="center"><?= $objective['grade'] === 'A' ? '✓' : '' ?></td>
                <td class="center"><?= $objective['grade'] === 'B' ? '✓' : '' ?></td>
                <td class="center"><?= $objective['grade'] === 'C' ? '✓' : '' ?></td>
                <td class="center"><?= $objective['grade'] === 'D' ? '✓' : '' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>

        <tfoot>
            <tr>
                <td colspan="5" style="font-size:0.85em; padding:8px; background-color:#f9f9f9; text-align:left;">
                    <strong>Formative Assessment Conversion Grades:</strong> &nbsp;
                    A (91-100) &nbsp;|&nbsp; B (83-90) &nbsp;|&nbsp; C (75-82) &nbsp;|&nbsp; D (&lt;75)
                </td>
            </tr>
        </tfoot>
    </table>
    <?php endforeach; ?>
</div>
</div>
<?php endif; ?>

</body>
</html>
