# Spesifikasi: Capaian SPM Triwulanan & Dokumen LKPJ Tahunan

**Versi:** 1.1
**Tanggal:** 2026-08-10
**Status:** Draft — menunggu persetujuan sebelum implementasi
**Dibuat berdasarkan:** Wawancara dengan Muhammad Khaidir

**Perubahan v1.1:** lima keputusan terbuka pada §16 sudah ditetapkan — penghapusan data SPM bersifat permanen (§7.2, §8.2), file disimpan di `storage/` dengan route unduh berotorisasi (§8.5), nama role dikonfirmasi `Super Admin`/`User`/`APIP` (§5.2), kolom `satuan` dihapus dari master (§8.1), dan rekap SPM menampilkan seluruh SKPD pengampu sekaligus (§7.6).

---

## 1. Latar Belakang

Aplikasi SePeDa saat ini hanya menangani satu jenis pelaporan: **IKK** (Indikator Kinerja Kunci) yang diinput SKPD dan direviu APIP. Dua kebutuhan pelaporan lain belum tersedia di sistem:

1. **SPM (Standar Pelayanan Minimal)** — capaian diinput **triwulanan** oleh **7 SKPD pengampu**. Tiap SKPD punya jumlah indikator yang berbeda. Sebagian indikator mirip dengan IKK, tetapi dikelola dan diinput terpisah.
2. **LKPJ (Laporan Keterangan Pertanggungjawaban)** — tiap SKPD mengunggah **dua dokumen per tahun**: dokumen LKPJ dan dokumen Rekomendasi DPRD atas LKPJ tahun tersebut.

Keduanya adalah **pengumpulan data**, bukan alur persetujuan — tidak ada reviu APIP dan tidak ada status machine seperti pada IKK.

---

## 2. Tujuan

- SKPD pengampu dapat menginput capaian SPM per triwulan (TW1–TW4) dan rekap tahunan.
- Super Admin dapat mengelola daftar indikator SPM lewat UI, termasuk penetapan SKPD pengampu.
- Setiap SKPD dapat mengunggah dua dokumen LKPJ per tahun.
- Super Admin dapat memantau kelengkapan pengisian SPM dan LKPJ seluruh SKPD.
- Modul IKK yang sudah berjalan **tidak berubah perilakunya**.

---

## 3. Tidak Termasuk Scope

- Reviu/persetujuan APIP untuk SPM maupun LKPJ. Role APIP **tidak mendapat akses** ke modul ini.
- Status machine (`Dikirim`/`Revisi`/`Disetujui`) dan `report_histories` untuk SPM/LKPJ.
- Ekspor PDF atau Excel untuk rekap SPM/LKPJ (`barryvdh/laravel-dompdf` terpasang tetapi belum pernah dipakai di proyek ini — mengaktifkannya adalah pekerjaan baru).
- Notifikasi email/in-app.
- Impor massal indikator SPM atau data capaian dari CSV/Excel lewat UI.
- Penyimpanan versi/riwayat file (unggahan baru menimpa yang lama).
- Pemindahan file laporan IKK yang sudah ada di `public/upload/laporan/` ke `storage/`. Modul baru memakai `storage/`, modul IKK lama tetap seperti sekarang.
- Grafik tren capaian SPM antar triwulan.
- Prefill atau sinkronisasi otomatis nilai SPM dari laporan IKK.
- Perubahan apa pun pada modul IKK, termasuk perbaikan celah otorisasi route lama (`/master/*`, `/laporan/*`) dan perbaikan schema drift yang sudah ada.
- Perbaikan/penambahan otorisasi untuk role APIP di luar penyembunyian menu baru.

---

## 4. Definisi Istilah

| Istilah              | Definisi                                                                                          |
| -------------------- | ------------------------------------------------------------------------------------------------- |
| SPM                  | Standar Pelayanan Minimal — indikator layanan dasar wajib                                          |
| SKPD pengampu        | Agency (`agencies`) yang bertanggung jawab atas satu atau lebih indikator SPM (saat ini 7 SKPD)    |
| Jenis pelayanan      | Pengelompokan indikator SPM di dalam satu SKPD, mis. "Pendidikan Dasar", "Pendidikan Kesetaraan"   |
| `period`             | Nilai enum: `TW1`, `TW2`, `TW3`, `TW4`, `annual` — sama seperti `IkkReport::PERIODS`               |
| Rekap Tahunan SPM    | Baris `period = annual`, **diinput manual** oleh SKPD, bukan hasil agregasi otomatis triwulan      |
| Dokumen LKPJ         | Dokumen laporan pertanggungjawaban SKPD untuk satu tahun                                           |
| Rekomendasi DPRD     | Dokumen rekomendasi DPRD atas LKPJ tahun tersebut — diarsipkan saja, tanpa butir tindak lanjut     |

---

## 5. Aktor & Otorisasi

| Role            | SPM Master (indikator) | Input capaian SPM       | Upload LKPJ            | Rekap/monitoring |
| --------------- | ---------------------- | ----------------------- | ---------------------- | ---------------- |
| **Super Admin** | CRUD penuh             | Tidak (lihat §5.1)      | Tidak (lihat §5.1)     | Ya, semua SKPD   |
| **User (SKPD)** | Tidak                  | Ya — hanya SKPD sendiri | Ya — hanya SKPD sendiri | Tidak           |
| **APIP**        | Tidak                  | Tidak                   | Tidak                  | Tidak            |

### 5.1 Keputusan: Super Admin tidak menginput atas nama SKPD

Super Admin memantau dan mengelola master, tetapi tidak mengisi data SPM/LKPJ milik SKPD. Bila admin perlu memasukkan data suatu SKPD, ia login memakai akun SKPD tersebut — pola yang sudah disepakati pada fitur sebelumnya (`docs/specs/year-selector.md` §2). Konsekuensinya: `SpmController` dan `LkpjController` untuk aksi tulis hanya menerima role `User`, sehingga tidak perlu ada mekanisme "pilih SKPD" pada form input.

### 5.2 Penegakan akses (berbeda dari modul IKK)

Berbeda dengan modul IKK yang hanya menyembunyikan menu di sidebar, route modul ini **dijaga di server**:

```php
Route::middleware(['auth', 'role:Super Admin'])->group(/* master SPM + rekap */);
Route::middleware(['auth', 'role:User'])->group(/* input SPM + upload LKPJ */);
```

Alias `role` sudah terdaftar di `bootstrap/app.php:19-22` (spatie `RoleMiddleware`) namun belum pernah dipakai di route manapun.

Nama role yang dipakai persis: **`Super Admin`**, **`User`**, **`APIP`** (dikonfirmasi pemilik sistem). Nilai ini harus tetap dicocokkan dengan isi tabel `roles` saat implementasi dimulai — bila berbeda satu karakter pun, middleware akan menolak semua orang.

Selain middleware, **setiap aksi pada record milik SKPD wajib memverifikasi kepemilikan**:

```php
abort_if($spmReport->agency_id !== auth()->user()->agency_id, 403);
```

Halaman error 403 sudah tersedia di `resources/views/errors/403.blade.php`.

---

## 6. Perilaku Saat Ini

