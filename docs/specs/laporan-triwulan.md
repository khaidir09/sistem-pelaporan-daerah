# Spesifikasi: Laporan Tahunan & Triwulan IKK

**Versi:** 1.0  
**Tanggal:** 2026-06-25  
**Status:** Draft — menunggu persetujuan sebelum implementasi

---

## 1. Latar Belakang

Sistem saat ini hanya mendukung laporan IKK tahunan (satu entri per IKK per SKPD per tahun). Mulai tahun 2026, capaian IKK diinput secara triwulanan (TW1–TW4) ditambah satu rekap tahunan. Tahun 2025 tetap menggunakan skema tahunan. Super Admin dapat mengonfigurasi skema per tahun.

---

## 2. Tujuan

- SKPD dapat menginput capaian IKK per triwulan (TW1, TW2, TW3, TW4) dan rekap tahunan.
- APIP mereview satu kali di akhir tahun (hanya laporan rekap tahunan yang di-review).
- Super Admin dapat mengonfigurasi skema pelaporan (tahunan/triwulan) per tahun kalender.
- Data 2025 di-tag ulang sebagai `annual` tanpa mengubah nilainya.

---

## 3. Tidak Termasuk Scope

- Notifikasi (email/in-app) untuk submit triwulan maupun tahunan.
- Ekspor PDF laporan triwulan (hanya rekap tahunan yang diekspor).
- Review APIP per triwulan (APIP hanya review rekap tahunan).
- Perubahan ke sistem autentikasi atau manajemen user.
- Penambahan atau perubahan calculation type IKK.

---

## 4. Definisi Istilah

| Istilah        | Definisi                                                                                                         |
| -------------- | ---------------------------------------------------------------------------------------------------------------- |
| `period`       | Nilai enum: `annual`, `TW1`, `TW2`, `TW3`, `TW4`                                                                 |
| Skema Tahunan  | Satu laporan `period = annual` per IKK per SKPD per tahun                                                        |
| Skema Triwulan | Satu atau lebih laporan `period ∈ {TW1,TW2,TW3,TW4}` + satu laporan `period = annual` per IKK per SKPD per tahun |
| Rekap Tahunan  | Laporan `period = annual` yang diinput manual oleh SKPD, bukan hasil kalkulasi otomatis                          |

---

## 5. Data Model

### 5.1 Perubahan Tabel `ikk_reports`

Tambah kolom `period` via migration baru:

```php
$table->enum('period', ['annual', 'TW1', 'TW2', 'TW3', 'TW4'])->default('annual')->after('year');
```

Tambah unique constraint untuk mencegah duplikasi:

```php
$table->unique(['ikk_master_id', 'user_id', 'year', 'period'], 'ikk_reports_unique_period');
```

> **Catatan:** `user_id` mewakili SKPD karena satu SKPD memiliki satu user. Jika ke depannya satu SKPD bisa punya banyak user, constraint ini perlu direvisi menggunakan `agency_id`.

### 5.2 Konfigurasi Skema per Tahun (`system_settings`)

Tambah key baru dengan format: `report_scheme_{year}` → value `annual` atau `quarterly`.

Contoh:

- `report_scheme_2025` → `annual`
- `report_scheme_2026` → `quarterly`

Default fallback (jika key tidak ada): `annual`.

### 5.3 Migrasi Data 2025

Seeder baru `UpdateIkkReports2025PeriodSeeder` yang menjalankan:

```sql
UPDATE ikk_reports SET period = 'annual' WHERE year = 2025 AND period IS NULL;
```

Dan insert `system_settings` jika belum ada:

- `report_scheme_2025` = `annual`
- `report_scheme_2026` = `quarterly`

---

## 6. Konfigurasi Skema per Tahun (Super Admin)

### 6.1 Halaman Setting Sistem

Halaman `/setting/system` yang sudah ada diperluas dengan section baru: **"Skema Pelaporan per Tahun"**.

**Tampilan:** Tabel dengan kolom Tahun, Skema (Tahunan/Triwulan), Aksi (ubah). Super Admin dapat menambah konfigurasi untuk tahun baru dan mengubah skema tahun yang sudah ada.

**Perilaku saat skema diubah dari Triwulan → Tahunan di tengah tahun:**

- Laporan triwulan yang sudah ada (`TW1`, `TW2`, dst.) tetap tersimpan di database tetapi **tidak ditampilkan** di UI manapun.
- Perubahan tidak dihapus, hanya disembunyikan (filter `where period = 'annual'` aktif saat skema = tahunan).
- Tidak ada peringatan atau pemblokiran — Super Admin dianggap sudah memahami konsekuensinya.

---

## 7. Alur Kerja SKPD

### 7.1 Skema Tahunan (perilaku saat ini, tidak berubah)

Tidak ada perubahan pada alur tahun 2025 dan tahun lain yang dikonfigurasi `annual`.

### 7.2 Skema Triwulan

**Halaman Index Laporan (`/laporan/ikk`):**

