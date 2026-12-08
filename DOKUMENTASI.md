# Dokumentasi Sistem Informasi Sinarumi School

> Dokumen ini dibuat berdasarkan pembacaan langsung kode sumber (`app/`, `public/`, `system/`, `.env`, dan dump SQL) pada **7 Desember 2026**.
> Fokus dokumen: gambaran arsitektur, modul, alur kerja, struktur database, konfigurasi, serta catatan teknis/keamanan.

---

## 1. Ringkasan

| Item | Keterangan |
|---|---|
| Nama aplikasi | Sistem Informasi Sinarumi School (Sinar Umi School / MLI) |
| Jenis | Aplikasi web monolitik (server-rendered) |
| Framework | CodeIgniter **4.6.4** |
| Bahasa | PHP **8.1+** |
| Database | MySQL / MariaDB, database `sinarumischool7` |
| Front controller | `public/index.php` |
| URL lokal | `http://localhost/sinarumischool/public/` |
| Environment aktif | `development` |
| Jumlah kode | ±248 file PHP di `app/`, 118 view, ±1,7 MB |
| Repo | Git, branch aktif dengan commit terakhir `8a76a1a` |

Aplikasi mencakup manajemen data guru/staf, siswa, kelas, kurikulum, perencanaan pembelajaran, jurnal mengajar, absensi, penilaian (gradebook), rapor, laporan sosial-emosional, presensi staf, kalender akademik, dan penguncian nilai per term.

---

## 2. Teknologi & Kebutuhan Server

### 2.1 Stack

- **CodeIgniter 4.6.4** — framework PHP MVC.
- **MySQLi** — driver database.
- **Bootstrap 5.3** + **Bootstrap Icons** — UI (via CDN).
- **DataTables 1.13.8** — tabel interaktif (via CDN).
- **Leaflet 1.9.4** — peta (via CDN).
- **Google Fonts: Plus Jakarta Sans**.
- **Google Gemini API** — fitur AI untuk perbaikan lesson plan (opsional).
- **WhatsApp Cloud API (Meta)** — webhook pesan (opsional).

### 2.2 Ekstensi PHP yang dibutuhkan

Wajib:

- `intl`
- `mbstring`
- `json` (default aktif)
- `mysqli` (untuk MySQL)
- `curl` (untuk layanan AI / webhook)

Opsional: `gd`/`imagick` (manipulasi gambar), `fileinfo`, `dom`, `libxml`.

### 2.3 Catatan tentang folder `vendor/`

Folder `vendor/` **tidak ada** di project ini. Ini tetap bisa berjalan karena distribusi CodeIgniter 4.6 membawa dependensi runtime inti di `system/ThirdParty/` (Escaper, PSR Log, Kint).

`composer install` hanya diperlukan jika ingin menjalankan tool pengembangan (`phpunit`, `faker`, `php-cs-fixer`) atau menambah library Composer baru.

---

## 3. Struktur Direktori

```
sinarumischool/
├── app/
│   ├── Config/            # Konfigurasi (Routes, Filters, Database, App, dll.)
│   ├── Controllers/       # 34 file controller (logika request; 1 abstrak)
│   ├── Database/
│   │   ├── Migrations/    # 10 migrasi (perubahan skema terbaru)
│   │   └── Seeds/
│   ├── Filters/           # AuthCheck, CurriculumFilter
│   ├── Helpers/           # gradebook_helper.php
│   ├── Language/
│   ├── Libraries/         # AcademicCalendar, DataTable(s)
│   ├── Models/            # 35 model (akses database)
│   ├── Services/          # AnthropicService (implementasi Google Gemini)
│   ├── ThirdParty/
│   └── Views/             # 118 file view, dikelompokkan per modul
├── public/                # Document root; index.php + aset + file upload
├── system/                # Core CodeIgniter (JANGAN diedit)
├── tests/                 # Test PHPUnit
├── writable/              # cache, logs, session, uploads
├── .env                   # Konfigurasi environment (ikut ter-commit)
├── composer.json
├── env                    # Template .env
├── phpunit.xml.dist
├── preload.php
├── spark                  # CLI CodeIgniter
└── DOKUMENTASI.md         # Dokumen ini
```

### 3.1 Kelompok View

| Folder | Isi |
|---|---|
| `users`, `roles`, `positions`, `division` | Manajemen pengguna & organisasi |
| `unit`, `subunit`, `objective`, `outcome`, `curriculum` | Kurikulum |
| `lessonplan`, `journal` | Perencanaan & jurnal mengajar |
| `student`, `absence`, `presence`, `rekap` | Siswa, absensi, presensi |
| `gradebook`, `grade`, `report_card`, `ha_grade` | Penilaian & rapor |
| `socioreport`, `sla` | Laporan sosial-emosional & SLA |
| `academic_year`, `academic_calendar`, `lock` | Tahun ajaran, kalender, kunci term |
| `class`, `subject`, `extracurricular`, `user_subject` | Data master |
| `personal`, `system`, `errors` | Profil, utilitas, halaman error |
| `main.php`, `dashboard.php`, `login.php` | Layout & halaman utama |

