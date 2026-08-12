# Spesifikasi: Batas Ukuran Upload Data Dukung (IKK, SPM, LKPJ)

**Versi:** 1.0
**Tanggal:** 2026-08-12
**Status:** Draft — menunggu persetujuan sebelum implementasi
**Dibuat berdasarkan:** Wawancara dengan Muhammad Khaidir

---

## 1. Latar Belakang

Batas ukuran unggahan berkas saat ini tidak konsisten antar modul dan terlalu kecil untuk kebutuhan nyata:

- **SPM** dan **LKPJ** membatasi berkas pada **10 MB** (`max:10240`).
- **IKK tidak memvalidasi apa pun** — tidak ada batas ukuran maupun pemeriksaan tipe berkas. Batas efektifnya hanya `upload_max_filesize`/`post_max_size` milik PHP.

Bukti bahwa 10 MB tidak memadai sudah ada di dalam repositori: berkas `public/upload/laporan/1.c.1_Dinas Pekerjaan Umum dan Perumahan Rakyat_2025.pdf` berukuran **16,9 MB** — berhasil diunggah semata-mata karena modul IKK tidak divalidasi. Bila SKPD yang sama harus mengunggah dokumen setara lewat SPM atau LKPJ, unggahannya ditolak.

Dokumen data dukung Pemda umumnya hasil pindai (scan) puluhan hingga ratusan halaman, sehingga ukuran belasan sampai puluhan MB adalah hal biasa.

---

## 2. Tujuan

1. Menaikkan batas ukuran unggahan menjadi **50 MB** untuk seluruh berkas data dukung/laporan pada modul IKK, SPM, dan LKPJ.
2. Menjadikan batas tersebut **satu sumber kebenaran** sehingga perubahan berikutnya cukup di satu tempat.
3. Menutup celah validasi pada modul IKK: berkas wajib PDF dan tunduk pada batas ukuran yang sama.
4. Memberi umpan balik seketika di browser ketika berkas melebihi batas, tanpa menunggu unggahan berjalan sampai selesai.
5. Memastikan konfigurasi server (nginx + PHP-FPM) selaras dengan batas aplikasi sehingga penolakan selalu berupa pesan validasi yang ramah, bukan halaman error 413.

---

## 3. Tidak Termasuk Scope

- Pemindahan berkas IKK dari `public/upload/laporan/` ke `storage/` dan pembuatan route unduh berotorisasi untuk IKK (risiko G-6 pada laporan onboarding; pekerjaan tersendiri).
- Perubahan format penamaan berkas pada modul mana pun.
- Kompresi/optimasi PDF otomatis di sisi server.
- Unggah banyak berkas sekaligus, unggah berpotong (chunked upload), atau progress bar.
- Kuota penyimpanan per SKPD dan kebijakan retensi/pembersihan berkas lama.
- Pemindaian antivirus atau validasi isi PDF (mis. memastikan berkas benar-benar PDF yang sah dan bukan hanya ber-ekstensi `.pdf`).
- Batas ukuran untuk **foto profil pengguna** (`AdminController::ProfileStore()`, `public/upload/user_images/`) — bukan data dukung laporan.
- Membuat batas dapat diubah Super Admin lewat `/setting/system` (keputusan K-03).
- Halaman error 413 kustom (keputusan K-05; lihat risiko R-03).
- Perbaikan schema drift `ikk_masters`/`ikk_reports`, route `SupplierController` yang hilang, dan penambahan middleware `role` pada route lama.
- Menjalankan `./vendor/bin/pint` pada berkas di luar yang disentuh pekerjaan ini.

---

## 4. Keputusan yang Sudah Ditetapkan

| #    | Keputusan                                                                                  | Sumber           |
| ---- | ------------------------------------------------------------------------------------------ | ---------------- |
| K-01 | Batas baru **50 MB** (51200 KB)                                                             | Wawancara        |
| K-02 | **Satu nilai untuk semua modul** — IKK, SPM, dan LKPJ memakai batas yang sama               | Wawancara        |
| K-03 | Batas disimpan sebagai **konfigurasi di kode**, bukan pengaturan yang dapat diubah lewat UI | Wawancara        |
| K-04 | Modul IKK **ikut divalidasi**: `mimes:pdf` + batas ukuran yang sama                         | Wawancara        |
| K-05 | Umpan balik berkas kelebihan: **pemeriksaan di browser** + **pesan validasi server**; tanpa halaman 413 kustom | Wawancara |
| K-06 | Berkas IKK **wajib** saat create, **opsional** saat edit — menyamakan dengan SPM            | Wawancara        |
| K-07 | Nilai disimpan pada **file config baru `config/upload.php`**                                | Wawancara        |
| K-08 | Produksi: **VPS dengan akses penuh**, **nginx + PHP-FPM**                                   | Wawancara        |
| K-09 | Verifikasi: **feature test otomatis + verifikasi manual end-to-end**                        | Wawancara        |

---

## 5. Perilaku Saat Ini

| Modul | Rule validasi berkas | Lokasi | Batas efektif | Petunjuk di UI |
| ----- | -------------------- | ------ | ------------- | -------------- |
| **IKK** create | *(tidak ada `validate()` sama sekali)* | `app/Http/Controllers/Backend/LaporanController.php:83-130` | `post_max_size` PHP | Tidak ada; input file tanpa `accept` (`resources/views/report/create.blade.php:74`) |
| **IKK** update | *(tidak ada)* | `LaporanController.php:174-212` | `post_max_size` PHP | Tidak ada (`resources/views/report/edit.blade.php:98`) |
| **SPM** store | `required\|mimes:pdf\|max:10240` | `app/Http/Controllers/Backend/SpmController.php:73` | 10 MB | "Data Dukung (PDF, maks 10 MB)" (`resources/views/spm/partials/form_fields.blade.php:33`) |
| **SPM** update | `nullable\|mimes:pdf\|max:10240` | `SpmController.php:146` | 10 MB | idem (partial yang sama) |
| **LKPJ** store | `required\|mimes:pdf\|max:10240` | `app/Http/Controllers/Backend/LkpjController.php:54` | 10 MB | "Berkas PDF (maks 10 MB)" (`resources/views/lkpj/index.blade.php:56`) |

