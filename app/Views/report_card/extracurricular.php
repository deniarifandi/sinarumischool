<?= $this->extend('main') ?>
<?= $this->section('content') ?>

<style>
    .extracurricular-header {
        background: linear-gradient(
            135deg,
            rgba(34, 197, 94, 0.12),
            rgba(34, 197, 94, 0.02)
        );
        border: 1px solid rgba(34, 197, 94, 0.25);
        border-radius: 16px;
        padding: 20px 24px;
    }

    .student-summary {
        background: rgba(255, 255, 255, 0.035);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        padding: 18px 22px;
    }

    .summary-label {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .6px;
        color: rgba(255, 255, 255, .4);
    }

    .summary-value {
        font-weight: 700;
        color: #f1f5f9;
    }

    .empty-state {
        border: 1.5px dashed rgba(255, 255, 255, .12);
        border-radius: 16px;
        padding: 3rem;
        text-align: center;
        color: rgba(255, 255, 255, .45);
    }

    .grade-select {
        background-color: rgba(0, 0, 0, .25);
        border: 1px solid rgba(255, 255, 255, .1);
        color: #e2e8f0;
        border-radius: 10px;
    }

    .grade-select:focus {
        background-color: rgba(0, 0, 0, .4);
        border-color: #22c55e;
        color: #fff;
        box-shadow: 0 0 0 .2rem rgba(34, 197, 94, .2);
    }

    .grade-select option {
        background: #1e293b;
        color: #fff;
    }
</style>

<div class="container-fluid px-0 py-3">

    <!-- HEADER -->
    <div class="extracurricular-header mb-4">

        <div class="d-flex justify-content-between align-items-start">

            <div>
                <div class="d-flex align-items-center mb-2">
                    <i class="bi bi-stars text-success fs-4 me-2"></i>

                    <h5 class="fw-bold text-light mb-0">
                        Extracurricular Grades
                    </h5>
                </div>

                <div class="text-white-50 small">
                    Manage extracurricular grades for this student.
                </div>
            </div>

            <a href="<?= esc(base_url('report-card/class/' . (int) $class['id']), 'attr') ?>"
               class="btn btn-sm btn-outline-light rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i>
                Back
            </a>

        </div>

        <!-- CLASS INFO -->
        <div class="d-flex flex-wrap gap-2 mt-3">

            <span class="badge rounded-pill bg-success bg-opacity-25 text-success border border-success px-3 py-2">
                <i class="bi bi-stars me-1"></i>
                Extracurricular Grades
            </span>

        </div>

    </div>

    <!-- STUDENT SUMMARY -->
    <div class="student-summary mb-4">

        <div class="row g-3">

            <div class="col-md-3">
                <div class="summary-label">Student's Name</div>
                <div class="summary-value"><?= esc($student['name'] ?? '-') ?></div>
            </div>

            <div class="col-md-2">
                <div class="summary-label">Class</div>
                <div class="summary-value"><?= esc($class['class_name'] ?? '-') ?></div>
            </div>

            <div class="col-md-3">
                <div class="summary-label">Academic Year</div>
                <div class="summary-value">
                    <?= esc($semester['name'] ?? '') ?> AY <?= esc($academicYear['name'] ?? '-') ?>
                </div>
            </div>

            <div class="col-md-2">
                <div class="summary-label">Term</div>
                <div class="summary-value"><?= esc($term['name'] ?? '-') ?></div>
            </div>

            <div class="col-md-2">
                <div class="summary-label">Student ID</div>
                <div class="summary-value"><?= esc($student['id'] ?? '-') ?></div>
            </div>

        </div>

    </div>

    <!-- MANAGEMENT AREA -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success py-2 mb-3"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <div class="glass-card">

        <?php if (!empty($extracurriculars)): ?>

            <form method="post" action="<?= esc(base_url('report-card/extracurricular/' . (int) $student['id'] . '/save'), 'attr') ?>">

                <?= csrf_field() ?>
                <input type="hidden" name="class_id" value="<?= esc($class['id']) ?>">
                <input type="hidden" name="academic_year_id" value="<?= esc($academicYear['id']) ?>">
                <input type="hidden" name="term_id" value="<?= esc($term['id']) ?>">

                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th style="width:5%;">No</th>
                            <th>Extracurricular</th>
                            <th style="width:40%;">Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($extracurriculars as $index => $ex):
                            $selected = $gradeMap[$ex['id']] ?? ''; ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= esc($ex['name']) ?></td>
                            <td>
                                <select name="grade_<?= (int) $ex['id'] ?>" class="form-select form-select-sm grade-select">
                                    <option value="" <?= $selected === '' ? 'selected' : '' ?>>Not joined</option>
                                    <option value="A" <?= $selected === 'A' ? 'selected' : '' ?>>A</option>
                                    <option value="B" <?= $selected === 'B' ? 'selected' : '' ?>>B</option>
                                    <option value="C" <?= $selected === 'C' ? 'selected' : '' ?>>C</option>
                                    <option value="D" <?= $selected === 'D' ? 'selected' : '' ?>>D</option>
                                </select>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-sm btn-success px-4">
                        <i class="bi bi-check-lg me-1"></i>Save Grades
                    </button>
                </div>

            </form>

        <?php else: ?>

            <div class="empty-state text-center py-5">

                <i class="bi bi-stars fs-1 d-block mb-3 text-success"></i>

                <div class="fw-semibold text-white-50">
                    No extracurriculars available
                </div>

                <div class="small mt-1">
                    Add extracurriculars under Administrative Access > Extracurricular.
                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

<?= $this->endSection() ?>