> `app/Views/ha_grade/` saat ini kosong.

---

## 4. Instalasi & Menjalankan (XAMPP)

### 4.1 Prasyarat

1. XAMPP dengan **Apache** dan **MySQL/MariaDB** aktif.
2. PHP 8.1 atau lebih baru (cek: `php -v`).
3. Ekstensi `intl` dan `mbstring` aktif di `php.ini`.

### 4.2 Langkah instalasi

1. **Letakkan project** di `C:\xampp\htdocs\sinarumischool`.
2. **Jalankan Apache & MySQL** dari XAMPP Control Panel.
3. **Buat database** `sinarumischool7` (utf8mb4).
4. **Import dump** `public/n1561422_sinarumi.sql` melalui phpMyAdmin.
   - Dump dibuat **20 Agustus 2026** dari database `n1561422_sinarumi`.
   - Dump **belum tentu memuat perubahan terbaru** (lihat bagian Migrasi).
5. **Jalankan migrasi** untuk melengkapi skema terbaru:
   ```bash
   cd C:\xampp\htdocs\sinarumischool
   php spark migrate
   ```
6. **Sesuaikan `.env`** (lihat bagian 5).
7. **Pastikan folder `writable/` dapat ditulis** oleh Apache.
8. Buka `http://localhost/sinarumischool/public/`.

### 4.3 Menjalankan dengan server bawaan PHP (opsional)

```bash
php spark serve --port 8080
```

Jika memakai cara ini, `app.baseURL` harus `http://localhost:8080/`.

> **Penting:** document root harus mengarah ke folder `public/`, bukan root project. Jika tidak, file konfigurasi dan database berisiko terekspos.

### 4.4 Migrasi yang tersedia

| File | Fungsi |
|---|---|
| `2026_09_10_080000_AddIsPrimaryToUserDivisions.php` | Kolom `is_primary` pada `user_divisions` |
| `2026-09-02-080000_CreateTeachingJournalsTable.php` | Tabel `teaching_journals` |
| `2026-09-02-090000_AddUnitSubunitToTeachingJournals.php` | Kolom `unit_id`, `subunit_id` jurnal |
| `2026-09-02-100000_AddTermIdToObjectives.php` | Kolom `term_id` pada `objectives` |
| `2026-11-13-100000_CreateAcademicCalendarEvents.php` | Tabel `academic_calendar_events` |
| `2026-11-13-110000_AddColorToAcademicCalendarEvents.php` | Kolom warna kalender |
| `2026-11-27-100000_CreateExtracurricularsTable.php` | Tabel ekstrakurikuler |
| `2026-11-30-100000_CreateStudentTermNotesTable.php` | Catatan siswa per term |
| `2026-12-03-100000_AddCt3ToGradebookScores.php` | Nilai `ct3` & `ct3_remedial` |
| `2026-12-04-100000_AddScheduledLockAtToTerms.php` | Jadwal penguncian term otomatis |

---

## 5. Konfigurasi Environment (`.env`)

Nilai yang saat ini terpasang:

```ini
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost/sinarumischool/public/'

database.default.hostname = localhost
database.default.database = sinarumischool7
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.DBPrefix =
database.default.port = 3306
```

Variabel tambahan yang dibaca aplikasi:

| Variabel | Dipakai di | Fungsi |
|---|---|---|
| `GEMINI_API_KEY` | `app/Services/AnthropicService.php` | Kunci API Google Gemini untuk fitur AI lesson plan |
| `LOGO` | `app/Views/main.php` | Nama file logo yang ditampilkan di sidebar |
| `OWNER` | `main.php`, `Lessonplan.php` | Label pemilik di sidebar; jika bernilai `BrightElly`, cetak lesson plan memakai template `printbrightelly` |

Catatan:

- Template konfigurasi ada di file `env` (tanpa titik). Salin menjadi `.env` untuk instalasi baru.
- File `.env` **ikut ter-commit ke Git** (terlihat sebagai modified di `git status`). Sebaiknya hanya template `env` yang di-commit.

---

## 6. Autentikasi & Otorisasi

### 6.1 Alur login

1. `GET /login` → form login (`app/Views/login.php`).
2. `POST /auth/loginauth` → `Auth::loginAuth()`:
   - Cari user berdasarkan `username`.
   - Verifikasi password dengan `password_verify()` (hash bcrypt/argon).
   - Jika "remember me" dicentang: buat token acak 32 byte, simpan **hash SHA-256** di `user_remember_tokens`, dan set cookie `remember_token` selama 30 hari (`httpOnly`, **bukan** `secure`).
   - Simpan session: `id`, `role`, `logged_in = true`.