Fakta pendukung lain:

- Angka `10240` tertulis di **tiga** rule validasi, dan angka "10 MB" tertulis di **dua** teks Blade — total lima tempat yang harus diubah serentak.
- Tidak ada pemeriksaan ukuran di sisi klien pada form mana pun.
- `bootstrap/app.php:24-26` — `withExceptions()` kosong; tidak ada penanganan `PostTooLargeException`.
- `resources/views/errors/` hanya berisi `403.blade.php` dan `404.blade.php`.
- Seluruh 22 berkas IKK yang ada di `public/upload/laporan/` sudah ber-ekstensi `.pdf` (diverifikasi 2026-08-12), sehingga pengetatan ke `mimes:pdf` tidak berbenturan dengan data lama.
- PHP lokal (Laragon, PHP 8.2.24): `upload_max_filesize=2G`, `post_max_size=2G`, `memory_limit=512M`. Nilai produksi belum diverifikasi.

---

## 6. Expected Behavior

### 6.1 Satu Sumber Kebenaran

Berkas baru **`config/upload.php`**:

```php
<?php

$maxSizeKb = (int) env('UPLOAD_MAX_SIZE_KB', 51200);

return [
    // Batas ukuran berkas data dukung/laporan dalam kilobyte (51200 KB = 50 MB).
    // Nilai ini harus lebih kecil daripada post_max_size PHP dan
    // client_max_body_size nginx agar penolakan berupa pesan validasi, bukan HTTP 413.
    'max_size_kb' => $maxSizeKb,

    // Dipakai untuk teks petunjuk pada form.
    'max_size_mb' => intdiv($maxSizeKb, 1024),

    // Rule siap pakai supaya tiga controller tidak menyusun string yang sama berulang kali.
    'rules' => [
        'required' => 'required|mimes:pdf|max:' . $maxSizeKb,
        'optional' => 'nullable|mimes:pdf|max:' . $maxSizeKb,
    ],
];
```

Nilai default 51200 sengaja ditulis di config, bukan hanya di `.env`, agar aplikasi tetap berperilaku benar tanpa entri `.env` tambahan. `UPLOAD_MAX_SIZE_KB` disediakan bila suatu saat environment tertentu perlu batas berbeda; entri ini **ditambahkan ke `.env.example`** sebagai dokumentasi, dengan nilai yang sama dengan default.

Config ini kompatibel dengan `php artisan config:cache` karena seluruh nilainya dihitung saat file dimuat.

### 6.2 Validasi Server per Modul

| Lokasi | Rule sesudah perubahan |
| ------ | ---------------------- |
| `LaporanController::store()` (IKK, baru) | `'file' => config('upload.rules.required')` |
| `LaporanController::update()` (IKK, baru) | `'file' => config('upload.rules.optional')` |
| `SpmController::store()` | `'file' => config('upload.rules.required')` |
| `SpmController::update()` | `'file' => config('upload.rules.optional')` |
| `LkpjController::store()` | `'file' => config('upload.rules.required')` |

**Penempatan `validate()` pada `LaporanController`:** panggilan validasi ditaruh **setelah** pemeriksaan kunci laporan dan tahun aktif, tetapi **sebelum** `IkkMaster::findOrFail()`. Dua alasan:

1. Urutan guard menjadi identik dengan `SpmController::store()` (kunci → tahun → validasi → otorisasi/logika).
2. Berkas yang ditolak tidak pernah menyentuh query maupun disk, dan pengujian penolakan tidak bergantung pada kolom `ikk_masters` yang bermasalah (lihat §12 dan §15).

`LaporanController::store()` dan `update()` **hanya** menambahkan rule untuk field `file`. Field lain (`ikk_output`, `nilai_pembilang`, `nilai_penyebut`, `capaian`, `checklist`) **tidak** divalidasi pada pekerjaan ini agar tidak mengubah perilaku di luar scope.

### 6.3 Perilaku Field Berkas IKK (K-06)

| Aksi | Perilaku sebelum | Perilaku sesudah |
| ---- | ---------------- | ---------------- |
| Create laporan IKK tanpa berkas | Tersimpan dengan `file = null` | **Ditolak** — "Berkas wajib diunggah" (pesan validasi bawaan Laravel untuk `required`) |
| Create dengan berkas non-PDF | Tersimpan apa adanya | **Ditolak** |
| Create dengan berkas > 50 MB | Tersimpan (bila muat di `post_max_size`) | **Ditolak** |
| Edit tanpa mengganti berkas | Berkas lama dipertahankan | Sama — tidak berubah |
| Edit dengan berkas non-PDF / > 50 MB | Menimpa berkas lama | **Ditolak**; berkas lama tetap utuh |

Label pada `report/create.blade.php` sudah bertanda `*`, jadi penegakan `required` menyelaraskan server dengan yang sudah dijanjikan UI.

### 6.4 Pemeriksaan di Browser (K-05)

