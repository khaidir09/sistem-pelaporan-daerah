# Spesifikasi: Year Selector (Pemilihan Tahun Laporan)

**Status:** Draft  
**Tanggal:** 2026-06-26  
**Author:** Muhammad Khaidir

---

## 1. Ringkasan

Saat ini seluruh halaman laporan IKK menggunakan `date('Y')` untuk memfilter data — hanya laporan tahun berjalan yang tampil. Fitur ini menambahkan selector tahun di navbar agar semua role (Super Admin, User SKPD, APIP) dapat berpindah antar tahun laporan. Pilihan tahun disimpan di session dan berlaku di seluruh aplikasi.

---

## 2. Kebutuhan Bisnis

- Data laporan 2025 sudah ada di DB dan perlu diakses via UI (bukan hanya tahun berjalan 2026).
- Admin ingin menginput data laporan 2025 yang belum ada di sistem, menggunakan akun SKPD.
- Di masa mendatang, daftar tahun yang tersedia dikontrol oleh admin tanpa perlu deploy ulang.

---

## 3. Perilaku Saat Ini

| Lokasi | Perilaku saat ini |
|---|---|
| `DashboardController` | Semua query `IkkReport` menggunakan `date('Y')` hardcode |
| `LaporanController::index()` | `$year = (int) date('Y')` hardcode |
| `LaporanController::create()` | `$year = (int) date('Y')` hardcode |
| `LaporanController::store()` | `$year = (int) date('Y')` hardcode |
| `LaporanController::edit()` | Menggunakan `$report->year` (sudah dinamis) |
| `LaporanPengawasController` | Satu query menggunakan `$report->year` (sudah dinamis) |

---

## 4. Expected Behavior

### 4.1 Selector di Navbar

- Selector tahun muncul di **navbar global** untuk semua pengguna yang sudah login.
- Saat pertama kali login atau session kosong, default ke **tahun berjalan** (`date('Y')`).
- Jika tahun berjalan tidak ada di daftar tahun tersedia, default ke **tahun terbaru** dalam daftar.
- Memilih tahun: POST ke route `/year/switch`, simpan ke `session('selected_year')`, redirect ke halaman yang sama.
- Selector hanya menampilkan tahun yang ada di `available_years` (dikonfigurasi admin).

### 4.2 Efek ke Seluruh Halaman

Setelah tahun dipilih, **semua halaman** memfilter data berdasarkan `session('selected_year')`:

- Dashboard: statistik (dibuat/disetujui/revisi/menunggu) berdasarkan tahun aktif session.
- Daftar laporan (User SKPD & APIP): hanya tampilkan laporan dari tahun aktif session.
- Form create laporan: nilai `year` di-set dari session, bukan `date('Y')`.
- Export/cetak PDF: menggunakan tahun aktif session.

### 4.3 Validasi Submit

- Laporan hanya boleh dibuat atau diedit jika tahun session ada di `active_years`.
- Jika tahun session bukan tahun aktif → tampilkan error: *"Pengisian laporan untuk tahun [YEAR] tidak dibuka."*
- Global `report_lock_status` tetap berlaku seperti sekarang (tidak berubah).

### 4.4 Halaman Kosong

- Jika tidak ada laporan di tahun yang dipilih → tampilkan pesan kosong, contoh: *"Belum ada laporan untuk tahun [YEAR]."*

---

## 5. Konfigurasi di System Settings

Admin Super Admin menambahkan dan mengaktifkan tahun di halaman **System Settings** (`/setting/system`).

### 5.1 Data Model (SystemSetting)

Dua key baru di tabel `system_settings`:

| Key | Value (contoh) | Keterangan |
|---|---|---|
| `available_years` | `[2025, 2026]` | Tahun yang muncul di selector |
| `active_years` | `[2025, 2026]` | Tahun yang boleh disubmit laporan |

Format value: **JSON array of integers**.

Catatan: `active_years` harus subset dari `available_years`. Validasi ini dilakukan di controller.

### 5.2 UI System Settings

Tambahkan section baru "Tahun Laporan" di `system_setting.blade.php`:

- Tabel daftar tahun (dari `available_years`) dengan kolom: Tahun, Status Aktif, Aksi.
- Form tambah tahun: input integer + checkbox "Aktif untuk pengisian".
- Tombol hapus tahun dari daftar (hanya dari konfigurasi, **tidak** menghapus data laporan).
- Toggle aktif/nonaktif per tahun.

### 5.3 Routes & Controller Baru (SystemSetting)

Tambahkan method di `SystemSettingController`:

| Method | Route | Aksi |
|---|---|---|
| `addYear` | `POST /setting/system/year` | Tambah tahun ke `available_years` |
| `removeYear` | `DELETE /setting/system/year/{year}` | Hapus dari `available_years` & `active_years` |
| `toggleYearActive` | `PATCH /setting/system/year/{year}/toggle` | Aktifkan/nonaktifkan tahun |

---

## 6. Implementasi Teknis

### 6.1 Route Baru

```
POST /year/switch    → YearSwitchController@switch    (auth middleware)
```

Controller `YearSwitchController`:
- Validasi: `year` ada di `available_years`.
- Simpan ke `session('selected_year', $year)`.
- Redirect back.

### 6.2 Helper / Shared View Data

Buat helper atau gunakan `AppServiceProvider::boot()` untuk:
- Share `$selectedYear` ke semua view via `View::share('selectedYear', session('selected_year', date('Y')))`.
- Share `$availableYears` (list dari SystemSetting) ke semua view.

Alternatif: middleware `SetSelectedYear` yang di-attach ke grup `auth`.