| Area                        | Kondisi sekarang                                                                                                                     |
| --------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| SPM                         | Tidak ada sama sekali — tidak ada tabel, model, controller, route, maupun menu                                                        |
| LKPJ                        | Tidak ada sama sekali                                                                                                                 |
| Periode triwulan            | Sudah ada untuk IKK: `IkkReport::PERIODS` (`app/Models/IkkReport.php:14`), kolom `ikk_reports.period`, tab periode di form laporan     |
| Tahun aktif                 | `ShareSelectedYear` (`app/Http/Middleware/ShareSelectedYear.php`) membagikan `$selectedYear` & `$availableYears` ke semua view         |
| Penguncian                  | Satu toggle global `report_lock_status` di `system_settings`, dicek berulang di `LaporanController` (`:47, :85, :156, :233`)          |
| Otorisasi route             | Semua route hanya bermiddleware `auth`; pembatasan role hanya di Blade (`resources/views/admin/body/sidebar.blade.php:31,39`)          |
| Upload file                 | `$file->move(public_path('upload/laporan'), $name)` tanpa validasi mime/ukuran (`LaporanController::store()`)                          |
| Mapping IKK ↔ SKPD          | Pivot `agency_ikk_master`, di-`sync()` single-select dari form IKK Outcome (`OutcomeController::store()/update()`)                     |

---

## 7. Expected Behavior

### 7.1 Master Indikator SPM (Super Admin)

Halaman `/master/spm` — mengikuti pola halaman IKK Outcome (`resources/views/outcome/*`).

**Daftar:** tabel DataTables berisi kolom SKPD Pengampu, Jenis Pelayanan, Urutan, Nama Indikator, Jumlah Data (banyaknya baris `spm_reports` terkait), Aksi (Edit/Hapus). Diurutkan `agency_id`, `jenis_pelayanan`, `urutan`.

**Form create/edit:**

| Field             | Tipe                     | Aturan                          |
| ----------------- | ------------------------ | ------------------------------- |
| SKPD Pengampu     | dropdown single (Agency) | `required|exists:agencies,id`   |
| Jenis Pelayanan   | teks                     | `required|string|max:255`       |
| Urutan            | angka                    | `required|integer|min:1`        |
| Nama Indikator    | textarea                 | `required|string`               |

Tidak ada kolom satuan — satuan (bila perlu) ditulis menyatu di dalam nama indikator, sesuai keputusan pemilik sistem.

**Hapus:** diblokir bila indikator sudah memiliki `spm_reports` (lihat §9 EC-08).

**Ganti SKPD pengampu:** diblokir bila indikator sudah memiliki `spm_reports`, karena data lama akan menggantung pada SKPD yang tidak lagi mengampu (§9 EC-09).

### 7.2 Input Capaian SPM (SKPD)

Halaman `/spm` — mengikuti pola `resources/views/report/index.blade.php`.

**Daftar (`index`):**
- Hanya indikator dengan `agency_id` = SKPD pengguna, difilter tahun aktif dari session.
- Satu baris per kombinasi indikator × periode (`TW1`, `TW2`, `TW3`, `TW4`, `annual`) — sama seperti tabel laporan IKK saat skema `quarterly`.
- Kolom: Jenis Pelayanan, No., Indikator, Periode, Target, Capaian, Persentase, Data Dukung (tautan ke route unduh `spm.file.download`, bukan tautan langsung ke file — lihat §8.5), Aksi (Isi / Edit / Hapus).
- Filter periode dengan tombol `Semua | TW1 | TW2 | TW3 | TW4 | Tahunan`, memakai mekanisme `dataTable.ext.search` yang sudah dipakai di `report/index.blade.php:231-259`.

**Form isi/edit (`create`/`edit`):**
- Tab periode `TW1 | TW2 | TW3 | TW4 | Tahunan` di atas form, pola sama dengan `report/create.blade.php:19-42`: periode yang sudah terisi menuju route `edit`, yang belum menuju `create` dengan query `?period=`.
- Field:

| Field       | Perilaku                                                                                     |
| ----------- | -------------------------------------------------------------------------------------------- |
| Indikator   | Ditampilkan read-only dari master (nama indikator dan jenis pelayanan)                         |
| Target      | Input angka, `required|numeric|min:0`                                                          |
| Capaian     | Input angka, `required|numeric|min:0`                                                          |
| Persentase  | Terisi otomatis `(capaian / target) * 100` saat target/capaian berubah, **boleh ditimpa**      |
| Data Dukung | File PDF, `required|mimes:pdf|max:10240` saat create; `nullable|mimes:pdf|max:10240` saat edit |

- Perhitungan otomatis dilakukan di sisi klien (JS pada halaman, pola inline `<script>` seperti `report/create.blade.php:93-139`).
- Di sisi server: jika `persentase` dikirim kosong, hitung `(capaian / target) * 100` dengan guard `target != 0`; jika target `0` maka persentase `0`. Jika `persentase` dikirim berisi, simpan apa adanya.
- Target diinput ulang setiap periode dan boleh berbeda antar triwulan.
- Tidak ada urutan wajib — SKPD boleh mengisi TW3 tanpa TW1/TW2. Rekap tahunan boleh diisi kapan saja.

**Hapus:** SKPD dapat menghapus data SPM miliknya. Penghapusan bersifat **permanen** — baris dihapus dari tabel dan file data dukungnya dihapus dari disk, sehingga periode tersebut dapat diisi ulang tanpa terhalang unique index (lihat §8.2 dan §13 R-04). Tombol hapus memakai konfirmasi SweetAlert yang sudah dipakai di modul lain (`id="delete"` pada `backend/assets/js/code.js`).

### 7.3 Dokumen LKPJ (SKPD)

Halaman `/lkpj` — satu halaman sederhana untuk tahun aktif dari session.

- Menampilkan nama SKPD dan tahun aktif, lalu dua slot unggah:
  1. **Dokumen LKPJ [tahun]**
  2. **Rekomendasi DPRD atas LKPJ [tahun]**
- Setiap slot menampilkan: status (Sudah diunggah + tautan unduh lewat route `lkpj.file.download` + waktu unggah, atau Belum diunggah), tombol pilih file, tombol simpan, dan tombol hapus bila sudah ada.
- Kedua slot **independen** — boleh mengunggah satu dulu.
- Unggahan baru **menimpa** dokumen sebelumnya pada slot & tahun yang sama; file lama dihapus dari disk.
- Berlaku untuk **semua SKPD** (bukan hanya 7 pengampu SPM).
- Validasi: `required|mimes:pdf|max:10240` pada slot yang sedang disimpan.

### 7.4 Penguncian Terpisah (Super Admin)

Halaman `/setting/system` ditambah dua toggle, mengikuti pola toggle `report_lock_status` yang sudah ada:

| Key `system_settings` | Nilai                  | Efek                                                                 |
| --------------------- | ---------------------- | -------------------------------------------------------------------- |
| `spm_lock_status`     | `Locked` / `Unlocked`  | Bila `Locked`, seluruh aksi tulis SPM (store/update/destroy) ditolak |
| `lkpj_lock_status`    | `Locked` / `Unlocked`  | Bila `Locked`, seluruh aksi tulis LKPJ ditolak                       |

- Fallback bila key belum ada: `Unlocked`.
- `report_lock_status` milik IKK **tidak** memengaruhi SPM/LKPJ, begitu pula sebaliknya.
- Daftar `active_years` milik IKK **tetap berlaku** untuk SPM dan LKPJ (lihat §7.5).