Berkas baru **`public/backend/assets/js/upload-limit.js`**, memakai jQuery dan SweetAlert2 yang sudah dimuat global di layout (`resources/views/admin/admin_master.blade.php:104,114`):

```js
$(function () {
    $(document).on("change", 'input[type="file"][data-max-kb]', function () {
        var maxKb = parseInt($(this).data("max-kb"), 10);
        var file = this.files && this.files[0];

        if (!file || !maxKb || file.size / 1024 <= maxKb) {
            return;
        }

        this.value = "";

        Swal.fire({
            icon: "error",
            title: "Berkas terlalu besar",
            text: "Ukuran maksimal " + Math.floor(maxKb / 1024) + " MB, sedangkan berkas Anda " +
                  (file.size / 1048576).toFixed(1) + " MB. Perkecil atau bagi berkas terlebih dahulu.",
        });
    });
});
```

Ketentuan:

- Skrip **opt-in lewat atribut `data-max-kb`**, sehingga input file lain (mis. foto profil di `admin/admin_profile.blade.php:94`) tidak terpengaruh.
- Dimuat satu kali di layout `admin_master.blade.php`, tepat setelah `code.js` (baris 115) — pola yang sama dengan skrip konfirmasi hapus yang sudah ada.
- Skrip ini **pelengkap, bukan pengganti** validasi server. Validasi server tetap satu-satunya penentu.
- Input dikosongkan (`this.value = ""`) agar pengguna tidak mengira berkas besarnya masih terpilih.

### 6.5 Teks Petunjuk di Form

Seluruh input berkas data dukung mendapat: teks batas yang dibangkitkan dari config, atribut `accept="application/pdf"`, dan atribut `data-max-kb`.

| Berkas | Perubahan |
| ------ | --------- |
| `resources/views/report/create.blade.php:73-74` | Label menjadi `File Bukti (PDF, maks {{ config('upload.max_size_mb') }} MB) *`; input mendapat `accept="application/pdf"` dan `data-max-kb` |
| `resources/views/report/edit.blade.php:97-98` | Label menjadi `File Bukti (PDF, maks ... MB)` tanpa tanda wajib; input mendapat `accept` dan `data-max-kb`; ditambah keterangan "Biarkan kosong bila tidak ingin mengganti." mengikuti pola `spm/partials/form_fields.blade.php:40` |
| `resources/views/spm/partials/form_fields.blade.php:33,35` | Angka "10 MB" diganti `{{ config('upload.max_size_mb') }} MB`; input mendapat `data-max-kb` |
| `resources/views/lkpj/index.blade.php:56-57` | Idem |

### 6.6 Prasyarat Konfigurasi Server (K-08)

Batas aplikasi hanya berlaku bila server mengizinkan berkas sampai ke PHP. Pada nginx + PHP-FPM ada **dua** pintu yang harus dilewati.

Nilai yang ditetapkan sengaja **lebih besar** dari 50 MB (dipilih 64 MB). Alasannya: bila plafon server dipasang persis 50 MB, berkas 50,2 MB akan dibuang nginx/PHP sebelum Laravel sempat berjalan sehingga pengguna melihat HTTP 413 tanpa pesan. Dengan plafon 64 MB, berkas antara 50 dan 64 MB tetap sampai ke Laravel dan ditolak dengan pesan validasi yang jelas.

**PHP-FPM** (`php.ini` pool produksi):

```ini
upload_max_filesize = 64M
post_max_size = 64M
max_execution_time = 300      ; unggahan lambat pada koneksi daerah
max_input_time = 300
memory_limit = 256M           ; unggahan tidak dimuat ke memori, ini margin untuk proses lain
```

**nginx** (server block aplikasi):

```nginx
client_max_body_size 64M;
client_body_timeout  300s;
fastcgi_read_timeout 300s;    # pada blok location ~ \.php$
```

Setelah perubahan: `systemctl reload nginx` dan `systemctl restart php8.2-fpm` (sesuaikan nama service). Verifikasi lewat halaman `phpinfo()` sementara atau `php -i | grep -E 'upload_max|post_max'` **pada user PHP-FPM**, bukan CLI — keduanya bisa memakai `php.ini` berbeda.

Aplikasi **tidak** mencoba mengubah nilai ini lewat `ini_set()` atau `.htaccess`; `upload_max_filesize` bertipe `PHP_INI_PERDIR` dan tidak dapat diubah dari kode saat runtime.

---

## 7. Role dan Otorisasi

**Tidak ada perubahan otorisasi sama sekali.** Batas 50 MB berlaku seragam untuk semua role; tidak ada pengecualian untuk Super Admin.

| Role | Terpengaruh? | Bagaimana |
| ---- | ------------ | --------- |
| **User (SKPD)** | Ya | Satu-satunya role yang mengunggah data dukung (IKK, SPM, LKPJ). Mendapat batas lebih longgar, tetapi IKK menjadi lebih ketat soal tipe berkas dan kewajiban melampirkan berkas |
| **APIP** | Tidak | Tidak mengunggah berkas. `LaporanPengawasController::storeReviu()` hanya menulis penilaian; kolom `ikk_reports.file_evaluasi` ada di schema tetapi tidak diisi kode mana pun |
| **Super Admin** | Tidak | Tidak mengunggah data dukung (keputusan `docs/specs/spm-dan-lkpj.md` §5.1) |

Middleware, pemeriksaan kepemilikan `agency_id`, kunci modul (`report_lock_status`, `spm_lock_status`, `lkpj_lock_status`), dan `active_years` **tidak disentuh** dan tetap dievaluasi lebih dulu daripada validasi berkas.

---

## 8. Data Model

**Tidak ada perubahan schema database. Tidak ada migration baru.**

