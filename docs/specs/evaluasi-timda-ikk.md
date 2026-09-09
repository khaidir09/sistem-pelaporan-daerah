# Spesifikasi: Hasil dan Catatan Hasil Evaluasi TIMDA pada Laporan IKK

**Versi:** 1.0
**Tanggal:** 2026-09-09
**Status:** Draft — menunggu persetujuan sebelum implementasi
**Dibuat berdasarkan:** Wawancara dengan Muhammad Khaidir
**Modul terdampak:** IKK (`ikk_reports`). Modul SPM dan LKPJ tidak tersentuh.

---

## 1. Latar Belakang

Setelah SKPD mengirim laporan IKK, TIMDA (Tim Daerah) mengevaluasi berkas data dukung yang diunggah. Hasil evaluasi itu saat ini tidak punya tempat di sistem: satu-satunya kolom keterangan yang ada, `ikk_reports.keterangan`, dipakai APIP untuk catatan permintaan perbaikan dan terikat pada aksi Revisi/Setuju di `LaporanPengawasController::storeReviu`.

Akibatnya keterangan kekurangan data dukung versi TIMDA disimpan di luar aplikasi dan tidak sampai ke SKPD melalui kanal yang sama dengan laporannya.

Fitur ini menambahkan dua kolom keterangan bebas — **Hasil Evaluasi TIMDA** dan **Catatan Hasil Evaluasi TIMDA** — yang diisi manual oleh Super Admin pada tiap baris laporan IKK, dan dibaca oleh SKPD pemilik laporan.

---

## 2. Tujuan

- Super Admin dapat mengisi, mengubah, dan mengosongkan dua kolom teks bebas pada tiap laporan IKK, langsung dari tabel Laporan IKK.
- SKPD pemilik laporan dapat membaca isian tersebut sebagai acuan melengkapi data dukung.
- Alur reviu APIP, status laporan, `report_histories`, dan penguncian laporan **tidak berubah sama sekali**.

---

## 3. Tidak Termasuk Scope

Berikut sengaja **tidak** dikerjakan:

1. Perubahan alur reviu APIP (`LaporanPengawasController::storeReviu`), enum `status`, dan `report_histories`. Pengisian TIMDA tidak menulis riwayat dan tidak mengubah status.
2. Pengaktifan kolom `ikk_reports.capaian_evaluasi` dan `ikk_reports.file_evaluasi` yang sudah ada di tabel tetapi tidak pernah dipakai kode. Keduanya dibiarkan apa adanya.
3. Unggah berkas hasil evaluasi TIMDA. Fitur ini murni teks.
4. Pencatatan siapa (user id) yang mengisi. Hanya waktu perubahan terakhir yang disimpan.
5. Halaman/menu khusus Evaluasi TIMDA dan pengisian massal.
6. Menampilkan kolom TIMDA di `/riwayat-penilaian`, ekspor PDF/Excel, dan rekap apa pun.
7. Notifikasi (email/in-app) ke SKPD saat TIMDA diisi.
8. Pengisian TIMDA untuk IKK yang belum dilaporkan SKPD. Tidak ada pembuatan baris `ikk_reports` kosong.
9. Perbaikan keterbatasan tabel admin `keyBy('period')` (lihat R-01). Dikonfirmasi bahwa satu IKK hanya dilaporkan satu SKPD, sehingga tidak menjadi penghalang.
10. Modul SPM dan LKPJ.

---

## 4. Istilah

| Istilah     | Arti dalam dokumen ini                                                                   |
| ----------- | ---------------------------------------------------------------------------------------- |
| TIMDA       | Tim Daerah yang mengevaluasi data dukung laporan IKK                                       |
| Isian TIMDA | Pasangan nilai `hasil_evaluasi_timda` + `catatan_evaluasi_timda` pada satu baris laporan   |
| Laporan     | Satu baris `ikk_reports`, yaitu kombinasi (IKK × user/SKPD × tahun × periode)               |
| Terisi      | Minimal salah satu dari dua kolom TIMDA tidak `NULL` dan tidak berupa string kosong         |

---

## 5. Role dan Otorisasi