3. `AuthCheck` filter:
   - Jika `logged_in` tidak ada, coba validasi cookie `remember_token`.
   - Jika valid, set session `id` + `logged_in` (catatan: **`role` tidak di-set ulang** dari token).
   - Jika tidak valid, redirect ke `/login`.
4. `GET /logout` → hapus token remember-me, `session()->destroy()`, redirect ke login.

### 6.2 Role yang tersedia

Dari tabel `roles`:

| ID | Role | Peran umum |
|---|---|---|
| 1 | `superadmin` | Akses penuh, termasuk restore user, lihat user terhapus, maintenance git pull |
| 2 | `admin` | Administrasi & kurikulum (gradebook curriculum, dashboard global) |
| 3 | `teacher` | Guru: subject yang ditugaskan, lesson plan, jurnal, absensi, socio report |
| 4 | `staff` | Staf: presensi, profil |
| 5 | `teacher_admin` | Guru + admin: rapor, kalender akademik, kurikulum, lock term |

### 6.3 Matriks akses (berdasarkan kode)

| Modul | superadmin | admin | teacher_admin | teacher | staff |
|---|:---:|:---:|:---:|:---:|:---:|
| Manajemen user | ✅ penuh | ✅ | ✅ | – | – |
| Restore / user terhapus | ✅ | – | – | – | – |
| Divisi, jabatan, role, kelas, mapel | ✅ | ✅ | ✅ | – | – |
| Tahun ajaran / semester / term | ✅ | ✅ | ✅ | – | – |
| Gradebook (semua subject) | ✅ | – | – | – | – |
| Gradebook (subject sendiri) | ✅ | – | – | ✅ | – |
| Kurikulum / rekap nilai | ✅ | ✅ | ✅ | – | – |
| Rapor kelas & siswa | ✅ | – | ✅ | – | – |
| Kalender akademik | ✅ | – | ✅ | – | – |
| Lock / unlock term | ✅ | ✅ | ✅ | – | – |
| Jurnal mengajar (semua) | ✅ | ✅ | ✅ | – | – |
| Jurnal mengajar (sendiri) | ✅ | ✅ | ✅ | ✅ | – |
| Lesson plan | ✅ | ✅ | ✅ | ✅ | – |
| Absensi siswa | ✅ | ✅ | ✅ | ✅ | – |
| Socio report | ✅ | ✅ | ✅ | ✅ (miliknya) | – |
| Presensi staf | ✅ | ✅ | ✅ | ✅ | ✅ |
| Maintenance `git pull` | ✅ | – | – | – | – |

> **Penting:** matriks di atas menggambarkan pembatasan yang terlihat di UI/controller, **bukan jaminan keamanan route**. Banyak route master hanya memakai filter `auth` atau bahkan tanpa filter sama sekali, sehingga secara teknis dapat dibuka oleh user login lain (bahkan publik untuk route tertentu). Lihat daftar lengkapnya di bagian 10.2.

---

## 7. Modul & Fitur

### 7.1 Manajemen Pengguna & Organisasi

- **Users** (`/users`) — CRUD user, upload foto/berkas (KTP, KK, arsip), role, divisi, jabatan, cetak detail, soft delete, restore (superadmin), halaman user terhapus.
- **Roles** (`/roles`) — CRUD role.
- **Positions** (`/positions`) — CRUD jabatan (`position.jabatan_id`, `jabatan_nama`).
- **Divisions** (`/division`) — CRUD divisi (unit sekolah: Primary, Secondary, dll.).
- **Profil** (`/profile`) — edit data pribadi, keamanan, ganti password.
- **User Subject** (`/user-subject`) — penugasan guru ke mata pelajaran; halaman edit per user.

### 7.2 Data Master Akademik

- **Tahun Ajaran** (`/academic-year`) — CRUD tahun ajaran per divisi, set aktif (hanya satu aktif per divisi), detail semester & term.
- **Semester** — dikelola dari detail tahun ajaran.
- **Term** — dikelola dari detail tahun ajaran; punya `start_date`, `end_date`, `report_date`, `is_locked`, `scheduled_lock_at`.
- **Grade/Tingkat** (`/grade`) — CRUD tingkat, terhubung ke divisi.
- **Class** (`/class`) — CRUD kelas, guru kelas & asisten, grade/divisi.
- **Subject** (`/subject`) — CRUD mata pelajaran; mendukung penamaan khusus `Religion: <agama>` untuk filter otomatis di rapor.
- **Unit / Subunit** — CRUD unit & subunit pembelajaran.
- **Objective / Outcome / Tujuan** — tujuan pembelajaran dan capaian.
- **Ekstrakurikuler** (`/extracurricular`) — CRUD kegiatan ekstrakurikuler + nilai.
- **Kalender Akademik** (`/academic-calendar`) — event dengan kategori `activity`, `exam`, `holiday`, `administration` dan warna.

