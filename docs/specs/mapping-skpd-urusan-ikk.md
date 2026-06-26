# Spesifikasi: Mapping SKPD–Urusan dan SKPD–IKK via UI

**Tanggal:** 2026-06-26  
**Status:** Draft — menunggu persetujuan implementasi  
**Dibuat berdasarkan:** Wawancara dengan Muhammad Khaidir

---

## 1. Latar Belakang

Hubungan antara SKPD ↔ Urusan (`agency_matter`) dan SKPD ↔ IKK Master (`agency_ikk_master`) saat ini hanya bisa dikelola langsung di database. Ketika ada SKPD baru, klien harus menghubungi pengembang untuk melakukan insert manual. Fitur ini memindahkan pengelolaan tersebut ke antarmuka web sehingga Super Admin dapat mandiri.

---

## 2. Scope

### Termasuk
- UI untuk assign/unassign Urusan ke SKPD di halaman edit SKPD.
- UI untuk assign SKPD ke IKK Master di form create/edit IKK Master.
- Cascade otomatis: unassign Urusan dari SKPD → unassign IKK terkait yang belum punya laporan.
- Pesan blokir jika IKK yang akan di-unassign sudah memiliki laporan.

### Tidak Termasuk
- Perubahan alur user membuat laporan (sudah berjalan, tidak diubah).
- UI untuk melihat mapping dari sisi Urusan (hanya dari sisi SKPD).
- Bulk assign (semua IKK suatu urusan otomatis ke SKPD) — tetap manual.
- Penghapusan laporan (`ikk_reports`) oleh Super Admin melalui fitur ini.
- Perubahan role atau permission selain Super Admin.

---

## 3. Aktor & Otorisasi

| Role        | Aksi yang diizinkan                                    |
|-------------|--------------------------------------------------------|
| Super Admin | Assign/unassign Urusan ke SKPD; assign SKPD ke IKK Master |
| Admin       | Tidak ada akses ke fitur ini                           |
| APIP        | Tidak ada akses ke fitur ini                           |
| User (SKPD) | Tidak ada akses; hanya merasakan efek (IKK yang tampil) |

Middleware yang berlaku: `auth` + pemeriksaan role `Super Admin` (sesuai pola `spatie/laravel-permission` yang sudah dipakai).

---

## 4. Model & Tabel Terdampak

| Model        | Tabel              | Perubahan                                  |
|--------------|--------------------|--------------------------------------------|
| `Agency`     | `agencies`         | Tidak ada perubahan skema                  |
| `Matter`     | `matters`          | Tidak ada perubahan skema                  |
| `IkkMaster`  | `ikk_masters`      | Tidak ada perubahan skema                  |
| `IkkReport`  | `ikk_reports`      | Dibaca saja untuk cek keberadaan laporan   |
| —            | `agency_matter`    | Insert/delete via Eloquent sync            |
| —            | `agency_ikk_master`| Insert/delete via Eloquent sync            |

Relasi Eloquent yang sudah ada dan akan digunakan:
- `Agency::matters()` → `belongsToMany(Matter, 'agency_matter')`
- `Agency::ikkMaster()` → `belongsToMany(IkkMaster, 'agency_ikk_master')`
- `IkkMaster::agencies()` → `belongsToMany(Agency, 'agency_ikk_master')`

---

## 5. Perilaku Saat Ini

- `SkpdController::edit()` hanya menampilkan form nama SKPD.
- `SkpdController::update()` hanya menyimpan perubahan nama.
- `OutcomeController::store/update()` hanya menyimpan field `ikk_masters`; tidak menyentuh `agency_ikk_master`.
- Seluruh isi `agency_matter` dan `agency_ikk_master` dimasukkan manual via database.
- Halaman laporan user (`LaporanController::index`) sudah memfilter IKK berdasarkan `agency_ikk_master` — logika ini **tidak diubah**.

---

## 6. Expected Behavior

### 6.1 Halaman Edit SKPD (`/master/edit/skpd/{id}`)

**Tampilan:**
- Setelah form nama SKPD, tambahkan section **"Urusan yang Ditangani"**.
- Tampilkan daftar semua Urusan sebagai checkbox (atau multi-select), dengan urusan yang sudah terhubung dalam keadaan tercentang.
- Section **"IKK yang Di-assign"** — tampilkan sebagai daftar read-only (informasi saja, tidak diedit di sini).