- Setiap baris IKK menampilkan badge status per periode: `TW1`, `TW2`, `TW3`, `TW4`, `Tahunan`.
- Badge kosong/abu = belum diisi; badge berwarna = sudah diisi (dengan status Dikirim/Revisi/Disetujui).
- Filter tambahan: dropdown **Periode** (`Semua`, `TW1`, `TW2`, `TW3`, `TW4`, `Tahunan`).

**Halaman Create/Edit Laporan:**

- Tambah tab navigasi di bagian atas form: `TW1 | TW2 | TW3 | TW4 | Tahunan`.
- Setiap tab adalah form independen (create baru jika belum ada, edit jika sudah ada).
- Tidak ada urutan wajib — SKPD boleh langsung ke tab manapun.
- Rekap Tahunan (`annual`) hanya bisa diinput jika minimal satu triwulan sudah diisi **atau** tidak ada triwulan sama sekali yang relevan untuk IKK tersebut.
- Semua field per tab sama dengan form existing: `ikk_output`, input kalkulasi, `file`, `keterangan`.

**URL per periode:**

- Create: `/laporan/ikk/create/{ikk_master_id}?period=TW1`
- Edit: `/laporan/edit/ikk/{report_id}` (tidak berubah, `period` sudah tersimpan di record)

### 7.3 Aturan IKK per SKPD

IKK yang tidak relevan untuk SKPD tertentu (tidak ada di pivot `agency_ikk_master`) tetap tidak ditampilkan — tidak ada perubahan aturan ini.

---

## 8. Alur Kerja APIP

- APIP mereview **hanya laporan rekap tahunan** (`period = annual`).
- Jika APIP meminta revisi, SKPD merevisi laporan `annual` saja — tidak ada revisi per triwulan.
- Halaman detail pengawas (`/laporan/detail/ikk/{id}`) menampilkan data triwulan sebagai **informasi konteks** (read-only), bukan sebagai bagian yang di-review.
- Status machine tetap: `Dikirim → Revisi | Disetujui → Dikirim Ulang`.

---

## 9. Dashboard

### 9.1 Dashboard SKPD (`user.index`)

Tambah section **"Progres Triwulan {Tahun}"** (hanya tampil jika tahun aktif pakai skema triwulan):

- Grid status: satu baris per IKK, kolom per periode (TW1–TW4–Tahunan).
- Indikator: `✓ Terisi`, `— Belum`, badge status Dikirim/Disetujui/Revisi.

### 9.2 Grafik Perbandingan Capaian

Di halaman detail IKK (atau halaman laporan SKPD), tampilkan **bar/line chart** capaian per triwulan vs target (jika ada di `IkkMaster`). Library: gunakan library chart yang sudah dipakai di project, atau Chart.js jika belum ada.

> **Catatan implementasi:** Periksa apakah project sudah menggunakan library chart sebelum menambahkan yang baru.

---

## 10. File dan Interface Terkait

### File yang Akan Berubah

| File                                                                 | Perubahan                                                               |
| -------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| `database/migrations/2026_XX_XX_add_period_to_ikk_reports_table.php` | Baru — tambah kolom `period` + unique constraint                        |
| `database/seeders/UpdateIkkReports2025PeriodSeeder.php`              | Baru — tag data 2025 sebagai `annual`, insert system_settings           |
| `app/Models/IkkReport.php`                                           | Tambah `period` ke cast/enum; update scope jika perlu                   |
| `app/Http/Controllers/Backend/LaporanController.php`                 | `index`, `create`, `store`, `edit`, `update` — tambah handling `period` |
| `app/Http/Controllers/Backend/SystemSettingController.php`           | Tambah CRUD konfigurasi skema per tahun                                 |
| `resources/views/report/index.blade.php`                             | Tambah badge status per periode, filter dropdown periode                |
| `resources/views/report/create.blade.php`                            | Tambah tab TW1–TW4–Tahunan, hidden input `period`                       |
| `resources/views/report/edit.blade.php`                              | Sama seperti create                                                     |
| `resources/views/setting/system.blade.php`                           | Tambah section konfigurasi skema per tahun                              |
| `resources/views/pengawas/detail.blade.php`                          | Tambah panel konteks triwulan (read-only)                               |
| `resources/views/user/index.blade.php`                               | Tambah section progres triwulan                                         |
| `routes/web.php`                                                     | Update route create untuk terima query param `?period=`                 |

### File yang Tidak Berubah

- `app/Models/IkkMaster.php` — tidak ada perubahan relasi
- `app/Models/ReportHistory.php` — tidak ada perubahan; history tetap merekam per laporan
- `app/Http/Controllers/Pengawas/LaporanPengawasController.php` — hanya tambah tampilan konteks triwulan di `show()`
- Migration lama — tidak disentuh sama sekali
- Logika kalkulasi (`formula`, `deviasi`, `checklist`, `direct_input`) — tidak berubah

---

## 11. Acceptance Criteria

### AC-01: Konfigurasi Skema