### 7.3 Perencanaan & Jurnal Mengajar

- **Lesson Plan** (`/lessonplan`)
  - CRUD lesson plan per kelas, mapel, unit, subunit.
  - Cetak (`/lessonplan/print/:id`); template cetak otomatis berbeda jika `OWNER=BrightElly`.
  - Penilaian lesson plan (`/lessonplan/assessment/:id`, cetak).
  - **AI Fix** (`POST /lessonplan/ai-fix`) memakai Google Gemini melalui `AnthropicService` (nama class historis, tetapi implementasinya Gemini API).
- **Jurnal Mengajar** (`/journal`)
  - CRUD jurnal: tanggal, guru, mapel, kelas, unit/subunit, jam, topik, aktivitas, catatan.
  - Daftar & cetak per guru.
  - Guru kelas dapat melihat rekap kelas (`/journal/class/:id`) dan mencetak gabungan beberapa tanggal (`/journal/class/:id/print`).
  - Endpoint AJAX: `classes`, `units`, `subunits`.

### 7.4 Siswa & Absensi

- **Siswa** (`/student`)
  - CRUD data lengkap: identitas, orang tua/wali, kesehatan, riwayat masuk/keluar, prestasi, catatan perkembangan, foto.
  - Soft delete.
  - Dashboard siswa (`/student/dashboard`).
  - Absensi per kelas: input, edit, detail, rekap, cetak.
  - Status absensi yang dipakai: `2 = Izin`, `3 = Sakit`, `4 = Alpha` (sisanya dihitung hadir).
- **Student Absence** (`/absence`) — pencatatan ketidakhadiran terpisah (CRUD).
- **Rekap** (`/rekap`) — pengaturan urutan/kelompok rekap (`setting_rekap_501`), cetak rekap, cetak lengkap, update absensi dari halaman rekap.
- **Presensi Staf** (`/presence`)
  - Check-in harian (`POST /presence/checkin`).
  - Halaman attendance & data (AJAX).
  - Laporan lengkap per bulan/tahun (`/presence/full_report/:bulan/:tahun`).

### 7.5 Penilaian (Gradebook)

- **Gradebook** (`/gradebook`) — inti penilaian.
  - Dipilih berdasarkan **subject**, **class**, dan **term**.
  - Guru hanya bisa mengakses subject yang ditugaskan (`user_subjects`); superadmin bebas.
  - Validasi konteks: subject, kelas, grade, dan tahun ajaran harus satu divisi.
  - Komponen nilai per siswa: `ct1`, `ct2`, `ct3` + nilai remedial masing-masing, `individual_project`, `group_project`.
  - Nilai objective (`gradebook_objective_scores`).
  - Halaman **curriculum** (`/gradebook/curriculum`) untuk melihat/mengelola nilai seluruh kelas dalam satu divisi (superadmin/admin/teacher_admin).
  - Halaman **rekap** (`/gradebook/rekap`).
  - **Directory siswa** (`/gradebook/directory`).
- **Student Dashboard** (`/student/dashboard/:id`)
  - Riwayat nilai lintas term/tahun (`getGradeHistory`).
  - Catatan per term (`student_term_notes`), bisa digenerate dengan AI.
- **Report Card** (`/report-card/...`)
  - Rapor per kelas (`/report-card/class/:id`).
  - Rapor per siswa (`/report-card/student/:id`).
  - Nilai ekstrakurikuler + simpan.
  - Filter agama otomatis: mapel `Religion: ...` hanya muncul untuk siswa dengan agama yang sesuai.
- **Grade** (`/grade`) — CRUD nilai legacy/terpisah.
- **Students Score** (`StudentsScoreController::save`) — penyimpanan nilai siswa (dipanggil dari view terkait).

### 7.6 Penguncian Nilai (Term Lock)

Route: `/lock/terms`

- Menampilkan daftar term beserta status lock.
- **Lock sekarang** atau **jadwalkan lock** (`scheduled_lock_at`).
- Karena tidak ada cron, lock terjadwal diterapkan **lazy** saat halaman terkait dibuka (`applyDueScheduledLocks()` dipanggil di gradebook, detail tahun ajaran, halaman lock).
- **Unlock** mengembalikan term dan gradebook terkait ke status terbuka.
- **Override per gradebook** (`lock_override = 1`) agar satu gradebook bisa dibuka/ditutup tanpa mengubah term.
- Gradebook baru otomatis mengikuti status lock term saat dibuat.

### 7.7 Laporan Sosial-Emosional (Socio Report)

Route: `/socioreport`

- Data per **kelas + bulan**.
- Import **CSV** (`POST /socioreport/import`) berdasarkan kelas, bulan, tahun.
- Cetak laporan per kelas/bulan (`/socioreport/print/:classId/:YYYY-MM`).
- Hapus data per periode.
- Guru hanya melihat data miliknya; role lain dapat melihat per divisi/kelas.
- Indikator mencakup perilaku positif dan negatif (trying, sharing, kindness, focused, cooperative, disruptive, withdrawn, dll.).

