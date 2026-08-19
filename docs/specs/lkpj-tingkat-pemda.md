# Spesifikasi: LKPJ Tingkat Pemda — Input Super Admin, Dibaca Seluruh SKPD

**Versi:** 1.1
**Tanggal:** 2026-08-19
**Status:** Draft — menunggu persetujuan sebelum implementasi
**Dibuat berdasarkan:** Wawancara dengan Muhammad Khaidir
**Menggantikan sebagian:** `docs/specs/spm-dan-lkpj.md` §7.3, §8.3, §8.5, §9 (bagian LKPJ saja; bagian SPM tetap berlaku)

**Perubahan v1.1:** dikonfirmasi bahwa seluruh data LKPJ yang ada hanya sisa uji coba dan **dikosongkan**. Konsekuensinya desain menjadi jauh lebih sederhana daripada v1.0: kolom penanda `scope` **tidak lagi diperlukan** — cukup `agency_id` nullable dan unique `(agency_id, year)` diganti `unique(year)`. Seluruh penanganan "baris warisan" dihapus dari spesifikasi (dulu EC-09, EC-20, kasus uji #11, R-02, R-08). Risiko `route:list`/`route:cache` rusak (dulu R-10) juga gugur karena blok `SupplierController` sudah dihapus dari `routes/web.php`.

---

## 1. Latar Belakang

Modul LKPJ yang berjalan saat ini memperlakukan LKPJ sebagai dokumen **per SKPD**: setiap SKPD (role `User`) mengunggah dua berkas per tahun untuk instansinya sendiri, dan hanya Super Admin yang dapat melihat rekapnya.

Kenyataan proses bisnisnya berbeda. LKPJ dan Rekomendasi DPRD atas LKPJ adalah dokumen **tingkat Pemerintah Daerah** — satu dokumen untuk seluruh Pemda per tahun, disusun dan ditetapkan di tingkat pusat, bukan dikumpulkan per SKPD. SKPD adalah **pembaca**, bukan penyusun: mereka membutuhkan dokumen itu sebagai rujukan kerja, bukan sebagai kewajiban unggah.

Akibatnya, model data dan otorisasi yang ada tidak mencerminkan proses sebenarnya, dan SKPD memikul kewajiban unggah yang tidak pernah menjadi tugas mereka.

Modul ini belum pernah dipakai secara nyata; seluruh isi `lkpj_documents` dan `storage/app/private/lkpj/` adalah sisa uji coba, sehingga tidak ada data produksi yang perlu dipertahankan.

---

## 2. Tujuan

- Dokumen LKPJ dan Rekomendasi DPRD menjadi **satu pasang dokumen per tahun** untuk seluruh Pemda.
- Hanya **Super Admin** yang dapat mengunggah, mengganti, dan menghapus kedua dokumen tersebut.
- **Seluruh pengguna terautentikasi** (Super Admin, User/SKPD, APIP) dapat melihat dan mengunduh dokumen yang sudah diterbitkan.
- Super Admin dapat **menyiapkan dokumen sebelum menerbitkannya**, dengan kontrol terbit/sembunyi **per tahun**.
- Modul IKK dan SPM **tidak berubah perilakunya sama sekali**.

---

## 3. Tidak Termasuk Scope

Berikut sengaja **tidak** dikerjakan pada fitur ini:

1. Perubahan apa pun pada modul **IKK** dan **SPM**.
2. Migrasi berkas IKK dari `public/upload/laporan/` ke `storage/` (utang teknis terpisah — lihat `docs/specs/spm-dan-lkpj.md` R-12).
3. Riwayat perubahan / audit trail untuk LKPJ (tidak ada `report_histories` untuk modul ini, sama seperti sebelumnya).
4. Notifikasi (email/in-app) ke SKPD saat dokumen diterbitkan.
5. Ekspor PDF/Excel.
6. Rekomendasi DPRD sebagai butir-butir terstruktur beserta tindak lanjut SKPD — dikonfirmasi bahwa yang dimaksud tetap **satu berkas PDF** pada slot `file_rekomendasi` yang sudah ada.
7. Preview PDF inline di browser; dokumen tetap diakses lewat unduhan.
8. Penghapusan kolom `agency_id` dari `lkpj_documents`. Kolom dipertahankan (nullable, selalu `NULL`) sesuai aturan database proyek: jangan menghapus kolom.

---

## 4. Istilah

| Istilah  | Arti dalam dokumen ini                                                              |
| -------- | ----------------------------------------------------------------------------------- |
| Terbit   | `lkpj_publish_{year} = 'Terbit'` — dokumen tahun itu terlihat oleh seluruh pengguna  |
| Sembunyi | Nilai lain atau setting belum ada — hanya Super Admin yang melihat dokumen tahun itu |
| Slot     | Salah satu dari dua jenis dokumen: `lkpj` atau `rekomendasi`                         |

---

## 5. Role dan Otorisasi

### 5.1 Matriks hak akses (target)

| Aksi                                 | Super Admin | User (SKPD) | APIP | Tamu (belum login) |
| ------------------------------------ | :---------: | :---------: | :--: | :----------------: |
| Membuka `/lkpj`                      |      ✓      |      ✓      |  ✓   |         ✗          |
| Melihat dokumen tahun **Terbit**     |      ✓      |      ✓      |  ✓   |         ✗          |
| Melihat dokumen tahun **Sembunyi**   |      ✓      |      ✗      |  ✗   |         ✗          |
| Mengunduh dokumen tahun **Terbit**   |      ✓      |      ✓      |  ✓   |         ✗          |
| Mengunduh dokumen tahun **Sembunyi** |      ✓      |      ✗      |  ✗   |         ✗          |
| Mengunggah / mengganti berkas        |      ✓      |      ✗      |  ✗   |         ✗          |
| Menghapus berkas                     |      ✓      |      ✗      |  ✗   |         ✗          |
| Mengubah status publikasi            |      ✓      |      ✗      |  ✗   |         ✗          |

### 5.2 Perubahan otorisasi dari kondisi sekarang

| Perubahan          | Sebelum                                                                 | Sesudah                                                   |
| ------------------ | ----------------------------------------------------------------------- | --------------------------------------------------------- |
| Route tulis        | `role:User` (`routes/web.php:188-192` pada v1.0)                        | `role:Super Admin`                                        |
| Route baca `/lkpj` | `role:User`                                                             | `auth` saja                                               |
| APIP               | 403 di semua route LKPJ                                                 | boleh baca & unduh                                        |
| Unduh              | Super Admin **atau** pemilik `agency_id` (`LkpjController.php:127-130`) | Super Admin **atau** siapa pun bila tahun tersebut Terbit |

### 5.3 Pola implementasi

Mengikuti pola yang sudah ada di proyek: **middleware `role:` pada route** untuk memfilter akses halaman, ditambah **cek eksplisit di controller** untuk aturan yang bergantung data (pola `abort_unless` pada `SpmController.php:218-221` dan `LkpjController.php:127-130`).

Cek role di controller **tetap ditulis ulang** pada method tulis (`authorizeAdmin()`) meski route sudah dilindungi middleware. Alasannya: `LkpjController::rekap()` yang lama tidak punya guard kedua sama sekali dan sepenuhnya bergantung pada posisi route di dalam grup — memindahkan satu baris route akan langsung membocorkan data. Guard kedua menghilangkan kelas kesalahan itu.

---

## 6. Perilaku Saat Ini (yang diubah)

| Aspek               | Kondisi sekarang                                                             | Referensi                                                                    |
| ------------------- | ---------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| Kepemilikan dokumen | Satu pasang dokumen per **SKPD** per tahun                                   | `2026_08_10_000003_create_lkpj_documents_table.php:163`                      |
| Pengunggah          | SKPD (role `User`) untuk instansinya sendiri                                 | `LkpjController.php:32,60`                                                   |
| Halaman SKPD        | `/lkpj` — dua kartu unggah, hanya dokumen milik sendiri                      | `LkpjController.php:27-37`, `resources/views/lkpj/index.blade.php`           |
| Halaman admin       | `/rekap/lkpj` — tabel seluruh SKPD × 2 slot                                  | `LkpjController.php:109-118`, `resources/views/lkpj/rekap.blade.php`         |
| Nama berkas         | `lkpj_{agency-slug}_{year}.pdf`, `rekomendasi-lkpj_{agency-slug}_{year}.pdf` | `LkpjController.php:65-69`                                                   |
| Kunci               | `lkpj_lock_status` global, memblokir aksi tulis SKPD                         | `LkpjController.php:142-151`, `SystemSettingController.php:49-52`            |
| Batas tahun         | `active_years` memblokir unggah untuk tahun tidak aktif                      | `LkpjController.php:153-163`                                                 |
| APIP                | 403 di seluruh route LKPJ                                                    | `tests/Feature/LkpjDocumentTest.php:133-137`                                 |
| Menu                | "Dokumen LKPJ" hanya untuk `hasRole('User')`; "Rekap LKPJ" hanya Super Admin | `resources/views/admin/body/sidebar.blade.php:40-45,54-59`                   |
| Dashboard           | Kartu `{lkpjLengkap} / {jumlahSkpd}`                                         | `DashboardController.php:70-73`, `resources/views/admin/index.blade.php:126` |

---

## 7. Expected Behavior

### 7.1 Halaman `/lkpj` — satu halaman untuk semua role

Judul: **Dokumen LKPJ {tahun aktif}**, dengan penanda bahwa ini dokumen tingkat Pemerintah Daerah. Tahun mengikuti selector tahun global di navbar (`session('selected_year')`), sama seperti seluruh modul lain.

**Untuk semua role**, dua kartu berdampingan:

1. **Dokumen LKPJ {tahun}**
2. **Rekomendasi DPRD atas LKPJ Tahun {tahun}**

Setiap kartu menampilkan salah satu dari:

- **Sudah tersedia** — badge hijau, tanggal `updated_at` (`d/m/Y H:i`), dan tombol **Unduh**.
- **Belum tersedia** — badge merah, tanpa tombol unduh.

Nama pengunggah **tidak** ditampilkan; `uploaded_by` tetap diisi untuk audit internal.

**Tambahan khusus Super Admin:**

- Blok **Status Publikasi {tahun}** di atas kedua kartu: pilihan `Terbit` / `Sembunyi` + tombol simpan. Blok ini tidak terlihat oleh role lain.
- Pada setiap kartu: input berkas + tombol **Simpan** (atau **Ganti Berkas** bila sudah ada) dan tombol **Hapus**.
- Bila tahun berstatus Sembunyi, tampilkan peringatan: _"Dokumen tahun {tahun} belum diterbitkan — SKPD dan APIP belum dapat melihatnya."_

**Untuk User dan APIP saat tahun berstatus Sembunyi:** halaman tetap dapat dibuka (HTTP 200) tetapi kedua kartu berstatus "Belum tersedia". Tidak ada indikasi bahwa dokumen sebenarnya sudah ada — status Sembunyi tidak bocor.

### 7.2 Unggah (Super Admin)

- Satu form per slot, field `jenis` = `lkpj` | `rekomendasi`, field `file`.
- Validasi berkas memakai `config('upload.rules.required')` — **tidak boleh** ditulis ulang sebagai string literal.
- Baris `lkpj_documents` diambil/dibuat dengan `firstOrCreate(['year' => $year], ['uploaded_by' => $user->id])`. `agency_id` dibiarkan `NULL`.
- Berkas disimpan di disk `local`, direktori `lkpj/`, dengan nama:

| Slot          | Nama berkas                   |
| ------------- | ----------------------------- |
| `lkpj`        | `lkpj_{year}.pdf`             |
| `rekomendasi` | `rekomendasi-lkpj_{year}.pdf` |

Slug SKPD dihapus dari nama berkas. Ini sekaligus menghilangkan ketergantungan pada `Auth::user()->agency->name`, yang akan **fatal error** untuk Super Admin karena `agency_id`-nya `NULL`.

- Berkas lama pada slot yang sama dihapus bila path-nya berbeda (perilaku yang sudah ada dipertahankan).
- **Tidak ada** pemeriksaan `lkpj_lock_status` dan **tidak ada** pemeriksaan `active_years`. Super Admin boleh menyiapkan dokumen untuk tahun mana pun yang tersedia di selector; kontrol keterlihatan sepenuhnya dipegang status publikasi.

### 7.3 Hapus (Super Admin)

Berkas fisik dihapus dari disk, kolom slot di-`NULL`-kan; baris `lkpj_documents` tetap ada.

### 7.4 Unduh

Route `lkpj.file.download` berada di luar grup `role:`, otorisasi diperiksa di controller — pola yang sudah dipakai `spm.file.download`:

1. `jenis` harus salah satu slot yang dikenal, jika tidak → 404.
2. Pemohon harus Super Admin **atau** tahun dokumen berstatus Terbit, jika tidak → 403.
3. Kolom slot harus terisi dan berkasnya harus ada di disk, jika tidak → 404.

Nama unduhan yang dilihat pengguna: `Dokumen LKPJ 2026.pdf` dan `Rekomendasi DPRD atas LKPJ 2026.pdf`.

### 7.5 Status publikasi

- Disimpan di `system_settings` dengan key `lkpj_publish_{year}` — mengikuti pola `report_scheme_{year}` yang sudah dipakai (`SystemSettingController.php:72-75`).
- Nilai: `Terbit` atau `Sembunyi`.
- **Default bila baris setting belum ada: Sembunyi.** Dokumen yang baru diunggah tidak pernah otomatis terbit.
- Diubah lewat `POST /lkpj/publish` dari halaman `/lkpj`, bukan dari `/setting/system`.

### 7.6 Pengaturan Sistem

Form **Status Penguncian Dokumen LKPJ** dihapus dari `/setting/system`. Baris `lkpj_lock_status` di tabel `system_settings` **tidak dihapus**, tetapi tidak lagi dibaca oleh kode mana pun.

Form penguncian **SPM** dan **IKK** di halaman yang sama tidak disentuh.

### 7.7 Menu dan Dashboard

- Menu **Dokumen LKPJ** dipindah ke luar blok `@if (Auth::user()->hasRole('User'))` sehingga tampil untuk seluruh role.
- Menu **Rekap LKPJ** dihapus.
- Kartu statistik LKPJ dihapus dari dashboard Super Admin. Kartu SPM di sebelahnya tidak disentuh.

---

## 8. Data Model

### 8.1 Perubahan `lkpj_documents`

Satu migration baru (tidak mengubah migration lama). Migration ini **destruktif dan disengaja** — pengosongan data disetujui eksplisit pada wawancara 2026-08-19.

```php
public function up(): void
{
    // Seluruh isi tabel dan direktori ini adalah sisa uji coba modul LKPJ per-SKPD.
    // Dikosongkan atas persetujuan eksplisit, dan HARUS dilakukan sebelum unique(year)
    // dipasang: baris lama berbagi tahun yang sama antar SKPD dan akan menabraknya.
    DB::table('lkpj_documents')->delete();
    Storage::disk('local')->deleteDirectory('lkpj');

    Schema::table('lkpj_documents', function (Blueprint $table) {
        // Dokumen Pemda tidak dimiliki SKPD mana pun.
        $table->unsignedBigInteger('agency_id')->nullable()->change();

        $table->dropUnique('lkpj_documents_unique_year');   // (agency_id, year)
        $table->unique('year', 'lkpj_documents_year_unique');
    });
}
```

Pengosongan diletakkan **di dalam** migration, bukan sebagai langkah manual, karena urutannya menentukan: memasang `unique(year)` saat baris lama masih ada akan menggagalkan migration di tengah deploy. Menaruhnya di satu tempat membuat langkah itu mustahil terlupakan di environment mana pun.

`DB::table()` dipakai alih-alih model Eloquent agar migration tidak ikut berubah perilaku bila `LkpjDocument` diubah di kemudian hari.

`Storage::disk('local')->deleteDirectory('lkpj')` menghapus direktori beserta isinya; `storeAs()` akan membuatnya kembali pada unggahan pertama (lihat EC-20).

**Rollback (`down()`)** mengembalikan `unique(agency_id, year)` dan menghapus `unique(year)`, tetapi **tidak** mengembalikan `agency_id` menjadi NOT NULL (baris Pemda yang sudah terbentuk akan menggagalkannya) dan **tidak dapat** mengembalikan data yang dihapus. Ini dinyatakan sebagai komentar di `down()` agar tidak ada yang mengira rollback bersifat pemulihan.

### 8.2 Bentuk data setelah perubahan

```
id  agency_id  year  file_lkpj            file_rekomendasi                 uploaded_by
--  ---------  ----  -------------------  -------------------------------  -----------
 1  NULL       2025  lkpj/lkpj_2025.pdf   lkpj/rekomendasi-lkpj_2025.pdf   1
 2  NULL       2026  lkpj/lkpj_2026.pdf   NULL                             1
```

Tepat satu baris per tahun, dijamin `unique(year)`. Kolom `agency_id` dipertahankan tetapi selalu `NULL`.

### 8.3 Model

`App\Models\LkpjDocument` **tidak berubah**. Relasi `agency()` dan `uploader()` dipertahankan apa adanya; `agency()` kini selalu bernilai `null`.

`Agency::lkpjDocuments()` (`app/Models/Agency.php:46-49`) dipertahankan tetapi tidak lagi dipakai kode aktif mana pun setelah `rekap()` dihapus. Relasi ini akan selalu mengembalikan koleksi kosong.

### 8.4 `system_settings`

| Key                   | Nilai                 | Keterangan                                                     |
| --------------------- | --------------------- | -------------------------------------------------------------- |
| `lkpj_publish_{year}` | `Terbit` / `Sembunyi` | **Baru.** Tidak ada baris = Sembunyi                            |
| `lkpj_lock_status`    | `Locked` / `Unlocked` | **Ditinggalkan.** Baris lama dibiarkan, tidak lagi dibaca kode  |
| `active_years`        | JSON array            | Tidak lagi memengaruhi LKPJ; tetap berlaku untuk IKK dan SPM    |
| `available_years`     | JSON array            | Tetap menentukan pilihan tahun di navbar untuk semua modul      |

---

## 9. Antarmuka: Route

Tidak ada API; seluruhnya web route server-rendered.

```php
// routes/web.php

Route::middleware(['auth', 'role:Super Admin'])->group(function () {
    // ... route Super Admin yang sudah ada ...

    Route::controller(LkpjController::class)->group(function () {
        Route::post('/lkpj/store', 'store')->name('lkpj.store');
        Route::get('/lkpj/delete/{id}/{jenis}', 'destroyFile')->name('lkpj.file.destroy');
        Route::post('/lkpj/publish', 'updatePublication')->name('lkpj.publish');
    });

    // DIHAPUS: Route::get('/rekap/lkpj', [LkpjController::class, 'rekap'])
    // DIHAPUS: Route::post('/setting/system/lkpj-lock', ...)
});

Route::middleware(['auth', 'role:User'])->group(function () {
    // Grup SpmController TETAP; blok LkpjController dikeluarkan dari grup ini.
});

// Otorisasi diperiksa di controller karena seluruh role terautentikasi berhak membaca.
Route::middleware('auth')->group(function () {
    Route::get('/spm/file/{id}', [SpmController::class, 'downloadFile'])->name('spm.file.download');

    Route::get('/lkpj', [LkpjController::class, 'index'])->name('lkpj.index');
    Route::get('/lkpj/file/{id}/{jenis}', [LkpjController::class, 'downloadFile'])->name('lkpj.file.download');
});
```

Nama route `lkpj.index`, `lkpj.store`, `lkpj.file.destroy`, `lkpj.file.download` **dipertahankan** agar tautan yang sudah ada tidak putus. `lkpj.rekap` dan `system.setting.lkpj-lock` dihapus — tidak ada pemakainya selain sidebar dan halaman setting yang ikut diubah.

Verifikasi hasil akhir dilakukan dengan `php artisan route:list | grep lkpj`; perintah ini sudah berfungsi kembali sejak blok `SupplierController` dihapus dari `routes/web.php`.

---

## 10. Antarmuka: Controller

`App\Http\Controllers\Backend\LkpjController` — konstanta `DISK`, `DIRECTORY`, dan `SLOTS` dipertahankan.

| Method                                                     | Status            | Perubahan                                                                                                                                                                                 |
| ---------------------------------------------------------- | ----------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `index()`                                                  | diubah            | Ambil dokumen tahun aktif tanpa filter `agency_id`. Sediakan `$slots`, `$document`, `$year`, `$isAdmin`, `$published` ke view. Bila bukan admin dan tahun Sembunyi, `$document` dikirim `null`. |
| `store()`                                                  | diubah            | Buang cek lock dan cek `active_years`; tambah `authorizeAdmin()`; `firstOrCreate(['year' => $year], ...)`; nama berkas tanpa slug SKPD.                                                     |
| `destroyFile()`                                            | diubah            | Buang cek lock dan cek kepemilikan SKPD; tambah `authorizeAdmin()`.                                                                                                                        |
| `downloadFile()`                                           | diubah            | Izinkan Super Admin atau tahun berstatus Terbit; buang cek `agency_id`.                                                                                                                    |
| `updatePublication()`                                      | **baru**          | Validasi `year` (integer, harus ada di `available_years`) dan `status` (`in:Terbit,Sembunyi`); `SystemSetting::updateOrCreate`.                                                             |
| `rekap()`                                                  | **dihapus**       | —                                                                                                                                                                                          |
| `lockNotification()`                                       | **dihapus**       | `lkpj_lock_status` tidak lagi dipakai                                                                                                                                                      |
| `inactiveYearNotification()`                               | **dihapus**       | `active_years` tidak lagi membatasi LKPJ                                                                                                                                                   |
| `isPublished(int $year): bool`                             | **baru, private** | Baca `lkpj_publish_{year}`; default `false`                                                                                                                                                |
| `authorizeAdmin(): void`                                   | **baru, private** | `abort_unless(Auth::user()->hasRole('Super Admin'), 403)`                                                                                                                                  |
| `fileName(string $prefix, int $year, string $ext): string` | **baru, private** | Mengikuti pola `SpmController::fileName()`                                                                                                                                                 |

`updatePublication()` ditempatkan di `LkpjController`, bukan `SystemSettingController`, karena antarmukanya berada di halaman `/lkpj` dan aturannya khusus LKPJ. `SystemSettingController::updateLkpjLock()` dihapus; helper private `updateLock()` **dipertahankan** karena masih dipakai `updateSpmLock()`.

Format flash notification mengikuti pola proyek: `['message' => ..., 'alert-type' => 'success'|'error']`.

---

## 11. Antarmuka: View

| File                                           | Perubahan                                                                                                                                                                                                                                                                                                                                                                                                          |
| ---------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `resources/views/lkpj/index.blade.php`         | Ditulis ulang: satu halaman untuk semua role, blok publikasi + form unggah/hapus hanya untuk Super Admin. Definisi slot **diambil dari controller** (`$slots`), tidak lagi di-hardcode di Blade (`:17-22`). Badge `Auth::user()->agency->name` (`:13`) dihapus — akan fatal error untuk Super Admin. Input berkas tetap memakai `config('upload.max_size_mb')` dan `data-max-kb="{{ config('upload.max_size_kb') }}"`. |
| `resources/views/lkpj/rekap.blade.php`         | **Dihapus**                                                                                                                                                                                                                                                                                                                                                                                                        |
| `resources/views/admin/body/sidebar.blade.php` | Item "Dokumen LKPJ" (`:40-45`) dipindah ke luar blok `hasRole('User')`; item "Rekap LKPJ" (`:54-59`) dihapus                                                                                                                                                                                                                                                                                                        |
| `resources/views/admin/index.blade.php`        | Kartu statistik LKPJ (sekitar `:120-130`) dihapus; kartu SPM tidak disentuh                                                                                                                                                                                                                                                                                                                                        |
| `resources/views/system_setting.blade.php`     | Form kunci LKPJ (`:59-70`) dihapus; form SPM dan IKK tidak disentuh                                                                                                                                                                                                                                                                                                                                                |
| `app/Http/Controllers/DashboardController.php` | Hapus perhitungan `$lkpjLengkap` (`:70-73`), keluarkan dari `compact()` (`:75`), hapus `use App\Models\LkpjDocument` (`:10`)                                                                                                                                                                                                                                                                                        |

---

## 12. Edge Cases

| ID    | Skenario                                                            | Perilaku yang diharapkan                                                                                              |
| ----- | ------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| EC-01 | User SKPD membuka `/lkpj` untuk tahun berstatus Terbit              | HTTP 200, dua kartu dengan tombol Unduh sesuai ketersediaan                                                            |
| EC-02 | User SKPD membuka `/lkpj` untuk tahun Sembunyi padahal dokumen ada  | HTTP 200, kedua kartu "Belum tersedia"; tidak ada petunjuk bahwa dokumen sebenarnya ada                                |
| EC-03 | User SKPD `POST /lkpj/store`                                        | HTTP 403 dari middleware `role:Super Admin`                                                                           |
| EC-04 | User SKPD `GET /lkpj/delete/{id}/lkpj`                              | HTTP 403                                                                                                              |
| EC-05 | User SKPD `POST /lkpj/publish`                                      | HTTP 403                                                                                                              |
| EC-06 | APIP membuka `/lkpj` untuk tahun Terbit                             | HTTP 200 dan dapat mengunduh — perilaku baru, membalik test lama                                                       |
| EC-07 | Unduh dokumen tahun Sembunyi oleh User/APIP                         | HTTP 403                                                                                                              |
| EC-08 | Unduh dokumen tahun Sembunyi oleh Super Admin                       | HTTP 200                                                                                                              |
| EC-09 | `{jenis}` bukan `lkpj` maupun `rekomendasi`                         | HTTP 404                                                                                                              |
| EC-10 | Slot kosong tetapi baris ada                                        | HTTP 404 pada unduh; UI tidak menampilkan tombol Unduh                                                                 |
| EC-11 | Berkas hilang dari disk padahal kolom terisi                        | HTTP 404                                                                                                              |
| EC-12 | Super Admin unggah ulang slot yang sama dengan berkas berbeda       | Kolom diperbarui; berkas lama dihapus bila path berbeda; hanya satu berkas tersisa per slot per tahun                  |
| EC-13 | Berkas bukan PDF, atau melebihi `config('upload.max_size_kb')`      | Ditolak sebagai error validasi pada field `file`; tidak ada baris/berkas yang terbentuk                                |
| EC-14 | Tahun aktif belum punya dokumen sama sekali                         | HTTP 200, kedua kartu "Belum tersedia"; tidak ada baris `lkpj_documents` yang dibuat oleh sekadar membuka halaman      |
| EC-15 | Super Admin unggah untuk tahun yang **tidak** ada di `active_years` | Berhasil — `active_years` sengaja tidak lagi membatasi LKPJ                                                            |
| EC-16 | `POST /lkpj/publish` dengan `year` di luar `available_years`        | Ditolak sebagai error validasi                                                                                        |
| EC-17 | Dua tab Super Admin mengunggah slot yang sama bersamaan             | `unique(year)` menjamin hanya satu baris; salah satu berkas menimpa yang lain — dapat diterima                         |
| EC-18 | Ekstensi berkas huruf besar (`.PDF`)                                | Lolos validasi `mimes:pdf`; tersimpan sebagai `lkpj_{year}.PDF`. Bila slot sebelumnya `.pdf`, path berbeda sehingga berkas lama dihapus — tidak ada berkas yatim |
| EC-19 | Pengguna belum login mengakses route LKPJ mana pun                  | Redirect ke halaman login                                                                                             |
| EC-20 | Direktori `storage/app/private/lkpj` belum ada (mis. baru dihapus migration) | Dibuat otomatis oleh `storeAs()`; tidak perlu langkah manual saat deploy                                       |
| EC-21 | Migration di-rollback lalu dijalankan ulang                         | Schema kembali ke bentuk target; data yang sudah dihapus **tidak** kembali. Perilaku ini disengaja dan didokumentasikan di `down()` |

---

## 13. Daftar File Terpengaruh

### 13.1 File baru

| File                                                                     | Isi                                                                            |
| ------------------------------------------------------------------------ | ------------------------------------------------------------------------------ |
| `database/migrations/XXXX_XX_XX_make_lkpj_documents_pemda_level.php`     | Kosongkan data & berkas, `agency_id` nullable, `unique(agency_id, year)` → `unique(year)` |

### 13.2 File diubah

| File                                                       | Perubahan                                                                                                                                           |
| ---------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| `routes/web.php`                                           | Pindah route tulis LKPJ ke grup `role:Super Admin`; `/lkpj` ke grup `auth`; tambah `lkpj.publish`; hapus `lkpj.rekap` dan `system.setting.lkpj-lock` |
| `app/Http/Controllers/Backend/LkpjController.php`          | Lihat §10                                                                                                                                           |
| `app/Http/Controllers/Backend/SystemSettingController.php` | Hapus `updateLkpjLock()`; hapus `$lkpjSetting` dari `index()` dan `compact()`                                                                        |
| `app/Http/Controllers/DashboardController.php`             | Hapus perhitungan dan pengiriman `$lkpjLengkap`                                                                                                     |
| `resources/views/lkpj/index.blade.php`                     | Ditulis ulang                                                                                                                                       |
| `resources/views/admin/body/sidebar.blade.php`             | Menu LKPJ untuk semua role; hapus Rekap LKPJ                                                                                                        |
| `resources/views/admin/index.blade.php`                    | Hapus kartu LKPJ                                                                                                                                    |
| `resources/views/system_setting.blade.php`                 | Hapus form kunci LKPJ                                                                                                                               |
| `tests/Feature/LkpjDocumentTest.php`                       | Ditulis ulang (§14)                                                                                                                                 |
| `CLAUDE.md`                                                | Tambah catatan modul LKPJ tingkat Pemda dan key `lkpj_publish_{year}`                                                                               |

### 13.3 File dihapus

| File                                   | Alasan                        |
| -------------------------------------- | ----------------------------- |
| `resources/views/lkpj/rekap.blade.php` | Tidak ada lagi rekap per-SKPD |

### 13.4 Tidak boleh disentuh

`app/Http/Controllers/Backend/SpmController.php`, `SpmMasterController.php`, `LaporanController.php`, `Pengawas/LaporanPengawasController.php`, `app/Models/LkpjDocument.php`, seluruh view SPM/IKK, dan seluruh migration lama.

---

## 14. Strategi Testing

Pest 3 + `RefreshDatabase` (otomatis untuk `tests/Feature` lewat `tests/Pest.php:14-16`), helper `userWithRole()` (`tests/Pest.php:52-62`), `Storage::fake('local')`.

`tests/Feature/LkpjDocumentTest.php` ditulis ulang. Test lama yang **sengaja dibalik** karena perilakunya memang berubah: "skpd dapat mengunggah dua dokumen secara terpisah", "menghapus dokumen mengosongkan slot", "skpd lain tidak dapat menghapus maupun mengunduh", "unggahan ditolak saat lkpj dikunci", "kunci lkpj tidak memengaruhi spm dan sebaliknya", "role apip tidak dapat mengakses halaman lkpj", "super admin dapat membuka rekap lkpj".

Kasus uji target:

**Unggah & hapus**

1. Super Admin dapat mengunggah dua slot secara terpisah; hanya satu baris `lkpj_documents` terbentuk dengan `agency_id` NULL.
2. Unggah ulang mengganti berkas lama; hanya satu berkas per slot tersisa di `storage`.
3. Menghapus satu slot mengosongkan kolomnya dan menghapus berkasnya; slot lain tidak terpengaruh.
4. Berkas non-PDF ditolak; berkas melebihi `config('upload.max_size_kb')` ditolak.

**Otorisasi tulis**

5. User SKPD mendapat 403 pada `store`, `destroyFile`, dan `updatePublication`.
6. APIP mendapat 403 pada ketiga aksi tulis yang sama.

**Visibilitas & unduh**

7. Tahun Terbit: User SKPD dan APIP dapat membuka `/lkpj` (200) dan mengunduh (200).
8. Tahun Sembunyi: User SKPD dan APIP tetap mendapat 200 di `/lkpj` tetapi halaman menampilkan "Belum tersedia", dan unduh mendapat 403.
9. Tahun Sembunyi: Super Admin melihat dokumen dan dapat mengunduh (200).
10. Default tanpa baris `lkpj_publish_{year}` sama dengan Sembunyi.
11. Dua SKPD berbeda melihat dokumen yang sama persis — tidak ada penyaringan per `agency_id`.

**Isolasi antar modul**

12. `lkpj_lock_status = 'Locked'` **tidak** lagi memblokir unggahan LKPJ.
13. Tahun yang tidak ada di `active_years` **tidak** memblokir unggahan LKPJ.
14. `spm_lock_status = 'Locked'` tidak memengaruhi LKPJ, dan sebaliknya kunci LKPJ tidak memengaruhi SPM.

**Publikasi**

15. `POST /lkpj/publish` menyimpan `lkpj_publish_{year}`; nilai di luar `Terbit`/`Sembunyi` dan tahun di luar `available_years` ditolak validasi.

**Regresi rute**

16. `GET /rekap/lkpj` mengembalikan 404 untuk Super Admin.

Perintah verifikasi: `php artisan test --filter=Lkpj`, lalu `php artisan test` penuh, lalu `./vendor/bin/pint`.

> **Prasyarat:** `phpunit.xml:22-23` menunjuk database MySQL `sistem_pelaporan_daerah_test`. Database itu harus ada sebelum test dijalankan. `RefreshDatabase` menjalankan migration di database tersebut — bukan operasi read-only.
>
> **Catatan skema:** skema produksi diketahui memuat kolom yang tidak ada di migration (lihat komentar `2026_08_10_000004_add_agency_id_to_users_table.php:184-187` dan `docs/specs/spm-dan-lkpj.md:560`). Test LKPJ tidak boleh bergantung pada kolom `ikk_*`; cukup `agencies`, `users`, `roles`, `system_settings`, dan `lkpj_documents`.

---

## 15. Acceptance Criteria

### AC-01 — Kepemilikan dokumen

- [ ] Setelah migration, `lkpj_documents` kosong dan `storage/app/private/lkpj/` tidak menyisakan berkas apa pun.
- [ ] Terdapat paling banyak satu baris `lkpj_documents` per tahun, dijamin `unique(year)`.
- [ ] Dokumen tersimpan dengan `agency_id = NULL`.

### AC-02 — Input hanya Super Admin

- [ ] Super Admin dapat mengunggah, mengganti, dan menghapus Dokumen LKPJ dan Rekomendasi DPRD untuk tahun aktif.
- [ ] User SKPD mendapat 403 pada `lkpj.store`, `lkpj.file.destroy`, dan `lkpj.publish`.
- [ ] APIP mendapat 403 pada ketiga aksi tulis tersebut.
- [ ] Tidak ada satu pun jalur UI yang menampilkan form unggah LKPJ kepada role selain Super Admin.

### AC-03 — Hasil dapat dilihat semua SKPD

- [ ] Setiap pengguna terautentikasi dapat membuka `/lkpj` tanpa 403.
- [ ] Saat tahun berstatus Terbit, User SKPD dan APIP melihat status kedua dokumen dan dapat mengunduhnya.
- [ ] Dokumen yang sama terlihat oleh seluruh SKPD — tidak ada penyaringan per `agency_id`.
- [ ] Tanggal pembaruan terakhir ditampilkan; nama pengunggah tidak.

### AC-04 — Publikasi per tahun

- [ ] Super Admin dapat mengubah status Terbit/Sembunyi untuk tahun aktif langsung dari halaman `/lkpj`.
- [ ] Tahun tanpa setting berperilaku sebagai Sembunyi.
- [ ] Saat Sembunyi, User dan APIP tidak melihat dokumen dan tidak dapat mengunduhnya, sementara Super Admin tetap bisa.
- [ ] Status satu tahun tidak memengaruhi tahun lain.

### AC-05 — Tidak ada regresi modul lain

- [ ] Seluruh alur IKK (buat, edit, hapus, reviu APIP, riwayat) berjalan seperti sebelumnya.
- [ ] Seluruh alur SPM berjalan seperti sebelumnya, termasuk `spm_lock_status` dan pembatasan `active_years`.
- [ ] Form kunci IKK dan SPM di `/setting/system` masih berfungsi.
- [ ] `report_lock_status` dan `spm_lock_status` tidak terpengaruh perubahan ini.
- [ ] Tidak ada tabel, kolom, atau data di luar `lkpj_documents` yang dihapus.

### AC-06 — Kebersihan

- [ ] Tidak ada lagi referensi ke `lkpj_lock_status`, `LkpjController::rekap`, atau `lkpj.rekap` di `app/`, `routes/`, dan `resources/`.
- [ ] Definisi dua slot dokumen hanya ada di satu tempat (`LkpjController::SLOTS`).
- [ ] Validasi dan tampilan batas ukuran berkas tetap memakai `config('upload.*')`, tanpa angka hardcode.
- [ ] `php artisan route:list | grep lkpj` menampilkan tepat route pada §9, tanpa `rekap/lkpj`.
- [ ] `./vendor/bin/pint` lulus; `php artisan test` lulus.

---

## 16. Risiko dan Trade-off

| ID   | Risiko                                                                                  | Dampak                                                                                | Mitigasi                                                                                                                                            |
| ---- | --------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| R-01 | Migration menghapus data dan berkas secara permanen                                     | Bila ternyata ada dokumen yang bukan sisa uji coba, dokumen itu hilang tanpa pemulihan | Dikonfirmasi eksplisit bahwa seluruh isi adalah sisa uji coba. **Wajib** backup `lkpj_documents` dan `storage/app/private/lkpj/` sebelum deploy pertama |
| R-02 | `agency_id` diubah menjadi nullable sementara foreign key aktif                          | Migration bisa gagal pada konfigurasi MySQL tertentu                                   | Uji migration di staging lebih dulu; siapkan varian yang men-drop dan membuat ulang FK bila `change()` gagal                                          |
| R-03 | Default publikasi = Sembunyi                                                            | Super Admin mengunggah dokumen lalu mengira SKPD sudah bisa melihatnya                 | Peringatan eksplisit di halaman `/lkpj` saat tahun aktif berstatus Sembunyi                                                                          |
| R-04 | Tujuh test yang ada dibalik atau dihapus                                                | Kehilangan proteksi regresi bila penggantinya tidak selengkap aslinya                  | Daftar kasus uji §14 dirancang mencakup setiap perilaku lama yang dibalik, bukan sekadar menghapusnya                                                 |
| R-05 | Menghapus `/rekap/lkpj` bersifat breaking                                               | Bookmark Super Admin mati (404)                                                        | Dampak terbatas pada satu role; menu diperbarui bersamaan                                                                                            |
| R-06 | Tidak ada audit trail untuk LKPJ                                                        | Penggantian dokumen menimpa yang lama tanpa jejak, dan kini dilakukan satu pihak saja  | Diterima; `uploaded_by` dan `updated_at` tetap diisi. Dapat ditambahkan kemudian bila dibutuhkan                                                     |
| R-07 | `active_years` tidak lagi membatasi LKPJ, berbeda dari IKK dan SPM                      | Perilaku antar modul menjadi tidak seragam dan bisa membingungkan                      | Didokumentasikan di §7.2 dan §8.4; wajar karena hanya Super Admin yang menulis                                                                       |
| R-08 | Kontrol publikasi berada di `/lkpj`, sementara kunci modul lain di `/setting/system`    | Dua tempat untuk konsep yang mirip                                                     | Disengaja: publikasi bersifat per tahun dan terikat pada tahun yang sedang dilihat, sehingga lebih tepat berdampingan dengan selector tahun          |
| R-09 | Kolom `agency_id` dipertahankan meski selalu `NULL`                                     | Kolom mati yang bisa menyesatkan pembaca kode di kemudian hari                          | Aturan database proyek melarang penghapusan kolom. Diberi komentar di migration bahwa kolom sengaja ditinggalkan                                     |

---

## 17. Verifikasi End-to-End

Dijalankan manual setelah implementasi.

**Persiapan**

1. **Backup** tabel `lkpj_documents` dan direktori `storage/app/private/lkpj/` — migration akan mengosongkan keduanya secara permanen.
2. Jalankan migration. Verifikasi: `lkpj_documents` kosong, direktori `lkpj/` tidak ada atau kosong, index `lkpj_documents_year_unique` terpasang, dan `agency_id` nullable.
3. Verifikasi tabel lain tidak tersentuh: jumlah baris `ikk_reports`, `spm_reports`, `agencies`, dan `users` tidak berubah.

**Skenario 1 — Super Admin menyiapkan dokumen**

4. Login sebagai Super Admin, pilih tahun 2026 di navbar, buka menu **Dokumen LKPJ**.
5. Halaman terbuka tanpa error (uji utama untuk `agency_id` NULL pada Super Admin). Kedua kartu berstatus "Belum tersedia". Status publikasi menampilkan **Sembunyi** beserta peringatannya.
6. Unggah Dokumen LKPJ. Status berubah menjadi "Sudah tersedia"; berkas `lkpj_2026.pdf` muncul di `storage/app/private/lkpj/`.
7. Unggah Rekomendasi DPRD. Kedua slot terisi; `lkpj_documents` berisi **tepat satu** baris dengan `agency_id` NULL.
8. Unggah ulang Dokumen LKPJ dengan berkas berbeda. Isi berkas tergantikan dan tidak ada berkas yatim tersisa.
9. Hapus Rekomendasi DPRD. Slot kosong kembali, berkasnya hilang dari disk, dan slot Dokumen LKPJ tidak terpengaruh.

**Skenario 2 — Belum terbit**

10. Login sebagai user SKPD, pilih tahun 2026, buka **Dokumen LKPJ**. Halaman terbuka; kedua kartu "Belum tersedia"; tidak ada form unggah dan tidak ada blok publikasi.
11. Akses langsung `/lkpj/file/{id}/lkpj` sebagai user SKPD → **403**.
12. Login sebagai APIP, ulangi langkah 10–11 → hasil sama.

**Skenario 3 — Terbit**

13. Kembali sebagai Super Admin, ubah status 2026 menjadi **Terbit**.
14. Sebagai user SKPD: kedua kartu "Sudah tersedia", tanggal pembaruan tampil, tombol Unduh berfungsi dan berkas terunduh dengan nama `Dokumen LKPJ 2026.pdf`.
15. Sebagai user SKPD **lain**: melihat dokumen yang sama persis.
16. Sebagai APIP: dapat melihat dan mengunduh.

**Skenario 4 — Otorisasi tulis**

17. Sebagai user SKPD, kirim `POST /lkpj/store` langsung (mis. lewat `curl` dengan sesi yang valid) → **403**; tidak ada perubahan data.
18. Sebagai user SKPD, akses `/lkpj/delete/{id}/lkpj` → **403**.
19. Sebagai APIP, ulangi keduanya → **403**.

**Skenario 5 — Isolasi tahun dan modul**

20. Pilih tahun 2025 (belum ada dokumen). Kedua kartu kosong; status publikasi 2026 tidak terbawa.
21. Set `lkpj_lock_status = 'Locked'` langsung di database. Super Admin **tetap** dapat mengunggah.
22. Nonaktifkan 2026 dari `active_years` di `/setting/system`. Super Admin **tetap** dapat mengunggah LKPJ; SKPD **tetap** tidak dapat menyimpan data IKK dan SPM untuk 2026.
23. Set `spm_lock_status = 'Locked'`. SKPD tidak dapat menyimpan SPM, tetapi tetap dapat melihat dan mengunduh LKPJ yang terbit.

**Skenario 6 — Halaman lain**

24. `/setting/system` tidak lagi menampilkan form kunci LKPJ; form IKK dan SPM masih ada dan berfungsi.
25. Dashboard Super Admin tidak lagi menampilkan kartu LKPJ; kartu SPM tetap menampilkan angka yang benar.
26. Sidebar: "Dokumen LKPJ" tampil untuk ketiga role; "Rekap LKPJ" hilang.
27. `GET /rekap/lkpj` → **404**.

**Penutup**

28. Jalankan `php artisan route:list | grep lkpj` — cocokkan dengan §9.
29. Jalankan `php artisan test` — seluruh suite lulus.
30. Jalankan `./vendor/bin/pint` — tidak ada pelanggaran gaya.
31. Tinjau `git diff` — tidak ada perubahan di luar daftar §13, tidak ada berkas PDF produksi yang ikut ter-stage, tidak ada kredensial atau kode debug tertinggal.

---

## 18. Keputusan yang Sudah Ditetapkan

Seluruh keputusan berikut diambil pada wawancara 2026-08-19 dan **tidak lagi terbuka**:

1. LKPJ menjadi dokumen **tingkat Pemda**, bukan per SKPD.
2. Kemampuan unggah SKPD **dicabut total**.
3. **Seluruh SKPD** dapat melihat dan mengunduh dokumen yang sama.
4. "Rekomendasi LKPJ" adalah slot `file_rekomendasi` yang sudah ada — **bukan** fitur baru.
5. Seluruh data dan berkas LKPJ yang ada adalah sisa uji coba dan **dikosongkan**.
6. Pengosongan dilakukan **di dalam migration**, termasuk penghapusan direktori `storage/app/private/lkpj/`.
7. Karena tidak ada data lama yang dipertahankan, keunikan cukup dijaga `unique(year)`; kolom penanda `scope` **dibatalkan**.
8. Kolom `agency_id` **tidak dihapus**, hanya dijadikan nullable dan selalu bernilai `NULL`.
9. **APIP** mendapat akses baca dan unduh.
10. `lkpj_lock_status` diganti maknanya menjadi **publikasi**, dikelola **per tahun**.
11. Halaman `/lkpj` menjadi **satu halaman untuk semua role**; `/rekap/lkpj` dihapus.
12. Kartu LKPJ **dihapus** dari dashboard Super Admin.
13. `active_years` **tidak** membatasi unggahan Super Admin.
14. Toggle publikasi berada **di halaman `/lkpj`**.
15. SKPD melihat **tanggal pembaruan saja**, tanpa nama pengunggah.