Kolom penyimpan nama/path berkas sudah cukup panjang dan tidak dipengaruhi ukuran berkas:

| Tabel | Kolom | Tipe |
| ----- | ----- | ---- |
| `ikk_reports` | `file` | `string(255)` — menyimpan **nama berkas** saja |
| `spm_reports` | `file` | `string(255)` — menyimpan **path relatif disk** (`spm/...`) |
| `lkpj_documents` | `file_lkpj`, `file_rekomendasi` | `string(255)` — path relatif disk (`lkpj/...`) |

Tidak ada kolom ukuran berkas yang disimpan, dan spesifikasi ini tidak menambahkannya.

---

## 9. UI dan Antarmuka

Aplikasi ini tidak memiliki route API (`bootstrap/app.php:10-14` hanya mendaftarkan `web`), sehingga seluruh perubahan bersifat UI + validasi form.

**Route yang terpengaruh — seluruhnya sudah ada, tidak ada route baru:**

| Method | URI | Controller | Perubahan |
| ------ | --- | ---------- | --------- |
| POST | `/laporan/ikk/store` | `LaporanController::store` | Validasi baru (PDF, wajib, maks 50 MB) |
| POST | `/laporan/ikk/update/{id}` | `LaporanController::update` | Validasi baru (PDF, opsional, maks 50 MB) |
| POST | `/spm/store` | `SpmController::store` | Batas 10 MB → 50 MB |
| POST | `/spm/update/{id}` | `SpmController::update` | Batas 10 MB → 50 MB |
| POST | `/lkpj/store` | `LkpjController::store` | Batas 10 MB → 50 MB |

**Kontrak antarmuka yang dipertahankan:**

- Nama field form tetap `file` di semua modul.
- Pola notifikasi tetap `['message' => ..., 'alert-type' => ...]`.
- Error validasi tetap ditampilkan lewat `@error('file')` (IKK, SPM) dan blok `$errors->any()` (LKPJ, `resources/views/lkpj/index.blade.php:72-78`).
- Pesan validasi memakai teks bawaan Laravel berbahasa Inggris seperti seluruh validasi lain di proyek ini (tidak ada `resources/lang/`); penerjemahan pesan di luar scope, karena itu label form mencantumkan batas secara eksplisit.

---

## 10. Edge Cases

| #     | Kondisi | Perilaku yang diharapkan |
| ----- | ------- | ------------------------ |
| EC-01 | Berkas PDF tepat 50 MB (51200 KB) | **Diterima** — rule `max:` bersifat inklusif |
| EC-02 | Berkas PDF 50,1 MB, JS aktif | Ditolak di browser oleh SweetAlert; form tidak terkirim; input dikosongkan |
| EC-03 | Berkas PDF 50,1 MB, JS mati/di-bypass | Sampai ke server (masih di bawah plafon 64 MB), ditolak validasi dengan pesan di bawah field |
| EC-04 | Berkas 70 MB (melebihi plafon server) | nginx/PHP menolak lebih dulu → HTTP 413 tanpa pesan ramah. Diterima sebagai risiko R-03; JS mencegahnya pada pemakaian normal |
| EC-05 | Berkas ber-ekstensi `.pdf` tetapi isinya bukan PDF | Ditolak `mimes:pdf` (Laravel memeriksa MIME hasil deteksi, bukan ekstensi) |
| EC-06 | Berkas PDF ber-ekstensi huruf besar `.PDF` | Diterima — `mimes` tidak membedakan besar-kecil huruf |
| EC-07 | Create laporan IKK tanpa memilih berkas | **Ditolak** (perubahan perilaku, K-06) |
| EC-08 | Edit laporan IKK tanpa memilih berkas | Diterima; berkas lama dipertahankan (perilaku lama, tidak berubah) |
| EC-09 | Edit laporan IKK dengan berkas tidak valid | Ditolak; berkas lama **tidak** terhapus dan **tidak** tertimpa, karena validasi berjalan sebelum `$file->move()` |
| EC-10 | Laporan IKK lama yang `file`-nya `null` dibuka lalu disimpan lewat edit | Tetap dapat disimpan — rule edit `nullable` |
| EC-11 | Modul terkunci (`*_lock_status = Locked`) dan berkas besar dikirim | Pemeriksaan kunci berjalan lebih dulu; pesan yang muncul tetap "Akses ... sedang dikunci" |
| EC-12 | Tahun tidak ada di `active_years` dan berkas besar dikirim | Pemeriksaan tahun berjalan lebih dulu; pesan tahun yang muncul |
| EC-13 | Dua berkas 50 MB diunggah bersamaan oleh SKPD berbeda | Tidak ada penanganan khusus; dibatasi kapasitas PHP-FPM. Dicatat sebagai R-04 |
| EC-14 | `config:cache` aktif lalu `UPLOAD_MAX_SIZE_KB` diubah di `.env` | Nilai lama tetap dipakai sampai `php artisan config:clear`/`config:cache` dijalankan ulang — perilaku normal Laravel, dicantumkan di langkah deploy |
| EC-15 | `UPLOAD_MAX_SIZE_KB` diisi nilai tidak valid (kosong/non-numerik) | `(int)` menghasilkan `0`; rule menjadi `max:0` sehingga semua berkas ditolak. Dicatat sebagai R-05 dengan mitigasi: jangan menaruh entri kosong di `.env` |
| EC-16 | Berkas 40 MB diunduh dari rekap SPM/LKPJ | Berhasil, tetapi melewati PHP (`Storage::download`) sehingga lebih lambat dan menahan satu worker — perluasan risiko R-11 pada `docs/specs/spm-dan-lkpj.md` |
| EC-17 | Unggahan besar terputus di tengah jalan | Berkas sementara PHP dibuang otomatis; tidak ada baris DB yang terbentuk karena penyimpanan terjadi setelah validasi |