### 7.5 Tahun

- SPM dan LKPJ memakai selector tahun global di navbar dan `session('selected_year')` — tidak ada selector terpisah.
- Aksi tulis ditolak bila tahun aktif tidak ada di `active_years`, dengan pesan yang konsisten dengan modul IKK: *"Pengisian laporan untuk tahun {year} tidak dibuka"*.
- Normalisasi tahun sudah ditangani `ShareSelectedYear`; tidak ada perubahan pada middleware tersebut.

### 7.6 Monitoring Super Admin

**`/rekap/spm`** — satu tabel berisi capaian **seluruh SKPD pengampu sekaligus** untuk tahun aktif (tanpa dropdown filter SKPD): kolom SKPD, Jenis Pelayanan, Indikator, lalu kolom per periode (TW1–TW4, Tahunan) berisi persentase atau tanda "—" bila belum diisi, plus tautan unduh data dukung. Penyaringan cukup mengandalkan kotak pencarian bawaan DataTables yang sudah aktif di halaman lain.

**`/rekap/lkpj`** — tabel seluruh SKPD untuk tahun aktif: nama SKPD, status Dokumen LKPJ (✓/—), status Rekomendasi DPRD (✓/—), tautan unduh, tanggal unggah terakhir.

Super Admin dapat mengunduh seluruh berkas SPM/LKPJ dari kedua halaman rekap ini (lihat aturan otorisasi unduh di §8.5).

**Kartu statistik di dashboard Super Admin** (`resources/views/admin/index.blade.php`), untuk tahun aktif:
- "SKPD pengampu SPM yang sudah mengisi lengkap" — jumlah SKPD yang seluruh indikatornya terisi pada seluruh periode / total SKPD pengampu.
- "SKPD yang sudah mengunggah LKPJ lengkap" — jumlah SKPD dengan kedua dokumen terunggah / total SKPD.

### 7.7 Navigasi (Sidebar)

`resources/views/admin/body/sidebar.blade.php`:

- Role **User**: menu **SPM** (hanya bila SKPD tersebut memiliki minimal satu indikator SPM) dan menu **LKPJ**.
- Role **Super Admin**: submenu **Indikator SPM** di grup Data Master; menu **Rekap SPM** dan **Rekap LKPJ**.
- Role **APIP**: tidak ada menu baru.

---

## 8. Data Model

Tiga tabel baru. **Tidak ada perubahan pada tabel yang sudah ada.**

### 8.1 `spm_masters`

```php
Schema::create('spm_masters', function (Blueprint $table) {
    $table->id();
    $table->foreignId('agency_id')->constrained('agencies')->cascadeOnDelete();
    $table->string('jenis_pelayanan');
    $table->integer('urutan');
    $table->text('nama_indikator');
    $table->timestamps();
    $table->index(['agency_id', 'jenis_pelayanan', 'urutan']);
});
```

**Keputusan:** SKPD pengampu disimpan sebagai kolom `agency_id` langsung, **bukan** tabel pivot seperti `agency_ikk_master`. Alasannya relasinya memang 1 indikator → 1 SKPD; kolom langsung menghilangkan kemungkinan data ganda/menggantung yang saat ini mungkin terjadi pada pivot IKK. Dari sisi UI tetap sama: dropdown single-select seperti form IKK Outcome.

### 8.2 `spm_reports`

```php
Schema::create('spm_reports', function (Blueprint $table) {
    $table->id();
    $table->foreignId('spm_master_id')->constrained('spm_masters')->cascadeOnDelete();
    $table->foreignId('agency_id')->constrained('agencies')->cascadeOnDelete();
    $table->foreignId('user_id')->constrained('users');
    $table->integer('year');
    $table->enum('period', ['annual', 'TW1', 'TW2', 'TW3', 'TW4']);
    $table->decimal('target', 20, 3);
    $table->decimal('capaian', 20, 3);
    $table->decimal('persentase', 20, 7);
    $table->string('file', 255)->nullable();
    $table->timestamps();
    $table->unique(['spm_master_id', 'agency_id', 'year', 'period'], 'spm_reports_unique_period');
});
```

- **Unique key memakai `agency_id`, bukan `user_id`** — memperbaiki keterbatasan yang tercatat pada `docs/specs/laporan-triwulan.md` §5.1, sehingga tetap benar bila satu SKPD kelak punya lebih dari satu user.
- `user_id` disimpan sebagai pencatat perubahan terakhir.
- **Tanpa soft delete** (berbeda dari `IkkReport`). Keputusan R-04 adalah penghapusan permanen, sehingga kolom `deleted_at` tidak akan pernah terisi; menambahkannya hanya menyisakan kolom mati dan membuat unique index di atas menolak pengisian ulang periode yang sudah pernah dihapus. Konsekuensi yang diterima: data SPM yang terhapus tidak dapat dipulihkan (§13 R-10).

### 8.3 `lkpj_documents`

```php
Schema::create('lkpj_documents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('agency_id')->constrained('agencies')->cascadeOnDelete();
    $table->integer('year');
    $table->string('file_lkpj', 255)->nullable();
    $table->string('file_rekomendasi', 255)->nullable();
    $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    $table->unique(['agency_id', 'year'], 'lkpj_documents_unique_year');
});
```

Satu baris per SKPD per tahun, dibuat via `firstOrCreate` saat unggahan pertama.

### 8.4 Model Eloquent Baru

| Model         | Isi                                                                                                              |
| ------------- | ---------------------------------------------------------------------------------------------------------------- |
| `SpmMaster`   | `$guarded = []`; `agency()`, `spmReports()`                                                                       |
| `SpmReport`   | `$guarded = []`; **tanpa `SoftDeletes`**; `const PERIODS` (sama isi dengan `IkkReport::PERIODS`); cast decimal; `spmMaster()`, `agency()`, `user()` |
| `LkpjDocument`| `$guarded = []`; `agency()`, `uploader()`                                                                          |

Tambahan relasi pada model yang sudah ada — **hanya penambahan method, tanpa mengubah yang lama**:
- `Agency::spmMasters()` → `hasMany(SpmMaster::class)`
- `Agency::lkpjDocuments()` → `hasMany(LkpjDocument::class)`

### 8.5 Penyimpanan File & Route Unduh

**Keputusan:** file modul ini disimpan di **`storage/`**, bukan `public/`, dan hanya dapat diunduh lewat route yang memeriksa otorisasi. Ini **berbeda dari modul IKK** yang menaruh file di `public/upload/laporan/` sehingga dapat diunduh siapa pun yang menebak URL-nya. File IKK lama tidak dipindahkan (§3).

Disk yang dipakai: **`local`**, yang pada `config/filesystems.php:33-39` berakar di `storage_path('app/private')`. Disk disebut eksplisit (`Storage::disk('local')`), tidak mengandalkan default `FILESYSTEM_DISK` agar tidak berubah bila konfigurasi environment berbeda.

| Jenis            | Path relatif terhadap disk `local` | Format nama                                              |
| ---------------- | ---------------------------------- | -------------------------------------------------------- |
| Data dukung SPM  | `spm/`                             | `spm_{spm_master_id}_{agency-slug}_{year}_{period}.pdf`   |
| Dokumen LKPJ     | `lkpj/`                            | `lkpj_{agency-slug}_{year}.pdf`                           |
| Rekomendasi DPRD | `lkpj/`                            | `rekomendasi-lkpj_{agency-slug}_{year}.pdf`               |