| Role            | Melihat kolom TIMDA                                                         | Mengisi / mengubah / mengosongkan |
| --------------- | --------------------------------------------------------------------------- | --------------------------------- |
| **Super Admin** | Ya, selalu — termasuk saat masih kosong                                     | **Ya**                            |
| **User (SKPD)** | Ya, hanya untuk laporan miliknya sendiri dan hanya sel yang sudah **terisi** | Tidak                             |
| **APIP**        | **Tidak** — kolom tidak dirender sama sekali                                | Tidak                             |

- Otorisasi tulis ditegakkan di controller dengan `abort_unless(Auth::user()->hasRole('Super Admin'), 403);` — pola yang sama dengan `LkpjController::destroy` (`app/Http/Controllers/Backend/LkpjController.php:177`).
- Penyembunyian di Blade adalah lapisan tampilan, bukan pengaman. Route tetap harus menolak APIP dan User dengan 403.
- SKPD tidak pernah bisa membaca isian TIMDA milik SKPD lain karena `LaporanController::index` sudah memfilter `ikkReports` dengan `where('user_id', $user->id)`.

---

## 6. Model Data

### 6.1 Migration baru

`database/migrations/2026_09_09_000001_add_evaluasi_timda_to_ikk_reports_table.php`

| Kolom                       | Tipe                 | Keterangan                                    |
| --------------------------- | -------------------- | --------------------------------------------- |
| `hasil_evaluasi_timda`      | `text` nullable      | Teks bebas, diisi manual Super Admin           |
| `catatan_evaluasi_timda`    | `text` nullable      | Teks bebas, keterangan kekurangan data dukung  |
| `evaluasi_timda_updated_at` | `timestamp` nullable | Waktu perubahan terakhir isian TIMDA           |

- Ditempatkan `after('keterangan')` agar berdekatan dengan kolom keterangan yang sudah ada.
- Seluruhnya **nullable tanpa default** → additive dan backward-compatible; baris lama otomatis bernilai `NULL`.
- `down()` menghapus ketiga kolom yang ditambahkan migration ini saja.
- Tidak ada kolom lama yang diubah atau dihapus, dan tidak ada migration lama yang disentuh.

### 6.2 Model

`app/Models/IkkReport.php`

- Tambah cast: `'evaluasi_timda_updated_at' => 'datetime'`.
- Tambah satu method agar aturan "terisi" tidak diduplikasi di dua Blade:

```php
public function hasEvaluasiTimda(): bool
{
    return filled($this->hasil_evaluasi_timda) || filled($this->catatan_evaluasi_timda);
}
```

- `$guarded = []` sudah berlaku, jadi tidak ada perubahan `fillable`.

---

## 7. Perilaku Saat Ini vs Perilaku yang Diharapkan

### 7.1 Saat ini

1. `LaporanController::index` (`app/Http/Controllers/Backend/LaporanController.php:22`) merender `report/index.blade.php` dengan dua cabang tabel: satu untuk role `User`, satu untuk selain `User` (dipakai bersama Super Admin **dan** APIP).
2. Kolom tabel: Urusan, No. IKK, Outcome, Rumus, (Periode bila skema triwulanan), Capaian, Status, Aksi.
3. Satu-satunya jalur menulis keterangan pada laporan adalah `LaporanPengawasController::storeReviu`, yang sekaligus mengubah `reviu`, `status`, dan membuat `ReportHistory`.
4. `LaporanController::store/update/destroy` semuanya diawali pemeriksaan `report_lock_status`, dan `create/store` juga memeriksa `active_years`.

### 7.2 Diharapkan

1. Muncul satu kolom tabel baru berjudul **Evaluasi TIMDA**, di antara kolom **Status** dan **Aksi**, pada kedua cabang tabel dengan aturan visibilitas §5.
2. Super Admin membuka modal dari kolom itu, mengisi dua textarea, menekan Simpan; halaman kembali ke daftar dengan notifikasi sukses dan nilai baru tampil.
3. Menyimpan isian TIMDA **tidak** mengubah `status`, `reviu`, `keterangan`, dan **tidak** membuat baris `report_histories`.
4. Isian TIMDA **tidak** tunduk pada `report_lock_status` maupun `active_years`; Super Admin tetap dapat mengisi saat laporan terkunci atau tahunnya tidak dibuka.
5. Saat SKPD mengedit/mengirim ulang laporan, isian TIMDA **tetap** — `LaporanController::update` tidak menyentuh ketiga kolom baru.

---

## 8. Rancangan UI

### 8.1 Tabel Laporan IKK — `resources/views/report/index.blade.php`

