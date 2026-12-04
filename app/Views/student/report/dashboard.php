<?= $this->extend('main') ?>
<?= $this->section('content') ?>

<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>

<?php
// Avatar initials
$nm = trim((string) ($student['name'] ?? ''));
$initials = '';
if ($nm !== '') {
    $parts = preg_split('/\s+/', $nm);
    $parts = array_values(array_filter($parts, static fn ($p) => $p !== ''));
    if (count($parts) >= 2) {
        $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1));
    } else {
        $initials = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1));
    }
}

$religionLabel = !empty($student['murid_agama']) ? ucwords(strtolower($student['murid_agama'])) : '-';
$attendanceRate = ($lifetimeAttendance && (int) ($lifetimeAttendance['total_meetings'] ?? 0) > 0)
    ? round((1 - ((int) ($lifetimeAttendance['unauthorized'] ?? 0) / (int) $lifetimeAttendance['total_meetings'])) * 100)
    : null;
?>

<style>
    /* ===================== MODERN STUDENT DASHBOARD ===================== */
    .sd-wrap { max-width: 1220px; }

    /* ---- Profile hero ---- */
    .sd-hero {
        position: relative;
        overflow: hidden;
        color: #fff;
        background: linear-gradient(120deg, #4f46e5 0%, #3b82f6 55%, #0ea5e9 100%);
        border-radius: 1.25rem;
        box-shadow: 0 18px 40px -18px rgba(59, 130, 246, 0.7);
        padding: 1.75rem;
        display: flex;
        align-items: center;
        gap: 1.25rem;
        flex-wrap: wrap;
    }
    .sd-hero .blob {
        position: absolute;
        border-radius: 50%;
        background: rgba(255,255,255,0.12);
        pointer-events: none;
    }
    .sd-hero .blob-1 { width: 200px; height: 200px; right: -60px; top: -80px; }
    .sd-hero .blob-2 { width: 110px; height: 110px; right: 130px; bottom: -50px; background: rgba(255,255,255,0.08); }
    .sd-avatar {
        background: rgba(255,255,255,0.98);
        color: #4f46e5;
        width: 72px; height: 72px;
        border-radius: 1.1rem;
        display: flex; align-items: center; justify-content: center;
        font-weight: 800; font-size: 1.6rem;
        box-shadow: 0 10px 24px rgba(0,0,0,0.22);
        flex-shrink: 0;
    }
    .sd-chip {
        display: inline-flex; align-items: center; gap: .4rem;
        background: rgba(255,255,255,0.16);
        border: 1px solid rgba(255,255,255,0.28);
        backdrop-filter: blur(4px);
        color: #fff;
        padding: .32rem .8rem;
        border-radius: 2rem;
        font-size: .78rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .sd-chip i { opacity: .9; }
    .sd-hero-actions { display: flex; gap: .6rem; margin-left: auto; }
    .sd-hero-actions .btn {
        background: rgba(255,255,255,0.95);
        color: #374151;
        border: none;
        font-weight: 600;
    }
    .sd-hero-actions .btn:hover { background: #fff; transform: translateY(-1px); }
    .sd-subject-filter {
        background: rgba(255,255,255,0.18);
        border: 1px solid rgba(255,255,255,0.3);
        backdrop-filter: blur(4px);
        border-radius: .8rem;
        padding: .35rem .5rem .35rem .9rem;
        display: flex; align-items: center; gap: .6rem;
    }
    .sd-subject-filter label { color: #fff; font-weight: 600; font-size: .82rem; white-space: nowrap; margin: 0; }
    .sd-subject-filter select {
        border: none; border-radius: .5rem;
        font-size: .85rem; min-width: 180px;
        background-color: #fff; color: #374151;
    }

    /* ---- Stat cards ---- */
    .sd-stat {
        background: #fff;
        border: 1px solid #eef1f6;
        border-radius: 1rem;
        padding: 1rem 1.1rem;
        display: flex; align-items: center; gap: .9rem;
        height: 100%;
        transition: transform .2s ease, box-shadow .2s ease;
        box-shadow: 0 6px 18px -12px rgba(15,23,42,0.28);
    }
    .sd-stat:hover { transform: translateY(-4px); box-shadow: 0 16px 30px -14px rgba(15,23,42,0.28); }
    .sd-stat-icon {
        width: 52px; height: 52px; border-radius: .85rem;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.35rem; flex-shrink: 0;
    }
    .sd-stat .val { font-size: 1.35rem; font-weight: 800; color: #1e293b; line-height: 1.05; }
    .sd-stat .lbl { font-size: .74rem; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }

    /* ---- Card shell ---- */
    .sd-card {
        background: #fff;
        border: 1px solid #eef1f6;
        border-radius: 1.1rem;
        box-shadow: 0 10px 28px -18px rgba(15,23,42,0.3);
    }
    .sd-card-title {
        display: flex; align-items: center; gap: .7rem;
        font-weight: 800; font-size: 1.05rem; color: #1e293b;
        margin: 0;
    }
    .sd-card-title .ic {
        width: 38px; height: 38px; border-radius: .7rem;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem;
    }

    /* ---- Term block ---- */
    .sd-term { border: 1px solid #eef1f6; border-radius: 1.1rem; overflow: hidden; background: #fff; }
    .sd-term-head {
        display: flex; align-items: center; flex-wrap: wrap; gap: .6rem;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        background: linear-gradient(180deg, #fafbfe, #ffffff);
    }
    .sd-term-title { font-weight: 800; color: #1e293b; font-size: 1rem; margin: 0; display: flex; align-items: center; gap: .55rem; }
    .sd-term-title .badge-ay { font-size: .78rem; font-weight: 600; color: #64748b; margin-left: .2rem; }
    .sd-term-meta { display: flex; gap: .5rem; margin-left: auto; }
    .sd-class-chip {
        background: #eef2ff; color: #4f46e5; font-weight: 700;
        padding: .28rem .75rem; border-radius: 2rem; font-size: .78rem;
    }
    .sd-action-bar { display: flex; gap: .5rem; }
    .sd-btn { border-radius: 2rem; font-weight: 600; font-size: .84rem; padding: .42rem .9rem; border: none; }

    .sd-table-wrap { padding: 0; }
    .sd-table-wrap .table { margin: 0; }
    .sd-table-wrap thead th {
        background: #f8fafc !important;
        color: #64748b !important;
        text-transform: uppercase; font-size: .7rem; letter-spacing: .05em;
        font-weight: 700; padding: .7rem 1rem; border-bottom: 1px solid #eef1f6 !important;
        white-space: nowrap;
    }
    .sd-table-wrap thead th:first-child { padding-left: 1.25rem; }
    .sd-table-wrap tbody tr { transition: background .12s ease; }
    .sd-table-wrap tbody tr:hover { background: #f8fafc; }
    .sd-table-wrap tbody td { padding: .72rem 1rem; border-bottom: 1px solid #f4f6fa !important; font-size: .88rem; vertical-align: middle; }
    .sd-table-wrap tbody tr:last-child td { border-bottom: none !important; }
    .sd-subject-cell { font-weight: 600; color: #1e293b; padding-left: 1.25rem !important; }
    .sd-null { color: #cbd5e1; font-weight: 500; }
    .sd-val { font-weight: 700; color: #0f172a; }
    .sd-val.sd-low { color: #dc2626 !important; }
    .sd-avg-col { background: #fffbeb !important; }
    .sd-avg-col td { color: #b45309; font-weight: 800; }

    /* ---- Empty / note ---- */
    .sd-note-box { border: 1px dashed #e2e8f0 !important; background: #f8fafc; border-radius: .9rem; }
    .sd-empty { color: #94a3b8; font-weight: 500; }

    @media (max-width: 768px) {
        .sd-hero-actions, .sd-term-meta { margin-left: 0; width: 100%; }
        .sd-subject-filter { width: 100%; }
        .sd-subject-filter select { flex: 1; }
    }
</style>

<div class="container-fluid px-0 py-3 sd-wrap">

    <!-- ============ PROFILE HERO ============ -->
    <div class="sd-hero mb-4">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>

        <div class="sd-avatar"><?= esc($initials) ?></div>

        <div class="flex-grow-1" style="min-width:220px;">
            <div class="fs-3 fw-bold lh-sm mb-1"><?= esc($student['name']) ?></div>
            <div class="d-flex align-items-center flex-wrap gap-2 mt-2">
                <span class="sd-chip"><i class="bi bi-mortarboard-fill"></i> <?= esc($student['class_name'] ?? 'No class') ?></span>
                <span class="sd-chip"><i class="bi bi-star-fill"></i> <?= esc($religionLabel) ?></span>
                <span class="sd-chip"><i class="bi bi-hash"></i> ID <?= esc($student['id']) ?></span>
            </div>
        </div>

        <div class="sd-hero-actions">
            <a href="<?= esc(base_url('student/edit/' . (int) $student['id'] . '?division=' . (int) ($student['division_id'] ?? 0) . '&class=' . (int) ($student['class_id'] ?? 0) . '&return=dashboard'), 'attr') ?>"
               class="btn btn-sm rounded-pill fw-semibold">
                <i class="bi bi-pencil-square me-1"></i> Edit Student
            </a>
            <a href="javascript:void(0)" onclick="window.close(); return false;" class="btn btn-sm rounded-pill">
                <i class="bi bi-x-lg me-1"></i> Close
            </a>
        </div>

        <div class="w-100"></div>

        <form method="get" action="" class="sd-subject-filter">
            <label for="subject_id"><i class="bi bi-funnel-fill"></i> Subject</label>
            <select name="subject_id" id="subject_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Subjects</option>
                <?php foreach ($availableSubjects as $id => $name): ?>
                    <option value="<?= esc($id) ?>" <?= ($id === $selectedSubjectId) ? 'selected' : '' ?>><?= esc($name) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- ============ STAT CARDS ============ -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="sd-stat">
                <div class="sd-stat-icon" style="background:#eff6ff;color:#2563eb;"><i class="bi bi-graph-up-arrow"></i></div>
                <div>
                    <div class="val"><?= $overallAverage !== null ? number_format((int) round($overallAverage)) : '–' ?></div>
                    <div class="lbl">Overall Average</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="sd-stat">
                <div class="sd-stat-icon" style="background:#fff7ed;color:#ea580c;"><i class="bi bi-book-half"></i></div>
                <div>
                    <div class="val"><?= number_format($totalSubjects) ?></div>
                    <div class="lbl">Subjects</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="sd-stat">
                <div class="sd-stat-icon" style="background:#f0fdf4;color:#16a34a;"><i class="bi bi-calendar2-week"></i></div>
                <div>
                    <div class="val"><?= number_format($totalTerms) ?></div>
                    <div class="lbl">Terms</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="sd-stat">
                <div class="sd-stat-icon" style="background:#f0f9ff;color:#0284c7;"><i class="bi bi-clipboard2-pulse"></i></div>
                <div>
                    <div class="val"><?= $attendanceRate !== null ? $attendanceRate . '%' : '–' ?></div>
                    <div class="lbl">Attendance</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============ GRADE TREND CHART ============ -->
    <div class="sd-card p-4 mb-4">
        <div class="sd-card-title mb-4">
            <div class="ic" style="background:#eff6ff;color:#2563eb;"><i class="bi bi-bar-chart-line"></i></div>
            Grade Trend <span class="fw-normal text-muted fs-6">(Average per Term)</span>
        </div>
        <?php if (empty($chartLabels)): ?>
            <div class="text-center py-4 sd-empty">
                <i class="bi bi-bar-chart d-block mb-2 opacity-50" style="font-size:2.4rem;"></i>
                No grade history available yet.
            </div>
        <?php else: ?>
            <canvas id="gradeTrendChart" height="80"></canvas>
        <?php endif; ?>
    </div>

    <!-- ============ GRADE HISTORY ============ -->
    <div class="sd-card p-4">
        <div class="sd-card-title mb-4">
            <div class="ic" style="background:#eef2ff;color:#4f46e5;"><i class="bi bi-clock-history"></i></div>
            Grade History
            <span class="badge rounded-pill text-bg-light text-muted ms-1 fw-semibold"><?= number_format($totalSubjects) ?> subjects</span>
        </div>

        <?php if (empty($byTerm)): ?>
            <div class="text-center py-5 sd-empty">
                <i class="bi bi-journal-x opacity-25" style="font-size:4rem;"></i>
                <div class="fw-semibold text-secondary mt-3 fs-6">No grade history found</div>
                <div class="mt-1">This student has no recorded gradebook entries yet.</div>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-4">
            <?php foreach ($byTerm as $termId => $term): ?>

                <div class="sd-term">
                    <!-- Term header -->
                    <div class="sd-term-head">
                        <div class="sd-term-title">
                            <i class="bi bi-bookmark-star-fill" style="color:#4f46e5;"></i>
                            <?php $termLabel = ($term['term_number'] ?? null) !== null ? (int) $term['term_number'] : $term['term_name']; ?>
                            Term : <?= esc($termLabel) ?> <span class="text-muted fw-semibold">·</span> <?= esc($term['semester_name']) ?>
                            <span class="badge-ay">(<?= esc($term['academic_year_name']) ?>)</span>
                        </div>
                        <div class="sd-term-meta">
                            <span class="sd-class-chip"><i class="bi bi-people-fill"></i> <?= esc($term['class_name']) ?></span>
                            <div class="sd-action-bar">
                                <a href="<?= esc(base_url('report-card/student/' . (int) $student['id'] . '?class_id=' . (int) ($student['class_id'] ?? 0) . '&term_id=' . (int) $termId), 'attr') ?>"
                                   class="btn btn-primary btn-sm sd-btn" target="_blank">
                                    <i class="bi bi-printer-fill me-1"></i> View Report
                                </a>
                                <?php if (in_array((int) ($term['term_number'] ?? 0), [2, 4], true)): ?>
                                    <button type="button"
                                            class="btn btn-success btn-sm sd-btn btn-extra-modal"
                                            data-term="<?= esc($termId) ?>"
                                            data-label="<?= esc($term['term_name'] . ' - ' . $term['semester_name'], 'attr') ?>"
                                            data-bs-toggle="modal" data-bs-target="#extracurricularModal">
                                        <i class="bi bi-stars me-1"></i> Extracurricular
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Scores table -->
                    <div class="table-responsive sd-table-wrap">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th style="width:26%;">Subject</th>
                                    <th class="text-center">CT1</th>
                                    <th class="text-center">CT1 Rem.</th>
                                    <th class="text-center">CT2</th>
                                    <th class="text-center">CT2 Rem.</th>
                                    <th class="text-center">CT3</th>
                                    <th class="text-center">CT3 Rem.</th>
                                    <th class="text-center">Indv. Proj.</th>
                                    <th class="text-center">Group Proj.</th>
                                    <th class="text-center sd-avg-col">Avg</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($term['subjects'] as $row): ?>
                                    <tr>
                                        <td class="sd-subject-cell"><?= esc($row['subject_name']) ?></td>
                                        <?php
                                            $cols = ['ct1', 'ct1_remedial', 'ct2', 'ct2_remedial', 'ct3', 'ct3_remedial', 'individual_project', 'group_project'];
                                            foreach ($cols as $col):
                                                $val = $row[$col] ?? null;
                                                if (is_numeric($val)) {
                                                    $val = (int) round((float) $val, 0, PHP_ROUND_HALF_UP);
                                                }
                                                $isLow = is_numeric($val) && (float) $val < 75;
                                        ?>
                                            <td class="text-center">
                                                <?php if ($val !== null && $val !== '' && $val !== '-'): ?>
                                                    <span class="sd-val<?= $isLow ? ' sd-low' : '' ?>"><?= esc($val) ?></span>
                                                <?php else: ?>
                                                    <span class="sd-null">–</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td class="text-center sd-val sd-avg-col">
                                            <?php if (isset($row['subject_average']) && $row['subject_average'] !== null): ?>
                                                <?= esc((int) round($row['subject_average'])) ?>
                                            <?php else: ?>
                                                <span class="sd-null">–</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (in_array((int) ($term['term_number'] ?? 0), [2, 4], true)): ?>
                    <div style="background:#fff;" class="px-4 pt-2">
                        <!-- EXTRACURRICULAR SUMMARY -->
                        <?php
                            $termExtraGrades = $extracurricularGrades[$termId] ?? [];
                            $extraNames = [];
                            foreach ($extracurriculars as $ex) {
                                $g = $termExtraGrades[$ex['id']] ?? '';
                                if ($g !== '' && $g !== null) {
                                    $extraNames[] = ['name' => $ex['name'], 'grade' => $g];
                                }
                            }
                        ?>
                        <div class="border-top pt-3 pb-3" style="border-top-color:#eef1f6!important;">
                            <div class="fw-bold text-dark mb-2" style="font-size:.86rem;">
                                <i class="bi bi-stars text-success me-2"></i>Extracurricular
                            </div>
                            <?php if (!empty($extraNames)): ?>
                                <div class="table-responsive rounded-3 border" style="border-color:#eef1f6!important;">
                                    <table class="table align-middle mb-0 bg-white">
                                        <thead class="table-light text-muted text-uppercase" style="font-size:.75rem;letter-spacing:.04em;">
                                            <tr>
                                                <th class="py-2 px-3 fw-semibold border-bottom-0">Activity</th>
                                                <th class="py-2 text-center fw-semibold border-bottom-0" style="width:90px;">Grade</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($extraNames as $ex): ?>
                                            <tr>
                                                <td class="px-3 fw-semibold text-dark" style="font-size:.88rem;"><?= esc($ex['name']) ?></td>
                                                <td class="text-center"><span class="fw-bold text-dark"><?= esc($ex['grade']) ?></span></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="small sd-empty">No activities joined</div>
                            <?php endif; ?>
                        </div>

                        <!-- TEACHER'S NOTE -->
                        <div class="sd-note-box px-3 py-3 mb-3">
                            <label class="form-label fw-bold text-dark mb-1" style="font-size:.86rem;">
                                <i class="bi bi-pencil-square text-primary me-1"></i>Teacher's Note — Student's Summary
                            </label>
                            <form method="post" action="<?= esc(base_url('student/dashboard/' . (int) $student['id'] . '/note'), 'attr') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="term_id" value="<?= esc($termId) ?>">
                                <label class="form-label fw-bold mt-1 mb-1 text-dark" style="font-size:.8rem;">English</label>
                                <textarea name="note_en" class="form-control form-control-sm" rows="6"
                                          placeholder="Write the summary in English..."><?= esc($term['teacher_note_en'] ?? '') ?></textarea>
                                <label class="form-label fw-bold mt-2 mb-1 text-dark" style="font-size:.8rem;">Bahasa Indonesia</label>
                                <textarea name="note" class="form-control form-control-sm" rows="6"
                                          placeholder="Write the summary in Indonesian..."><?= esc($term['teacher_note'] ?? '') ?></textarea>
                                <div class="d-flex justify-content-end mt-2 gap-2">
                                    <button type="button" class="btn btn-success btn-sm rounded-pill" id="generateNoteBtn-<?= (int) $termId ?>">
                                        <i class="bi bi-magic me-1"></i>Generate with AI
                                    </button>
                                    <button type="submit" class="btn btn-primary btn-sm rounded-pill">
                                        <i class="bi bi-check-lg me-1"></i>Save Note
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php if (!empty($chartLabels)): ?>
<script>
Chart.register(ChartDataLabels);

const ctx = document.getElementById('gradeTrendChart');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Average Score',
            data: <?= json_encode($chartAverages) ?>,
            borderColor: '#4f46e5',
            backgroundColor: 'rgba(79,70,229,0.12)',
            fill: true,
            tension: 0.35,
            borderWidth: 3,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#4f46e5',
            pointBorderWidth: 2.5,
            pointRadius: 5,
            pointHoverRadius: 7,
            spanGaps: true
        }]
    },
    options: {
        responsive: true,
        interaction: { intersect: false, mode: 'index' },
        scales: {
            y: {
                beginAtZero: false,
                max: 100,
                grace: '15%',
                grid: { color: 'rgba(15,23,42,0.06)' },
                ticks: { color: 'rgba(15,23,42,0.55)', padding: 8 }
            },
            x: {
                grid: { display: false },
                ticks: { color: 'rgba(15,23,42,0.65)', font: { weight: 'bold' }, padding: 6 }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(15,23,42,0.92)',
                titleFont: { size: 13 },
                bodyFont: { size: 14, weight: 'bold' },
                padding: 10,
                displayColors: false,
                cornerRadius: 8
            },
            datalabels: {
                align: 'top',
                anchor: 'end',
                color: '#4f46e5',
                offset: 4,
                font: { weight: 'bold', size: 14 },
                formatter: Math.round
            }
        }
    }
});
</script>
<?php endif; ?>

<!-- EXTRACURRICULAR MODAL -->
<div class="modal fade" id="extracurricularModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form method="post" action="<?= esc(base_url('report-card/extracurricular/' . (int) $student['id'] . '/save'), 'attr') ?>" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="class_id" value="<?= esc($student['class_id'] ?? 0) ?>">
      <input type="hidden" name="academic_year_id" value="0">
      <input type="hidden" name="term_id" id="extraTermId" value="">

      <div class="modal-header">
        <h6 class="modal-title">
          <i class="bi bi-stars text-success me-1"></i>
          Extracurricular Grades
          <span id="extraTermLabel" class="text-muted fw-normal ms-2"></span>
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="table-responsive">
          <table class="table table-sm table-bordered mb-0">
            <thead class="table-light">
              <tr>
                <th style="width:50%;">Extracurricular</th>
                <th>Grade</th>
              </tr>
            </thead>
            <tbody id="extraRowsBody">
              <?php if (!empty($extracurriculars)): ?>
                <?php foreach ($extracurriculars as $ex): ?>
                <tr>
                  <td><?= esc($ex['name']) ?></td>
                  <td>
                    <select class="form-select form-select-sm extra-grade" name="grade_<?= (int) $ex['id'] ?>" data-extra="<?= (int) $ex['id'] ?>">
                      <option value="">Not joined</option>
                      <option value="A">A</option>
                      <option value="B">B</option>
                      <option value="C">C</option>
                      <option value="D">D</option>
                    </select>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="2" class="text-muted">No extracurriculars configured.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-sm btn-success px-4">
          <i class="bi bi-check-lg me-1"></i>Save Grades
        </button>
      </div>
    </form>
  </div>
</div>

<script>
// Grade values per term from the server: [term_id][extracurricular_id] => grade
const extraGrades = <?= json_encode($extracurricularGrades ?? []) ?>;

document.querySelectorAll('.btn-extra-modal').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const termId = this.dataset.term;
    document.getElementById('extraTermId').value = termId;
    document.getElementById('extraTermLabel').textContent = this.dataset.label || '';

    const values = extraGrades[termId] || {};
    document.querySelectorAll('.extra-grade').forEach(function (sel) {
      sel.value = values[sel.dataset.extra] || '';
    });
  });
});

// ---- Generate Teacher's Note with AI ----
const csrfName = <?= json_encode(csrf_token()) ?>;

document.querySelectorAll('[id^="generateNoteBtn-"]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const termId = this.id.replace('generateNoteBtn-', '');
    const form = this.closest('form');
    const enArea = form.querySelector('textarea[name="note_en"]');
    const idArea = form.querySelector('textarea[name="note"]');
    const csrfInput = form.querySelector('input[name="' + csrfName + '"]');
    const csrfValue = csrfInput ? csrfInput.value : '';

    const originalHtml = this.innerHTML;
    this.disabled = true;
    this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Generating...';

    fetch('<?= base_url('student/dashboard/' . (int) $student['id'] . '/note/generate') ?>', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: new URLSearchParams({ term_id: termId, [csrfName]: csrfValue })
    })
    .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
    .then(function (r) {
      // CSRF: the endpoint rotates the token on every POST — refresh the hidden
      // field (and the cookie already matches) so the NEXT click / Save works.
      if (r.data && r.data.csrf) {
        const tokenInput = form.querySelector('input[name="' + csrfName + '"]');
        if (tokenInput) tokenInput.value = r.data.csrf;
      }
      if (r.ok && r.data.note_en) { enArea.value = r.data.note_en; }
      if (r.ok && r.data.note)    { idArea.value = r.data.note; }
      if (!r.ok) { alert(r.data.error || 'Failed to generate note.'); }
    })
    .catch(function () { alert('Network error generating note.'); })
    .finally(function () {
      btn.disabled = false;
      btn.innerHTML = originalHtml;
    });
  });
});
</script>
<?= $this->endSection() ?>