Lokasi fisiknya menjadi `storage/app/private/spm/...` dan `storage/app/private/lkpj/...`.

`{agency-slug}` memakai `Str::slug($agency->name)` seperti `LaporanController::store()`. Nama file SPM memakai `spm_master_id` (bukan `urutan`) agar tidak bentrok ketika urutan indikator diubah di master.

**Menyimpan** — memakai `storeAs()`, bukan `$file->move()`:

```php
$path = $request->file('file')->storeAs('spm', $fileName, 'local');   // → "spm/spm_12_dinas-x_2026_tw1.pdf"
```

Kolom `file` menyimpan **path relatif terhadap disk** (`spm/xxx.pdf`), bukan hanya nama file seperti pada `ikk_reports.file`. Dengan begitu direktori tidak perlu di-hardcode ulang di view maupun saat menghapus.

**Menghapus** — `Storage::disk('local')->delete($record->file)` (aman bila file sudah tidak ada).

**Route unduh** — ditempatkan di grup `auth` biasa, bukan di grup ber-`role`, karena Super Admin (dari halaman rekap) dan User SKPD pemilik sama-sama berhak:

```php
Route::middleware('auth')->group(function () {
    Route::get('/spm/file/{id}', [SpmController::class, 'downloadFile'])->name('spm.file.download');
    Route::get('/lkpj/file/{id}/{jenis}', [LkpjController::class, 'downloadFile'])->name('lkpj.file.download');
});
```

Aturan otorisasi di dalam controller:

```php
$user = auth()->user();
abort_unless(
    $user->hasRole('Super Admin') || $record->agency_id === $user->agency_id,
    403
);
abort_unless($record->file && Storage::disk('local')->exists($record->file), 404);

return Storage::disk('local')->download($record->file, $namaUnduhanRamah);
```

- Role **APIP** tidak lolos pemeriksaan di atas (bukan Super Admin, `agency_id`-nya tidak cocok) sehingga tetap 403 — konsisten dengan §5.
- `$namaUnduhanRamah` adalah nama yang dilihat pengguna saat menyimpan, mis. `LKPJ Dinas Pendidikan dan Kebudayaan 2025.pdf`.
- Tidak perlu `php artisan storage:link`; symlink itu hanya melayani disk `public`, sedangkan modul ini justru menghindari akses langsung.

**Efek samping yang menguntungkan:** `storage/app/private/.gitignore` berisi `*`, sehingga berkas unggahan tidak lagi ikut terbaca sebagai perubahan Git — berbeda dengan `public/upload/laporan/` yang saat ini memunculkan puluhan PDF di `git status`.

---

## 9. Edge Cases

| #     | Kondisi                                                            | Perilaku yang diharapkan                                                                                       |
| ----- | ------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------- |
| EC-01 | SKPD non-pengampu membuka `/spm`                                   | Halaman tampil dengan pesan "SKPD Anda tidak memiliki indikator SPM"; menu SPM disembunyikan di sidebar          |
| EC-02 | User SKPD mengakses `/spm/edit/{id}` milik SKPD lain               | HTTP 403                                                                                                        |
| EC-03 | User SKPD mengakses `/master/spm` atau `/rekap/*`                  | HTTP 403 dari middleware `role`                                                                                 |
| EC-04 | Role APIP mengakses route SPM/LKPJ manapun                         | HTTP 403; tidak ada menu yang tampil                                                                            |
| EC-05 | Submit ganda / dua tab untuk (indikator, tahun, periode) yang sama | Ditolak dengan flash error "Data SPM untuk periode ini sudah ada"; unique constraint DB sebagai lapis kedua      |
| EC-06 | `target = 0`                                                       | Tidak error; persentase disimpan `0` (guard pembagian, pola sama seperti `calculateCapaian()`)                   |
| EC-07 | Persentase ditimpa manual sehingga tidak sesuai target/capaian     | Nilai manual disimpan apa adanya — disepakati sebagai trade-off (§13)                                            |
| EC-08 | Hapus indikator SPM yang sudah punya `spm_reports`                 | Ditolak: "Indikator tidak dapat dihapus karena sudah memiliki data laporan. Hapus data terkait terlebih dahulu." |
| EC-09 | Ubah SKPD pengampu indikator yang sudah punya `spm_reports`        | Ditolak dengan pesan serupa; field SKPD pada form edit ditampilkan nonaktif                                      |
| EC-10 | Unggah data dukung/dokumen baru menimpa yang lama                  | File lama dihapus lewat `Storage::disk('local')->delete()` bila path-nya berbeda; bila sama, ditimpa `storeAs()`  |
| EC-11 | `spm_lock_status`/`lkpj_lock_status` = `Locked`                    | Semua aksi tulis ditolak dengan flash error "Akses SPM sedang dikunci" / "Akses LKPJ sedang dikunci"             |
| EC-12 | Tahun aktif tidak ada di `active_years`                            | Aksi tulis ditolak: "Pengisian laporan untuk tahun {year} tidak dibuka"                                          |
| EC-13 | Tahun aktif tidak punya data SPM/LKPJ                              | Tabel tampil kosong dengan pesan "Belum ada data untuk tahun {year}"                                             |
| EC-14 | Unggah file bukan PDF atau > 10 MB                                 | Ditolak validasi dengan pesan error di bawah field                                                              |
| EC-15 | SKPD berganti nama setelah file diunggah                           | Nama file lama tidak ikut berubah; tautan tetap valid karena disimpan di kolom `file`                            |
| EC-16 | Nama SKPD mengandung karakter khusus                               | `Str::slug()` menormalkannya, sama seperti modul IKK                                                             |
| EC-17 | Hapus data SPM                                                     | Baris dihapus permanen + file dihapus dari disk dalam satu `DB::transaction`; kombinasi (indikator, tahun, periode) langsung dapat diisi ulang |
| EC-18 | Tautan unduh diakses SKPD lain atau oleh APIP                      | HTTP 403; Super Admin dan SKPD pemilik berhasil mengunduh                                                        |
| EC-19 | Baris ada tetapi filenya hilang dari disk                          | HTTP 404 pada route unduh (bukan error 500); halaman daftar tetap dapat dibuka                                   |
| EC-20 | Direktori `storage/app/private/spm` atau `lkpj` belum ada          | Dibuat otomatis oleh `storeAs()`; tidak perlu langkah manual saat deploy                                         |

---

## 10. Kompatibilitas