### 7.8 SLA (Late Arrival Slip)

Route: `/sla`

- Pencatatan **surat keterlambatan siswa** per divisi.
- Field: `student_id`, `arrivaltime`, `problem`, `reason`, `reduction`, `teacher_id`.
- CRUD data, filter kelas, dan pengambilan siswa per kelas (`/sla/students-by-class/:id`).
- Soft delete (`deleted_at`) dan timestamps.

### 7.9 Lain-lain

- **Home / Dashboard** (`/`) — ringkasan presensi hari ini, divisi user, kelas utama, semester/term aktif, subject yang diampu, status absensi kelas hari ini, akses cepat rapor & gradebook.
- **WhatsApp Webhook** (`GET|POST /webhook/whatsapp`) — verifikasi Meta dan penerimaan pesan. Token verifikasi saat ini **hardcoded** di `Home.php`.
- **System Maintenance** (`/maintenance/git-pull`) — tombol `git pull` dari browser, hanya superadmin. Berisiko dan sebaiknya dinonaktifkan di produksi.

---

## 8. Alur Kerja Utama

### 8.1 Menyiapkan tahun ajaran

```
Buat Divisi
   → Buat Tahun Ajaran (per divisi)
   → Set Aktif (hanya satu per divisi)
   → Tambah Semester
   → Tambah Term (isi tanggal mulai/selesai)
   → Buat Grade/Tingkat
   → Buat Class (pilih grade + guru kelas)
   → Assign guru ke Subject (user_subject)
   → Buat Gradebook (otomatis saat guru membuka penilaian)
```

### 8.2 Input nilai sampai rapor

```
Guru membuka /gradebook
   → pilih subject yang diampu
   → pilih kelas & term
   → isi CT1–CT3, remedial, individual/group project
   → (opsional) isi nilai objective
   → Admin mengunci term (/lock/terms)
   → Rapor dicetak (/report-card/class/:id atau /student/:id)
```

### 8.3 Absensi siswa

```
Pilih kelas (/student/attendance/class/:id)
   → input absensi per tanggal
   → status: hadir / izin / sakit / alpha
   → rekap (/student/attendance/recap/:id)
   → cetak
```

### 8.4 Jurnal mengajar

```
Guru membuat jurnal (/journal/create)
   → pilih kelas, mapel, unit/subunit, tanggal, jam, topik
   → simpan
   → cetak per jurnal atau rekap kelas (/journal/class/:id/print)
```

### 8.5 Lesson plan + AI

```
Buat lesson plan (/lessonplan/create)
   → pilih kelas, mapel, unit, subunit, tujuan
   → simpan
   → tombol "AI Fix" mengirim prompt ke Gemini
   → hasil dikembalikan ke form (butuh GEMINI_API_KEY)
```

### 8.6 Socio report

```
Siapkan CSV sesuai template
   → /socioreport → pilih kelas, bulan, tahun
   → import
   → cetak laporan per periode
```

---

## 9. Struktur Database

### 9.1 Tabel utama yang dipakai model

| Domain | Tabel | Keterangan |
|---|---|---|
| Auth & user | `users` | Data user, role, soft delete, data pribadi/berkas |
| | `roles` | Daftar role |
| | `user_remember_tokens` | Token remember-me (hash SHA-256) |
| | `user_divisions` | Relasi user–divisi (`is_primary`) |
| | `user_position` | Relasi user–jabatan |
| | `user_subjects` | Penugasan guru–mapel |
| | `position` | Data jabatan |
| | `divisions` | Divisi/unit sekolah |
| Akademik | `academic_years` | Tahun ajaran per divisi, `is_active` |
| | `semesters` | Semester dalam tahun ajaran |
| | `terms` | Term, tanggal, `is_locked`, `scheduled_lock_at` |
| | `grades` | Tingkat/grade |
| | `classes` | Kelas, guru kelas & asisten |
| | `subjects` | Mata pelajaran |
| | `units`, `subunits` | Unit & subunit pembelajaran |
| | `objectives`, `outcomes`, `tujuan` | Tujuan & capaian pembelajaran |
| Pembelajaran | `lessonplan` | Rencana pembelajaran |
| | `lessonplan_assessments` | Penilaian lesson plan |
| | `teaching_journals` | Jurnal mengajar |
| Penilaian | `gradebooks` | Judul buku nilai per term/kelas/mapel + lock |
| | `gradebook_scores` | Nilai siswa (CT1–CT3, remedial, proyek) |
| | `gradebook_objective_scores` | Nilai per objective |
| | `student_scores` | Nilai siswa (legacy/terpisah) |
| | `student_term_notes` | Catatan siswa per term |
| Kehadiran | `absensi` | Absensi siswa harian |
| | `presensidata` | Presensi staf |
| | `student_absence` | Pencatatan ketidakhadiran |
| Laporan | `socioreport` | Laporan sosial-emosional |
| | `setting_rekap_501` | Pengaturan kelompok/urutan rekap |
| | `slas` | Surat keterlambatan siswa (Late Arrival Slip) |
| | `extracurriculars`, `extracurricular_grades` | Ekstrakurikuler & nilainya |
| | `academic_calendar_events` | Event kalender akademik |

