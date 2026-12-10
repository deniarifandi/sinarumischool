<?php
$identityStudentName = $student['name'] ?? '-';
$identityBirthPlace = trim((string) ($student['birth_place'] ?? ''));
$identityBirthDate = '';
if (!empty($student['birthdate']) && strtotime($student['birthdate'])) {
    $identityBirthDate = date('j F Y', strtotime($student['birthdate']));
}
$identityBirth = trim($identityBirthPlace . ($identityBirthPlace && $identityBirthDate ? ', ' : '') . $identityBirthDate) ?: '-';
$identityAddress = trim((string) ($student['address'] ?? ''));
if ($identityAddress === '') {
    $identityAddress = '-';
}
$identityGender = strtoupper(trim((string) ($student['gender'] ?? '')));
$identityGenderEn = ['L' => 'Male', 'P' => 'Female'][$identityGender] ?? '-';
$identityGenderId = ['L' => 'Laki-laki', 'P' => 'Perempuan'][$identityGender] ?? '-';
$identityReligion = strtolower(trim((string) ($student['murid_agama'] ?? '')));
$identityReligionLabels = [
    'islam' => ['Islam', 'Islam'],
    'christian' => ['Christianity', 'Kristen'],
    'kristen' => ['Christianity', 'Kristen'],
    'catholic' => ['Catholicism', 'Katolik'],
    'katolik' => ['Catholicism', 'Katolik'],
    'buddha' => ['Buddhism', 'Buddha'],
    'budha' => ['Buddhism', 'Buddha'],
    'buddhist' => ['Buddhism', 'Buddha'],
    'hindu' => ['Hinduism', 'Hindu'],
    'konghucu' => ['Confucianism', 'Konghucu'],
];
[$identityReligionEn, $identityReligionId] = $identityReligionLabels[$identityReligion] ?? ['-', '-'];
$identityPhoto = trim((string) ($student['photo'] ?? ''));
$identityPhotoUrl = $identityPhoto === ''
    ? ''
    : (filter_var($identityPhoto, FILTER_VALIDATE_URL) ? $identityPhoto : base_url(ltrim($identityPhoto, '/')));
