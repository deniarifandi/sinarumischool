<?= $this->extend('main') ?>
<?= $this->section('content') ?>

<?php
$termLocked = !empty($term['is_locked']);
$scheduled  = !empty($term['scheduled_lock_at']) ? $term['scheduled_lock_at'] : null;
?>

<style>
.lock-page .grade-card {
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 1px 2px rgba(0,0,0,.04);
    overflow: hidden;
}
.lock-page .grade-card + .grade-card { margin-top: 14px; }
.lock-page .grade-head {
    padding: 14px 16px;
    background: #f8fafc;
    border-bottom: 1px solid #eef2f7;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.lock-page .grade-title {
    font-weight: 700;
    color: #1f2937;
    margin: 0;
    font-size: 1rem;
}
.lock-page .grade-meta {
    font-size: .78rem;
    color: #6b7280;
    margin-top: 2px;
}
.lock-page .grade-body { padding: 14px 16px; }
.lock-page .class-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.lock-page .class-tile-form { margin: 0; }
.lock-page .class-tile {
    width: 92px;
    min-height: 74px;
    border-radius: 12px;
    border: 1px solid #d1d5db;
    background: #f9fafb;
    padding: 10px 8px;
    text-align: center;
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    transition: transform .08s ease, box-shadow .12s ease, border-color .12s ease;
    cursor: pointer;
    position: relative;
}
.lock-page .class-tile:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(0,0,0,.06);
}
.lock-page .class-tile:active { transform: translateY(0); }
.lock-page .class-tile .tile-name {
    font-weight: 700;
    font-size: .86rem;
    line-height: 1.2;
    color: #1f2937;
    word-break: break-word;
}
.lock-page .class-tile .tile-status {
    font-size: .67rem;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-weight: 600;
}
.lock-page .class-tile .tile-dot {
    width: 8px;
    height: 8px;
    border-radius: 3px;
    background: #9ca3af;
    flex: 0 0 8px;
}
.lock-page .class-tile .tile-count {
    font-size: .64rem;
    color: #6b7280;
    line-height: 1;
}
.lock-page .class-tile.is-locked {
    background: #fef2f2;
    border-color: #fca5a5;
}
.lock-page .class-tile.is-locked .tile-name { color: #991b1b; }
.lock-page .class-tile.is-locked .tile-status { color: #dc2626; }
.lock-page .class-tile.is-locked .tile-dot { background: #dc2626; }
.lock-page .class-tile.is-open {
    background: #f0fdf4;
    border-color: #86efac;
}
.lock-page .class-tile.is-open .tile-name { color: #166534; }
.lock-page .class-tile.is-open .tile-status { color: #16a34a; }
.lock-page .class-tile.is-open .tile-dot { background: #16a34a; }
.lock-page .class-tile.is-partial {
    background: #fffbeb;
    border-color: #fcd34d;
}
.lock-page .class-tile.is-partial .tile-name { color: #92400e; }
.lock-page .class-tile.is-partial .tile-status { color: #d97706; }
.lock-page .class-tile.is-partial .tile-dot { background: #f59e0b; }
.lock-page .class-tile.is-empty {
    background: #f9fafb;
    border-color: #d1d5db;
}
.lock-page .class-tile.is-empty .tile-name { color: #6b7280; }
.lock-page .class-tile.is-empty .tile-status { color: #9ca3af; }
.lock-page .class-tile.is-empty .tile-dot { background: #d1d5db; }
.lock-page .lock-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 18px;
    font-size: .78rem;
    color: #6b7280;
}
.lock-page .legend-item { display: inline-flex; align-items: center; gap: 6px; }
.lock-page .legend-dot {
    width: 12px; height: 12px; border-radius: 4px; border: 1px solid rgba(0,0,0,.08);
}
.lock-page .legend-dot.l-open { background: #86efac; }
.lock-page .legend-dot.l-locked { background: #fca5a5; }
.lock-page .legend-dot.l-partial { background: #fcd34d; }
.lock-page .legend-dot.l-empty { background: #e5e7eb; }
.lock-page .term-status-card {
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 1px 2px rgba(0,0,0,.04);
}
.lock-page .btn-soft-danger {
    background: #fef2f2; color: #dc2626; border: 1px solid #fecaca;
}
.lock-page .btn-soft-danger:hover { background: #fee2e2; color: #b91c1c; }
.lock-page .btn-soft-success {
    background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0;
}
.lock-page .btn-soft-success:hover { background: #dcfce7; color: #15803d; }
@media (max-width: 576px) {
    .lock-page .class-tile { width: 82px; min-height: 70px; }
}
</style>

<div class="lock-page">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <h5 class="text-light mb-1">Kelola Lock Term</h5>
            <div class="text-white-50 small">
                <?= esc($term['academic_year_name'] ?? '') ?> &middot; Term <?= esc($term['name']) ?>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('academic-year/' . (int) ($term['academic_year_id'] ?? 0)) ?>" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Academic Year
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success py-2 small"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 small"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?php
        // Overall summary across all grades/classes for this term.
        $sumClasses = 0; $sumOpen = 0; $sumLocked = 0; $sumPartial = 0; $sumEmpty = 0;
        $sumGbTotal = 0; $sumGbLocked = 0;
        foreach (($grades ?? []) as $_g) {
            foreach (($classesByGrade[(int) $_g['id']] ?? []) as $_c) {
                $sumClasses++;
                $_st = $gradebookStats[(int) $_c['id']] ?? null;
                $_t = $_st ? (int) $_st['total'] : 0;
                $_l = $_st ? (int) $_st['locked'] : 0;
                $sumGbTotal += $_t;
                $sumGbLocked += $_l;
                if ($_t === 0) { $sumEmpty++; }
                elseif ($_l === $_t) { $sumLocked++; }
                elseif ($_l === 0) { $sumOpen++; }
                else { $sumPartial++; }
            }
        }
        $sumWithGb = $sumClasses - $sumEmpty;

        // Term status derived from actual class/gradebook lock states.
        if ($sumWithGb === 0) {
            $termStatusLabel = 'Open';
            $termStatusBadge = 'bg-success';
            $termStatusIcon  = 'bi-unlock-fill';
        } elseif ($sumPartial === 0 && $sumLocked === $sumWithGb) {
            $termStatusLabel = 'Locked';
            $termStatusBadge = 'bg-danger';
            $termStatusIcon  = 'bi-lock-fill';
        } elseif ($sumPartial === 0 && $sumOpen === $sumWithGb) {
            $termStatusLabel = 'Open';
            $termStatusBadge = 'bg-success';
            $termStatusIcon  = 'bi-unlock-fill';
        } else {
            $termStatusLabel = 'Sebagian';
            $termStatusBadge = 'bg-warning text-dark';
            $termStatusIcon  = 'bi-dash-circle-fill';
        }
    ?>

    <div class="term-status-card mb-3">
        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center flex-wrap gap-2">
                <span class="fw-semibold text-dark">Status Term:</span>
                <span class="badge <?= $termStatusBadge ?> rounded-pill px-3 py-2">
                    <i class="bi <?= $termStatusIcon ?> me-1"></i> <?= esc($termStatusLabel) ?>
                </span>
                <span class="small text-muted">
                    (<?= $sumOpen ?> open, <?= $sumLocked ?> locked<?= $sumPartial > 0 ? ', ' . $sumPartial . ' sebagian' : '' ?><?= $sumEmpty > 0 ? ', ' . $sumEmpty . ' belum ada gradebook' : '' ?>)
                </span>
            </div>
            <div class="small text-muted">
                Klik kotak kelas untuk lock/unlock per kelas, atau gunakan tombol per grade.
            </div>
        </div>
    </div>
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-2">
        <div>
            <h6 class="text-light mb-1 fw-bold">Lock / Unlock per Grade atau Kelas</h6>
            <div class="small text-white-50">Satu klik pada kotak kelas untuk mengunci/membuka gradebook kelas tersebut.</div>
        </div>
        <div class="d-flex flex-column align-items-lg-end gap-2">
            <div class="lock-legend">
                <span class="legend-item"><span class="legend-dot l-open"></span>Open</span>
                <span class="legend-item"><span class="legend-dot l-locked"></span>Locked</span>
                <span class="legend-item"><span class="legend-dot l-partial"></span>Sebagian</span>
                <span class="legend-item"><span class="legend-dot l-empty"></span>Belum ada gradebook</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="post" action="<?= base_url('lock/terms/' . (int) $term['id'] . '/grade/lock-all') ?>" class="d-inline js-bulk-lock-form" data-scope="semua grade" data-name="semua kelas di term ini" data-action-type="lock">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_to" value="<?= esc(current_url()) ?>">
                    <input type="hidden" name="term_id" value="<?= (int) $term['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">
                        <i class="bi bi-lock-fill me-1"></i> Lock semua grade
                    </button>
                </form>
                <form method="post" action="<?= base_url('lock/terms/' . (int) $term['id'] . '/grade/unlock-all') ?>" class="d-inline js-bulk-lock-form" data-scope="semua grade" data-name="semua kelas di term ini" data-action-type="unlock">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_to" value="<?= esc(current_url()) ?>">
                    <input type="hidden" name="term_id" value="<?= (int) $term['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-success">
                        <i class="bi bi-unlock-fill me-1"></i> Unlock semua grade
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="alert alert-light border py-2 px-3 mb-3 small" style="border-radius:10px;">
        <div class="d-flex flex-wrap gap-2 gap-md-3 align-items-center">
            <span class="fw-semibold text-dark">Ringkasan term ini:</span>
            <span><span class="fw-bold text-dark"><?= $sumClasses ?></span> kelas</span>
            <span class="text-muted">|</span>
            <span><span class="fw-bold text-success"><?= $sumOpen ?></span> open</span>
            <span><span class="fw-bold text-danger"><?= $sumLocked ?></span> locked</span>
            <?php if ($sumPartial > 0): ?>
                <span><span class="fw-bold text-warning"><?= $sumPartial ?></span> sebagian</span>
            <?php endif; ?>
            <?php if ($sumEmpty > 0): ?>
                <span><span class="fw-bold text-secondary"><?= $sumEmpty ?></span> belum ada gradebook</span>
            <?php endif; ?>
            <span class="text-muted">|</span>
            <span class="text-muted"><span class="fw-semibold text-dark"><?= $sumGbLocked ?>/<?= $sumGbTotal ?></span> entri gradebook terkunci</span>
        </div>
        <?php if ($sumEmpty > 0): ?>
            <div class="text-muted mt-1" style="font-size:.74rem;">
                <i class="bi bi-info-circle me-1"></i>"Belum ada gradebook" = kelas belum punya entri gradebook untuk term ini (belum ada kombinasi mapel/gradebook yang dibuat), jadi belum bisa dihitung lock/open.
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($grades ?? [])): ?>
        <div class="alert alert-secondary">Tidak ada grade untuk divisi ini.</div>
    <?php else: ?>
        <?php foreach (($grades ?? []) as $g): ?>
            <?php
                $gradeClasses = ($classesByGrade[(int) $g['id']] ?? []);
                $gradeTotal = 0; $gradeLocked = 0;
                $classLockedCount = 0; $classOpenCount = 0; $classPartialCount = 0; $classEmptyCount = 0;
                foreach ($gradeClasses as $gc) {
                    $st = $gradebookStats[(int) $gc['id']] ?? null;
                    $ct = $st ? (int) $st['total'] : 0;
                    $clc = $st ? (int) $st['locked'] : 0;
                    $gradeTotal += $ct;
                    $gradeLocked += $clc;
                    if ($ct === 0) { $classEmptyCount++; }
                    elseif ($clc === $ct) { $classLockedCount++; }
                    elseif ($clc === 0) { $classOpenCount++; }
                    else { $classPartialCount++; }
                }
                $classCount = count($gradeClasses);
                $classesWithGb = $classCount - $classEmptyCount;

                // Status based on classes that actually have gradebooks.
                // Empty classes (no gradebook) do NOT make the grade "Campuran".
                $gradeStatus = 'Campuran';
                $gradeBadge = 'bg-warning text-dark';
                if ($classCount === 0) {
                    $gradeStatus = 'Tidak ada kelas';
                    $gradeBadge = 'bg-secondary';
                } elseif ($classesWithGb === 0) {
                    $gradeStatus = 'Belum ada gradebook';
                    $gradeBadge = 'bg-secondary';
                } elseif ($classPartialCount === 0 && $classLockedCount === $classesWithGb) {
                    $gradeStatus = 'Semua terkunci';
                    $gradeBadge = 'bg-danger';
                } elseif ($classPartialCount === 0 && $classOpenCount === $classesWithGb) {
                    $gradeStatus = 'Semua terbuka';
                    $gradeBadge = 'bg-success';
                } else {
                    $gradeStatus = 'Campuran';
                    $gradeBadge = 'bg-warning text-dark';
                }
            ?>
            <div class="grade-card">
                <div class="grade-head">
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="grade-title"><?= esc($g['grade_name']) ?></div>
                            <span class="badge <?= $gradeBadge ?> rounded-pill" style="font-size:.68rem;"><?= esc($gradeStatus) ?></span>
                        </div>
                        <div class="grade-meta mt-1">
                            <?= $classCount ?> kelas
                            <?php if ($classesWithGb > 0): ?>
                                &middot; <span class="text-success fw-semibold"><?= $classOpenCount ?> open</span>
                                &middot; <span class="text-danger fw-semibold"><?= $classLockedCount ?> locked</span>
                                <?php if ($classPartialCount > 0): ?>
                                    &middot; <span class="text-warning fw-semibold"><?= $classPartialCount ?> sebagian</span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($classEmptyCount > 0): ?>
                                &middot; <span class="text-muted"><?= $classEmptyCount ?> belum ada gradebook</span>
                            <?php endif; ?>
                            <span class="text-muted">&middot; <?= $gradeLocked ?>/<?= $gradeTotal ?> entri gradebook terkunci</span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="post" action="<?= base_url('lock/terms/' . (int) $term['id'] . '/grade/lock') ?>" class="d-inline js-bulk-lock-form" data-scope="grade" data-name="<?= esc($g['grade_name'], 'attr') ?>" data-action-type="lock">
                            <?= csrf_field() ?>
                            <input type="hidden" name="return_to" value="<?= esc(current_url()) ?>">
                            <input type="hidden" name="term_id" value="<?= (int) $term['id'] ?>">
                            <input type="hidden" name="grade_id" value="<?= (int) $g['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-soft-danger" <?= empty($gradeClasses) ? 'disabled' : '' ?>>
                                <i class="bi bi-lock-fill me-1"></i> Lock semua
                            </button>
                        </form>
                        <form method="post" action="<?= base_url('lock/terms/' . (int) $term['id'] . '/grade/unlock') ?>" class="d-inline js-bulk-lock-form" data-scope="grade" data-name="<?= esc($g['grade_name'], 'attr') ?>" data-action-type="unlock">
                            <?= csrf_field() ?>
                            <input type="hidden" name="return_to" value="<?= esc(current_url()) ?>">
                            <input type="hidden" name="term_id" value="<?= (int) $term['id'] ?>">
                            <input type="hidden" name="grade_id" value="<?= (int) $g['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-soft-success" <?= empty($gradeClasses) ? 'disabled' : '' ?>>
                                <i class="bi bi-unlock-fill me-1"></i> Unlock semua
                            </button>
                        </form>
                    </div>
                </div>
                <div class="grade-body">
                    <?php if (empty($gradeClasses)): ?>
                        <span class="text-muted small">Belum ada kelas.</span>
                    <?php else: ?>
                        <div class="class-grid">
                            <?php foreach ($gradeClasses as $cl): ?>
                                <?php
                                    $st = $gradebookStats[(int) $cl['id']] ?? ['total' => 0, 'locked' => 0];
                                    $total = (int) $st['total'];
                                    $lockedCount = (int) $st['locked'];
                                    $isEmpty = $total === 0;
                                    $isLocked = (!$isEmpty && $lockedCount === $total);
                                    $isOpen = (!$isEmpty && $lockedCount === 0);
                                    $isPartial = (!$isEmpty && $lockedCount > 0 && $lockedCount < $total);

                                    if ($isLocked) {
                                        $stateClass = 'is-locked';
                                        $statusLabel = 'Locked';
                                        $icon = 'bi-lock-fill';
                                        $action = 'unlock';
                                        $actionLabel = 'UNLOCK';
                                    } elseif ($isOpen) {
                                        $stateClass = 'is-open';
                                        $statusLabel = 'Open';
                                        $icon = 'bi-unlock-fill';
                                        $action = 'lock';
                                        $actionLabel = 'LOCK';
                                    } elseif ($isPartial) {
                                        $stateClass = 'is-partial';
                                        $statusLabel = 'Sebagian';
                                        $icon = 'bi-dash-circle-fill';
                                        $action = 'lock';
                                        $actionLabel = 'LOCK';
                                    } else {
                                        $stateClass = 'is-empty';
                                        $statusLabel = 'Kosong';
                                        $icon = 'bi-circle';
                                        $action = 'lock';
                                        $actionLabel = 'LOCK';
                                    }

                                    $title = $cl['class_name'] . ' ? ' . $statusLabel;
                                    if (!$isEmpty) $title .= ' (' . $lockedCount . '/' . $total . ' gradebook)';
                                    $title .= '. Klik untuk ' . strtolower($actionLabel) . '.';
                                ?>
                                <form method="post" action="<?= base_url('lock/terms/' . (int) $term['id'] . '/class/' . $action) ?>" class="class-tile-form js-bulk-lock-form" data-scope="kelas" data-name="<?= esc($cl['class_name'], 'attr') ?>" data-action-type="<?= $action ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_to" value="<?= esc(current_url()) ?>">
                                    <input type="hidden" name="term_id" value="<?= (int) $term['id'] ?>">
                                    <input type="hidden" name="class_id" value="<?= (int) $cl['id'] ?>">
                                    <button type="submit" class="class-tile <?= $stateClass ?>" title="<?= esc($title, 'attr') ?>">
                                        <span class="tile-name"><?= esc($cl['class_name']) ?></span>
                                        <span class="tile-status"><span class="tile-dot"></span><i class="bi <?= $icon ?>"></i><span><?= $statusLabel ?></span></span>
                                        <span class="tile-count">
                                            <?php if ($isEmpty): ?>
                                                no gradebook
                                            <?php else: ?>
                                                <?= $lockedCount ?>/<?= $total ?>
                                            <?php endif; ?>
                                        </span>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
(function () {
    document.querySelectorAll('form.js-bulk-lock-form').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            var scope = f.getAttribute('data-scope') || 'item';
            var name = f.getAttribute('data-name') || '';
            var actionType = (f.getAttribute('data-action-type') || '').toLowerCase();

            // fallback: detect from button text
            if (!actionType) {
                var submitBtn = f.querySelector('button[type="submit"]');
                actionType = (submitBtn && (submitBtn.textContent || '').toLowerCase().indexOf('unlock') !== -1) ? 'unlock' : 'lock';
            }

            var actionText = actionType === 'unlock' ? 'UNLOCK' : 'LOCK';
            var msg = actionText + ' semua gradebook yang sudah ada untuk ' + scope + ' "' + name + '" pada term ini?' +
                '\n\nCatatan: gradebook baru yang dibuat setelah ini tetap mengikuti status lock term.';
            if (!confirm(msg)) e.preventDefault();
        });
    });
})();
</script>

<?= $this->endSection() ?>