---

## 11. Kompatibilitas

- **Tidak ada perubahan database**, tidak ada migration, tidak ada perubahan data.
- **Tidak ada berkas lama yang menjadi tidak valid.** Batas dinaikkan, bukan diturunkan; berkas 16,9 MB yang sudah ada tetap dapat diunduh dan tetap tersimpan di tempatnya.
- **Pengetatan hanya pada modul IKK** dan hanya berlaku untuk unggahan **baru**:
  - Wajib PDF — tidak berbenturan dengan data lama karena seluruh 22 berkas yang ada sudah PDF.
  - Wajib melampirkan berkas saat create — laporan lama yang `file`-nya `null` tidak terganggu dan tetap dapat diedit.
- **Tidak ada perubahan pada penamaan atau lokasi berkas**, sehingga tautan `asset('upload/laporan/...')` dan route unduh SPM/LKPJ tetap berfungsi.
- **`config('upload.*')` adalah namespace baru** — tidak bertabrakan dengan config bawaan Laravel mana pun.
- **`.env.example`** ditambah satu baris `UPLOAD_MAX_SIZE_KB=51200`; `.env` produksi **tidak wajib** diubah karena config punya default.
- **Urutan deploy**: konfigurasi server (§6.6) sebaiknya diterapkan **sebelum atau bersamaan** dengan kode. Bila kode lebih dulu, pengguna yang mengunggah berkas 30 MB akan mendapat 413 dari nginx walaupun aplikasi sudah mengizinkan.
- **Perintah pasca-deploy**: `php artisan config:clear` (atau `config:cache` bila memang dipakai) agar `config/upload.php` terbaca.
- Berkas JS baru berada di `public/backend/assets/js/`, di luar pipeline Vite — sama seperti `code.js`. **Tidak perlu `npm run build`.**

---

## 12. File dan Interface Terkait

### 12.1 File Baru

| File | Isi |
| ---- | --- |
| `config/upload.php` | Satu sumber kebenaran batas ukuran + rule siap pakai (§6.1) |
| `public/backend/assets/js/upload-limit.js` | Pemeriksaan ukuran di browser (§6.4) |
| `tests/Feature/IkkUploadValidationTest.php` | Uji validasi berkas modul IKK (§15) |

### 12.2 File yang Dimodifikasi

| File | Perubahan |
| ---- | --------- |
| `app/Http/Controllers/Backend/LaporanController.php` | Tambah `$request->validate(['file' => config('upload.rules.required')])` pada `store()` (setelah cek `active_years`, sebelum `IkkMaster::findOrFail()`); tambah `...rules.optional` pada `update()` |
| `app/Http/Controllers/Backend/SpmController.php:73,146` | `'mimes:pdf\|max:10240'` → `config('upload.rules.required')` / `config('upload.rules.optional')` |
| `app/Http/Controllers/Backend/LkpjController.php:54` | Idem, `config('upload.rules.required')` |
| `resources/views/admin/admin_master.blade.php:115` | Tambah satu `<script src="{{ asset('backend/assets/js/upload-limit.js') }}"></script>` setelah `code.js` |
| `resources/views/report/create.blade.php:73-74` | Label + `accept` + `data-max-kb` |
| `resources/views/report/edit.blade.php:97-98` | Label + `accept` + `data-max-kb` + keterangan opsional |
| `resources/views/spm/partials/form_fields.blade.php:33,35` | Teks batas dari config + `data-max-kb` |
| `resources/views/lkpj/index.blade.php:56-57` | Teks batas dari config + `data-max-kb` |
| `.env.example` | Tambah `UPLOAD_MAX_SIZE_KB=51200` |
| `tests/Feature/SpmReportTest.php` | Tambah dua test: berkas melebihi batas ditolak, berkas 49 MB diterima |
| `tests/Feature/LkpjDocumentTest.php` | Tambah satu test: berkas melebihi batas ditolak |
| `CLAUDE.md` | Tambah satu baris pada §File Uploads: batas dan tipe berkas bersumber dari `config/upload.php` |

### 12.3 File yang Tidak Boleh Berubah

- `app/Http/Controllers/Pengawas/LaporanPengawasController.php`
- `app/Http/Controllers/AdminController.php` (unggah foto profil, di luar scope)
- `app/Http/Controllers/Backend/SystemSettingController.php` dan `resources/views/system_setting.blade.php` (K-03 menolak konfigurasi lewat UI)
- Seluruh model dan seluruh migration
- `routes/web.php`, `bootstrap/app.php`
- `public/backend/assets/js/code.js`

---

## 13. Acceptance Criteria

### AC-01 — Konfigurasi terpusat
- [ ] `config/upload.php` ada dan mengembalikan `max_size_kb = 51200`, `max_size_mb = 50`, serta dua rule siap pakai.
- [ ] Angka `10240` **tidak lagi muncul** di `app/` maupun `resources/views/` (diperiksa dengan pencarian teks).
- [ ] Teks "10 MB" **tidak lagi muncul** di `resources/views/`.
- [ ] Mengubah satu nilai di `config/upload.php` mengubah batas pada ketiga modul sekaligus, termasuk teks label dan pemeriksaan di browser.

### AC-02 — Batas baru berlaku
- [ ] SPM: berkas PDF 49 MB diterima dan tersimpan; berkas 51 MB ditolak dengan error pada field `file`.
- [ ] LKPJ: berkas PDF 49 MB diterima; berkas 51 MB ditolak.
- [ ] IKK: berkas PDF 49 MB diterima; berkas 51 MB ditolak.