- **Migration murni aditif**: tiga `Schema::create` untuk tabel baru. Tidak ada `alter` pada tabel lama, tidak ada penghapusan kolom/data.
- **Modul IKK tidak tersentuh**: `IkkMaster`, `IkkReport`, `ReportHistory`, `LaporanController`, `LaporanPengawasController`, dan view `report/*` tidak diubah.
- **`SystemSettingController`** hanya ditambah method baru untuk dua toggle; method `update()` untuk `report_lock_status` tidak diubah.
- **`ShareSelectedYear`** dipakai apa adanya.
- **Perhatian schema drift**: skema DB produksi dibuat sebagian di luar migration (mis. `ikk_masters.calculation_type`, `users.agency_id` tidak ada migration-nya). Karena fitur ini hanya membuat tabel baru, `php artisan migrate` di produksi aman selama tiga migration baru tersebut yang dijalankan. Yang harus diverifikasi sebelum migrate: tipe kolom `agencies.id` dan `users.id` adalah `BIGINT UNSIGNED` agar `foreignId()->constrained()` tidak gagal. Jangan meniru `agency_ikk_master` yang memakai `integer unsigned` tanpa foreign key.
- **Penyimpanan file**: `Storage`/`storeAs` belum pernah dipakai di `app/` (seluruh unggahan sekarang memakai `$file->move()`), jadi ini pola baru — bukan duplikasi utility yang sudah ada. Saat deploy, pastikan direktori `storage/` dapat ditulis oleh proses web server; tidak ada perintah tambahan (`storage:link` tidak diperlukan).
- **`php artisan route:list` saat ini gagal** karena `SupplierController` diimpor di `routes/web.php:9,107` tetapi filenya tidak ada. Ini tidak diperbaiki oleh fitur ini (di luar scope), tetapi perlu diketahui saat memverifikasi route baru — verifikasi lewat pengujian HTTP, bukan `route:list`.

---

## 11. File dan Interface Terkait

### 11.1 File Baru

| File                                                            | Isi                                                       |
| --------------------------------------------------------------- | --------------------------------------------------------- |
| `database/migrations/XXXX_XX_XX_create_spm_masters_table.php`    | Tabel `spm_masters`                                        |
| `database/migrations/XXXX_XX_XX_create_spm_reports_table.php`    | Tabel `spm_reports`                                        |
| `database/migrations/XXXX_XX_XX_create_lkpj_documents_table.php` | Tabel `lkpj_documents`                                     |
| `app/Models/SpmMaster.php`                                       | Model + relasi                                             |
| `app/Models/SpmReport.php`                                       | Model + `PERIODS` + cast + soft delete                     |
| `app/Models/LkpjDocument.php`                                    | Model + relasi                                             |
| `app/Http/Controllers/Backend/SpmMasterController.php`           | CRUD indikator SPM (Super Admin)                           |
| `app/Http/Controllers/Backend/SpmController.php`                 | `index`, `create`, `store`, `edit`, `update`, `destroy`, `rekap`, `downloadFile` |
| `app/Http/Controllers/Backend/LkpjController.php`                | `index`, `store`, `destroyFile`, `rekap`, `downloadFile`   |
| `resources/views/spm_master/{index,create,edit}.blade.php`       | UI master indikator SPM                                    |
| `resources/views/spm/{index,create,edit,rekap}.blade.php`        | UI capaian SPM                                             |
| `resources/views/lkpj/{index,rekap}.blade.php`                   | UI dokumen LKPJ                                            |
| `tests/Feature/SpmReportTest.php`                                | Test alur input SPM & otorisasi                            |
| `tests/Feature/LkpjDocumentTest.php`                             | Test unggah/hapus dokumen LKPJ                             |
| `tests/Feature/SpmMasterTest.php`                                | Test CRUD master & aturan blokir hapus                     |
| `tests/Feature/SpmFileDownloadTest.php`                          | Test otorisasi route unduh & lokasi penyimpanan berkas     |

### 11.2 File yang Dimodifikasi

| File                                                       | Perubahan                                                                    |
| ---------------------------------------------------------- | ---------------------------------------------------------------------------- |
| `routes/web.php`                                           | Tambah dua grup route bermiddleware `role` (§11.3)                            |
| `app/Models/Agency.php`                                    | Tambah relasi `spmMasters()` dan `lkpjDocuments()`                            |
| `app/Http/Controllers/Backend/SystemSettingController.php` | Tambah `updateSpmLock()` dan `updateLkpjLock()`; `index()` mengirim dua nilai |
| `app/Http/Controllers/DashboardController.php`             | Tambah dua statistik untuk cabang `Super Admin` saja                          |
| `resources/views/system_setting.blade.php`                 | Tambah dua toggle kunci                                                       |
| `resources/views/admin/body/sidebar.blade.php`             | Tambah menu SPM, LKPJ, Indikator SPM, Rekap SPM, Rekap LKPJ                   |
| `resources/views/admin/index.blade.php`                    | Tambah dua kartu statistik                                                    |

### 11.3 Route Baru

```php
Route::middleware(['auth', 'role:Super Admin'])->group(function () {
    Route::controller(SpmMasterController::class)->group(function () {
        Route::get('/master/spm', 'index')->name('spm-master.index');
        Route::get('/master/spm/create', 'create')->name('spm-master.create');
        Route::post('/master/spm/store', 'store')->name('spm-master.store');
        Route::get('/master/spm/edit/{id}', 'edit')->name('spm-master.edit');
        Route::post('/master/spm/update/{id}', 'update')->name('spm-master.update');
        Route::get('/master/spm/delete/{id}', 'destroy')->name('spm-master.destroy');
    });

    Route::get('/rekap/spm', [SpmController::class, 'rekap'])->name('spm.rekap');
    Route::get('/rekap/lkpj', [LkpjController::class, 'rekap'])->name('lkpj.rekap');

    Route::post('/setting/system/spm-lock', [SystemSettingController::class, 'updateSpmLock'])->name('system.setting.spm-lock');
    Route::post('/setting/system/lkpj-lock', [SystemSettingController::class, 'updateLkpjLock'])->name('system.setting.lkpj-lock');
});

Route::middleware(['auth', 'role:User'])->group(function () {
    Route::controller(SpmController::class)->group(function () {
        Route::get('/spm', 'index')->name('spm.index');
        Route::get('/spm/create/{id}', 'create')->name('spm.create');      // ?period=TW1
        Route::post('/spm/store', 'store')->name('spm.store');
        Route::get('/spm/edit/{id}', 'edit')->name('spm.edit');
        Route::post('/spm/update/{id}', 'update')->name('spm.update');
        Route::get('/spm/delete/{id}', 'destroy')->name('spm.destroy');
    });

    Route::controller(LkpjController::class)->group(function () {
        Route::get('/lkpj', 'index')->name('lkpj.index');
        Route::post('/lkpj/store', 'store')->name('lkpj.store');           // field: jenis=lkpj|rekomendasi
        Route::get('/lkpj/delete/{id}/{jenis}', 'destroyFile')->name('lkpj.file.destroy');
    });
});

// Unduh berkas — Super Admin (lewat rekap) dan SKPD pemilik; otorisasi diperiksa di controller (§8.5)
Route::middleware('auth')->group(function () {
    Route::get('/spm/file/{id}', [SpmController::class, 'downloadFile'])->name('spm.file.download');
    Route::get('/lkpj/file/{id}/{jenis}', [LkpjController::class, 'downloadFile'])->name('lkpj.file.download');
});
```

Penamaan URI mengikuti gaya yang ada (`/master/...`, delete via `GET` dengan konfirmasi SweetAlert `id="delete"`).

### 11.4 File yang Tidak Boleh Berubah

- `app/Http/Controllers/Backend/LaporanController.php`
- `app/Http/Controllers/Pengawas/LaporanPengawasController.php`
- `app/Http/Controllers/Backend/OutcomeController.php`, `SkpdController.php`, `UrusanController.php`, `CategoryMatterController.php`, `RoleController.php`
- `app/Models/{IkkMaster,IkkReport,ReportHistory,Matter,MatterCategory,Outcome}.php`
- `app/Http/Middleware/ShareSelectedYear.php`
- `resources/views/report/*`, `resources/views/pengawas/*`, `resources/views/outcome/*`
- Seluruh migration yang sudah ada

