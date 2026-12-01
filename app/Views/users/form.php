<?= $this->extend('./main') ?>
<?= $this->section('content') ?>

<?php
$isEdit = isset($user) && isset($user['id']);
$action = $isEdit ? base_url('users/save/'.$user['id']) : base_url('users/save');
$title  = $isEdit ? 'Edit User' : 'Create User';
function val($v){ return esc($v ?? ''); }
function filePath($p){ return $p ? base_url($p) : ''; }
function isImage($p){ return $p && (bool)preg_match('/\.(jpe?g|png|gif|webp)$/i', $p); }
$sections = [
  1 => ['Akun',      'bi-person-gear'],
  2 => ['Data Pribadi','bi-person-vcard'],
  3 => ['Kontak',    'bi-telephone'],
  4 => ['BPJS & KKB','bi-shield-check'],
  5 => ['Dokumen',   'bi-files'],
];
?>

<?php if (session('error')): ?>
  <div class="alert alert-danger"><?= session('error') ?></div>
<?php endif; ?>
<?php if (session('success')): ?>
  <div class="alert alert-success">
    <i class="bi bi-check-circle me-1"></i><?= session('success') ?>
  </div>
<?php endif; ?>

<style>
  .ue-header{
      display:flex; align-items:center; justify-content:space-between; gap:1rem;
      margin-bottom:1.1rem; color:#fff;
    }
    .ue-header h4{ margin:0; font-weight:700; letter-spacing:-.2px; }
    .ue-header .muted{ color:#94a3b8; font-size:.82rem; }

    /* Stepper nav */
    .ue-nav{
      display:flex; gap:.5rem; flex-wrap:wrap;
      position:sticky; top:0; z-index:20;
      background:#ffffff; backdrop-filter:blur(10px);
      padding:.5rem; border-radius:12px; margin-bottom:1.2rem;
      border:1px solid #e2e8f0; box-shadow:0 6px 18px rgba(0,0,0,.08);
    }
    .ue-nav a{
      display:inline-flex; align-items:center; gap:.45rem;
      padding:.5rem .9rem; border-radius:8px; cursor:pointer;
      color:#475569; text-decoration:none; font-size:.84rem; font-weight:600;
      transition:all .18s ease; flex:1 1 auto; justify-content:center;
      border:1px solid transparent; white-space:nowrap;
    }
    .ue-nav a i{ font-size:.95rem; }
    .ue-nav a:hover{ background:#f1f5f9; color:#0f172a; }
    .ue-nav a.active{
      background:var(--accent-color,#3b82f6); color:#fff;
      box-shadow:0 6px 16px -4px var(--accent-glow,rgba(59,130,246,.5));
    }
    .ue-nav a.error-dot{ border-color:#f43f5e; }

    /* Layout */
    .ue-grid{ display:grid; grid-template-columns:300px 1fr; gap:1.2rem; align-items:start; }
    @media(max-width:991px){ .ue-grid{ grid-template-columns:1fr; } }

    .ue-card{
      background:#ffffff; border:1px solid #e2e8f0;
      border-radius:14px; padding:1.2rem; margin-bottom:1.2rem;
      box-shadow:0 2px 8px rgba(15,23,42,.08);
    }
    .ue-card-title{
      display:flex; align-items:center; gap:.55rem; font-weight:700;
      color:#0f172a; font-size:.78rem; letter-spacing:.5px; margin-bottom:1rem;
      text-transform:uppercase; color:#3b82f6;
    }
    .ue-card-title i{ font-size:1rem; }

    /* Profile panel */
    .profile-avatar{ width:150px; height:150px; border-radius:50%; object-fit:cover; margin:0 auto; display:block; border:3px solid #e2e8f0; }
    .profile-avatar.placeholder{
      background:#f8fafc; display:flex; align-items:center; justify-content:center;
      color:#94a3b8; border:2px dashed #cbd5e1;
    }
    .profile-avatar.placeholder i{ font-size:2.2rem; }

    /* Compact fields */
    .ue-grid .form-control, .ue-grid .form-select{ background:#ffffff; border-color:#cbd5e1; color:#0f172a; font-size:.85rem; }
    .ue-grid .form-control:focus, .ue-grid .form-select:focus{ background:#fff; color:#0f172a; border-color:#3b82f6; box-shadow:0 0 0 .18rem rgba(59,130,246,.15); }
    .ue-grid .form-label{ font-size:.78rem; color:#64748b; font-weight:600; margin-bottom:.3rem; }
    .ue-grid input[readonly], .ue-grid input[disabled]{ background:#f1f5f9; color:#94a3b8; }
    .ue-grid .form-control::placeholder{ color:#cbd5e1; }

    /* File upload tiles */
    .ue-file{
      display:flex; align-items:center; gap:.85rem;
      background:#f8fafc; border:1px solid #e2e8f0; border-radius:11px; padding:.8rem;
      margin-bottom:.7rem;
    }
    .ue-file .thumb{
      width:56px; height:56px; border-radius:9px; object-fit:cover; flex-shrink:0;
      background:#eef2f7; border:1px solid #e2e8f0;
    }
    .ue-file .thumb.placeholder{ display:flex; align-items:center; justify-content:center; color:#3b82f6; font-size:1.3rem; }
    .ue-file .info{ flex:1; min-width:0; }
    .ue-file .info .name{ font-weight:600; color:#0f172a; font-size:.85rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .ue-file .info .meta{ font-size:.75rem; color:#94a3b8; }
    .ue-file .info .stat{ font-size:.72rem; font-weight:600; }
    .ue-file .stat-exists{ color:#10b981; }
    .ue-file .stat-none{ color:#94a3b8; }

    /* Sticky footer */
    .ue-sticky-footer{
      position:sticky; bottom:0; z-index:20;
      display:flex; justify-content:flex-end; gap:.6rem;
      padding:1rem 1.3rem; margin:1.4rem 0 0;
      background:#ffffff; backdrop-filter:blur(10px);
      border-top:1px solid #e2e8f0; border-radius:0 0 14px 14px;
      box-shadow:0 -6px 18px rgba(15,23,42,.08);
    }

    .small-inp{ font-size:.85rem !important; }
    .btn-ue{ border-radius:9px; font-weight:600; }
  </style>

<div class="ue-header">
  <div>
    <h4><i class="bi bi-person-edit me-2" style="color:#3b82f6"></i><?= $title ?></h4>
    <div class="muted">Kelola data <?= $isEdit ? esc($user['name']) : 'karyawan baru' ?>
      <?php if ($isEdit): ?>&middot; ID: <?= (int)$user['id'] ?><?php endif; ?></div>
  </div>
  <?php if ($isEdit): ?>
    <a href="<?= base_url('users/print/'.$user['id']) ?>" target="_blank" class="btn btn-outline-light btn-sm btn-ue">
      <i class="bi bi-printer me-1"></i> Print
    </a>
  <?php endif; ?>
</div>

<div class="ue-nav" id="ueNav">
  <?php foreach ($sections as $num => $sec): ?>
    <a href="#ue-sec-<?= $num ?>" data-sec="<?= $num ?>">
      <i class="bi <?= $sec[1] ?>"></i> <?= $sec[0] ?>
    </a>
  <?php endforeach; ?>
</div>

<form action="<?= $action ?>" method="post" enctype="multipart/form-data" class="ue-card" style="padding:0;background:rgba(255,255,255,.03)">
<?= csrf_field() ?>

<div class="ue-grid" style="gap:1.2rem;padding:1.2rem">

  <!-- ============ LEFT: PHOTO + DOKUMEN ============ -->
  <div>
    <div class="ue-card">
      <div class="ue-card-title"><i class="bi bi-camera"></i> Foto</div>
      <div style="text-align:center;margin-bottom:.9rem">
        <?php
          $foto = $user['pasfoto'] ?? '';
          if ($foto && isImage($foto)): ?>
            <img class="profile-avatar" src="<?= filePath($foto) ?>" alt="Foto" onerror="this.outerHTML='<div class=&quot;profile-avatar placeholder&quot;><i class=&quot;bi bi-person&quot;></i></div>'">
          <?php else: ?>
            <div class="profile-avatar placeholder"><i class="bi bi-person"></i></div>
          <?php endif; ?>
      </div>
      <label class="form-label">Ganti Foto</label>
      <input type="file" name="pasfoto" class="form-control small-inp"
             accept="image/*" data-preview-target="ueFotoPrev" onchange="showImgPreview(this)">
      <div id="ueFotoPrev"></div>
      <div class="remove-check small mt-2" style="color:#94a3b8">
        <?php if ($foto): ?>
          <label class="form-check-label" style="font-size:.78rem">
            <input type="checkbox" name="remove_pasfoto" value="1" class="form-check-input me-1"> Hapus foto tersimpan
          </label>
        <?php endif; ?>
      </div>
    </div>

    <div class="ue-card" style="padding:.4rem">
      <div class="ue-card-title" style="padding:.8rem 0 0 0"><i class="bi bi-files"></i> Dokumen</div>
      <div style="padding:.2rem .6rem .6rem">
        <?php
        $docs = [
          'filektp' => ['KTP','bi-person-vcard'],
          'filekk'  => ['KK','bi-people'],
          'arsip'   => ['Arsip TT','bi-pencil-square'],
        ];
        foreach ($docs as $field => $cfg):
          $existing = $user[$field] ?? '';
          $exIm = isImage($existing) ? filePath($existing) : '';
          $exName = $existing ? basename($existing) : 'Belum ada';
        ?>
        <label class="form-label mt-2 mb-1"><?= $cfg[0] ?></label>
        <div class="ue-file">
          <?php if ($existing): ?>
            <a class="thumb" href="<?= filePath($existing) ?>" target="_blank" title="Lihat file">
              <?php if ($exIm): ?>
                <img class="thumb" src="<?= $exIm ?>" alt="">
              <?php else: ?>
                <div class="thumb placeholder"><i class="bi <?= $cfg[1] ?>"></i></div>
              <?php endif; ?>
            </a>
          <?php else: ?>
            <div class="thumb placeholder"><i class="bi bi-file-earmark"></i></div>
          <?php endif; ?>
          <div class="info">
            <div class="name"><?= esc($exName) ?></div>
            <div class="stat <?= $existing ? 'stat-exists' : 'stat-none' ?>">
              <i class="bi <?= $existing ? 'bi-check-circle-fill' : 'bi-dash-circle' ?> me-1"></i>
              <?= $existing ? 'Tersimpan' : 'Belum ada' ?>
            </div>
          </div>
        </div>
        <input type="file" name="<?= $field ?>" class="form-control small-inp"
                       accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" onchange="updateDocName(this)">
        <?php if ($existing): ?>
          <div class="remove-check" style="color:#94a3b8">
            <label class="form-check-label" style="font-size:.75rem">
              <input type="checkbox" name="remove_<?= $field ?>" value="1" class="form-check-input me-1"> Hapus
            </label>
          </div>
        <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ============ RIGHT: FIELD SECTIONS ============ -->
  <div>

    <!-- 1. AKUN -->
    <section class="ue-card" id="ue-sec-1">
      <div class="ue-card-title"><i class="bi bi-person-gear"></i> Data Akun</div>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Name *</label>
          <input type="text" name="name" class="form-control" value="<?= val($user['name'] ?? '') ?>" required></div>
        <div class="col-md-6"><label class="form-label">Username *</label>
          <input type="text" name="username" class="form-control" value="<?= val($user['username'] ?? '') ?>" <?= $isEdit ? 'readonly' : 'required' ?>></div>
        <div class="col-md-6"><label class="form-label">Password <?= $isEdit ? '<span class="text-muted fw-normal">(kosongkan untuk tetap)</span>' : '' ?></label>
          <input type="password" name="password" class="form-control" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>></div>
        <div class="col-md-6"><label class="form-label">Role</label>
          <input type="text" class="form-control" value="<?= val($user['role'] ?? '') ?>" disabled></div>
        <div class="col-md-6"><label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <option value="">-</option>
            <option value="Male"   <?= ($user['gender'] ?? '')==='Male'?'selected':'' ?>>Male</option>
            <option value="Female" <?= ($user['gender'] ?? '')==='Female'?'selected':'' ?>>Female</option>
          </select></div>
      </div>
    </section>

    <!-- 2. DATA PRIBADI -->
    <section class="ue-card" id="ue-sec-2">
      <div class="ue-card-title"><i class="bi bi-person-vcard"></i> Data Pribadi</div>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">NIP</label>
          <input type="text" name="nip" class="form-control" value="<?= val($user['nip'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">NIK</label>
          <input type="text" name="nik" class="form-control" value="<?= val($user['nik'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">Agama</label>
          <select name="religion" class="form-select">
            <option value="">-</option>
            <?php foreach (['Islam','Kristen','Katolik','Hindu','Buddha','Konghucu'] as $r): ?>
              <option value="<?= $r ?>" <?= ($user['religion'] ?? '')===$r?'selected':'' ?>><?= $r ?></option>
            <?php endforeach ?>
          </select></div>
        <div class="col-md-4"><label class="form-label">Tempat Lahir</label>
          <input type="text" name="placebirth" class="form-control" value="<?= val($user['placebirth'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">Tanggal Lahir</label>
          <input type="date" name="datebirth" class="form-control" value="<?= val($user['datebirth'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">Status</label>
          <select name="marital" class="form-select">
            <option value="">-</option>
            <?php foreach (['Single','Married','Divorced','Widowed'] as $m): ?>
              <option value="<?= $m ?>" <?= ($user['marital'] ?? '')===$m?'selected':'' ?>><?= $m ?></option>
            <?php endforeach ?>
          </select></div>
      </div>
    </section>

    <!-- 3. KONTAK -->
    <section class="ue-card" id="ue-sec-3">
      <div class="ue-card-title"><i class="bi bi-telephone"></i> Kontak</div>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Telepon</label>
          <input type="text" name="phone" class="form-control" value="<?= val($user['phone'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">BCA</label>
          <input type="text" name="bca" class="form-control" value="<?= val($user['bca'] ?? '') ?>"></div>
        <div class="col-12"><label class="form-label">Alamat</label>
          <textarea name="address" class="form-control" rows="2"><?= val($user['address'] ?? '') ?></textarea></div>
      </div>
    </section>

    <!-- 4. BPJS & KKB -->
    <section class="ue-card" id="ue-sec-4">
      <div class="ue-card-title"><i class="bi bi-shield-check"></i> BPJS & KKB</div>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">BPJS Kesehatan</label>
          <input type="text" name="bpjskesehatan" class="form-control" value="<?= val($user['bpjskesehatan'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">BPJS Ketenagakerjaan</label>
          <input type="text" name="bpjsketenagakerjaan" class="form-control" value="<?= val($user['bpjsketenagakerjaan'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">Masa KKB (Tahun)</label>
          <input type="number" name="kkb" class="form-control" value="<?= val($user['kkb'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">Tanggal KKB</label>
          <input type="date" name="kkbstart" class="form-control" value="<?= val($user['kkbstart'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">Nomor KKB</label>
          <input type="text" name="kkbnomor" class="form-control" value="<?= val($user['kkbnomor'] ?? '') ?>"></div>
      </div>
    </section>

  </div>
</div>

<!-- Sticky footer -->
<div class="ue-sticky-footer">
  <a href="<?= base_url('users') ?>" class="btn btn-outline-secondary btn-sm btn-ue px-3">Cancel</a>
  <button class="btn btn-primary btn-sm btn-ue px-4">
    <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Update User' : 'Create User' ?>
  </button>
</div>

</form>

<script>
// Stepper active-state on scroll (IntersectionObserver)
(function(){
  var links = document.querySelectorAll('#ueNav a');
  var secs  = document.querySelectorAll('section[class="ue-card"]');
  if(!('IntersectionObserver' in window)) return;
  var io = new IntersectionObserver(function(entries){
    entries.forEach(function(e){
      if(e.isIntersecting){
        links.forEach(function(l){
          l.classList.toggle('active', l.getAttribute('href') === '#'+e.target.id);
        });
      }
    });
  }, {rootMargin:'-25% 0px -65% 0px', threshold:0});
  secs.forEach(function(s){ io.observe(s); });
  links.forEach(function(l){
    l.addEventListener('click', function(ev){
      ev.preventDefault();
      var t = document.querySelector(l.getAttribute('href'));
      if(t) t.scrollIntoView({behavior:'smooth', block:'start'});
    });
  });
})();

// Foto preview
function showImgPreview(input){
  var t = document.getElementById(input.dataset.previewTarget);
  if(!t) return;
  var f = input.files && input.files[0];
  if(f && f.type && f.type.startsWith('image/')){
    var r = new FileReader();
    r.onload = function(e){
      t.innerHTML = '<div class="existing-badge" style="font-size:.75rem;color:#3b82f6;margin-top:.5rem">Pengganti baru:</div>' +
        '<img src="'+e.target.result+'" style="max-width:130px;max-height:120px;object-fit:cover;border-radius:9px;margin-top:.4rem;border:1px solid #2c3a52">';
    };
    r.readAsDataURL(f);
  }
}
// Update doc tile name/status when a new file is selected
function updateDocName(input){
  var f = input.files && input.files[0];
  if(!f) return;
  // The tile (.ue-file) sits before the file input
  var card = input.previousElementSibling && input.previousElementSibling.matches('.ue-file')
      ? input.previousElementSibling : null;
  if(!card){ return; }
  var nameEl = card.querySelector('.info .name');
  var statEl = card.querySelector('.info .stat');
  if(nameEl) nameEl.textContent = f.name;
  if(statEl){
    statEl.className = 'stat';
    statEl.style.color = '#fbbf24';
    statEl.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Akan diganti';
  }
}
</script>

<?= $this->endSection() ?>