### 6.3 Controller Yang Perlu Diubah

| File | Perubahan |
|---|---|
| `DashboardController` | Ganti semua `date('Y')` → `session('selected_year', date('Y'))` |
| `LaporanController::index()` | Ganti `$year = (int) date('Y')` → baca dari session |
| `LaporanController::create()` | Ganti `$year = (int) date('Y')` → baca dari session; tambah validasi active_years |
| `LaporanController::store()` | Ganti `$year = (int) date('Y')` → baca dari session; tambah validasi active_years |
| `SystemSettingController` | Tambah method `addYear`, `removeYear`, `toggleYearActive` |

`LaporanController::edit()` dan `LaporanPengawasController` **tidak perlu diubah** karena sudah menggunakan `$report->year`.

---

## 7. Di Luar Scope

- Lock status per tahun (tetap global).
- Permission per agency per tahun.
- Bulk import / migrasi data historis via UI.
- Penghapusan data laporan saat tahun dihapus dari konfigurasi.
- API endpoint (aplikasi ini server-rendered).
- Notifikasi ketika tahun baru dibuka/ditutup.

---

## 8. Acceptance Criteria

| # | Kriteria |
|---|---|
| AC-1 | Selector tahun muncul di navbar untuk semua role saat sudah login |
| AC-2 | Default saat login pertama = tahun berjalan (`date('Y')`) |
| AC-3 | Memilih tahun berbeda mengubah seluruh data di dashboard, daftar laporan, dan form |
| AC-4 | Pilihan tahun bertahan selama session aktif (berpindah halaman tidak mereset) |
| AC-5 | Selector hanya menampilkan tahun yang ada di `available_years` |
| AC-6 | Submit laporan ke tahun non-aktif menghasilkan error yang jelas |
| AC-7 | Submit laporan ke tahun aktif berhasil menyimpan dengan `year` sesuai session |
| AC-8 | Admin dapat menambah tahun baru di System Settings |
| AC-9 | Admin dapat mengaktifkan/menonaktifkan tahun untuk pengisian |
| AC-10 | Menghapus tahun dari konfigurasi tidak menghapus data laporan di DB |
| AC-11 | Halaman daftar laporan menampilkan pesan kosong jika tidak ada data di tahun yang dipilih |
| AC-12 | Export PDF menggunakan tahun aktif session |
| AC-13 | Global `report_lock_status` tetap berlaku |

---

## 9. Verifikasi End-to-End (Manual Testing)

### Skenario 1 — Default Tahun
1. Login sebagai User SKPD.
2. Buka halaman daftar laporan → pastikan tahun berjalan (2026) aktif di selector.
3. Data yang tampil adalah laporan tahun 2026.

### Skenario 2 — Switch Tahun
1. Di selector navbar, pilih 2025.
2. Halaman refresh → data laporan berubah ke 2025.
3. Pindah ke dashboard → statistik menunjukkan data 2025.
4. Logout dan login ulang → tahun kembali ke 2026 (default, session cleared).

### Skenario 3 — Input Laporan ke Tahun Aktif
1. Switch ke tahun 2025 (pastikan 2025 di `active_years`).
2. Buka form create laporan → field year terisi 2025.
3. Submit berhasil, laporan tersimpan dengan `year = 2025`.

### Skenario 4 — Blokir Submit ke Tahun Nonaktif
1. Admin nonaktifkan tahun 2025 di System Settings.
2. Login sebagai SKPD, switch ke 2025, coba create laporan.
3. Muncul pesan error "Pengisian laporan untuk tahun 2025 tidak dibuka."

### Skenario 5 — Tahun Tanpa Data
1. Admin tambahkan tahun 2024 ke `available_years` (tanpa data laporan).
2. Switch ke 2024 → dashboard & daftar laporan menampilkan pesan kosong.

### Skenario 6 — Konfigurasi Admin
1. Login sebagai Super Admin → buka System Settings.
2. Tambah tahun 2027 → muncul di tabel dan di selector navbar.
3. Hapus tahun 2027 → hilang dari selector; data laporan 2027 (jika ada) tidak terhapus.

---

## 10. Risiko & Trade-off

| Risiko | Mitigasi |
|---|---|
| Session year tidak sinkron dengan `report->year` saat APIP mereview (review page menggunakan `$report->year`, bukan session) | Tidak ada konflik — halaman review sudah dinamis. Tapi halaman *daftar* laporan APIP perlu difilter session. |
| Admin lupa mengaktifkan tahun baru → SKPD tidak bisa submit | Tampilkan warning di System Settings jika tahun berjalan belum ada di `active_years`. |
| `available_years` kosong (belum dikonfigurasi) | Default graceful: jika `available_years` kosong, selector hanya tampilkan tahun berjalan; submit tetap boleh. |
| Perubahan session year mid-flow (dua tab browser berbeda) | Tidak di-handle — acceptable, session PHP berbasis server sehingga satu session aktif per user. |

---

## 11. File yang Akan Berubah

```
app/Http/Controllers/
  YearSwitchController.php          ← baru
  DashboardController.php           ← ubah date('Y') → session
  Backend/
    LaporanController.php           ← ubah date('Y') → session + validasi
    SystemSettingController.php     ← tambah addYear/removeYear/toggleYearActive

resources/views/
  layouts/navigation.blade.php      ← tambah selector tahun
  system_setting.blade.php          ← tambah section "Tahun Laporan"

app/Providers/AppServiceProvider.php  ← View::share selectedYear & availableYears
  atau
app/Http/Middleware/SetSelectedYear.php  ← alternatif middleware

routes/web.php                      ← tambah POST /year/switch + 3 route SystemSetting
```