### 9.2 Tabel legacy/test pada dump SQL

Dump `public/n1561422_sinarumi.sql` masih memuat banyak tabel lama/duplikat, kemungkinan sisa migrasi dari aplikasi sebelumnya:

`Aktifitas`, `Divisi`, `Guru`, `Gurudivisi`, `Gurujabatan`, `Jabatan`, `Kelompok`, `Murid`, `Personel`, `Presensidata`, `Presensistatus`, `Subjek`, `Subunit` (kapital), `Tingkat`, `Tipeaktifitas`, `chapters`, `sub_chapters`, `hari`, `hasil`, `modul`, `petakonsep`, `setting`, `ta`, `topik`, `subtopik`, `lesson_objectives`, `presensidata` (lowercase), `presensidatatest`, `usersTest`, `user_roles`.

**Jangan langsung menghapus** tabel-tabel ini tanpa memastikan tidak dipakai kode. Saat ini model hanya memakai tabel pada bagian 9.1, tetapi beberapa view/query mentah mungkin masih merujuk tabel lama.

### 9.3 Relasi inti (ringkas)

```
divisions 1─n academic_years 1─n semesters 1─n terms
divisions 1─n grades 1─n classes 1─n students
classes   n─1 users (classteacher_id / assclassteacher_id)
subjects  n─1 divisions
users     n─n subjects        (user_subjects)
terms     n─n classes n─n subjects  → gradebooks
gradebooks 1─n gradebook_scores n─1 students
terms     n─n classes n─n subjects  → teaching_journals
```

---

## 10. Peta Route & Filter

### 10.1 Route dengan filter `auth`

| Prefix | Controller | Keterangan |
|---|---|---|
| `/division` | `DivisionController` | CRUD divisi |
| `/users` | `UserController` | CRUD user, role, divisi, jabatan, restore |
| `/grade` | `GradeController` | CRUD tingkat (grup duplikat di file route) |
| `/subject` | `SubjectController` | CRUD mapel |
| `/student` | `StudentController` | CRUD siswa, absensi, rekap, cetak |
| `/absence` | `StudentAbsenceController` | CRUD ketidakhadiran |
| `/` (grup) | `Home`, `Profile`, `Presence` | Dashboard, profil, presensi |
| `/class` | `ClassController` | CRUD kelas |
| `/socioreport` | `SocioReportController` | Import, cetak, hapus |
| `/sla` | `SlaController` | CRUD SLA |
| `/rekap` | `RekapController` | Rekap & cetak |
| `/gradebook` | `GradebookController` | Gradebook & kurikulum |
| `/student/dashboard/:id` | `StudentDashboardController` | Dashboard siswa |
| `/extracurricular` | `ExtracurricularController` | CRUD ekstrakurikuler |
| `/academic-calendar` | `AcademicCalendarController` | Kalender akademik |

### 10.2 Route **tanpa** filter auth (perlu perhatian)

| Route | Controller | Dampak |
|---|---|---|
| `/login`, `/auth/loginauth`, `/logout` | `Auth` | Memang publik |
| `/lessonplan/*`, `/lessonplan/print/*` | `Lessonplan` | **Publik** — data & cetak lesson plan bisa diakses tanpa login |
| `/unit/*`, `/subunit/*` | `Unit`, `Subunit` | **Publik** — CRUD unit/subunit |
| `/journal/*` | `TeachingJournalController` | **Publik** — data jurnal mengajar |
| `/outcome/*`, `/objective/*` | `Outcome`, `Objective` | **Publik** — CRUD kurikulum |
| `/roles/*` | `Role` | **Publik** — CRUD role |
| `/user-subject/*` | `UserSubjectController` | **Publik** — penugasan guru–mapel |
| `/positions/*` | `PositionController` | **Publik** — CRUD jabatan |
| `/report-card/class/:id`, `/report-card/student/:id`, `/report-card/extracurricular/:id` (GET) | `ReportCardController` | **Publik** — data rapor |
| `/attendance/data`, `/attendance/store`, `/attendance/update-status` | `Presence` | **Publik** — data & update presensi |
| `/academic-year/*` | `AcademicYearController` | Filter `curriculum`, tetapi isinya **tidak melakukan pengecekan** |
| `/lock/*` | `TermLockController` | Filter `curriculum`, tetapi isinya **tidak melakukan pengecekan** |
| `/webhook/whatsapp` | `Home` | Publik (memang untuk webhook) |

