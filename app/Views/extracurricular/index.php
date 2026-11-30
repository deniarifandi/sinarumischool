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

    .empty-state {
        border: 1.5px dashed rgba(255, 255, 255, .12);
        border-radius: 16px;
        padding: 3rem;
        text-align: center;
        color: rgba(255, 255, 255, .45);
    }

    .custom-select-dark {
        background-color: rgba(0, 0, 0, .25);
        border: 1px solid rgba(255, 255, 255, .1);
        color: #e2e8f0;
        border-radius: 10px;
    }

    .custom-select-dark:focus {
        background-color: rgba(0, 0, 0, .4);
        border-color: #3b82f6;
        color: #fff;
        box-shadow: 0 0 0 .2rem rgba(59, 130, 246, .2);
    }

    .custom-select-dark option {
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
                        Extracurricular
                    </h5>
                </div>

                <div class="text-white-50 small">
                    Manage the list of extracurricular activities available in the school.
                </div>
            </div>

            <a href="<?= base_url() ?>"
               class="btn btn-sm btn-outline-light rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i>
                Back
            </a>

        </div>

    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success py-2 mb-3"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <!-- FILTER -->
    <div class="d-flex justify-content-between align-items-center mb-3">

        <div class="d-flex align-items-center gap-2">

            <label class="text-white-50 small mb-0 me-1">Division:</label>
            <select id="divisionFilter" class="form-select form-select-sm custom-select-dark" style="width:auto;">
                <option value="">-- All Divisions --</option>
                <?php foreach ($divisions as $d): ?>
                    <option value="<?= esc($d['id']) ?>" <?= (string) $d['id'] === (string) $divisionId ? 'selected' : '' ?>>
                        <?= esc($d['division_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

        </div>

        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#createModal">
            <i class="bi bi-plus-lg me-1"></i>Add Extracurricular
        </button>

    </div>

    <!-- TABLE -->
    <div class="glass-card">

        <?php if (!empty($extracurriculars)): ?>

            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Division</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($extracurriculars as $e):
                        $divisionName = '-';
                        foreach ($divisions as $d) {
                            if ((int) $d['id'] === (int) $e['division_id']) {
                                $divisionName = $d['division_name'];
                                break;
                            }
                        }
                    ?>
                    <tr>
                        <td><?= esc($e['name']) ?></td>
                        <td><?= esc($divisionName) ?></td>
                        <td><?= esc($e['description'] ?? '') ?></td>
                        <td>
                            <?= $e['is_active']
                                ? '<span class="badge bg-success">Active</span>'
                                : '<span class="badge bg-secondary">Inactive</span>' ?>
                        </td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary btn-edit"
                                    data-id="<?= esc($e['id']) ?>"
                                    data-name="<?= esc($e['name'], 'attr') ?>"
                                    data-division="<?= esc($e['division_id']) ?>"
                                    data-description="<?= esc($e['description'] ?? '', 'attr') ?>"
                                    data-active="<?= esc($e['is_active']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#editModal">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('extracurricular/' . (int) $e['id'] . '/delete') ?>" class="d-inline"
                                  onsubmit="return confirm('Hapus extracurricular ini?')">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>

            <div class="empty-state text-center py-5">
                <i class="bi bi-stars fs-1 d-block mb-3 text-success"></i>
                <div class="fw-semibold text-white-50">No extracurriculars yet</div>
                <div class="small mt-1">Click "Add Extracurricular" to create one.</div>
            </div>

        <?php endif; ?>

    </div>

</div>

<!-- CREATE MODAL -->
<div class="modal fade" id="createModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="<?= base_url('extracurricular/create') ?>" class="modal-content">
        <?= csrf_field() ?>
        <div class="modal-header">
            <h6 class="modal-title">Add Extracurricular</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-2">
                <label class="form-label small">Division</label>
                <select name="division_id" class="form-select form-select-sm" required>
                    <option value="">-- pilih divisi --</option>
                    <?php foreach ($divisions as $d): ?>
                        <option value="<?= esc($d['id']) ?>"><?= esc($d['division_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label small">Name</label>
                <input type="text" name="name" class="form-control form-control-sm" placeholder="cth: Basketball" required>
            </div>
            <div class="mb-2">
                <label class="form-label small">Description</label>
                <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="Optional description"></textarea>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" checked id="createActive">
                <label class="form-check-label small" for="createActive">Active</label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-success">Save</button>
        </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="" class="modal-content" id="editForm">
        <?= csrf_field() ?>
        <div class="modal-header">
            <h6 class="modal-title">Edit Extracurricular</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-2">
                <label class="form-label small">Name</label>
                <input type="text" name="name" class="form-control form-control-sm" id="editName" required>
            </div>
            <div class="mb-2">
                <label class="form-label small">Description</label>
                <textarea name="description" class="form-control form-control-sm" rows="2" id="editDescription"></textarea>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editActive">
                <label class="form-check-label small" for="editActive">Active</label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-success">Save</button>
        </div>
    </form>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script>
$(document).ready(function () {

    $('#divisionFilter').on('change', function () {
        const v = this.value;
        window.location.assign("<?= base_url('extracurricular') ?>" + (v ? '?division=' + v : ''));
    });

    $('.btn-edit').on('click', function () {
        const id          = $(this).data('id');
        const name        = $(this).data('name');
        const description = $(this).data('description');
        const active      = $(this).data('active');

        $('#editName').val(name);
        $('#editDescription').val(description);
        $('#editActive').prop('checked', active == 1);
        $('#editForm').attr('action', "<?= base_url('extracurricular') ?>" + '/' + id + '/update');
    });

});
</script>
<?= $this->endSection() ?>