### AC-03 — Validasi baru modul IKK
- [ ] Menyimpan laporan IKK baru tanpa melampirkan berkas ditolak dengan error pada field `file`.
- [ ] Menyimpan laporan IKK baru dengan berkas `.docx`/`.jpg` ditolak.
- [ ] Mengedit laporan IKK tanpa mengganti berkas tetap berhasil dan berkas lama dipertahankan.
- [ ] Mengedit laporan IKK dengan berkas tidak valid ditolak, dan berkas lama di `public/upload/laporan/` tetap utuh.

### AC-04 — Umpan balik pengguna
- [ ] Keempat form unggah (IKK create, IKK edit, SPM, LKPJ) menampilkan teks batas ukuran yang berasal dari config.
- [ ] Keempat input file memiliki `accept="application/pdf"` dan `data-max-kb`.
- [ ] Memilih berkas > 50 MB memunculkan dialog SweetAlert dan mengosongkan input, tanpa mengirim form.
- [ ] Input file foto profil (`/admin/profile`) **tidak** terpengaruh skrip tersebut.

### AC-05 — Kesiapan server
- [ ] `upload_max_filesize` dan `post_max_size` pada PHP-FPM produksi bernilai ≥ 64M (dibuktikan dari output PHP-FPM, bukan CLI).
- [ ] `client_max_body_size` nginx bernilai ≥ 64M.
- [ ] Unggahan nyata berkas PDF ~49 MB dari browser ke produksi berhasil tersimpan.

### AC-06 — Non-regresi
- [ ] Seluruh alur SPM dan LKPJ (isi, edit, hapus, unduh, kunci modul, tahun aktif) berperilaku sama seperti sebelumnya.
- [ ] Alur reviu APIP dan riwayat penilaian tidak berubah.
- [ ] Berkas lama pada ketiga modul masih dapat dibuka/diunduh.
- [ ] `php artisan test` tidak menghasilkan kegagalan baru dibanding kondisi sebelum perubahan.

---

## 14. Risiko dan Trade-off

| Kode | Risiko | Dampak | Mitigasi |
| ---- | ------ | ------ | -------- |
| R-01 | Konfigurasi server tidak ikut dinaikkan saat deploy | Pengguna melihat HTTP 413 walau aplikasi mengizinkan 50 MB; terlihat seperti fitur gagal | §6.6 dijadikan langkah wajib pra-deploy; AC-05 tidak dapat dicentang tanpa bukti nilai server |
| R-02 | IKK menjadi wajib PDF dan wajib berlampiran (K-04, K-06) | SKPD yang terbiasa mengirim tanpa berkas atau mengirim gambar akan tertolak | Perubahan perilaku disosialisasikan sebelum rilis; label form sudah menyebut PDF dan tanda wajib; seluruh berkas lama sudah PDF sehingga dampaknya terbatas pada kebiasaan baru |
| R-03 | Tidak ada halaman 413 ramah (K-05) | Berkas di atas plafon server (> 64 MB) dengan JS mati menghasilkan halaman error mentah | Plafon server dipasang 28% di atas batas aplikasi sehingga rentang ini sempit; pemeriksaan JS menutup pemakaian normal. Bila kelak dibutuhkan, cukup menambah `resources/views/errors/413.blade.php` |
| R-04 | Berkas 50 MB memperbesar beban unggah dan unduh | Unggahan lambat pada koneksi daerah; unduhan SPM/LKPJ menahan worker PHP karena melewati `Storage::download` | Timeout nginx/PHP dinaikkan (§6.6); pemindahan penyajian berkas ke web server dicatat sebagai pekerjaan lanjutan |
| R-05 | `.env` berisi `UPLOAD_MAX_SIZE_KB` kosong | Rule menjadi `max:0`, semua unggahan ditolak | `.env.example` diisi nilai eksplisit; verifikasi manual langkah 1 (§16) memastikan berkas kecil masih dapat diunggah setelah deploy |
| R-06 | Pertumbuhan disk 5x lebih cepat | Kapasitas VPS bisa penuh; berkas IKK juga ikut ke dalam repo Git (`public/upload/` tidak di-ignore) | Pantau kapasitas; kuota dan retensi dicatat sebagai pekerjaan lanjutan di luar scope |
| R-07 | `config:cache` di produksi membuat perubahan `.env` tidak terbaca | Batas tampak tidak berubah setelah deploy | `php artisan config:clear` dimasukkan ke langkah deploy (§11) |
| R-08 | Test IKK jalur sukses tidak dapat dibuat | Cakupan uji otomatis untuk IKK terbatas pada jalur penolakan | Penyebabnya schema drift `ikk_masters`/`ikk_reports` yang ada sebelum pekerjaan ini (§15); jalur sukses IKK diverifikasi manual (§16 langkah 5) |

---

## 15. Testing

**Prasyarat:** database `sistem_pelaporan_daerah_test` harus sudah ada (`phpunit.xml:26`); `RefreshDatabase` aktif untuk seluruh `tests/Feature` (`tests/Pest.php:14-16`). Helper `userWithRole()` (`tests/Pest.php:52-63`) dipakai untuk membuat pengguna ber-role.