---

## 12. Acceptance Criteria

### AC-01 — Master Indikator SPM
- [ ] Super Admin dapat membuka `/master/spm` dan melihat daftar indikator terkelompok per SKPD dan jenis pelayanan.
- [ ] Super Admin dapat menambah indikator dengan SKPD pengampu, jenis pelayanan, urutan, nama indikator, dan satuan.
- [ ] Super Admin dapat mengubah indikator yang belum memiliki data.
- [ ] Menghapus indikator yang sudah memiliki `spm_reports` ditolak dengan flash error yang menyebutkan alasannya.
- [ ] Mengubah SKPD pengampu indikator yang sudah memiliki data ditolak.

### AC-02 — Input Capaian SPM
- [ ] User SKPD pengampu melihat hanya indikator milik SKPD-nya di `/spm`.
- [ ] Form menampilkan tab TW1–TW4–Tahunan; SKPD dapat mengisi TW3 tanpa mengisi TW1/TW2.
- [ ] Persentase terisi otomatis dari target dan capaian, dan tetap dapat diubah manual sebelum simpan.
- [ ] Persentase yang diubah manual tersimpan sesuai yang diketik.
- [ ] Menyimpan tanpa data dukung PDF ditolak; file non-PDF atau > 10 MB ditolak.
- [ ] Menyimpan data kedua untuk (indikator, tahun, periode) yang sama ditolak dengan pesan yang jelas.
- [ ] Data yang tersimpan memiliki `year` sesuai tahun pada selector navbar.
- [ ] Menghapus data SPM menghapus barisnya dari DB dan filenya dari disk, dan periode yang sama dapat langsung diisi ulang.

### AC-03 — Dokumen LKPJ
- [ ] Setiap SKPD (bukan hanya pengampu SPM) dapat membuka `/lkpj` dan melihat dua slot unggah untuk tahun aktif.
- [ ] SKPD dapat mengunggah Dokumen LKPJ dan Rekomendasi DPRD secara terpisah.
- [ ] Mengunggah ulang pada slot yang sama mengganti dokumen lama dan menghapus file lama dari disk.
- [ ] Menghapus dokumen mengosongkan slot dan menghapus file dari disk.
- [ ] File non-PDF atau > 10 MB ditolak.

### AC-04 — Penguncian & Tahun
- [ ] Super Admin dapat mengunci/membuka SPM dan LKPJ secara terpisah di `/setting/system`.
- [ ] Saat SPM `Locked`, SKPD tidak dapat menyimpan/mengubah/menghapus data SPM; data LKPJ tetap bisa diisi.
- [ ] Saat LKPJ `Locked`, SKPD tidak dapat mengunggah/menghapus dokumen LKPJ; data SPM tetap bisa diisi.
- [ ] `report_lock_status` (IKK) tidak memengaruhi SPM/LKPJ dan sebaliknya.
- [ ] Mengganti tahun di selector navbar mengubah data SPM dan LKPJ yang tampil.
- [ ] Menyimpan pada tahun di luar `active_years` ditolak.

### AC-05 — Otorisasi
- [ ] User SKPD yang mengakses `/master/spm`, `/rekap/spm`, atau `/rekap/lkpj` mendapat 403.
- [ ] User SKPD yang mengakses record SPM/LKPJ milik SKPD lain mendapat 403.
- [ ] Role APIP mendapat 403 pada seluruh route SPM/LKPJ dan tidak melihat menu apa pun terkait.
- [ ] Super Admin tidak melihat form input SPM/LKPJ (hanya master dan rekap).

### AC-05b — Keamanan Berkas
- [ ] Berkas SPM dan LKPJ tersimpan di `storage/app/private/`, bukan di `public/`.
- [ ] Berkas tidak dapat diunduh lewat URL langsung ke direktori file (tidak ada path publik yang mengarah ke sana).
- [ ] SKPD pemilik dan Super Admin berhasil mengunduh lewat route unduh.
- [ ] SKPD lain dan role APIP mendapat 403 pada route unduh.
- [ ] Route unduh untuk baris yang filenya hilang dari disk menghasilkan 404, bukan 500.

### AC-06 — Monitoring
- [ ] `/rekap/spm` menampilkan capaian seluruh SKPD pengampu dengan kolom per periode untuk tahun aktif.
- [ ] `/rekap/lkpj` menampilkan status kedua dokumen untuk seluruh SKPD pada tahun aktif.
- [ ] Dashboard Super Admin menampilkan dua kartu statistik kelengkapan SPM dan LKPJ.

### AC-07 — Non-regresi IKK
- [ ] Seluruh alur IKK (buat, edit, reviu APIP, riwayat, kunci global) berperilaku sama seperti sebelum fitur ini.
- [ ] Tidak ada perubahan pada tabel `ikk_*` dan `report_histories`.

---

## 13. Risiko & Trade-off

| Kode | Risiko                                                                                                                  | Dampak                                                                | Mitigasi                                                                                                                 |
| ---- | ----------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| R-01 | ~~Nama role tidak pasti~~ — **selesai**: nama role dikonfirmasi `Super Admin`, `User`, `APIP`                            | —                                                                     | Tetap dicocokkan sekali dengan tabel `roles` di langkah pertama implementasi; middleware baru hanya dipasang di route baru sehingga tidak merusak IKK |
| R-02 | Skema DB produksi dibuat sebagian di luar migration                                                                     | `migrate` bisa gagal bila tipe kolom referensi tidak sesuai            | Verifikasi tipe `agencies.id`/`users.id` dulu; migration hanya membuat tabel baru                                          |
| R-03 | Persentase boleh ditimpa manual                                                                                          | Nilai tersimpan bisa tidak konsisten dengan target/capaian             | Disepakati sebagai kebutuhan; tampilkan nilai hitung sebagai placeholder agar penyimpangan terlihat                        |
| R-04 | ~~Unique index vs soft delete~~ — **selesai**: penghapusan permanen, tabel `spm_reports` tanpa `deleted_at`              | —                                                                     | Unique index tetap dipertahankan sebagai lapis kedua; lihat R-10 untuk konsekuensinya                                      |
| R-05 | Tidak ada riwayat perubahan untuk SPM/LKPJ                                                                              | Perubahan menimpa data lama tanpa jejak audit                          | Diterima sesuai keputusan "tanpa reviu"; bisa ditambahkan kemudian bila dibutuhkan                                          |
| R-06 | ~~File di `public/` dapat diunduh siapa pun~~ — **selesai**: file SPM/LKPJ pindah ke `storage/` + route unduh berotorisasi | —                                                                     | Lihat §8.5. Catatan: file **IKK** lama tetap di `public/` (di luar scope), sehingga proyek ini punya dua pola penyimpanan sampai IKK dimigrasikan terpisah |
| R-07 | 7 SKPD pengampu bersifat data, bukan konfigurasi                                                                        | Jumlah pengampu berubah bila indikator di-assign ke SKPD lain          | Sudah benar secara desain — jumlah pengampu mengikuti isi `spm_masters`                                                     |
| R-08 | Menambah menu memperbesar sidebar untuk role User                                                                        | Kebingungan antara menu Laporan (IKK), SPM, dan LKPJ                   | Beri label eksplisit: "Laporan IKK", "Capaian SPM", "Dokumen LKPJ"                                                          |
| R-09 | `php artisan route:list` gagal karena `SupplierController` hilang                                                        | Verifikasi route baru tidak bisa lewat perintah tersebut               | Verifikasi lewat feature test dan pengujian manual                                                                          |
| R-10 | Penghapusan data SPM bersifat permanen (konsekuensi keputusan R-04)                                                      | Salah klik hapus = data dan berkasnya hilang tanpa dapat dipulihkan    | Konfirmasi SweetAlert wajib pada tombol hapus; tombol hapus hanya muncul bagi SKPD pemilik dan saat SPM tidak terkunci        |
| R-11 | Unduhan melewati PHP, bukan disajikan langsung oleh web server                                                           | Berkas besar (mendekati 10 MB) sedikit lebih lambat dan memakai worker | Dapat diterima pada volume pemakaian ini; batas 10 MB sudah membatasi beban                                                   |
| R-12 | Dua pola penyimpanan berkas dalam satu proyek (`public/` untuk IKK, `storage/` untuk SPM/LKPJ)                           | Membingungkan saat pemeliharaan; mudah salah tiru                      | Didokumentasikan di §8.5 dan §10; migrasi berkas IKK diusulkan sebagai pekerjaan lanjutan tersendiri                          |