Kolom baru **Evaluasi TIMDA** disisipkan sebelum kolom **Aksi** pada kedua tabel. Isi selnya dirender oleh satu partial bersama, `resources/views/report/partials/timda-cell.blade.php`, yang menerima `$report`, `$label`, dan flag `$canEdit`, agar aturan tampilan tidak diduplikasi di dua cabang tabel.

Cabang **User (SKPD)** — header selalu dirender, isi sel:

- Laporan tidak ada, atau ada tetapi tidak `hasEvaluasiTimda()` → `-`.
- Terisi → ringkasan `Str::limit($report->hasil_evaluasi_timda ?: $report->catatan_evaluasi_timda, 80)` + tombol **Lihat** yang membuka modal **read-only**.

Cabang **selain User**, seluruh `<th>` dan `<td>` dibungkus `@if (Auth::user()->hasRole('Super Admin'))` sehingga APIP tidak melihat apa pun:

- Laporan tidak ada → `-`, tanpa tombol (sejalan dengan tombol Lihat yang memang sudah `disabled` pada baris tanpa laporan).
- Laporan ada, belum terisi → tombol **Isi**.
- Laporan ada, sudah terisi → ringkasan 80 karakter + tombol **Lihat/Edit**.

```
No.IKK | Outcome | Periode | Capaian | Status    | Evaluasi TIMDA              | Aksi
 1.1.1 | ...     | Tahunan |   85    | Disetujui | Data dukung belum lengk…    | Lihat
       |         |         |         |           | [Lihat/Edit]                |
 1.1.2 | ...     | Tahunan |   90    | Menunggu  | -            [Isi]          | Lihat
```

### 8.2 Modal

Satu modal tunggal `#timdaModal` dirender **di luar** `<table>` (setelah blok tabel, sebelum `@endsection`), mengikuti markup modal yang sudah dipakai di `resources/views/skpd/index.blade.php:62`. Modal tunggal dipilih agar tidak menghasilkan ratusan modal duplikat dan agar markup-nya tidak tercabut saat DataTables melakukan paging/redraw.

Isi modal untuk Super Admin:

```
+-------------------------------------------+
| Evaluasi TIMDA — 1.1.1 · Tahunan      [x] |
+-------------------------------------------+
| Hasil Evaluasi TIMDA                      |
| [ textarea rows=4 maxlength=5000 ]        |
| Catatan Hasil Evaluasi TIMDA              |
| [ textarea rows=6 maxlength=5000 ]        |
| Terakhir diubah: 09 Sep 2026 10:12        |
+-------------------------------------------+
|                     [Batal]   [Simpan]    |
+-------------------------------------------+
```

- `<form method="post">` dengan `@csrf`; `action` diisi oleh JS.
- Untuk role `User`, modal yang sama dirender **tanpa form**: dua blok teks read-only dan tombol Tutup.
- Tombol pemicu membawa data baris lewat atribut: `data-report-id`, `data-label`, `data-hasil`, `data-catatan`, `data-updated`. Handler jQuery (di dalam `@push('scripts')` yang sudah ada) mengisi field modal dan menyusun `action` dari template URL `route('laporan.timda.update', 'REPORT_ID')` dengan mengganti penanda `REPORT_ID`.
- `maxlength="5000"` pada textarea adalah cegahan di sisi klien; validasi server tetap penentu.
- Teks ditampilkan dengan escaping Blade. Pada tampilan read-only yang perlu mempertahankan baris baru dipakai `{!! nl2br(e($report->hasil_evaluasi_timda)) !!}`.

### 8.3 Dampak pada DataTables

Kolom baru disisipkan **sebelum** kolom terakhir, sehingga konfigurasi yang ada di `report/index.blade.php` tetap sahih tanpa perubahan: `columnDefs.targets: [-1]` masih menunjuk kolom Aksi dan `order: [[1, "asc"]]` tidak bergeser. Filter periode berbasis `data-period` pada `<tr>` juga tidak terpengaruh.

### 8.4 Halaman Detail Laporan — `resources/views/pengawas/detail.blade.php`

Ditambah satu card **Evaluasi TIMDA** yang dirender hanya bila `Auth::user()->hasRole('Super Admin')`, berisi kedua teks (read-only) dan waktu perubahan terakhir; bila kosong ditampilkan "Belum ada evaluasi TIMDA". APIP yang membuka halaman yang sama tidak melihat card ini. Pengisian tetap hanya lewat tabel — halaman detail tidak memuat form, agar tidak ada dua tempat penulisan untuk data yang sama.

