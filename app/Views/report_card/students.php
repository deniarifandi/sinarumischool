<?= $this->extend('main') ?>
<?= $this->section('content') ?>

<style>
    .report-header {
        background: linear-gradient(
            135deg,
            rgba(59, 130, 246, 0.12),
            rgba(59, 130, 246, 0.02)
        );
        border: 1px solid rgba(59, 130, 246, 0.25);
        border-radius: 16px;
        padding: 20px 24px;
    }

    .student-card {
        display: flex;
        flex-direction: column;
        gap: 14px;
        padding: 18px;
        height: 100%;
        border-radius: 14px;
        background: linear-gradient(
            145deg,
            rgba(255, 255, 255, 0.07),
            rgba(255, 255, 255, 0.025)
        );
        border: 1px solid rgba(255, 255, 255, 0.14);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
        transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
    }

    .student-card:hover {
        transform: translateY(-3px);
        border-color: rgba(59, 130, 246, 0.65);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3),
                    0 0 0 1px rgba(59, 130, 246, 0.2);
    }

    .student-number {
        width: 42px;
        height: 42px;
        min-width: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: #fff;
        font-weight: 700;
        font-size: 1rem;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.45);
    }

    .student-name {
        font-weight: 700;
        color: #fff;
        font-size: 0.95rem;
        line-height: 1.3;
    }

    .student-meta {
        font-size: .75rem;
        color: rgba(255, 255, 255, 0.55);
        margin-top: 2px;
    }

    .action-buttons {
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        padding-top: 14px;
    }

    .action-buttons .btn {
        font-weight: 600;
        flex: 1;
    }

    .btn-view-report {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        border: none;
        color: #fff;
    }

    .btn-view-report:hover {
        background: linear-gradient(135deg, #60a5fa, #3b82f6);
        color: #fff;
    }

    .btn-extracurricular {
        background: linear-gradient(135deg, #22c55e, #16a34a);
        border: none;
        color: #fff;
    }

    .btn-extracurricular:hover {
        background: linear-gradient(135deg, #4ade80, #22c55e);
        color: #fff;
    }

    .btn-summary {
        background: linear-gradient(135deg, #a855f7, #7c3aed);
        border: none;
        color: #fff;
    }

    .btn-summary:hover {
        background: linear-gradient(135deg, #c084fc, #a855f7);
        color: #fff;
    }

    .btn.disabled,
    .btn-view-report.disabled,
    .btn-extracurricular.disabled,
    .btn-summary.disabled {
        opacity: 0.45;
        pointer-events: none;
    }

    .filter-card {
        background: rgba(255,255,255,.025);
        border: 1px solid rgba(255,255,255,.08);
        border-radius: 16px;
    }

    .custom-select-dark {
        background-color: rgba(0,0,0,.25);
        border: 1px solid rgba(255,255,255,.1);
        color: #e2e8f0;
        border-radius: 10px;
    }

    .custom-select-dark:focus {
        background-color: rgba(0,0,0,.4);
        border-color: #3b82f6;
        color: #fff;
        box-shadow: 0 0 0 .2rem rgba(59,130,246,.2);
    }

    .custom-select-dark option {
        background: #1e293b;
        color: #fff;
    }

    .empty-state {
        border: 1.5px dashed rgba(255,255,255,.12);
        border-radius: 16px;
        padding: 3rem;
        text-align: center;
        color: rgba(255,255,255,.45);
    }
</style>

<div class="container-fluid px-0 py-3">

    <!-- HEADER -->
    <div class="report-header mb-4">

        <div class="d-flex justify-content-between align-items-start">

            <div>
                <div class="d-flex align-items-center mb-2">
                    <i class="bi bi-file-earmark-person-fill text-primary fs-4 me-2"></i>

                    <h5 class="fw-bold text-light mb-0">
                        Student Report Card
                    </h5>
                </div>

                <div class="text-white-50 small">
                    Select an academic period and student to view or print the report card.
                </div>
            </div>

            <a href="<?= base_url() ?>"
               class="btn btn-sm btn-outline-light rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i>
                Back
            </a>

        </div>

        <!-- CLASS INFO -->
        <div class="d-flex flex-wrap gap-2 mt-3">

            <span class="badge rounded-pill bg-primary bg-opacity-25 text-primary border border-primary px-3 py-2">
                <i class="bi bi-door-open me-1"></i>
                <?= esc($class['class_name'] ?? '-') ?>
            </span>

            <span class="badge rounded-pill bg-secondary bg-opacity-25 text-light border border-secondary px-3 py-2">
                <i class="bi bi-mortarboard-fill me-1"></i>
                <?= esc($class['grade_name'] ?? '-') ?>
            </span>

            <span class="badge rounded-pill bg-success bg-opacity-25 text-success border border-success px-3 py-2">
                <i class="bi bi-people-fill me-1"></i>
                <?= count($students) ?> Students
            </span>

        </div>

    </div>


    <!-- FILTER -->
    <div class="filter-card p-4 mb-4">

        <div class="d-flex align-items-center mb-3">

            <i class="bi bi-funnel-fill text-primary me-2"></i>

            <h6 class="text-light fw-bold mb-0">
                Report Period
            </h6>

        </div>

        <div class="row g-3">

            <?php if (!empty($canSelectClass)): ?>
            <div class="col-12">
                <label for="printClass" class="form-label text-white-50 small">Class</label>
                <select id="printClass" class="form-select custom-select-dark">
                    <?php foreach ($printClasses as $printClass): ?>
                        <option value="<?= esc(base_url('report-card/class/' . (int) $printClass['id']), 'attr') ?>"
                            <?= (int) $printClass['id'] === (int) $class['id'] ? 'selected' : '' ?>>
                            <?= esc($printClass['division_name'] . ' / ' . $printClass['grade_name'] . ' / ' . $printClass['class_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <!-- Academic Year -->
            <div class="col-md-6">

                <label class="form-label text-white-50 small">
                    Academic Year
                </label>

                <select id="academicYear"
                        class="form-select custom-select-dark">

                    <option value="">
                        -- Select Academic Year --
                    </option>

                    <?php foreach (($academicYears ?? []) as $year): ?>

                        <option value="<?= esc($year['id']) ?>">
                            <?= esc($year['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <!-- Term -->
            <div class="col-md-6">

                <label class="form-label text-white-50 small">
                    Term
                </label>

                <select id="term"
                        class="form-select custom-select-dark"
                        disabled>

                    <option value="">
                        -- Select Academic Year First --
                    </option>

                    <?php foreach (($terms ?? []) as $term): ?>

                        <option
                            value="<?= esc($term['id']) ?>"
                            data-ay="<?= esc($term['academic_year_id']) ?>"
                            data-number="<?= esc($term['number'] ?? '') ?>"
                        >
                            <?= esc($term['semester_name'] ?? '') ?>
                            -
                            <?= esc($term['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

    </div>


    <!-- STUDENT LIST -->
    <div class="d-flex justify-content-between align-items-center mb-3">

        <div>
            <h6 class="text-light fw-bold mb-1">
                <i class="bi bi-people-fill text-primary me-2"></i>
                Students
            </h6>

            <div class="small text-white-50">
                Select a student to view their complete grade report.
            </div>
        </div>

        <span class="badge bg-secondary">
            <?= count($students) ?> Students
        </span>

    </div>


    <?php if (!empty($students)): ?>

        <div class="row g-3">

            <?php foreach ($students as $index => $student): ?>

                <div class="col-12 col-md-6 col-xl-4">

                    <div class="student-card">

                        <div class="d-flex align-items-center gap-3 mb-1">

                            <div class="student-number">
                                <?= $index + 1 ?>
                            </div>

                            <div>

                                <div class="student-name">
                                    <?= esc($student['name']) ?>
                                </div>

                                <div class="student-meta">
                                    Student ID:
                                    <?= esc($student['id']) ?>
                                </div>

                            </div>

                        </div>


                        <div class="d-flex align-items-center gap-2 action-buttons">

                            <a href="#"
                               class="btn btn-sm rounded-pill view-report btn-view-report"
                               data-student="<?= esc($student['id']) ?>" target="_blank">

                                <i class="bi bi-eye me-1"></i>
                                View

                            </a>

                            <a href="#"
                               class="btn btn-sm rounded-pill extracurricular-report btn-extracurricular d-none"
                               data-student="<?= esc($student['id']) ?>" target="_blank">

                                <i class="bi bi-stars me-1"></i>
                                Extracurricular

                            </a>

                            <a href="<?= esc(base_url('student/dashboard/' . (int) $student['id']), 'attr') ?>"
                               class="btn btn-sm rounded-pill summary-report btn-summary d-none"
                               target="_blank">

                                <i class="bi bi-card-checklist me-1"></i>
                                Summary

                            </a>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <i class="bi bi-person-x fs-1 d-block mb-3"></i>

            <div class="fw-semibold text-white-50">
                No students found
            </div>

            <div class="small mt-1">
                There are no active students assigned to this class.
            </div>

        </div>

    <?php endif; ?>

</div>

<?= $this->endSection() ?>


<?= $this->section('script') ?>

<script>

$(document).ready(function () {

    $('#printClass').on('change', function () {
        if (this.value) {
            window.location.assign(this.value);
        }
    });

    const baseReportUrl =
        "<?= base_url('report-card/student') ?>";

    const baseExtracurricularUrl =
        "<?= base_url('report-card/extracurricular') ?>";


    // ============================================================
    // Academic Year → Term
    // ============================================================

    function refreshTerms() {

        const ay = $('#academicYear').val();
        const $term = $('#term');

        $term.find('option[data-ay]').each(function () {

            $(this).toggle(
                $(this).data('ay') == ay
            );

        });

        if (ay) {

            $term.prop('disabled', false);

            $term.find('option:first')
                .text('-- Select Term --');

        } else {

            $term.prop('disabled', true);
            $term.val('');

            $term.find('option:first')
                .text('-- Select Academic Year First --');
        }

        updateLinks();
    }


    // ============================================================
    // Build Student Report URLs
    // ============================================================

    function updateLinks() {

        const ay   = $('#academicYear').val();
        const term = $('#term').val();

        const selectedTerm = $('#term option:selected');
        const termNumber   = parseInt(selectedTerm.data('number'), 10);

        // Extracurricular management is only available for Term 2 / Term 4.
        const showExtracurricular = (termNumber === 2 || termNumber === 4);

        $('.view-report').each(function () {

            const studentId = $(this).data('student');

            if (ay && term) {

                const url =
                    baseReportUrl +
                    '/' + encodeURIComponent(studentId) +
                    '?class_id=<?= esc($class['id']) ?>' +
                    '&academic_year_id=' + encodeURIComponent(ay) +
                    '&term_id=' + encodeURIComponent(term);

                $(this)
                    .attr('href', url)
                    .removeClass('disabled');

            } else {

                $(this)
                    .attr('href', '#')
                    .addClass('disabled');

            }

        });

        $('.extracurricular-report').each(function () {

            const studentId = $(this).data('student');

            if (showExtracurricular && ay && term) {

                const url =
                    baseExtracurricularUrl +
                    '/' + encodeURIComponent(studentId) +
                    '?class_id=<?= esc($class['id']) ?>' +
                    '&academic_year_id=' + encodeURIComponent(ay) +
                    '&term_id=' + encodeURIComponent(term);

                $(this)
                    .attr('href', url)
                    .removeClass('disabled d-none');

            } else {

                $(this)
                    .attr('href', '#')
                    .addClass('d-none');

            }

        });

        // Summary button appears under the same condition as Extracurricular.
        $('.summary-report').each(function () {

            if (showExtracurricular && ay && term) {
                $(this).removeClass('d-none');
            } else {
                $(this).addClass('d-none');
            }

        });

    }


    $('#academicYear').on('change', function () {

        $('#term').val('');

        refreshTerms();

    });


    $('#term').on('change', function () {

        updateLinks();

    });


    // Prevent opening report before period is selected

    $('.view-report').on('click', function (e) {

        if ($(this).hasClass('disabled')) {

            e.preventDefault();

            Swal.fire({
                icon: 'info',
                title: 'Select Report Period',
                text: 'Please select Academic Year and Term first.'
            });

        }

    });


    refreshTerms();

});

</script>

<?= $this->endSection() ?>