**Catatan penting soal modul IKK:** database uji dibangun dari migration, sedangkan kolom `ikk_masters.calculation_type`, `ikk_masters.calculation_meta`, dan `ikk_reports.input_data` **tidak punya migration** (schema drift yang sudah ada sebelum pekerjaan ini). Akibatnya jalur **sukses** penyimpanan laporan IKK tidak dapat diuji otomatis. Karena itu `validate()` ditempatkan sebelum `IkkMaster::findOrFail()` (§6.2) sehingga **jalur penolakan tetap dapat diuji** tanpa menyentuh kolom yang hilang. Memperbaiki schema drift berada di luar scope.

`UploadedFile::fake()->create($nama, $kilobyte, $mime)` melaporkan ukuran tanpa benar-benar mengalokasikan berkas, sehingga uji 51 MB berjalan cepat dan tidak memakan disk.

**`tests/Feature/IkkUploadValidationTest.php` (baru)**
- Laporan IKK tanpa berkas ditolak: `assertSessionHasErrors('file')` dan `IkkReport::count() === 0`.
- Berkas `.docx` ditolak.
- Berkas PDF 51 MB (`create('bukti.pdf', 51201, 'application/pdf')`) ditolak.
- Berkas melebihi batas pada `update()` ditolak — diuji dengan `IkkReport` yang dibuat langsung lewat `IkkReport::create()` berisi kolom yang ada di migration saja.
- Saat `report_lock_status = Locked`, permintaan tetap ditolak dengan redirect (bukan error validasi) — membuktikan urutan guard tidak berubah.

**`tests/Feature/SpmReportTest.php` (tambahan)**
- Berkas PDF 51 MB ditolak (`assertSessionHasErrors('file')`, `SpmReport::count() === 0`).
- Berkas PDF 49 MB (50176 KB) **diterima** dan tersimpan di disk — membuktikan batas benar-benar naik, bukan sekadar rule berubah.

**`tests/Feature/LkpjDocumentTest.php` (tambahan)**
- Berkas PDF 51 MB ditolak dan tidak ada perubahan pada `lkpj_documents`.

**Perintah:**
```
php artisan test
./vendor/bin/pest --filter=Upload
```

**Lint:** `./vendor/bin/pint --test` dijalankan **hanya untuk membaca hasil**, tidak untuk memformat, karena preset default menandai 28 berkas lama di luar scope (`docs/specs/spm-dan-lkpj.md:707`). Berkas yang disentuh mengikuti gaya kode sekitarnya.

**Type check:** tidak ada di proyek ini.
**Build:** `npm run build` tidak diperlukan (berkas JS baru di luar pipeline Vite).

---

## 16. Verifikasi End-to-End (Manual)

**Persiapan**
1. Terapkan konfigurasi server §6.6; reload nginx dan restart PHP-FPM. Buktikan nilainya lewat `phpinfo()` sementara (hapus setelah dicek) — pastikan `upload_max_filesize` dan `post_max_size` terbaca 64M.
2. Deploy kode, lalu `php artisan config:clear`.
3. Siapkan berkas uji: `kecil.pdf` (~1 MB), `besar-ok.pdf` (~49 MB), `besar-tolak.pdf` (~51 MB), `bukan-pdf.docx` (~1 MB), dan `raksasa.pdf` (~70 MB).

**Skenario 1 — SPM naik batas**
4. Login user SKPD pengampu → `/spm` → isi satu periode kosong dengan `besar-ok.pdf` → tersimpan; label form tertulis "maks 50 MB".
5. Unduh kembali berkas tersebut lewat tautan unduh → berkas terbuka utuh dan ukurannya sama.
6. Edit data yang sama, pilih `besar-tolak.pdf` → dialog SweetAlert muncul, input kosong kembali, form tidak terkirim.
7. Matikan JavaScript di browser, ulangi langkah 6 → form terkirim dan ditolak dengan pesan error di bawah field; data serta berkas lama tidak berubah.

**Skenario 2 — LKPJ naik batas**
8. `/lkpj` → unggah `besar-ok.pdf` ke slot Dokumen LKPJ → berhasil, status berubah "Sudah diunggah".
9. Unggah `besar-tolak.pdf` ke slot Rekomendasi DPRD dengan JS mati → ditolak; slot Dokumen LKPJ tidak terpengaruh.

**Skenario 3 — IKK naik batas dan mulai divalidasi**
10. `/laporan/ikk` → buat laporan baru dengan `besar-ok.pdf` → tersimpan; berkas muncul di `public/upload/laporan/` dengan pola nama yang sama seperti sebelumnya.
11. Buat laporan lain **tanpa memilih berkas** → ditolak dengan error pada field berkas; tidak ada baris baru di `ikk_reports`.
12. Buat laporan dengan `bukan-pdf.docx` → ditolak.
13. Buat laporan dengan `besar-tolak.pdf` (JS mati) → ditolak.
14. Edit laporan dari langkah 10 **tanpa** mengganti berkas → tersimpan; berkas lama tetap ada dan tautan "Lihat File" masih berfungsi.
15. Edit laporan tersebut dengan `bukan-pdf.docx` → ditolak; pastikan berkas lama di `public/upload/laporan/` **tidak** terhapus.

**Skenario 4 — Batas server**
16. Dengan JS mati, unggah `raksasa.pdf` (70 MB) → muncul HTTP 413 dari nginx. Ini perilaku yang diterima (R-03); pastikan aplikasi tetap normal setelah kembali ke halaman sebelumnya.
17. Dengan JS aktif, pilih `raksasa.pdf` → ditolak SweetAlert sebelum terkirim.