---

## 14. Testing

Database uji: `sistem_pelaporan_daerah_test` (`phpunit.xml:26`) — **harus dibuat terlebih dahulu**; `RefreshDatabase` aktif untuk seluruh `tests/Feature` (`tests/Pest.php:14-16`).

> Catatan: karena skema produksi mengandung kolom yang tidak ada di migration, `RefreshDatabase` menghasilkan skema dari migration saja. Test baru harus dirancang agar tidak bergantung pada kolom `ikk_*` yang bermasalah — cukup memakai `agencies`, `users`, `roles`, dan tabel `spm_*`/`lkpj_*` yang baru.

**`tests/Feature/SpmMasterTest.php`**
- Super Admin dapat menyimpan indikator baru.
- Role `User` mendapat 403 di `/master/spm`.
- Hapus indikator yang punya `spm_reports` ditolak dan barisnya tetap ada.

**`tests/Feature/SpmReportTest.php`**
- SKPD dapat menyimpan capaian TW1; `persentase` terhitung benar saat tidak dikirim.
- `persentase` yang dikirim manual disimpan apa adanya.
- `target = 0` tidak menimbulkan error.
- Duplikat (indikator, tahun, periode) ditolak.
- File non-PDF ditolak validasi (`UploadedFile::fake()`).
- SKPD A mendapat 403 saat mengedit data SPM SKPD B.
- Saat `spm_lock_status = Locked`, store ditolak.
- Saat tahun tidak ada di `active_years`, store ditolak.
- Hapus data menghilangkan baris dari DB (`assertDatabaseMissing`) dan file dari disk (`Storage::disk('local')->assertMissing()`), lalu periode yang sama dapat disimpan ulang tanpa error.

**`tests/Feature/SpmFileDownloadTest.php`**
- SKPD pemilik berhasil mengunduh data dukung SPM (200).
- Super Admin berhasil mengunduh berkas milik SKPD mana pun (200).
- SKPD lain dan role APIP mendapat 403.
- Baris dengan `file` yang tidak ada di disk menghasilkan 404.
- Berkas benar-benar tersimpan di disk `local`, bukan di `public_path()` (`Storage::fake('local')` + `assertExists`).

**`tests/Feature/LkpjDocumentTest.php`**
- SKPD dapat mengunggah dokumen LKPJ dan Rekomendasi DPRD secara terpisah.
- Unggah ulang mengganti path file di DB dan menghapus berkas lama dari disk.
- SKPD A tidak dapat menghapus maupun mengunduh dokumen SKPD B (403).
- Saat `lkpj_lock_status = Locked`, unggah ditolak.

Perintah: `php artisan test` atau `./vendor/bin/pest`. Lint: `./vendor/bin/pint` (preset default Laravel, tidak ada `pint.json`). Tidak ada type checker di proyek ini.

---

## 15. Verifikasi End-to-End (Manual)

**Persiapan**
1. Jalankan tiga migration baru; pastikan tabel `spm_masters`, `spm_reports`, `lkpj_documents` terbentuk.
2. Pastikan tahun berjalan ada di `available_years` dan `active_years` pada `/setting/system`.

**Skenario 1 — Master indikator SPM**
3. Login Super Admin → `/master/spm` → tambah 2 indikator untuk "Dinas Pendidikan dan Kebudayaan" (jenis pelayanan "Pendidikan Dasar", urutan 1 dan 2) dan 1 indikator untuk "Dinas Kesehatan".
4. Verifikasi daftar menampilkan pengelompokan yang benar.

**Skenario 2 — Input SPM oleh SKPD pengampu**
5. Login sebagai user SKPD Dinas Pendidikan → menu "Capaian SPM" tampil → buka `/spm`.
6. Isi TW1 indikator pertama: target 1000, capaian 850 → persentase otomatis 85 → unggah PDF → simpan.
7. Verifikasi baris TW1 tampil dengan persentase 85, tautan unduh berfungsi, dan berkas benar-benar ada di `storage/app/private/spm/` (bukan di `public/`).
8. Isi TW3 langsung (lompati TW2) → berhasil.
9. Isi tab Tahunan → berhasil.
10. Coba isi TW1 lagi untuk indikator yang sama → ditolak dengan pesan duplikat.
11. Edit TW1: ubah persentase manual menjadi 90 → simpan → nilai tersimpan 90.
12. Coba unggah file `.docx` → ditolak validasi.

**Skenario 3 — SKPD non-pengampu**
13. Login sebagai user SKPD yang tidak punya indikator SPM → menu "Capaian SPM" tidak tampil; akses langsung `/spm` menampilkan pesan kosong.

**Skenario 4 — LKPJ**
14. Login sebagai user SKPD mana pun → menu "Dokumen LKPJ" → unggah Dokumen LKPJ → status berubah menjadi "Sudah diunggah".
15. Unggah Rekomendasi DPRD → kedua slot terisi.
16. Unggah ulang Dokumen LKPJ dengan file berbeda → dokumen lama tergantikan; cek `storage/app/private/lkpj/` tidak menyisakan file lama yang berbeda nama.
17. Hapus salah satu dokumen → slot kosong kembali dan berkasnya hilang dari `storage/app/private/lkpj/`.

**Skenario 5 — Penguncian terpisah**
18. Login Super Admin → `/setting/system` → kunci SPM.
19. Login SKPD → simpan data SPM ditolak dengan pesan; unggah LKPJ **tetap** berhasil.
20. Super Admin buka kunci SPM, kunci LKPJ → sebaliknya.
21. Kunci laporan IKK (toggle lama) → verifikasi SPM dan LKPJ tetap dapat diisi.

**Skenario 6 — Tahun**
22. Ganti tahun di selector navbar ke tahun lain → daftar SPM dan LKPJ berubah sesuai tahun; data tahun sebelumnya tidak tampil.
23. Nonaktifkan tahun tersebut dari `active_years` → simpan SPM ditolak dengan pesan "Pengisian laporan untuk tahun {year} tidak dibuka".