### 10.3 Filter yang tersedia

| Alias | Class | Perilaku |
|---|---|---|
| `auth` | `App\Filters\AuthCheck` | Cek session `logged_in` atau cookie remember-me |
| `curriculum` | `App\Filters\CurriculumFilter` | **Saat ini tidak melakukan apa-apa** (body pengecekan dikomentari) |
| `csrf` | `CodeIgniter\Filters\CSRF` | Hanya dipasang manual di sebagian route POST |
| `role`, `presence` | — | Alias dikomentari, belum aktif |

---

## 11. Catatan Keamanan & Rekomendasi

Prioritas tinggi:

1. **Route tanpa autentikasi.** Banyak modul CRUD (lesson plan, unit, subunit, jurnal, outcome, objective, roles, user-subject, positions) dapat diakses publik. Pasang filter `auth` (dan `csrf` untuk POST) di semua route tersebut.
2. **`CurriculumFilter` tidak berfungsi.** `/academic-year` dan `/lock` tidak terproteksi sama sekali. Aktifkan pengecekan role/login di filter tersebut.
3. **File sensitif di `public/`.**
   - `n1561422_sinarumi.sql` — dump database, kemungkinan berisi data pribadi dan hash password.
   - `Presensidata.sql`
   - PDF/DOCX/RAR/XLSX operasional sekolah.
   - **Pindahkan ke luar `public/`** atau blokir akses via `.htaccess`, lalu ganti dump dengan versi tanpa data sensitif.
4. **CSRF global nonaktif.** `globals.before` dikomentari; sebagian POST route memakai filter `csrf`, banyak yang tidak. Aktifkan CSRF global atau minimal di semua form POST.
5. **`maintenance/git-pull` dari browser.** Meski hanya superadmin, endpoint ini bisa memicu eksekusi Git. Sebaiknya dihapus di produksi atau diganti CLI.
6. **`.env` ter-commit.** Pindahkan konfigurasi rahasia ke environment server; commit hanya `env` template.
7. **Environment `development`.** Di produksi, set `CI_ENVIRONMENT=production` agar stack trace/error tidak tampil ke publik.
8. **Token webhook hardcoded** di `Home.php`. Pindahkan ke `.env`.
9. **Login tanpa rate limit/lockout.** Pertimbangkan throttle percobaan login.
10. **Cookie remember-me `secure = false`.** Set `true` saat memakai HTTPS.

Prioritas sedang:

11. **Route duplikat** (`grade` didefinisikan dua kali, beberapa route `attendance/*` ganda). Rapikan agar tidak membingungkan dan tidak membuka jalur tak terduga.
12. **Deprecated dynamic property** pada `PresenceModel::$start` dan `$end` (muncul di log). Deklarasikan properti atau gunakan variabel lokal.
13. **Interpolasi `$user_id` langsung ke SQL** di `UserModel::getUserMainClass()`. Meski berasal dari session, sebaiknya gunakan binding/`intval`.
14. **Validasi input & otorisasi per-record** perlu konsisten di semua controller (beberapa sudah baik, misalnya `GradebookController`).
15. **Backup database** sebelum menjalankan migrasi atau membersihkan tabel legacy.

---

## 12. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| `ERROR 2002 ... Can't connect to MySQL` | MySQL XAMPP belum berjalan | Start MySQL di XAMPP Control Panel |
| Halaman tampil tanpa CSS/JS | `app.baseURL` tidak sesuai | Sesuaikan dengan URL akses (`.../public/`) |
| 404 di semua route | Document root salah / `.htaccess` tidak aktif | Arahkan ke `public/`, aktifkan `mod_rewrite` |
| `Class "Laminas\Escaper\Escaper" not found` | Dependensi tidak lengkap | Umumnya sudah dibundel di `system/ThirdParty`; jika tidak, jalankan `composer install` |
| Error tulis cache/session | Permission `writable/` | Beri izin tulis ke user Apache |
| AI tidak merespons | `GEMINI_API_KEY` kosong/tidak valid | Isi kunci di `.env`, cek kuota Gemini |
| Lock terjadwal tidak berjalan tepat waktu | Tidak ada cron | Lock diterapkan saat halaman terkait dibuka; jalankan cron ke endpoint internal jika perlu |
| Data nilai/rapor kosong | Gradebook belum dibuat / term tidak aktif | Buat gradebook dan pastikan term berada dalam rentang tanggal |
| Mapel agama tidak muncul | Nama mapel tidak diawali `Religion: ` | Gunakan format `Religion: Islam`, `Religion: Christian`, dll. |

---

## 13. Panduan Pengembangan

### 13.1 Menambah modul baru

