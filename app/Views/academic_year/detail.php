<?= $this->extend('main') ?>
<?= $this->section('content') ?>

<!-- HEADER SECTION -->
<div class="card bg-light border-secondary shadow-sm mb-4">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="text-dark mb-0 fw-bold"><?= esc($academicYear['name']) ?></h4>
                <?= $academicYear['is_active'] ? '<span class="badge bg-success rounded-pill px-3">Aktif</span>' : '' ?>
            </div>
            <div class="text-dark-50 small">
                <i class="bi bi-calendar-range me-1"></i> 
                <?= esc($academicYear['start_date']) ?> <span class="mx-1">s/d</span> <?= esc($academicYear['end_date']) ?>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('academic-year') ?>" class="btn btn-outline-light rounded-pill px-4">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addSemesterModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Semester
            </button>
        </div>
    </div>
</div>

<!-- EMPTY STATE SEMESTER -->
<?php if (empty($semesters)): ?>
    <div class="text-center py-5 bg-light border border-secondary rounded shadow-sm">
        <i class="bi bi-folder2-open display-4 text-secondary mb-3"></i>
        <h5 class="text-dark">Belum Ada Semester</h5>
        <p class="text-dark-50 small mb-0">Silakan tambah semester untuk tahun ajaran ini terlebih dahulu.</p>
    </div>
<?php endif; ?>

<!-- SEMESTER LIST (FLAT CARDS) -->
<?php foreach ($semesters as $i => $semester): ?>
    <?php $terms = $termsBySemester[$semester['id']] ?? []; ?>
    
    <div class="card bg-light border-secondary mb-4 shadow-sm">
        <!-- Semester Header -->
        <div class="card-header border-secondary d-flex flex-column flex-sm-row justify-content-between align-items-sm-center py-3">
            <div class="d-flex align-items-center mb-2 mb-sm-0">
                <i class="bi bi-journal-bookmark-fill text-primary fs-4 me-3"></i>
                <div>
                    <h5 class="text-dark mb-0 fw-bold"><?= esc($semester['name']) ?></h5>
                    <small class="text-dark-50">Semester <?= esc($semester['number']) ?> &bull; <?= count($terms) ?> Term</small>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#editSemester<?= $semester['id'] ?>">
                    <i class="bi bi-pencil me-1"></i> Edit
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addTerm<?= $semester['id'] ?>">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Term
                </button>
            </div>
        </div>

        <!-- Term Data -->
        <div class="card-body p-0">
            <?php if (empty($terms)): ?>
                <div class="text-center py-4">
                    <p class="text-dark-50 small mb-0">Belum ada term di semester ini.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-secondary align-middle mb-0">
                        <thead class="table-active">
                            <tr>
                                <th class="text-center border-secondary" width="5%">#</th>
                                <th class="border-secondary">Nama Term</th>
                                <th class="border-secondary">Periode</th>
                                <th class="border-secondary">Report Date</th>
                                <th class="border-secondary">Status</th>
                                <th class="text-end border-secondary" width="25%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($terms as $term): ?>
                            <tr>
                                <td class="text-center fw-bold text-dark-50 border-secondary"><?= esc($term['number']) ?></td>
                                <td class="fw-semibold border-secondary"><?= esc($term['name']) ?></td>
                                <td class="text-dark-50 small border-secondary">
                                    <?= date('d M Y', strtotime($term['start_date'])) ?> &mdash; <?= date('d M Y', strtotime($term['end_date'])) ?>
                                </td>
                                <td class="text-dark-50 small border-secondary">
                                    <?= !empty($term['report_date'])
                                        ? date('d M Y', strtotime($term['report_date']))
                                        : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td class="border-secondary">
                                    <?php
                                        $sum = $termLockSummary[(int) $term['id']] ?? null;
                                        $label = $sum['label'] ?? (!empty($term['is_locked']) ? 'Locked' : 'Open');
                                        $tone  = $sum['tone'] ?? (!empty($term['is_locked']) ? 'danger' : 'success');
                                        $icon  = $sum['icon'] ?? (!empty($term['is_locked']) ? 'bi-lock-fill' : 'bi-unlock-fill');
                                        $badgeClass = 'bg-success bg-opacity-25 text-success border-success';
                                        if ($tone === 'danger') $badgeClass = 'bg-danger bg-opacity-25 text-danger border-danger';
                                        elseif ($tone === 'warning') $badgeClass = 'bg-warning bg-opacity-25 text-warning border-warning';
                                        $title = '';
                                        if ($sum) {
                                            $parts = [];
                                            $parts[] = $sum['open'] . ' open';
                                            $parts[] = $sum['locked'] . ' locked';
                                            if (!empty($sum['partial'])) $parts[] = $sum['partial'] . ' sebagian';
                                            if (!empty($sum['empty'])) $parts[] = $sum['empty'] . ' belum ada gradebook';
                                            $title = implode(', ', $parts);
                                        }
                                    ?>
                                    <span class="badge <?= $badgeClass ?> border rounded-pill px-2 py-1" <?= $title ? 'title="' . esc($title, 'attr') . '"' : '' ?>>
                                        <i class="bi <?= esc($icon) ?> me-1"></i> <?= esc($label) ?>
                                    </span>
                                    <?php if ($sum && ($sum['partial'] > 0 || $sum['empty'] > 0 || ($sum['open'] > 0 && $sum['locked'] > 0))): ?>
                                        <div class="small text-muted mt-1" style="font-size:.7rem; line-height:1.2;">
                                            <?= (int) $sum['open'] ?> open, <?= (int) $sum['locked'] ?> locked<?= $sum['partial'] > 0 ? ', ' . (int) $sum['partial'] . ' sebagian' : '' ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end border-secondary">
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editTerm<?= $term['id'] ?>" title="Edit Term">
                                            <i class="bi bi-pencil">edit</i>
                                        </button>
                                        <a href="<?= base_url('lock/terms/' . $term['id'] . '/manage') ?>" class="btn btn-sm btn-primary" title="Kelola lock term, per grade, dan per kelas">
                                            <i class="bi bi-lock-fill me-1"></i> Kelola Lock
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<!-- ============================================== -->
<!-- MODALS SECTION (Placed safely outside the loop wrapper) -->
<!-- ============================================== -->