**Saat simpan:**
1. Bandingkan urusan yang dipilih sekarang vs yang sudah ada di `agency_matter`.
2. **Urusan yang ditambah:** insert ke `agency_matter`.
3. **Urusan yang dihapus:** jalankan pemeriksaan cascade (lihat §6.3).

### 6.2 Form Create/Edit IKK Master (`/master/outcome/create`, `/master/outcome/edit/{id}`)

**Tampilan:**
- Tambahkan field **"Assign ke SKPD"** berupa dropdown (single select) yang berisi semua Agency.
- Pada form edit, dropdown menampilkan SKPD yang saat ini ter-assign (ambil dari `agency_ikk_master` — karena satu IKK hanya untuk satu SKPD, ambil `first()`).
- Field ini opsional saat create (boleh tidak dipilih dulu).

**Saat simpan:**
- Jika SKPD dipilih: sync `agency_ikk_master` untuk IKK tersebut (replace assignment lama jika ada).
- Jika dikosongkan: hapus entry di `agency_ikk_master` untuk IKK tersebut.

### 6.3 Aturan Cascade: Unassign Urusan dari SKPD

Ketika Super Admin menyimpan perubahan di edit SKPD dan ada Urusan yang dihapus dari daftar:

1. Cari semua `ikk_masters` yang `matter_id` = urusan yang dihapus tersebut.
2. Untuk setiap IKK tersebut, cek apakah ada `agency_ikk_master` yang menghubungkannya ke SKPD ini.
3. Untuk IKK yang terhubung, cek apakah ada `ikk_reports` dengan `ikk_master_id` tersebut (milik SKPD ini, tidak terhapus).
4. **Jika tidak ada laporan:** hapus otomatis dari `agency_ikk_master`.
5. **Jika ada laporan:** blokir unassign urusan tersebut. Kembalikan response dengan pesan:
   > "Urusan [nama] tidak dapat dilepas karena IKK berikut sudah memiliki laporan: [daftar IKK]. Hapus laporan terkait terlebih dahulu."
6. Tidak ada perubahan di `agency_matter` maupun `agency_ikk_master` untuk urusan yang diblokir — operasi partial tidak diizinkan; seluruh unassign harus berhasil atau gagal bersama.

---

## 7. File yang Terdampak

### Dimodifikasi
| File | Perubahan |
|------|-----------|
| `app/Http/Controllers/Backend/SkpdController.php` | `edit()` pass `$matters`, `update()` handle sync urusan + cascade |
| `app/Http/Controllers/Backend/OutcomeController.php` | `create()` pass `$agencies`, `store()` sync `agency_ikk_master`; `edit()` pass current agency, `update()` sync |
| `resources/views/skpd/edit.blade.php` | Tambah section urusan (checkbox) dan daftar IKK read-only |
| `resources/views/outcome/create.blade.php` | Tambah dropdown SKPD |
| `resources/views/outcome/edit.blade.php` | Tambah dropdown SKPD dengan nilai terpilih |

### Tidak Dimodifikasi
- `app/Models/Agency.php` — relasi sudah ada
- `app/Models/IkkMaster.php` — relasi sudah ada
- `routes/web.php` — route yang ada sudah cukup
- `LaporanController.php` — logika filter IKK per SKPD tidak diubah
- Semua migration yang ada

### Migration Baru
Tidak diperlukan — skema sudah ada.

---

## 8. Acceptance Criteria

### AC-1: Assign Urusan ke SKPD
- [ ] Halaman edit SKPD menampilkan semua Urusan dengan status centang yang akurat.
- [ ] Menyimpan dengan urusan baru ter-centang → baris baru muncul di `agency_matter`.
- [ ] Urusan yang sudah ter-centang sebelumnya dan tetap dicentang → tidak ada perubahan di DB.

### AC-2: Unassign Urusan tanpa Laporan
- [ ] Menghapus centang urusan yang IKK-nya belum punya laporan → baris di `agency_matter` terhapus.
- [ ] Baris `agency_ikk_master` untuk IKK dari urusan tersebut (milik SKPD ini) ikut terhapus.
- [ ] Flash success ditampilkan.

