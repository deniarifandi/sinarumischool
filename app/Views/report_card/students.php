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
        border-radius: 14px;
        padding: clamp(14px, 2vw, 22px);
    }

    .filter-card {
        background: rgba(255,255,255,.025);
        border: 1px solid rgba(255,255,255,.08);
        border-radius: 14px;
        height: 100%;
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

    .list-card {
        background: rgba(255,255,255,.03);
        border: 1px solid rgba(255,255,255,.1);
        border-radius: 14px;
        overflow: hidden;
    }

    .student-list-table {
        color: #e5e7eb;
        margin-bottom: 0;
    }

    .student-list-table thead th {
        background: rgba(255,255,255,.06);
        color: rgba(255,255,255,.65);
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        padding: 10px 14px;
        border-bottom: 1px solid rgba(255,255,255,.12);
        border-top: 0;
        white-space: nowrap;
    }

    .student-list-table tbody td {
        padding: 10px 14px;
        border-color: rgba(255,255,255,.07);
        vertical-align: middle;
        font-size: .88rem;
        background: transparent;
        color: #e5e7eb;
    }

    .student-list-table tbody tr:hover td {
        background: rgba(59, 130, 246, 0.08);
    }

    .student-list-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .report-toolbar {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 16px;
        align-items: center;
    }

    .report-header .badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .student-list-table {
        min-width: 870px;
    }

    .student-list-table th:last-child,
    .student-list-table td:last-child {
        width: 500px;
        min-width: 500px;
    }

    .student-actions {
        display: grid;
        grid-template-columns: 1.1fr 1.6fr 1fr 1fr;
        gap: 6px;
        align-items: center;
    }

    .student-actions .btn {
        width: 100%;
        min-width: 0;
        padding-inline: 8px;
        text-align: center;
        white-space: nowrap;
    }

    .row-num {
        width: 52px;
        text-align: center;
        color: rgba(255,255,255,.45);
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .student-name {
        font-weight: 600;
        color: #f3f4f6;
        line-height: 1.3;
    }

    .student-id {
        color: rgba(255,255,255,.45);
        font-size: .78rem;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .btn-summary {
        background: rgba(168, 85, 247, 0.16);
        border: 1px solid rgba(168, 85, 247, 0.35);
        color: #d8b4fe;
        font-weight: 600;
        font-size: .75rem;
        padding: 4px 12px;
        white-space: nowrap;
    }

    .btn-summary:hover {
        background: rgba(168, 85, 247, 0.28);
        border-color: rgba(168, 85, 247, 0.55);
        color: #f3e8ff;
    }

    .btn-cover {
        background: rgba(20, 184, 166, 0.14);
        border: 1px solid rgba(20, 184, 166, 0.35);
        color: #99f6e4;
        font-weight: 600;
        font-size: .75rem;
        padding: 4px 8px;
        white-space: nowrap;
    }

    .btn-cover:hover {
        background: rgba(20, 184, 166, 0.24);
        border-color: rgba(20, 184, 166, 0.55);
        color: #ccfbf1;
    }

    .btn-print-one {
        background: rgba(59, 130, 246, 0.14);
        border: 1px solid rgba(59, 130, 246, 0.35);
        color: #93c5fd;
        font-weight: 600;
        font-size: .75rem;
        padding: 4px 12px;
        white-space: nowrap;
    }

    .btn-print-one:hover {
        background: rgba(59, 130, 246, 0.24);
        border-color: rgba(59, 130, 246, 0.55);
        color: #dbeafe;
    }

    .bulk-bar {
        background: rgba(59, 130, 246, 0.08);
        border: 1px solid rgba(59, 130, 246, 0.2);
        border-radius: 12px;
        padding: 12px 14px;
    }

    .form-check-input.student-check {
        width: 1.05rem;
        height: 1.05rem;
        cursor: pointer;
        background-color: rgba(255,255,255,.08);
        border-color: rgba(255,255,255,.35);
    }
    .form-check-input.student-check:checked {
        background-color: #3b82f6;
        border-color: #3b82f6;
    }

    .empty-state {
        border: 1.5px dashed rgba(255,255,255,.12);
        border-radius: 14px;
        padding: 2.5rem;
        text-align: center;
        color: rgba(255,255,255,.45);
    }

    @media (max-width: 576px) {
        .report-header { padding: 14px; }
        .report-toolbar { grid-template-columns: 1fr; }
        .student-list-table { min-width: 900px; }
        .student-list-table thead th,
        .student-list-table tbody td {
            padding: 9px 10px;
        }
        .col-id { display: none; }
    }
</style>

<div class="container-fluid px-0 py-3">

    <!-- HEADER -->
    <div class="report-header mb-3">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <i class="bi bi-file-earmark-person-fill text-primary fs-5 me-2"></i>
                    <h5 class="fw-bold text-light mb-0">Student Report Card</h5>
                </div>
                <div class="text-white-50 small">
                    Pilih siswa untuk melihat ringkasan nilai / print report card.
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap justify-content-end">
                <a href="<?= esc(base_url('report-card/class/' . (int) ($class['id'] ?? 0) . '/bulk-edit'), 'attr') ?>" class="btn btn-sm btn-outline-info rounded-pill px-3">
                    <i class="bi bi-table me-1"></i> Bulk Edit Student Data
                </a>
                <a href="<?= base_url() ?>" class="btn btn-sm btn-outline-light rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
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

    <!-- FILTERS -->
    <div class="filter-card p-3 mb-3">
        <div class="d-flex align-items-center mb-2">
            <i class="bi bi-funnel-fill text-primary me-2"></i>
            <h6 class="text-light fw-bold mb-0" style="font-size:.9rem;">Print / View Options</h6>
        </div>
        <div class="row g-3 align-items-stretch">
            <?php if (!empty($canSelectClass)): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="printClass" class="form-label text-white-50 small mb-1">Class</label>
                    <select id="printClass" class="form-select custom-select-dark form-select-sm">
                        <?php foreach ($printClasses as $printClass): ?>
                            <option value="<?= esc(base_url('report-card/class/' . (int) $printClass['id']), 'attr') ?>"
                                <?= (int) $printClass['id'] === (int) $class['id'] ? 'selected' : '' ?>>
                                <?= esc($printClass['division_name'] . ' / ' . $printClass['grade_name'] . ' / ' . $printClass['class_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-12 col-md-6 col-xl-4">
                <label for="bulkTerm" class="form-label text-white-50 small mb-1">Term (untuk Print Report Card)</label>
                <select id="bulkTerm" class="form-select custom-select-dark form-select-sm">
                    <option value="">-- Pilih Term --</option>
                    <?php foreach (($terms ?? []) as $t): ?>
                        <option value="<?= (int) $t['id'] ?>">
                            <?= esc(($t['academic_year_name'] ?? '') . ' - ' . ($t['term_name'] ?? ('Term ' . ($t['number'] ?? '')))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-xl-4 d-flex align-items-end">
                <div class="small text-white-50 pb-2">
                    <i class="bi bi-info-circle me-1"></i>Pilih term dulu untuk aktifkan Print / Bulk Print.
                </div>
            </div>
        </div>
    </div>

    <!-- BULK ACTION BAR -->
    <div class="bulk-bar mb-3 report-toolbar">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="form-check mb-0">
                <input class="form-check-input student-check" type="checkbox" id="checkAllStudents">
                <label class="form-check-label text-light small fw-semibold" for="checkAllStudents">Pilih semua</label>
            </div>
            <span class="small text-white-50"><span id="selectedCount" class="fw-semibold text-light">0</span> siswa dipilih</span>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 js-bulk-print" data-type="nilai" disabled>
                <i class="bi bi-printer-fill me-1"></i> Print Raport Nilai
            </button>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 js-bulk-print" data-type="holistic" disabled>
                <i class="bi bi-file-earmark-text me-1"></i> Print Lampiran (Holistic)
            </button>
        </div>
    </div>

    <!-- STUDENT LIST -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="d-flex align-items-center gap-2">
            <h6 class="text-light fw-bold mb-0" style="font-size:.92rem;">
                <i class="bi bi-people-fill text-primary me-1"></i> Students
            </h6>
            <span class="badge bg-secondary bg-opacity-50 text-light" style="font-size:.7rem;"><?= count($students) ?></span>
        </div>
        <div class="small text-white-50 d-none d-sm-block">Centang siswa lalu klik Print Selected</div>
    </div>

    <?php if (!empty($students)): ?>
        <div class="list-card">
            <div class="table-responsive">
                <table class="table student-list-table align-middle">
                    <thead>
                        <tr>
                            <th style="width:44px;" class="text-center">
                                <input class="form-check-input student-check" type="checkbox" id="checkAllStudentsHead" title="Pilih semua">
                            </th>
                            <th class="row-num">#</th>
                            <th>Student Name</th>
                            <th class="col-id" style="width: 110px;">ID</th>
                            <th class="text-end" style="width: 210px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $index => $student): ?>
                            <?php $sid = (int) $student['id']; ?>
                            <tr>
                                <td class="text-center">
                                    <input class="form-check-input student-check student-item-check" type="checkbox"
                                           value="<?= $sid ?>" data-name="<?= esc($student['name'], 'attr') ?>">
                                </td>
                                <td class="row-num"><?= $index + 1 ?></td>
                                <td>
                                    <div class="student-name"><?= esc($student['name']) ?></div>
                                </td>
                                <td class="col-id">
                                    <span class="student-id">#<?= $sid ?></span>
                                </td>
                                <td class="text-end">
                                <div class="student-actions">
                                        <a href="<?= esc(base_url('student/dashboard/' . $sid), 'attr') ?>"
                                           class="btn btn-sm rounded-pill btn-summary"
                                           target="_blank" title="Summary">
                                            <i class="bi bi-card-checklist me-1"></i>Summary
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm rounded-pill btn-cover js-cover-one"
                                                data-student-id="<?= $sid ?>"
                                                title="Buka Report Cover">
                                            <i class="bi bi-journal-bookmark me-1"></i>Report Cover
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm rounded-pill btn-print-one js-print-one"
                                                data-student-id="<?= $sid ?>"
                                                data-student-name="<?= esc($student['name'], 'attr') ?>"
                                                data-type="nilai"
                                                disabled
                                                title="Pilih term dulu">
                                            <i class="bi bi-printer me-1"></i>Nilai
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm rounded-pill btn-print-one js-print-one"
                                                data-student-id="<?= $sid ?>"
                                                data-student-name="<?= esc($student['name'], 'attr') ?>"
                                                data-type="holistic"
                                                disabled
                                                title="Pilih term dulu">
                                            <i class="bi bi-file-earmark-text me-1"></i>Lampiran
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="small text-white-50 mt-2">
            <i class="bi bi-info-circle me-1"></i>Pilih term, centang siswa, lalu klik <b>Print Raport Nilai</b> atau <b>Print Lampiran (Holistic)</b>. Halaman bulk print akan terbuka di tab baru.
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-person-x fs-2 d-block mb-2"></i>
            <div class="fw-semibold text-white-50">No students found</div>
            <div class="small mt-1">There are no active students assigned to this class.</div>
        </div>
    <?php endif; ?>

</div>

<?= $this->endSection() ?>


<?= $this->section('script') ?>
<script>
$(document).ready(function () {
    var classId = <?= (int) ($class['id'] ?? 0) ?>;

    $('#printClass').on('change', function () {
        if (this.value) {
            window.location.assign(this.value);
        }
    });

    function getTermId() {
        return $('#bulkTerm').val() || '';
    }

    function reportUrl(studentId) {
        return '<?= rtrim(base_url('report-card/student'), '/') ?>/' + studentId + '?class_id=' + encodeURIComponent(classId) + '&term_id=' + encodeURIComponent(getTermId());
    }

    function coverUrl(studentId) {
        var url = '<?= rtrim(base_url('report-card/cover'), '/') ?>/' + studentId + '?class_id=' + encodeURIComponent(classId);
        var termId = getTermId();
        return termId ? url + '&term_id=' + encodeURIComponent(termId) : url;
    }

    function refreshBulkState() {
        var termId = getTermId();
        var hasTerm = !!termId;
        var checked = $('.student-item-check:checked').length;
        var total = $('.student-item-check').length;

        $('#selectedCount').text(checked);
        $('.js-bulk-print').prop('disabled', !hasTerm || checked === 0);
        $('.js-print-one').prop('disabled', !hasTerm).attr('title', hasTerm ? 'Pilih jenis print' : 'Pilih term dulu');

        var allChecked = total > 0 && checked === total;
        $('#checkAllStudents, #checkAllStudentsHead').prop('checked', allChecked);
    }

    $('#bulkTerm').on('change', refreshBulkState);

    $('#checkAllStudents, #checkAllStudentsHead').on('change', function () {
        var checked = $(this).is(':checked');
        $('.student-item-check, #checkAllStudents, #checkAllStudentsHead').prop('checked', checked);
        refreshBulkState();
    });

    $(document).on('change', '.student-item-check', function () {
        refreshBulkState();
    });

    $(document).on('click', '.js-print-one', function () {
        var termId = getTermId();
        if (!termId) {
            alert('Pilih term dulu.');
            return;
        }
        var studentId = $(this).data('student-id');
        var type = $(this).data('type') || 'nilai';
        window.open(reportUrl(studentId) + '&part=' + encodeURIComponent(type), '_blank');
    });

    $(document).on('click', '.js-cover-one', function () {
        window.open(coverUrl($(this).data('student-id')), '_blank');
    });

    $(document).on('click', '.js-bulk-print', function () {
        var termId = getTermId();
        if (!termId) {
            alert('Pilih term dulu.');
            return;
        }

        var ids = [];
        $('.student-item-check:checked').each(function () {
            ids.push($(this).val());
        });

        if (ids.length === 0) {
            alert('Pilih minimal 1 siswa.');
            return;
        }

        var type = $(this).data('type') || 'nilai';
        var label = (type === 'holistic') ? 'Lampiran (Holistic)' : 'Raport Nilai';
        var msg = 'Buka bulk print ' + label + ' untuk ' + ids.length + ' siswa?';
        if (!confirm(msg)) return;

        var params = new URLSearchParams();
        params.set('class_id', String(classId));
        params.set('term_id', String(termId));
        params.set('type', type);
        ids.forEach(function (id) { params.append('student_ids[]', String(id)); });

        window.open('<?= rtrim(base_url('report-card/bulk-print'), '/') ?>?' + params.toString(), '_blank');
    });

    refreshBulkState();
});
</script>
<?= $this->endSection() ?>