### 8.5 Galat validasi

Bila validasi gagal, controller mengembalikan redirect dengan `$errors` (perilaku bawaan `$request->validate()`) dan modal akan tertutup. Karena itu `report/index.blade.php` diberi blok ringkas di atas tabel:

```blade
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
```

---

## 9. Route dan Controller

### 9.1 Route

Ditambahkan satu baris ke dalam grup `LaporanController` yang sudah ada di `routes/web.php:95-102` (grup ini sudah berada di bawah `middleware('auth')`):

```php
Route::post('/laporan/ikk/timda/{id}', 'updateTimda')->name('laporan.timda.update');
```

Metode `POST` dipilih mengikuti route tulis lain di grup ini. Tidak ada route baru selain ini.

### 9.2 Controller

Method baru `updateTimda(Request $request, string $id)` pada `app/Http/Controllers/Backend/LaporanController.php`:

1. `abort_unless(Auth::user()->hasRole('Super Admin'), 403);`
2. **Tidak** memeriksa `report_lock_status` maupun `active_years` (keputusan §7.2 poin 4).
3. Validasi:

```php
$request->validate([
    'hasil_evaluasi_timda'   => ['nullable', 'string', 'max:5000'],
    'catatan_evaluasi_timda' => ['nullable', 'string', 'max:5000'],
]);
```

4. `$report = IkkReport::findOrFail($id);` — laporan yang tidak ada menghasilkan 404, sehingga tidak ada jalur pembuatan baris baru.
5. Normalisasi: string kosong/whitespace disimpan sebagai `NULL`.
6. `evaluasi_timda_updated_at` diisi `now()` bila setelah normalisasi minimal satu kolom terisi; diisi `NULL` bila keduanya kosong.
7. `$report->update([...])` hanya untuk ketiga kolom TIMDA.
8. Flash mengikuti pola proyek:

```php
$notification = ['message' => 'Evaluasi TIMDA berhasil disimpan', 'alert-type' => 'success'];
return redirect()->back()->with($notification);
```

Bila isian dikosongkan, pesan menjadi `'Evaluasi TIMDA berhasil dikosongkan'`.

Tidak ada service/helper baru; tidak ada perubahan pada method `store`, `update`, `destroy`, `history`, `calculateCapaian`, dan `createHistory`.

---

## 10. Edge Cases

| ID    | Kasus                                                  | Perilaku yang ditetapkan                                                                     |
| ----- | ------------------------------------------------------ | -------------------------------------------------------------------------------------------- |
| EC-01 | IKK belum dilaporkan SKPD (status "Belum Lapor")       | Sel TIMDA `-`, tanpa tombol. POST ke route → 404. Tidak ada baris `ikk_reports` dibuat.        |
| EC-02 | Kedua field dikosongkan Super Admin                    | Kolom jadi `NULL`, `evaluasi_timda_updated_at` `NULL`, sel SKPD kembali `-`.                   |
| EC-03 | Hanya salah satu field diisi                           | Sah. Sel menampilkan yang terisi; SKPD melihat baris tersebut.                                  |
| EC-04 | Skema triwulanan                                       | TW1–TW4 dan Tahunan punya isian sendiri-sendiri; judul modal memuat label periode.              |
| EC-05 | SKPD mengedit/kirim ulang laporan                      | Isian TIMDA tidak berubah; status tetap berpindah ke `Dikirim Ulang` seperti biasa.             |
| EC-06 | APIP menyetujui/meminta revisi laporan                 | `keterangan`/`status` berubah, isian TIMDA tidak tersentuh; keduanya hidup berdampingan.        |
| EC-07 | `report_lock_status = Locked`                          | Form TIMDA tetap aktif untuk Super Admin.                                                       |
| EC-08 | Tahun laporan tidak ada di `active_years`              | Form TIMDA tetap aktif.                                                                         |
| EC-09 | APIP atau User melakukan POST langsung ke route TIMDA  | HTTP 403, tidak ada perubahan data.                                                             |
| EC-10 | Teks melebihi 5000 karakter                            | Validasi gagal, data tidak berubah, halaman menampilkan pesan galat (§8.5).                     |
| EC-11 | Teks mengandung HTML/skrip atau baris baru             | Di-escape Blade; baris baru dipertahankan dengan `nl2br(e(...))` pada tampilan read-only.       |
| EC-12 | Laporan sudah di-soft-delete                           | Tidak tampil di tabel; `findOrFail` juga tidak menemukannya → 404. Tidak ada penanganan khusus.  |
| EC-13 | Laporan berstatus `Disetujui`                          | Isian TIMDA tetap dapat diubah; status tidak berubah karenanya.                                 |