### AC-3: Unassign Urusan dengan Laporan (Blokir)
- [ ] Menghapus centang urusan yang minimal satu IKK-nya sudah punya laporan → simpan ditolak.
- [ ] Flash error menampilkan nama urusan dan daftar IKK yang memblokir.
- [ ] Tidak ada perubahan di `agency_matter` maupun `agency_ikk_master`.

### AC-4: Assign IKK Master ke SKPD saat Create
- [ ] Form create IKK Master memiliki dropdown SKPD.
- [ ] Menyimpan dengan SKPD dipilih → baris baru di `agency_ikk_master`.
- [ ] Menyimpan tanpa SKPD dipilih → tidak ada baris di `agency_ikk_master`.

### AC-5: Ubah Assignment IKK Master ke SKPD saat Edit
- [ ] Form edit IKK Master menampilkan SKPD yang saat ini ter-assign.
- [ ] Mengubah pilihan SKPD → baris lama di `agency_ikk_master` diganti baris baru.
- [ ] Mengosongkan pilihan SKPD → baris di `agency_ikk_master` dihapus.

### AC-6: Efek pada User SKPD
- [ ] Setelah IKK di-assign ke SKPD, user SKPD tersebut melihat IKK itu di halaman laporan.
- [ ] Setelah IKK di-unassign dari SKPD, user SKPD tersebut tidak lagi melihat IKK itu.

### AC-7: Otorisasi
- [ ] User dengan role selain Super Admin yang mengakses route edit SKPD → ditolak (redirect atau 403, sesuai pola yang ada).

---

## 9. Verifikasi End-to-End

**Skenario 1 — SKPD baru tanpa data:**
1. Buat SKPD baru.
2. Edit SKPD → centang 2 urusan → simpan.
3. Verifikasi `agency_matter` berisi 2 baris.
4. Buka form create IKK Master → assign ke SKPD baru → simpan.
5. Login sebagai user SKPD tersebut → buka halaman laporan → IKK muncul.

**Skenario 2 — Unassign urusan bersih:**
1. Dari SKPD yang sudah punya urusan dan IKK ter-assign (tanpa laporan).
2. Edit SKPD → hapus centang satu urusan → simpan.
3. Verifikasi `agency_matter` berkurang 1 baris.
4. Verifikasi `agency_ikk_master` untuk IKK dari urusan tersebut ikut terhapus.
5. User SKPD tidak lagi melihat IKK tersebut.

**Skenario 3 — Unassign urusan dengan laporan aktif:**
1. SKPD punya IKK dari urusan X, dan IKK tersebut sudah punya 1 `ikk_report`.
2. Edit SKPD → hapus centang urusan X → simpan.
3. Flash error muncul dengan nama IKK yang memblokir.
4. Cek DB: `agency_matter` dan `agency_ikk_master` tidak berubah.

---

## 10. Risiko & Trade-off

| Risiko | Dampak | Mitigasi |
|--------|--------|----------|
| Admin salah unassign urusan yang punya laporan | Operasi diblokir, tidak ada data hilang | Pesan error yang jelas dengan daftar IKK pemblokir |
| IKK dengan assignment ke lebih dari 1 SKPD (kondisi data lama di DB) | Dropdown edit hanya menampilkan `first()` | Saat update, lakukan `sync()` bukan `attach()` untuk replace semua assignment lama |
| Data `agency_ikk_master` lama tidak konsisten dengan `agency_matter` | IKK muncul di user meski SKPD tidak punya urusan terkait | Di luar scope fitur ini; bisa didata terpisah |
| Performa query cascade jika SKPD punya banyak IKK | Minimal untuk skala pemda | Jalankan dalam satu transaksi DB |

---

## 11. Catatan Implementasi

- Gunakan `DB::transaction()` untuk operasi cascade agar atomik.
- Gunakan `sync()` Eloquent untuk replace assignment, bukan `attach()` agar idempoten.
- Pola flash notification: `['message' => '...', 'alert-type' => 'error']` sesuai pola yang ada di codebase.
- Pemeriksaan keberadaan laporan: query `IkkReport` filter `ikk_master_id` saja (tanpa filter agency_id), karena satu IKK hanya untuk satu SKPD.
- Jika ada satu urusan yang terblokir, seluruh operasi gagal — tidak ada partial save.