**Skenario 7 — Otorisasi**
24. Sebagai user SKPD, akses `/master/spm`, `/rekap/spm`, `/rekap/lkpj` → 403.
25. Catat id data SPM milik SKPD lain, akses `/spm/edit/{id}` → 403.
26. Login APIP → tidak ada menu SPM/LKPJ; akses langsung seluruh route SPM/LKPJ → 403.

**Skenario 8 — Keamanan berkas**
27. Sebagai SKPD pemilik, klik tautan unduh data dukung SPM dan dokumen LKPJ → berkas terunduh dengan nama yang mudah dibaca.
28. Salin URL unduh tersebut, buka sebagai user SKPD lain → 403; buka sebagai APIP → 403; buka sebagai Super Admin → berhasil.
29. Coba tebak URL langsung ke berkas (mis. `/storage/spm/...`, `/upload/spm/...`) → tidak dapat diakses (404).
30. Hapus manual satu berkas dari `storage/app/private/spm/` lalu klik tautan unduhnya → 404, halaman daftar tetap normal.

**Skenario 9 — Monitoring**
31. Login Super Admin → `/rekap/spm` → capaian **seluruh** SKPD pengampu tampil sekaligus dengan kolom per periode; kotak pencarian DataTables dapat menyaring per nama SKPD.
32. `/rekap/lkpj` → status dua dokumen untuk seluruh SKPD.
33. Dashboard → dua kartu statistik menunjukkan angka yang sesuai dengan data pengujian.

**Skenario 10 — Hapus permanen dan isi ulang**
34. Sebagai SKPD, hapus data SPM TW1 → muncul konfirmasi → setelah dikonfirmasi baris hilang dan berkasnya hilang dari `storage/app/private/spm/`.
35. Isi ulang TW1 untuk indikator yang sama → berhasil disimpan (tidak tertahan unique index).

**Skenario 11 — Non-regresi IKK**
36. Login SKPD → buka Laporan IKK → buat/edit laporan seperti biasa → berhasil; berkasnya tetap tersimpan di `public/upload/laporan/` seperti sebelumnya.
37. Login APIP → reviu laporan IKK → berhasil; riwayat penilaian tetap tampil.

**Skenario 12 — Blokir hapus master**
38. Login Super Admin → coba hapus indikator SPM yang sudah diisi pada skenario 2 → ditolak dengan pesan.
39. Coba ubah SKPD pengampunya → ditolak.

---

## 16. Keputusan yang Sudah Ditetapkan

| # | Pertanyaan (v1.0)                                        | Keputusan                                                                        | Dampak di spesifikasi           |
| - | -------------------------------------------------------- | -------------------------------------------------------------------------------- | ------------------------------- |
| 1 | Unique index vs soft delete (R-04)                       | Penghapusan permanen beserta berkasnya; `spm_reports` tanpa `deleted_at`          | §7.2, §8.2, §8.4, EC-17, R-10   |
| 2 | Lokasi berkas (R-06)                                     | `storage/app/private/` + route unduh berotorisasi                                 | §8.5, §11.3, AC-05b, R-11, R-12 |
| 3 | Nama role                                                | `Super Admin`, `User`, `APIP`                                                     | §5.2, R-01                      |
| 4 | Kolom `satuan`                                           | Tidak dipakai; satuan ditulis di dalam nama indikator                             | §7.1, §8.1                      |
| 5 | Cakupan rekap SPM                                        | Seluruh SKPD pengampu sekaligus, tanpa dropdown filter                            | §7.6                            |

## 17. Yang Masih Perlu Diverifikasi Saat Implementasi Dimulai

Tiga hal berikut bukan keputusan desain, melainkan fakta lingkungan yang belum sempat dicek karena MySQL sedang mati saat spesifikasi ini disusun. Dicek di langkah pertama implementasi, sebelum menulis migration:

1. Isi tabel `roles` benar-benar berisi `Super Admin`, `User`, `APIP` dengan ejaan persis.
2. Tipe kolom `agencies.id` dan `users.id` adalah `BIGINT UNSIGNED`, agar `foreignId()->constrained()` tidak gagal (§10, R-02).
3. Kolom `users.agency_id` benar-benar ada di DB produksi — kolom ini dipakai kode tetapi tidak punya migration. Seluruh pemeriksaan kepemilikan di modul ini bergantung padanya.

Bila salah satu tidak sesuai, laporkan sebelum melanjutkan — bukan menyesuaikan diam-diam.

**Hasil verifikasi (2026-08-10):** ketiganya lolos. Tabel `roles` berisi `Super Admin`, `User`, `APIP`; `agencies.id` dan `users.id` keduanya `bigint(20) unsigned`; `users.agency_id` ada sebagai `bigint(20) unsigned`.

---

## 18. Catatan Implementasi (2026-08-10)

Tiga penyimpangan dari rencana §11, semuanya bertambah — tidak ada yang berkurang:

1. **Migration keempat: `2026_08_10_000004_add_agency_id_to_users_table.php`.** `users.agency_id` dipakai kode sejak lama tetapi tidak punya migration, sehingga database yang dibangun dari migration (termasuk database test) tidak memilikinya dan seluruh pemeriksaan kepemilikan modul ini tidak dapat diuji. Migration ini menambahkan kolom hanya bila belum ada (`Schema::hasColumn`) dan `down()`-nya sengaja kosong agar rollback tidak menghapus data pemetaan yang sudah berjalan.
2. **Empat partial Blade baru** di `resources/views/spm/partials/` (`period_tabs`, `form_fields`, `calc_script`) supaya `spm/create` dan `spm/edit` tidak menduplikasi form dan tab periode.
3. **Helper `userWithRole()`** ditambahkan di `tests/Pest.php` (bagian "Functions" yang memang disediakan untuk ini), dipakai keempat file test.

Hal yang perlu diketahui saat menjalankan migration:

- `php artisan migrate` polos **akan gagal** karena migration lama `2025_11_07_082555_create_agency_ikk_master_table` berstatus Pending padahal tabelnya sudah ada di database. Jalankan migration baru dengan `--path` per berkas, atau selesaikan dulu masalah migration lama itu (di luar scope).
- Perintah yang dipakai:
  ```
  php artisan migrate --path=database/migrations/2026_08_10_000001_create_spm_masters_table.php \
                      --path=database/migrations/2026_08_10_000002_create_spm_reports_table.php \
                      --path=database/migrations/2026_08_10_000003_create_lkpj_documents_table.php
  php artisan migrate --path=database/migrations/2026_08_10_000004_add_agency_id_to_users_table.php
  ```

**Pint tidak dijalankan.** `./vendor/bin/pint --test` menandai 28 berkas bermasalah di seluruh repo, 17 di antaranya berkas lama yang tidak disentuh pekerjaan ini (mis. `LaporanController`, `OutcomeController`, `User`, `bootstrap/app.php`). Aturan yang paling banyak memicu adalah `concat_space`, sedangkan seluruh kode proyek ini konsisten menulis `'a' . $b`. Menjalankan pint akan memformat ulang kode lama di luar scope sekaligus membuat berkas baru berbeda gaya dari sekitarnya. Berkas baru mengikuti gaya kode yang sudah ada, bukan preset pint.