---

## 11. Kompatibilitas

1. **Data lama:** ketiga kolom nullable tanpa default, jadi seluruh baris `ikk_reports` yang ada tetap valid dan tampil sebagai `-`.
2. **Migration:** additive murni; tidak ada `dropColumn`, `change()`, atau perubahan index. Aman dijalankan di environment lain.
3. **`report_histories`:** `createHistory` menyalin `$report->toArray()`, sehingga snapshot yang dibuat **setelah** migrasi ikut memuat ketiga kolom baru. Snapshot lama tetap terbaca karena `report/history.blade.php` tidak mengasumsikan daftar kunci tertentu. Tidak ada perubahan kode pada jalur riwayat.
4. **Test yang ada:** `tests/Feature/IkkUploadValidationTest.php` membuat `IkkReport` secara langsung; kolom baru nullable sehingga test tersebut tidak perlu diubah.
5. **Catatan lingkungan uji:** komentar di berkas test itu mencatat bahwa `calculation_type`, `calculation_meta`, dan `input_data` dipakai kode tetapi tidak punya migration, sehingga database uji tidak memilikinya. Route TIMDA tidak menyentuh ketiga kolom itu, jadi jalur suksesnya tetap dapat diuji.
6. **Public API:** tidak ada route lama yang diubah atau dihapus; hanya satu route ditambahkan.

---

## 12. Acceptance Criteria

- **AC-01** Migration `add_evaluasi_timda_to_ikk_reports_table` menambahkan `hasil_evaluasi_timda`, `catatan_evaluasi_timda`, dan `evaluasi_timda_updated_at` sebagai kolom nullable pada `ikk_reports`, dan `php artisan migrate` berjalan bersih di database berisi data lama.
- **AC-02** Super Admin melihat kolom **Evaluasi TIMDA** pada tabel `/laporan/ikk`, dengan tombol **Isi** untuk laporan yang belum dievaluasi dan **Lihat/Edit** untuk yang sudah.
- **AC-03** Super Admin dapat menyimpan kedua field lewat modal; nilai tersimpan di baris `ikk_reports` yang benar dan tampil setelah redirect, disertai notifikasi sukses.
- **AC-04** Menyimpan isian TIMDA tidak mengubah `status`, `reviu`, dan `keterangan`, serta tidak menambah baris di `report_histories`.
- **AC-05** Super Admin dapat mengosongkan kembali kedua field; kolom menjadi `NULL` beserta `evaluasi_timda_updated_at`.
- **AC-06** User SKPD melihat isian TIMDA hanya pada laporan miliknya dan hanya bila terisi; bila kosong sel menampilkan `-`.
- **AC-07** APIP tidak melihat kolom TIMDA di tabel maupun card TIMDA di halaman detail laporan.
- **AC-08** POST ke `laporan.timda.update` oleh User maupun APIP menghasilkan 403 dan tidak mengubah data.
- **AC-09** POST untuk id laporan yang tidak ada menghasilkan 404; tidak ada baris `ikk_reports` yang tercipta.
- **AC-10** Isian TIMDA tetap dapat disimpan saat `report_lock_status = Locked` dan saat tahun tidak ada di `active_years`.
- **AC-11** Isian TIMDA tidak berubah setelah SKPD melakukan update/kirim ulang laporan.
- **AC-12** Pada skema triwulanan, isian TIMDA tiap periode berdiri sendiri.
- **AC-13** Teks lebih dari 5000 karakter ditolak validasi dan data lama tidak berubah.
- **AC-14** `php artisan test` dan `./vendor/bin/pint --test` lulus.

---

## 13. Rencana Pengujian Otomatis

Berkas baru `tests/Feature/EvaluasiTimdaTest.php`, memakai helper `userWithRole()` dari `tests/Pest.php` dan mengikuti gaya `tests/Feature/LkpjDocumentTest.php`.