**Skenario 5 — Non-regresi**
18. Kunci modul SPM di `/setting/system` → coba simpan SPM dengan `kecil.pdf` → ditolak dengan pesan kunci, bukan pesan validasi berkas. Buka kembali kuncinya.
19. Nonaktifkan tahun aktif dari `active_years` → coba simpan → pesan "Pengisian laporan untuk tahun ... tidak dibuka". Aktifkan kembali.
20. Login APIP → reviu laporan IKK dari langkah 10, buka pratinjau PDF-nya → tampil normal; riwayat penilaian terisi.
21. Login Super Admin → `/rekap/spm` dan `/rekap/lkpj` → unduh berkas 49 MB dari kedua halaman → berhasil (catat waktu unduhnya sebagai bahan pertimbangan R-04).
22. Buka `/admin/profile`, unggah foto profil seperti biasa → tidak terpengaruh perubahan ini.

**Skenario 6 — Satu sumber kebenaran**
23. Ubah sementara `max_size_kb` menjadi `20480` (20 MB), jalankan `php artisan config:clear`, muat ulang keempat form → seluruh label berubah menjadi "maks 20 MB" dan berkas 30 MB ditolak di browser. Kembalikan ke `51200` dan `config:clear` lagi.

---

## 17. Yang Perlu Diverifikasi Saat Implementasi Dimulai

Bukan keputusan desain, melainkan fakta lingkungan yang belum sempat dicek saat spesifikasi ini disusun:

1. Nilai `upload_max_filesize`, `post_max_size`, `memory_limit`, dan `max_execution_time` pada **PHP-FPM produksi** (bukan CLI).
2. Nilai `client_max_body_size` pada server block nginx produksi, termasuk apakah ada nilai global di `http {}` yang menimpanya.
3. Sisa kapasitas disk VPS dan laju pertumbuhan `public/upload/laporan/` serta `storage/app/private/`.
4. Apakah produksi memakai `php artisan config:cache` — menentukan perintah pasca-deploy mana yang wajib dijalankan.
5. Apakah database uji `sistem_pelaporan_daerah_test` sudah tersedia dan `php artisan test` saat ini lulus **sebelum** perubahan, agar kegagalan baru dapat dibedakan dari kegagalan yang sudah ada.

Bila salah satu tidak sesuai, laporkan sebelum melanjutkan — bukan menyesuaikan diam-diam.

---

## 18. Pekerjaan Lanjutan yang Diusulkan (di luar scope)

1. Memindahkan berkas IKK ke `storage/` dengan route unduh berotorisasi, menyatukan pola penyimpanan ketiga modul (menutup celah akses publik dan menghentikan berkas unggahan masuk ke Git).
2. Menyajikan berkas besar lewat web server (`X-Accel-Redirect` pada nginx) agar unduhan tidak menahan worker PHP.
3. Memperbaiki schema drift `ikk_masters`/`ikk_reports` lewat migration aditif, supaya jalur sukses modul IKK dapat diuji otomatis.
4. Kuota penyimpanan per SKPD dan kebijakan retensi berkas tahun lama.
5. Halaman error 413 berbahasa Indonesia bila R-03 terbukti mengganggu di lapangan.

---

## 19. Catatan Implementasi (2026-08-12)

Kode sisi aplikasi sudah diimplementasikan sesuai §12. Tiga catatan penyimpangan/temuan:

1. **Satu test tambahan di luar daftar §15:** *"berkas tepat sebesar batas lolos validasi berkas"* pada `IkkUploadValidationTest`. Test ini membuktikan EC-01 (batas inklusif) untuk modul IKK. Karena jalur sukses IKK tidak dapat dijalankan di database uji, test berhenti pada `assertNotFound()` — 404 berasal dari `IkkMaster::findOrFail()`, sedangkan yang diuji adalah tidak adanya error pada field berkas.

2. **Satu test yang direncanakan tidak dibuat:** "update tanpa berkas tetap lolos" tidak dapat diuji, karena setelah validasi lolos alur berlanjut ke `calculateCapaian()` dan `input_data` — keduanya bergantung pada kolom yang tidak ada di database uji (schema drift, §15). Perilaku ini diverifikasi manual lewat §16 langkah 14.

3. **Pint tidak dijalankan**, sesuai §15. `./vendor/bin/pint --test` menandai kelima berkas PHP yang disentuh dengan aturan `concat_space` dan `binary_operator_spaces` — dua aturan yang memang bertentangan dengan gaya kode seluruh proyek (`'a' . $b` dan `=>` yang disejajarkan). Ketiga controller sudah ditandai pint bahkan sebelum perubahan ini.

**Hasil `php artisan test`:** 73 lulus, 1 gagal. Kegagalan tersebut **sudah ada sebelum pekerjaan ini** dan tidak berhubungan: `Tests\Feature\Auth\AuthenticationTest > users can authenticate using the login screen` mengirim field `email`, sedangkan `app/Http/Requests/Auth/LoginRequest.php:30,44` mengautentikasi dengan `username`. Test bawaan Breeze itu tidak pernah disesuaikan saat login diubah ke username.

**Verifikasi tambahan yang sudah dijalankan:**
- `php artisan view:cache` lulus untuk seluruh Blade, lalu `view:clear` — memastikan keempat form yang diubah tidak punya kesalahan sintaks (dua di antaranya tidak tercakup test render).
- Pencarian teks memastikan `10240` dan "10 MB" tidak lagi muncul di `app/`, `config/`, maupun `resources/views/` (AC-01).
- `config('upload.*')` menghasilkan `51200 KB / 50 MB`, `required|mimes:pdf|max:51200`, `nullable|mimes:pdf|max:51200`.

**Belum dikerjakan — menunggu akses server:** seluruh §6.6 (nginx + PHP-FPM) dan AC-05. Sampai itu diterapkan, batas efektif di produksi masih mengikuti nilai lama server, bukan 50 MB.
