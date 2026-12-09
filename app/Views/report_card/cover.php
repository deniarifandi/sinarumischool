<?php
$studentName = function_exists('mb_strtoupper')
    ? mb_strtoupper($student['name'] ?? '-', 'UTF-8')
    : strtoupper($student['name'] ?? '-');
$registeredNumber = $student['student_code'] ?? '-';
$nisn = $student['student_id_old'] ?? '-';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Report Cover - <?= esc($student['name'] ?? '') ?></title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #172033;
            font-family: Arial, Helvetica, sans-serif;
            background: #eef2f7;
        }
        .toolbar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            padding: 14px 20px;
        }
        .toolbar button {
            border: 0;
            border-radius: 7px;
            padding: 10px 16px;
            color: #fff;
            background: #2563eb;
            font-weight: 700;
            cursor: pointer;
        }
        .toolbar a {
            display: inline-flex;
            align-items: center;
            padding: 10px 16px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            color: #334155;
            background: #fff;
            font-weight: 700;
            text-decoration: none;
        }
        .cover {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 24px;
            padding: 8mm 10mm 6mm;
            background: #fff;
            text-align: center;
        }
        .top-logos {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 28mm;
        }
        .top-logo { max-width: 38mm; max-height: 28mm; object-fit: contain; }
        .logo-divider { width: 100%; margin-top: 2mm; }
        .logo-divider .thin { border-top: 0.4pt solid #1e293b; }
        .logo-divider .thick { margin-top: 1.2mm; border-top: 2pt solid #1e293b; }
        .cover-title {
            margin-top: 8mm;
            color: #15345b;
            font-family: "Times New Roman", serif;
            font-size: 25pt;
            font-weight: 900;
            letter-spacing: 2px;
        }
        .mli-logo { width: 75mm; height: 75mm; margin-top: 5mm; object-fit: contain; }
        .student-block { width: 100%; margin-top: 18mm; text-align: center; }
        .field-label { margin: 3mm 0 1mm; font-size: 12pt; font-weight: 700; }
        .student-name {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 18mm;
            padding: 2mm 4mm;
            border: 1px solid #334155;
            color: #111827;
            font-family: "Times New Roman", serif;
            font-size: 19pt;
            font-weight: 700;
            text-align: center;
        }
        .number-info {
            width: fit-content;
            margin: 4mm auto 0;
            font-size: 12pt;
            line-height: 1.5;
            text-align: left;
        }
        .number-info table { border-collapse: collapse; }
        .number-info td { padding: 0 2mm; vertical-align: top; }
        .number-info td:first-child { min-width: 43mm; }
        .number-info td:nth-child(2) { width: 5mm; text-align: center; }
        .school-footer {
            width: 100%;
            margin-top: auto;
            padding-top: 5mm;
            text-align: center;
            font-family: "Times New Roman", serif;
        }
        .school-footer table { width: 100%; border-collapse: collapse; font-size: 11pt; text-align: center; }
        .school-footer td { padding: 0.6mm 0; vertical-align: top; text-align: center; }
        .school-footer .school-island { font-size: 20pt; font-weight: 700; text-transform: uppercase; }
        .school-footer .school-primary { font-size: 14pt; font-weight: 700; text-transform: uppercase; }
        .school-footer .school-district { font-size: 12pt; font-weight: 700; text-transform: uppercase; }
        .school-footer .school-divider { border-top: 1px solid #334155; }
        .footer-npsn { white-space: nowrap; }
        @media screen and (max-width: 800px) {
            .cover { width: 100%; min-height: 100vh; padding: 24px; }
            .top-logo { max-width: 30%; max-height: 90px; }
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .cover { width: 210mm; min-height: 297mm; margin: 0; padding: 8mm 10mm 6mm; page-break-after: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="<?= esc(base_url('report-card/class/' . (int) $class['id']), 'attr') ?>">&#8592; Back</a>
        <button type="button" onclick="window.print()">Print Cover</button>
    </div>
    <main class="cover">
        <div class="top-logos">
            <img class="top-logo" src="<?= esc(base_url('logokurmer.png'), 'attr') ?>" alt="Kurikulum Merdeka logo">
            <img class="top-logo" src="<?= esc(base_url('cambridgenew.jpeg'), 'attr') ?>" alt="Cambridge logo">
        </div>
        <div class="logo-divider" aria-hidden="true">
            <div class="thin"></div>
            <div class="thick"></div>
        </div>
        <div class="cover-title">PROGRESS REPORT</div>
        <img class="mli-logo" src="<?= esc(base_url('logo mli.png'), 'attr') ?>" alt="My Little Island logo">
        <br>
        <section class="student-block">
            <div class="field-label">Student's Name:</div>
            <div class="student-name"><?= esc($studentName) ?></div>
            <br><br>
            <div class="number-info">
                <table>
                    <tr>
                        <td><strong>Registered Number</strong></td>
                        <td>:</td>
                        <td><?= esc((string) $registeredNumber) ?></td>
                    </tr>
                    <tr>
                        <td><strong>NISN</strong></td>
                        <td>:</td>
                        <td><?= esc((string) $nisn) ?></td>
                    </tr>
                </table>
            </div>
        </section>

        <footer class="school-footer">
            <table>
                <tr><td class="school-island">MY LITTLE ISLAND</td></tr>
                <tr><td class="school-primary">PRIMARY SCHOOL</td></tr>
                <tr><td>NSS : 102056105098 <span class="footer-npsn">&nbsp;&nbsp;|&nbsp;&nbsp; NPSN : 20540190</span></td></tr>
                <tr><td>Jl. Raya Lembah Dieng No. 7 &nbsp; Telp. (0341) 571886</td></tr>
                <tr><td class="school-district">KECAMATAN SUKUN – MALANG</td></tr>
            </table>
        </footer>
    </main>
    <?= $this->include('report_card/student_identity') ?>
</body>
</html>