| #   | Kasus uji                                                                             | AC terkait   |
| --- | ------------------------------------------------------------------------------------- | ------------ |
| 1   | Super Admin menyimpan kedua field → tersimpan di kolom yang benar                      | AC-03        |
| 2   | Penyimpanan mengisi `evaluasi_timda_updated_at`                                        | AC-03        |
| 3   | Penyimpanan tidak mengubah `status`/`keterangan` dan `ReportHistory::count()` tetap 0  | AC-04        |
| 4   | Mengosongkan kedua field → kolom `NULL` dan timestamp `NULL`                            | AC-05        |
| 5   | Mengisi hanya salah satu field diterima                                                | AC-03, EC-03 |
| 6   | User SKPD POST ke route → 403 dan data tidak berubah                                    | AC-08        |
| 7   | APIP POST ke route → 403 dan data tidak berubah                                         | AC-08        |
| 8   | POST untuk id yang tidak ada → 404 dan `IkkReport::count()` tidak bertambah              | AC-09        |
| 9   | `report_lock_status = Locked` → penyimpanan tetap berhasil                              | AC-10        |
| 10  | Teks > 5000 karakter → `assertSessionHasErrors` dan nilai lama bertahan                 | AC-13        |

Pembuatan baris laporan uji memakai pola `laporanTersimpan()` yang sudah ada di `IkkUploadValidationTest.php` (helper serupa dibuat lokal di berkas baru agar tidak ada ketergantungan lintas berkas test).

---

## 14. Verifikasi End-to-End (Manual)

Prasyarat: minimal satu SKPD dengan pemetaan IKK, satu akun Super Admin, satu akun User SKPD, satu akun APIP, dan satu laporan IKK yang sudah dikirim.

1. `php artisan migrate` → migration TIMDA berjalan tanpa galat pada database berisi data lama.
2. Login **User SKPD** → `/laporan/ikk`: kolom **Evaluasi TIMDA** ada, sel bernilai `-`.
3. Login **APIP** → `/laporan/ikk`: kolom **Evaluasi TIMDA** tidak ada. Buka `/laporan/detail/ikk/{id}`: tidak ada card Evaluasi TIMDA, panel reviu tetap tampil.
4. Login **Super Admin** → `/laporan/ikk`: kolom ada, baris laporan menampilkan tombol **Isi**. Baris "Belum Lapor" menampilkan `-` tanpa tombol.
5. Klik **Isi** → modal terbuka dengan judul memuat nomor IKK (dan periode bila skema triwulanan) serta dua textarea kosong.
6. Isi keduanya, **Simpan** → kembali ke daftar, notifikasi sukses, sel menampilkan ringkasan.
7. Buka `/laporan/detail/ikk/{id}` sebagai Super Admin → card Evaluasi TIMDA memuat teks lengkap dan waktu perubahan; blok status laporan **tidak berubah**.
8. Buka `/riwayat-penilaian` → tidak ada entri riwayat baru dari langkah 6.
9. Login **User SKPD** → `/laporan/ikk`: sel TIMDA berisi ringkasan; tombol **Lihat** membuka modal read-only tanpa tombol Simpan.
10. Sebagai User SKPD, edit laporan tersebut dan kirim ulang → status jadi "Menunggu"/`Dikirim Ulang`, isian TIMDA tetap utuh.
11. Sebagai APIP, minta perbaikan pada laporan itu → `keterangan` APIP tersimpan, isian TIMDA tetap utuh.
12. Sebagai Super Admin, `/setting/system` → set laporan IKK **Locked**; kembali ke `/laporan/ikk` dan ubah isian TIMDA → tetap berhasil.
13. Sebagai Super Admin, kosongkan kedua field → notifikasi sukses, sel kembali `-`; login User SKPD → sel juga `-`.
14. Pada skema triwulanan, isi TIMDA berbeda untuk TW1 dan Tahunan → keduanya tampil terpisah dan tidak saling menimpa.
15. `php artisan test` dan `./vendor/bin/pint --test` lulus.

---

## 15. Risiko dan Trade-off