1. Buat controller di `app/Controllers/` (extends `BaseController`).
2. Buat model di `app/Models/` (extends `CodeIgniter\Model`), set `$table`, `$allowedFields`, `$useTimestamps`, `$useSoftDeletes` bila perlu.
3. Buat view di `app/Views/<modul>/`.
4. Daftarkan route di `app/Config/Routes.php` **dengan filter**:
   ```php
   $routes->group('modul', ['filter' => 'auth'], function ($routes) {
       $routes->get('/', 'ModulController::index');
       $routes->post('save', 'ModulController::save', ['filter' => 'csrf']);
   });
   ```
5. Tambahkan menu di `app/Views/main.php` / `dashboard.php` bila perlu.

### 13.2 Menambah kolom/tabel

```bash
php spark make:migration NamaMigrasi
php spark migrate
```

Ikuti pola migrasi yang ada: nama file berurutan, `up()` dan `down()` jelas, gunakan `forge`.

### 13.3 Konvensi kode yang dipakai project

- Controller: `PascalCase` + `Controller` (kecuali beberapa legacy: `Auth`, `Home`, `Lessonplan`, `Presence`, `Profile`, `Role`, `Subunit`, `Unit`).
- Model: `PascalCase` + `Model`.
- Table: `snake_case`, mayoritas plural (`students`, `gradebooks`), beberapa singular legacy (`position`, `lessonplan`, `socioreport`, `presensidata`).
- Primary key: `id` (auto increment).
- Soft delete: `deleted_at` pada `users`, `students`, `classes`, `teaching_journals`, dll.
- Timestamp: `created_at`, `updated_at`.
- Return type model: array (mayoritas).
- Session key penting: `id`, `role`, `logged_in`.

### 13.4 Endpoint AJAX

Beberapa endpoint mengembalikan JSON dan dipanggil dari view:

- `GET /attendance/data` — data presensi.
- `POST /attendance/store`, `POST /attendance/update-status`.
- `GET /journal/classes`, `/journal/units`, `/journal/subunits`.
- `GET /lessonplan/subunits/:id`.
- `GET /sla/students-by-class/:id`.
- `POST /lessonplan/ai-fix`.

Pastikan endpoint JSON tetap memeriksa autentikasi dan hanya mengembalikan data yang diizinkan.

---

## 14. Referensi Cepat

| Kebutuhan | Lokasi |
|---|---|
| Ubah route | `app/Config/Routes.php` |
| Ubah filter auth | `app/Filters/AuthCheck.php` |
| Ubah aturan role | `app/Filters/CurriculumFilter.php` + pengecekan di controller |
| Konfigurasi DB | `.env` |
| Konfigurasi app/baseURL | `app/Config/App.php` + `.env` |
| Daftar migrasi | `app/Database/Migrations/` |
| Layout utama | `app/Views/main.php` |
| Halaman login | `app/Views/login.php` |
| Dashboard | `app/Controllers/Home.php` + `app/Views/dashboard.php` |
| Log aplikasi | `writable/logs/` |
| Dump SQL referensi | `public/n1561422_sinarumi.sql` |
| Helper nilai | `app/Helpers/gradebook_helper.php` |
| Layanan AI | `app/Services/AnthropicService.php` |

---

## 15. Lampiran: Daftar Controller

`AcademicCalendarController`, `AcademicYearController`, `Auth`, `BaseController`, `ClassController`, `DivisionController`, `ExtracurricularController`, `GradebookController`, `GradeController`, `Home`, `Lessonplan`, `Objective`, `Outcome`, `PositionController`, `Presence`, `Profile`, `RekapController`, `ReportCardController`, `Role`, `SlaController`, `SocioReportController`, `StudentAbsenceController`, `StudentController`, `StudentDashboardController`, `StudentsScoreController`, `SubjectController`, `Subunit`, `SystemMaintenance`, `TeachingJournalController`, `TermLockController`, `Unit`, `UserController`, `UserSubject`, `UserSubjectController`.

## 16. Lampiran: Daftar Model

`AcademicCalendarEventModel`, `AcademicYearModel`, `ClassModel`, `DivisionModel`, `ExtracurricularGradeModel`, `ExtracurricularModel`, `GradebookModel`, `GradebookObjectiveScoreModel`, `GradebookScoreModel`, `GradeModel`, `LessonplanAssessmentModel`, `LessonplanModel`, `ObjectiveModel`, `OutcomeModel`, `PositionModel`, `PresenceModel`, `RekapModel`, `RoleModel`, `SemesterModel`, `SlaModel`, `SocioReportModel`, `StudentAbsenceModel`, `StudentModel`, `StudentScoreModel`, `StudentTermNoteModel`, `SubjectModel`, `SubunitModel`, `TeachingJournalModel`, `TermModel`, `TujuanModel`, `UnitModel`, `UserDivisionModel`, `UserModel`, `UserPositionModel`, `UserSubjectModel`.

---

*Dokumen ini dapat diperbarui seiring perubahan kode. Jika ada modul baru, tambahkan bagiannya di sini agar dokumentasi tetap sinkron.*