$identityRows = [
    ["Student's Name", 'Nama siswa', $identityStudentName, ''],
    ["Student's Registration Number", 'Nomor Induk Siswa', $student['student_code'] ?? '-', ''],
    ['NISN', 'Nomor Induk Siswa Nasional', $student['nisn'] ?? '-', ''],
    ['Place & Date of Birth', 'Tempat & Tanggal Lahir', $identityBirth, ''],
    ['Gender', 'Jenis Kelamin', $identityGenderEn, $identityGenderId],
    ['Religion', 'Agama', $identityReligionEn, $identityReligionId],
    ['Previous Educational Level', 'Tingkat Pendidikan Sebelumnya', $student['previous_education_level'] ?? '-', ''],
    ['Address', 'Alamat', $identityAddress, ''],
    ["Parents' Name", 'Nama Orang Tua', '', ''],
    ['a. Father', 'Ayah', $student['father_name'] ?? '-', ''],
    ['b. Mother', 'Ibu', $student['mother_name'] ?? '-', ''],
    ["Parents' Occupation", 'Pekerjaan Orang Tua', '', ''],
    ['a. Father', 'Ayah', $student['father_occupation'] ?? '-', $student['father_occupation_id'] ?? '-'],
    ['b. Mother', 'Ibu', $student['mother_occupation'] ?? '-', $student['mother_occupation_id'] ?? '-'],
    ['Address', 'Alamat Instansi', '-', ''],
];
?>
<section class="student-identity-page" style="page-break-before:always; break-before:page; width:210mm; min-height:297mm; padding:9mm 30mm 10mm; color:#000; font-family:'Times New Roman',serif; display:flex; flex-direction:column;">
    <style>
        .identity-title { width:100%; border-collapse:collapse; margin-bottom:4mm; }
        .identity-title th { padding:2mm 1mm; text-align:center; font-size:15pt; border-bottom:1px solid #000; }
        .identity-title .identity-title-id { font-size:10pt; font-style:italic; font-weight:normal; border-bottom:0; padding-top:1mm; }
        .identity-content { width:100%; }
        .identity-table { width:100%; border-collapse:collapse; table-layout:fixed; font-size:10.5pt; }
        .identity-table col.identity-number { width:6%; }
        .identity-table col.identity-label { width:35%; }
        .identity-table col.identity-colon { width:3%; }
        .identity-table col.identity-value { width:56%; }
        .identity-table td { padding:0.8mm 1mm; vertical-align:top; line-height:1.16; }
        .identity-table .identity-number-cell { text-align:right; padding-right:2mm; }
        .identity-table .identity-label-cell { font-weight:bold; }
        .identity-table .identity-colon-cell { text-align:center; }
        .identity-table .identity-translation td { padding-top:0; padding-bottom:2.5mm; font-size:9pt; font-style:italic; border-bottom:0; }
        .identity-table .identity-section td { padding-top:2mm; border-bottom:0; }
        .identity-table .identity-address-value { white-space:pre-wrap; overflow-wrap:anywhere; min-height:8mm; }
        .identity-bottom { display:flex; justify-content:space-between; align-items:flex-end; margin-top:0; padding-top:2mm; }
        .identity-photo { width:35mm; height:46mm; border:1px solid #777; display:flex; align-items:center; justify-content:center; overflow:hidden; }
        .identity-photo img { width:100%; height:100%; object-fit:cover; }
        .identity-signature { width:48%; text-align:center; font-size:10pt; }
        .identity-signature-name { margin-top:27mm; font-weight:bold; }
        @media print {
            .student-identity-page { page-break-before:always !important; break-before:page !important; }
            .identity-table tr, .identity-bottom, .identity-photo, .identity-signature { break-inside:avoid; page-break-inside:avoid; }
        }
    </style>
    <br><br>
    <table class="identity-title">
        <tr><th>STUDENT'S IDENTITY</th></tr>
        <tr><th class="identity-title-id">Identitas Siswa</th></tr>
    </table>

    <div class="identity-content">
        <table class="identity-table">
            <colgroup>
                <col class="identity-number"><col class="identity-label"><col class="identity-colon"><col class="identity-value">
            </colgroup>
            <tbody>
                <?php $itemNumber = 0; ?>
                <?php foreach ($identityRows as [$labelEn, $labelId, $valueEn, $valueId]): ?>
                    <?php $isSection = in_array($labelEn, ["Parents' Name", "Parents' Occupation"], true); ?>
                    <?php $isParentSubItem = in_array($labelEn, ['a. Father', 'b. Mother'], true); ?>
                    <?php if (!$isParentSubItem): $itemNumber++; endif; ?>
                    <tr class="<?= $isSection ? 'identity-section' : '' ?> <?= $labelId === 'Alamat' ? 'identity-home-address' : '' ?>">
                        <td class="identity-number-cell"><?= !$isParentSubItem ? $itemNumber . '.' : '' ?></td>
                        <td class="identity-label-cell"><?= esc($labelEn) ?></td>
                        <td class="identity-colon-cell"><?= $isSection ? '' : ':' ?></td>
                        <td class="<?= $labelId === 'Alamat' ? 'identity-address-value' : '' ?>"><?= $valueEn !== '' ? nl2br(esc((string) $valueEn)) : '' ?></td>
                    </tr>
                    <tr class="identity-translation">
                        <td></td><td><?= esc($labelId) ?></td><td></td><td><?= $valueId !== '' ? nl2br(esc((string) $valueId)) : '' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <br>
    <div class="identity-bottom">
        <div class="identity-photo">
            <?php if ($identityPhotoUrl !== ''): ?>
                <img src="<?= esc($identityPhotoUrl, 'attr') ?>" alt="Student photo">
            <?php endif; ?>
        </div>
        <div class="identity-signature">
        <div class="identity-signature-box">
            Malang, <?= esc($reportDate ?? date('j F Y')) ?><br>
            Principal
            <div class="identity-signature-name"><?= esc($principal['name'] ?? '-') ?></div>
        </div>
        </div>
    </div>
</section>