| ID   | Risiko / trade-off                                                                                                                                                                                                                                                           | Mitigasi                                                                                                                                                          |
| ---- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| R-01 | Tabel admin memakai `$item->ikkReports->keyBy('period')` (`report/index.blade.php:149`) sementara relasinya dimuat tanpa filter SKPD, sehingga bila satu IKK kelak dilaporkan >1 SKPD hanya satu laporan yang tampil — dan hanya laporan itu yang isian TIMDA-nya bisa dijangkau. | Dikonfirmasi 1 IKK = 1 SKPD. Dicatat sebagai utang teknis; bila asumsi berubah, tabel perlu dirender satu baris per laporan dengan kolom SKPD.                      |
| R-02 | Tidak ada audit trail: perubahan isian TIMDA tidak tercatat di `report_histories` dan tidak menyimpan siapa yang mengubah, sehingga isian bisa ditimpa tanpa jejak selain waktu terakhir.                                                                                        | Keputusan sadar demi kesederhanaan. `evaluasi_timda_updated_at` memberi petunjuk minimum; penambahan kolom `_by` mudah dilakukan kemudian karena kolomnya nullable. |
| R-03 | Isian TIMDA sengaja bebas dari `report_lock_status`, sehingga penguncian laporan tidak lagi berarti "tidak ada perubahan sama sekali pada `ikk_reports`".                                                                                                                        | Dibatasi hanya untuk Super Admin dan hanya pada tiga kolom TIMDA; didokumentasikan di sini dan pada bagian Report Locking di `CLAUDE.md`.                           |
| R-04 | Menambah satu kolom pada tabel yang sudah lebar memperburuk keterbacaan di layar kecil.                                                                                                                                                                                         | Ringkasan dipotong 80 karakter, teks penuh di modal, dan tabel sudah berada di `table-responsive`.                                                                  |
| R-05 | Modal tunggal yang diisi lewat `data-*` bergantung pada jQuery dan escaping atribut yang benar untuk teks panjang atau berkutip.                                                                                                                                                | Memakai Blade `{{ }}` pada atribut (otomatis di-escape) dan jQuery `.val()` untuk mengisi textarea, bukan `.html()`.                                                |
| R-06 | Dua kanal keterangan berdampingan (`keterangan` milik APIP dan catatan TIMDA) berpotensi membingungkan SKPD.                                                                                                                                                                    | Label kolom dan judul modal menyebut "TIMDA" secara eksplisit; card di halaman detail terpisah dari blok catatan APIP.                                              |
| R-07 | Kolom `capaian_evaluasi`/`file_evaluasi` yang tidak terpakai tetap dibiarkan, menambah ambiguitas skema.                                                                                                                                                                        | Di luar scope; tidak dihapus sesuai aturan database proyek.                                                                                                        |

---

## 16. Daftar File yang Terpengaruh

| File                                                                                | Jenis | Perubahan                                                             |
| ----------------------------------------------------------------------------------- | ----- | --------------------------------------------------------------------- |
| `database/migrations/2026_09_09_000001_add_evaluasi_timda_to_ikk_reports_table.php`  | Baru  | Tiga kolom nullable pada `ikk_reports`                                 |
| `app/Models/IkkReport.php`                                                          | Ubah  | Cast `datetime` + method `hasEvaluasiTimda()`                          |
| `app/Http/Controllers/Backend/LaporanController.php`                                | Ubah  | Method `updateTimda()`                                                 |
| `routes/web.php`                                                                    | Ubah  | Satu route `POST /laporan/ikk/timda/{id}` di grup `LaporanController`  |
| `resources/views/report/index.blade.php`                                            | Ubah  | Kolom TIMDA pada dua tabel, modal tunggal, handler jQuery, alert galat |
| `resources/views/report/partials/timda-cell.blade.php`                              | Baru  | Sel kolom TIMDA, dipakai kedua tabel dengan flag `$canEdit`             |
| `resources/views/pengawas/detail.blade.php`                                         | Ubah  | Card read-only Evaluasi TIMDA khusus Super Admin                       |
| `tests/Feature/EvaluasiTimdaTest.php`                                               | Baru  | 10 kasus uji §13                                                       |
| `CLAUDE.md`                                                                         | Ubah  | Catatan bahwa kolom TIMDA tidak tunduk pada `report_lock_status`       |
| `docs/specs/evaluasi-timda-ikk.md`                                                  | Baru  | Dokumen ini                                                            |

Tidak ada perubahan pada `LaporanPengawasController`, `SystemSettingController`, modul SPM/LKPJ, konfigurasi, maupun dependency.