- [ ] Super Admin dapat melihat daftar skema per tahun di halaman `/setting/system`.
- [ ] Super Admin dapat mengubah skema tahun 2026 dari `quarterly` ke `annual` dan sebaliknya.
- [ ] Sistem membaca `report_scheme_{year}` dari `system_settings`; jika tidak ada, fallback ke `annual`.

### AC-02: Data 2025

- [ ] Setelah seeder dijalankan, semua `ikk_reports` dengan `year = 2025` memiliki `period = 'annual'`.
- [ ] Key `report_scheme_2025 = annual` dan `report_scheme_2026 = quarterly` tersimpan di `system_settings`.

### AC-03: Input Triwulan (SKPD)

- [ ] Untuk tahun dengan skema `quarterly`, halaman create/edit menampilkan tab TW1–TW4–Tahunan.
- [ ] SKPD dapat mengisi TW3 tanpa mengisi TW1 dan TW2 terlebih dahulu.
- [ ] SKPD tidak dapat membuat dua laporan dengan kombinasi `(ikk_master_id, user_id, year, period)` yang sama — sistem menolak dengan pesan error.
- [ ] Untuk tahun dengan skema `annual`, tampilan tidak berubah (tidak ada tab).

### AC-04: Rekap Tahunan

- [ ] Tab Tahunan dapat diisi kapan saja, tidak bergantung pada triwulan.
- [ ] Rekap tahunan menggunakan form yang sama (field identik dengan form laporan saat ini).

### AC-05: Filter & Tampilan Index

- [ ] Halaman index menampilkan badge status per periode untuk setiap IKK.
- [ ] Filter dropdown Periode berfungsi menyaring tampilan laporan.

### AC-06: APIP

- [ ] Halaman detail pengawas menampilkan panel triwulan (read-only) sebagai konteks.
- [ ] APIP hanya dapat memberikan reviu dan mengubah status pada laporan `annual`.

### AC-07: Penyembunyian Data Triwulan

- [ ] Jika Super Admin mengubah skema tahun dari `quarterly` ke `annual`, laporan triwulan yang sudah ada tidak ditampilkan di UI (SKPD maupun APIP).
- [ ] Data triwulan tetap tersimpan di database dan muncul kembali jika skema dikembalikan ke `quarterly`.

### AC-08: Dashboard Progres

- [ ] Dashboard SKPD menampilkan grid progres triwulan hanya untuk tahun dengan skema `quarterly`.
- [ ] Grafik perbandingan capaian per triwulan ditampilkan di halaman yang relevan.

### AC-09: Lock Status

- [ ] `report_lock_status` global tetap berlaku untuk semua periode — jika Locked, SKPD tidak bisa create/edit laporan triwulan maupun tahunan.

---

## 12. Verifikasi End-to-End

1. **Setup:** Jalankan seeder, verifikasi data 2025 ber-`period = annual` di database.
2. **Konfigurasi:** Login sebagai Super Admin, ubah skema 2026 ke `quarterly` di `/setting/system`.
3. **Input TW3:** Login sebagai SKPD, buka halaman laporan IKK 2026, pilih tab TW3, isi form, submit.
4. **Input Tahunan:** Di tab Tahunan, isi rekap tahunan, submit.
5. **Review APIP:** Login sebagai APIP, buka detail laporan tahunan SKPD tersebut, verifikasi panel konteks triwulan tampil, berikan persetujuan.
6. **Ubah skema:** Super Admin ubah 2026 ke `annual`, verifikasi laporan TW3 tidak tampil di UI SKPD.
7. **Kembalikan skema:** Super Admin ubah kembali ke `quarterly`, verifikasi laporan TW3 muncul lagi.
8. **Filter:** Di halaman index laporan (SKPD/APIP), gunakan filter Periode = TW3, verifikasi hanya laporan TW3 yang muncul.
9. **Duplicate prevention:** Coba submit laporan TW3 kedua untuk IKK yang sama — sistem menolak.
10. **Lock test:** Super Admin aktifkan lock global, verifikasi SKPD tidak bisa submit laporan triwulan apapun.

---

## 13. Risiko & Catatan Implementasi

| Risiko                                                                                                                                              | Mitigasi                                                                             |
| --------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| Unique constraint `(ikk_master_id, user_id, year, period)` — jika satu SKPD memiliki lebih dari satu user di masa depan, constraint ini tidak cukup | Dokumentasikan asumsi ini; revisi jika struktur user/agency berubah                  |
| Grafik capaian: belum tentu ada library chart di project                                                                                            | Periksa dahulu sebelum install baru; jika ada, gunakan yang sudah ada                |
| Kolom `input_data` terdeteksi dipakai di controller tapi tidak ada di migration                                                                     | Verifikasi sebelum implementasi; mungkin ada migration yang terlewat saat eksplorasi |
| Data 2025 dibersihkan dan diupload ulang dari awal (per konfirmasi user)                                                                            | Seeder harus dijalankan **setelah** data 2025 diupload ulang                         |