<?php foreach ($semesters as $semester): ?>
    <?php $terms = $termsBySemester[$semester['id']] ?? []; ?>
    
    <!-- Edit Semester Modal -->
    <div class="modal fade" id="editSemester<?= $semester['id'] ?>" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="<?= base_url('academic-year/semester/' . $semester['id'] . '/update') ?>" class="modal-content bg-light text-dark shadow-lg border-secondary">
            <?= csrf_field() ?>
            <div class="modal-header border-secondary">
                <h6 class="modal-title fw-bold">Edit Semester</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label text-dark-50 small">Nomor</label>
                    <input type="number" name="number" class="form-control bg-light text-dark border-secondary" value="<?= esc($semester['number']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label text-dark-50 small">Nama Semester</label>
                    <input type="text" name="name" class="form-control bg-light text-dark border-secondary" value="<?= esc($semester['name']) ?>" required>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>
            </div>
        </form>
      </div>
    </div>

    <!-- Add Term Modal -->
    <div class="modal fade" id="addTerm<?= $semester['id'] ?>" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="<?= base_url('academic-year/semester/' . $semester['id'] . '/term/add') ?>" class="modal-content bg-light text-dark shadow-lg border-secondary">
            <?= csrf_field() ?>
            <div class="modal-header border-secondary">
                <h6 class="modal-title fw-bold">Tambah Term <span class="text-primary">- <?= esc($semester['name']) ?></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label text-dark-50 small">Nama Term</label>
                    <select name="name" class="form-select bg-light text-dark border-secondary" required>
                        <option value="">-- Pilih --</option>
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                            <option value="<?= $i ?>"><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                    <div class="form-text">Pilihan 1-4. Nomor term otomatis diisi oleh sistem.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-dark-50 small">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control bg-light text-dark border-secondary" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-dark-50 small">Tanggal Selesai</label>
                    <input type="date" name="end_date" class="form-control bg-light text-dark border-secondary" required>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4">Tambah Term</button>
            </div>
        </form>
      </div>
    </div>

    <!-- Edit Term Modals -->
    <?php foreach ($terms as $term): ?>
        <div class="modal fade" id="editTerm<?= $term['id'] ?>" tabindex="-1">
          <div class="modal-dialog modal-dialog-centered">
            <form method="post" action="<?= base_url('academic-year/term/' . $term['id'] . '/update') ?>" class="modal-content bg-light text-dark shadow-lg border-secondary">
                <?= csrf_field() ?>
                <div class="modal-header border-secondary">
                    <h6 class="modal-title fw-bold">Edit Term</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($term['is_locked']): ?>
                    <div class="alert alert-warning d-flex align-items-center small py-2 mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                        <div>Term ini sedang terkunci. Tanggal masih bisa diedit, tapi buka kunci lewat "Kelola Kunci" bila perlu ubah nilai.</div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label text-dark-50 small">Nama Term</label>
                            <select name="name" class="form-select bg-light text-dark border-secondary" required>
                                <?php for ($i = 1; $i <= 4; $i++): ?>
                                    <option value="<?= $i ?>" <?= (string) $term['name'] === (string) $i ? 'selected' : '' ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                            <div class="form-text">Pilihan 1-4. Nomor term otomatis mengikuti nama yang dipilih.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-dark-50 small">Tanggal Mulai</label>
                            <input type="date" name="start_date" class="form-control bg-light text-dark border-secondary" value="<?= esc($term['start_date']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-dark-50 small">Tanggal Selesai</label>
                            <input type="date" name="end_date" class="form-control bg-light text-dark border-secondary" value="<?= esc($term['end_date']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-dark-50 small">Report Date</label>
                            <input type="date" name="report_date" class="form-control bg-light text-dark border-secondary" value="<?= esc($term['report_date'] ?? '') ?>">
                            <div class="form-text">Tanggal ini akan muncul pada tanggal raport.</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>
                </div>
            </form>
          </div>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>

<!-- Add Semester Modal -->
<div class="modal fade" id="addSemesterModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="<?= base_url('academic-year/' . $academicYear['id'] . '/semester/add') ?>" class="modal-content bg-light text-dark shadow-lg border-secondary">
        <?= csrf_field() ?>
        <div class="modal-header border-secondary">
            <h6 class="modal-title fw-bold">Tambah Semester Baru</h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body row g-3">
            <div class="col-12">
                <label class="form-label text-dark-50 small">Nomor Semester</label>
                <input type="number" name="number" class="form-control bg-light text-dark border-secondary" placeholder="1" required>
            </div>
            <div class="col-12">
                <label class="form-label text-dark-50 small">Nama Semester</label>
                <input type="text" name="name" class="form-control bg-light text-dark border-secondary" placeholder="cth: Semester Ganjil" required>
            </div>
        </div>
        <div class="modal-footer border-secondary">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary px-4">Tambah Semester</button>
        </div>
    </form>
  </div>
</div>


<?= $this->endSection() ?>
