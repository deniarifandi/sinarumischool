<?= $this->extend('main') ?>
<?= $this->section('content') ?>

<style>
    .bulk-student-card {
        background: rgba(255,255,255,.035);
        border: 1px solid rgba(255,255,255,.1);
        border-radius: 14px;
        overflow: hidden;
    }
    .bulk-student-toolbar {
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:12px;
        flex-wrap:wrap;
        padding:16px;
        border-bottom:1px solid rgba(255,255,255,.1);
    }
    .bulk-grid-wrap { max-height: calc(100vh - 260px); overflow:auto; }
    .bulk-student-grid { width:max-content; min-width:100%; border-collapse:separate; border-spacing:0; margin:0; }
    .bulk-student-grid th,
    .bulk-student-grid td { min-width:170px; padding:5px; border-right:1px solid rgba(255,255,255,.09); border-bottom:1px solid rgba(255,255,255,.09); background:#162235; }
    .bulk-student-grid th { position:sticky; top:0; z-index:3; background:#22334b; color:#f1f5f9; font-size:.76rem; white-space:nowrap; }
    .bulk-student-grid .student-fixed { position:sticky; left:0; z-index:2; min-width:60px; background:#1d2a3e; }
    .bulk-student-grid .student-name-fixed { position:sticky; left:60px; z-index:2; min-width:90px; background:#1d2a3e; }
    .bulk-student-grid thead .student-fixed,
    .bulk-student-grid thead .student-name-fixed { z-index:5; background:#22334b; }
    .bulk-cell {
        display:block;
        width:100%;
        min-width:158px;
        height:34px;
        min-height:34px;
        max-height:110px;
        resize:vertical;
        padding:6px 8px;
        border:1px solid rgba(148,163,184,.35);
        border-radius:5px;
        color:#f8fafc;
        background:#0f172a;
        font-size:.8rem;
        white-space:pre-wrap;
    }
    .bulk-cell:focus { outline:2px solid #38bdf8; outline-offset:-1px; background:#13243a; }
    .bulk-row-number { color:rgba(255,255,255,.7); text-align:center; font-size:.8rem; }
    .bulk-student-id { color:rgba(255,255,255,.55); font-size:.75rem; }
    .bulk-note { color:rgba(255,255,255,.65); font-size:.82rem; }
    @media(max-width:700px) {
        .bulk-grid-wrap { max-height:calc(100vh - 310px); }
        .bulk-student-grid .student-name-fixed { min-width:90px; }
    }
</style>

<div class="container-fluid px-0 py-3">
    <div class="bulk-student-card">
        <div class="bulk-student-toolbar">
            <div>
                <h5 class="text-light fw-bold mb-1">Bulk Edit Student Data</h5>
                <div class="text-white-50 small">
                    <?= esc($class['grade_name'] ?? '-') ?> / <?= esc($class['class_name'] ?? '-') ?>
                    &middot; <?= count($students) ?> students
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="<?= esc(base_url('report-card/class/' . (int) $class['id']), 'attr') ?>" class="btn btn-sm btn-outline-light">Back to class</a>
                <button type="submit" form="bulk-student-form" class="btn btn-sm btn-primary px-3">
                    <i class="bi bi-save me-1"></i>Save All
                </button>
            </div>
        </div>

        <?php if (session('success')): ?>
            <div class="alert alert-success m-3 mb-0"><?= esc(session('success')) ?></div>
        <?php endif; ?>
        <?php if (session('error')): ?>
            <div class="alert alert-danger m-3 mb-0"><?= esc(session('error')) ?></div>
        <?php endif; ?>

        <div class="p-3 pb-2 bulk-note">
            Paste a rectangular range from Excel: click the first destination cell, then press Ctrl+V. Use Tab between columns and Enter for each student row. Gender accepts L/P or Male/Female. Dates accept Excel date values, YYYY-MM-DD, DD/MM/YYYY, or month names (for example, 8 Mei 2014). A combined value such as “Malang, 20 October 2019” is split into Birth Place and Birthdate. Leave a cell blank or enter NULL to clear it. Save All applies the edited table to this class.
        </div>

        <?php $bulkInput = session()->getFlashdata('bulk_input') ?? []; ?>
        <form id="bulk-student-form" method="post" action="<?= esc(base_url('report-card/class/' . (int) $class['id'] . '/bulk-edit'), 'attr') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="bulk_payload" id="bulkPayload">
            <div class="bulk-grid-wrap">
                <table class="bulk-student-grid">
                    <thead>
                        <tr>
                            <th class="student-fixed">#</th>
                            <th class="student-name-fixed">Student ID</th>
                            <?php foreach ($fields as $field => $label): ?>
                                <th><?= esc($label) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $rowIndex => $student): ?>
                            <?php $studentId = (int) $student['id']; ?>
                            <tr data-student-row="<?= $rowIndex ?>" data-student-id="<?= $studentId ?>">
                                <td class="student-fixed bulk-row-number"><?= $rowIndex + 1 ?></td>
                                <td class="student-name-fixed">
                                    <span class="bulk-student-id">#<?= $studentId ?></span>
                                </td>
                                <?php foreach (array_keys($fields) as $colIndex => $field): ?>
                                    <?php $fieldLabel = $fields[$field]; ?>
                                    <?php $value = $bulkInput[$studentId][$field] ?? ($student[$field] ?? ''); ?>
                                    <?php if (in_array($field, ['birthdate', 'admission_date', 'exit_date'], true) && preg_match('/^0{4}[-\/.]0{1,2}[-\/.]0{1,2}/', (string) $value)): ?>
                                        <?php $value = ''; ?>
                                    <?php endif; ?>
                                    <td>
                                        <textarea class="bulk-cell" rows="1"
                                            data-grid-cell
                                            data-grid-row="<?= $rowIndex ?>"
                                            data-grid-col="<?= $colIndex ?>"
                                            data-student-id="<?= $studentId ?>"
                                            data-field="<?= esc($field, 'attr') ?>"
                                            aria-label="<?= esc($fieldLabel . ' for ' . ($student['name'] ?? ''), 'attr') ?>"><?= esc((string) $value) ?></textarea>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script>
(function () {
    var form = document.getElementById('bulk-student-form');
    var payloadInput = document.getElementById('bulkPayload');
    var cells = Array.prototype.slice.call(document.querySelectorAll('[data-grid-cell]'));
    var cellMap = new Map();

    cells.forEach(function (cell) {
        cellMap.set(cell.dataset.gridRow + ':' + cell.dataset.gridCol, cell);
    });

    function parseTsv(text) {
        var rows = [];
        var row = [];
        var value = '';
        var quoted = false;

        for (var i = 0; i < text.length; i++) {
            var ch = text[i];
            if (quoted) {
                if (ch === '"' && text[i + 1] === '"') { value += '"'; i++; }
                else if (ch === '"') quoted = false;
                else value += ch;
            } else if (ch === '"' && value === '') {
                quoted = true;
            } else if (ch === '\t') {
                row.push(value); value = '';
            } else if (ch === '\n') {
                row.push(value); rows.push(row); row = []; value = '';
            } else if (ch !== '\r') {
                value += ch;
            }
        }
        row.push(value);
        if (row.length > 1 || row[0] !== '' || rows.length === 0) rows.push(row);
        if (rows.length > 1 && rows[rows.length - 1].length === 1 && rows[rows.length - 1][0] === '') rows.pop();
        return rows;
    }

    document.addEventListener('paste', function (event) {
        var startCell = event.target.closest('[data-grid-cell]');
        var clipboard = event.clipboardData;
        if (!startCell || !clipboard) return;
        var text = clipboard.getData('text/plain');
        if (!/[\t\r\n]/.test(text)) return;

        event.preventDefault();
        var matrix = parseTsv(text);
        var startRow = Number(startCell.dataset.gridRow);
        var startCol = Number(startCell.dataset.gridCol);
        matrix.forEach(function (pasteRow, rowOffset) {
            pasteRow.forEach(function (value, colOffset) {
                var cell = cellMap.get((startRow + rowOffset) + ':' + (startCol + colOffset));
                if (cell) {
                    cell.value = value;
                    cell.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        });
    });

    form.addEventListener('submit', function () {
        var payload = {};
        cells.forEach(function (cell) {
            var studentId = cell.dataset.studentId;
            if (!payload[studentId]) payload[studentId] = {};
            payload[studentId][cell.dataset.field] = cell.value;
        });
        payloadInput.value = JSON.stringify(payload);
    });
})();
</script>
<?= $this->endSection() ?>
