# Spesifikasi: Tombol "Lihat" Hasil Reviu APIP pada Tabel Laporan IKK (SKPD)

**Versi:** 1.1 — backfill `reviu_at` ditambahkan atas permintaan pada saat persetujuan
**Tanggal:** 2026-09-11
**Status:** Disetujui
**Dibuat berdasarkan:** Wawancara dengan Muhammad Khaidir
**Modul terdampak:** IKK (`ikk_reports`). Modul SPM dan LKPJ tidak tersentuh.

---

## 1. Latar Belakang

APIP mereviu laporan IKK lewat `LaporanPengawasController::storeReviu`, yang menulis
`ikk_reports.reviu` (`Disetujui`/`Revisi`), `ikk_reports.keterangan` (catatan perbaikan),
`ikk_reports.status`, dan satu baris `report_histories`.

Bagi SKPD, hasil reviu itu saat ini hanya terbaca di dua tempat:

1. Halaman edit laporan — `resources/views/report/edit.blade.php:21` (`Catatan Perbaikan: ...`).
2. Dashboard user — `resources/views/user/index.blade.php:194` (status + keterangan dalam kurung).

Di tabel utama `/laporan/ikk` SKPD hanya melihat badge Status (`Disetujui` / `Revisi` /
`Menunggu`) tanpa jalan membaca catatan APIP. Untuk laporan yang **Disetujui**, halaman edit
pun bukan tempat yang wajar dibuka hanya untuk membaca catatan.

Fitur ini menambahkan tombol **Lihat** pada kolom Status tabel SKPD — mengikuti pola tombol
Lihat pada kolom Evaluasi TIMDA — yang membuka modal read-only berisi hasil reviu APIP.

---

## 2. Tujuan

- SKPD dapat membaca hasil reviu APIP (`Disetujui`/`Revisi`), catatan perbaikan, dan waktu
  reviu langsung dari tabel `/laporan/ikk`, tanpa berpindah halaman.
- Catatan reviu tetap terbaca setelah SKPD mengirim ulang laporan, dengan penanda bahwa
  catatan itu berasal dari reviu sebelum pengiriman ulang.
- Alur reviu APIP, status laporan, `report_histories`, penguncian laporan, dan tampilan role
  lain **tidak berubah**.

---

## 3. Tidak Termasuk Scope

Berikut sengaja **tidak** dikerjakan:

1. Perubahan tabel cabang non-`User` (Super Admin dan APIP). Keduanya sudah punya tombol
   **Lihat** ke `/laporan/detail/ikk/{id}` yang memuat blok Catatan Perbaikan.
2. Perubahan `resources/views/report/edit.blade.php` dan `resources/views/user/index.blade.php`.
   Kedua tempat lama tetap menampilkan catatan seperti sekarang.
3. Riwayat reviu lengkap. Modal hanya menampilkan **hasil reviu terakhir**; `report_histories`
   tidak dibaca sama sekali oleh fitur ini.
4. Menampilkan nama/identitas pereviu APIP kepada SKPD.
5. Menebak waktu reviu untuk laporan yang baris `report_histories`-nya sudah terhapus. Backfill
   hanya mengisi apa yang masih tercatat di riwayat; sisanya tetap `NULL` (lihat R-01, EC-14).
6. Perubahan logika `storeReviu` selain penambahan satu kolom waktu: enum status, `reviu`,
   `keterangan`, dan pembuatan `ReportHistory` tetap apa adanya.
7. Kolom waktu reviu terpisah per entri riwayat, dan pencatatan siapa yang mereviu (`_by`).
8. Notifikasi (email/in-app) ke SKPD saat laporan selesai direviu.
9. Ekspor PDF/Excel, `/riwayat-penilaian`, dan rekap apa pun.
10. Modul SPM dan LKPJ.

---

## 4. Istilah

| Istilah            | Arti dalam dokumen ini                                                              |
| ------------------ | ----------------------------------------------------------------------------------- |
| Reviu APIP         | Aksi APIP pada `/laporan/detail/ikk/{id}` (Setuju atau Minta Perbaikan)               |
| Laporan            | Satu baris `ikk_reports`, yaitu kombinasi (IKK × user/SKPD × tahun × periode)         |
| Sudah direviu      | `reviu` terisi **dan** `reviu_at` terisi                                              |
| Catatan tertinggal | Laporan sudah direviu, lalu SKPD mengirim ulang, sehingga `status = 'Dikirim Ulang'`  |

---

## 5. Role dan Otorisasi

| Role            | Tombol Lihat Reviu pada `/laporan/ikk`  | Isi yang terlihat                            |
| --------------- | --------------------------------------- | -------------------------------------------- |
| **User (SKPD)** | Ya, hanya pada laporan miliknya sendiri | Hasil reviu, catatan perbaikan, waktu reviu  |
| **Super Admin** | **Tidak** — cabang tabel tidak diubah   | Tetap lewat halaman detail seperti sekarang  |
| **APIP**        | **Tidak** — cabang tabel tidak diubah   | Tetap lewat halaman detail seperti sekarang  |

- Tidak ada route baru dan tidak ada endpoint tulis, sehingga tidak ada permukaan otorisasi
  baru yang perlu dijaga. Seluruh data yang ditampilkan sudah termuat pada baris `ikk_reports`
  yang dirender halaman.
- Kerahasiaan antar-SKPD tetap dijamin oleh `LaporanController::index`
  (`app/Http/Controllers/Backend/LaporanController.php:29`), yang memfilter relasi `ikkReports`
  dengan `where('user_id', $user->id)` untuk role `User`.
- Satu-satunya penulisan `reviu_at` terjadi di `LaporanPengawasController::storeReviu`, yang
  otorisasinya tidak berubah.

---

## 6. Model Data

### 6.1 Migration baru

`database/migrations/2026_09_10_000001_add_reviu_at_to_ikk_reports_table.php`

| Kolom      | Tipe                 | Keterangan                                 |
| ---------- | -------------------- | ------------------------------------------ |
| `reviu_at` | `timestamp` nullable | Waktu reviu APIP terakhir pada laporan itu  |

- Ditempatkan `after('keterangan')`, mengikuti pola penempatan migration TIMDA
  (`2026_09_09_000001_add_evaluasi_timda_to_ikk_reports_table.php`).
- Nullable tanpa default → additive dan backward-compatible.
- `down()` hanya menghapus kolom `reviu_at`.

**Backfill** dijalankan di dalam `up()`, sesudah kolom dibuat. Untuk setiap laporan yang `reviu`-nya
terisi, `reviu_at` diisi dari waktu baris `report_histories` terakhir yang berstatus `Disetujui`
atau `Revisi` pada laporan itu:

```php
DB::table('ikk_reports')
    ->whereNotNull('reviu')
    ->update([
        'reviu_at' => DB::raw(
            '(select max(rh.created_at) from report_histories rh'
            .' where rh.ikk_report_id = ikk_reports.id'
            ." and rh.status in ('Disetujui', 'Revisi'))"
        ),
    ]);
```

- Backfill bersifat idempoten: menjalankan ulang menghasilkan nilai yang sama.
- Laporan yang riwayat reviunya sudah terhapus menghasilkan `NULL` dari subquery, sehingga
  `reviu_at`-nya tetap `NULL` (EC-14).
- `down()` tidak perlu membalik backfill karena kolomnya ikut dihapus.

### 6.2 Model — `app/Models/IkkReport.php`

- Tambah cast: `'reviu_at' => 'datetime'`.
- Tambah dua method agar aturan tampilan tidak ditulis ulang di Blade, mengikuti pola
  `hasEvaluasiTimda()` yang sudah ada:

```php
public function hasReviuApip(): bool
{
    return filled($this->reviu) && filled($this->reviu_at);
}

/**
 * Catatan reviu dianggap tertinggal bila SKPD sudah mengirim ulang laporan
 * setelah reviu terakhir: storeReviu tidak dipanggil lagi, sehingga reviu dan
 * keterangan masih berisi hasil reviu atas berkas versi sebelumnya.
 */
public function reviuTertinggal(): bool
{
    return $this->hasReviuApip() && $this->status === 'Dikirim Ulang';
}
```

- `$guarded = []` sudah berlaku; tidak ada perubahan `fillable`.

---

## 7. Perilaku Saat Ini vs Perilaku yang Diharapkan

### 7.1 Saat ini

1. `LaporanController::index` merender `resources/views/report/index.blade.php` dengan dua
   cabang tabel: role `User`, dan selain `User` (dipakai bersama Super Admin dan APIP).
2. Kolom Status pada cabang `User` (`report/index.blade.php:105-118`) hanya berisi satu badge:
   `Disetujui` (hijau), `Revisi` (merah), selain itu `Menunggu` (biru), dan `Belum Lapor`
   (merah) bila tidak ada baris laporan.
3. `LaporanPengawasController::storeReviu`
   (`app/Http/Controllers/Pengawas/LaporanPengawasController.php:44`) menulis `reviu`, `status`,
   `keterangan`, dan `ReportHistory`. Tidak ada kolom waktu reviu.
4. `LaporanController::update` mengubah `status` menjadi `Dikirim Ulang` tetapi **tidak**
   mengosongkan `reviu` maupun `keterangan`; badge Status menampilkannya sebagai `Menunggu`.

### 7.2 Diharapkan

1. Pada cabang tabel `User`, sel kolom **Status** berisi badge seperti sekarang, ditambah
   tombol kecil **Lihat** di bawahnya bila laporan `hasReviuApip()`.
2. Tombol membuka modal read-only `#reviuModal` berisi hasil reviu, catatan perbaikan, dan
   waktu reviu. Tidak ada perpindahan halaman dan tidak ada request ke server.
3. `storeReviu` mengisi `reviu_at = now()` pada setiap aksi Setuju maupun Minta Perbaikan.
4. Setelah SKPD mengirim ulang, tombol **tetap** ada, dan modal menampilkan peringatan bahwa
   catatan tersebut berasal dari reviu sebelum pengiriman ulang.
5. Laporan yang sudah direviu sebelum migration ikut menampilkan tombol, karena `reviu_at`-nya
   diisi backfill dari `report_histories`. Laporan yang belum pernah direviu — dan laporan yang
   riwayat reviunya sudah terhapus — tidak menampilkan tombol.
6. Cabang tabel non-`User`, halaman detail, halaman edit, dan dashboard tidak berubah.

---

## 8. Rancangan UI

### 8.1 Sel Status pada tabel SKPD — `resources/views/report/index.blade.php`

Tidak ada kolom baru. Tombol disisipkan di dalam `<td>` Status cabang `User` yang sudah ada:

```
No.IKK | ... | Capaian | Status        | Evaluasi TIMDA | Aksi
 1.1.1 | ... |   85    | [Disetujui]   | -              | [Edit][Hapus]
       |     |         | [Lihat]       |                |
 1.1.2 | ... |   90    | [Revisi]      | -              | [Edit][Hapus]
       |     |         | [Lihat]       |                |
 1.1.3 | ... |   -     | [Belum Lapor] | -              | [Buat]
```

Aturan render pada sel Status cabang `User`:

- Tidak ada laporan → badge `Belum Lapor`, tanpa tombol (tidak berubah).
- Ada laporan, `hasReviuApip()` bernilai `false` → hanya badge (tidak berubah).
- Ada laporan, `hasReviuApip()` bernilai `true` → badge + tombol
  `btn btn-sm btn-outline-secondary reviu-trigger` berlabel **Lihat**, dengan
  `data-bs-toggle="modal" data-bs-target="#reviuModal"`.

Atribut data pada tombol, mengikuti pola `report/partials/timda-cell.blade.php`:

| Atribut           | Isi                                                                        |
| ----------------- | -------------------------------------------------------------------------- |
| `data-label`      | `{category_id}.{kode_urusan}.{urutan}` + ` · {periodLabel}` bila triwulanan |
| `data-outcome`    | `{{ $item->ikk_outcome }}`                                                 |
| `data-hasil`      | `{{ $report->reviu }}`                                                     |
| `data-catatan`    | `{{ $report->keterangan }}`                                                |
| `data-reviu-at`   | `{{ $report->reviu_at?->format('d M Y H:i') }}`                            |
| `data-tertinggal` | `{{ $report->reviuTertinggal() ? '1' : '0' }}`                             |

Variabel `$timdaLabel` yang sudah dihitung di blok `@php` tiap baris
(`report/index.blade.php:66`) dipakai ulang untuk `data-label` agar tidak ada perhitungan label
ganda. Namanya diganti menjadi `$rowLabel` pada kedua cabang tabel karena kini dipakai dua
tombol — ini satu-satunya perubahan penamaan, dan `report/partials/timda-cell.blade.php` tetap
menerima parameter `$label` seperti sekarang.

### 8.2 Modal — `#reviuModal`

Dirender **satu kali** di luar `<table>` (berdampingan dengan `#timdaModal` yang sudah ada,
sebelum `@endsection`) dan hanya untuk role `User`:

```blade
@if (Auth::user()->hasRole('User'))
    <div class="modal fade" id="reviuModal" ...>
@endif
```

Isi modal:

```
+--------------------------------------------+
| Hasil Reviu APIP — 1.1.1 · Tahunan     [x] |
| Persentase kepatuhan pelaksanaan UU ...    |
+--------------------------------------------+
| ! Catatan ini berasal dari reviu sebelum   |  <- hanya bila data-tertinggal="1"
|   pengiriman ulang; laporan Anda sedang    |
|   menunggu reviu APIP terbaru.             |
|                                            |
| Hasil Reviu       [Revisi]                 |
| Catatan Perbaikan                          |
|   Data dukung belum dilampirkan            |
| Direviu: 09 Sep 2026 10:12                 |
+--------------------------------------------+
|                                   [Tutup]  |
+--------------------------------------------+
```

- Baris judul memuat nomor IKK (dan periode bila triwulanan). Nama outcome ditempatkan sebagai
  baris kedua pada `modal-header` (`text-muted fs-13`), bukan disatukan ke dalam `<h1>`: teks
  `ikk_outcome` bisa mencapai ±200 karakter, sehingga bila digabung ke judul ia akan memakan
  dua sampai tiga baris dan berdesakan dengan tombol tutup. Teks ditampilkan penuh tanpa dipotong.
- Badge Hasil Reviu: hijau (`bg-success`) untuk `Disetujui`, merah (`bg-danger`) untuk `Revisi`.
- Catatan kosong → teks `Tidak ada catatan dari APIP` (kelas `text-muted`).
- Blok peringatan tertinggal memakai `alert alert-warning`, disembunyikan/ditampilkan lewat
  properti `hidden` oleh handler JS.
- Tidak ada `<form>`, tidak ada tombol Simpan; hanya tombol **Tutup**.

### 8.3 Handler JavaScript

Ditambahkan ke dalam IIFE `@push('scripts')` yang sudah ada di berkas yang sama, bersebelahan
dengan handler `.timda-trigger`:

```js
$(document).on('click', '.reviu-trigger', function () {
    var btn = $(this);
    var hasil = btn.attr('data-hasil');
    var catatan = btn.attr('data-catatan');
    var reviuAt = btn.attr('data-reviu-at');

    $('#reviuModalLabel').text('Hasil Reviu APIP — ' + btn.attr('data-label'));
    $('#reviuOutcome').text(btn.attr('data-outcome') || '');
    $('#reviuHasil')
        .text(hasil)
        .attr('class', 'badge ' + (hasil === 'Disetujui' ? 'bg-success' : 'bg-danger'));
    $('#reviuCatatan')
        .text(catatan || 'Tidak ada catatan dari APIP')
        .toggleClass('text-muted', !catatan);
    $('#reviuWaktu').text(reviuAt ? 'Direviu: ' + reviuAt : '');
    document.getElementById('reviuTertinggal').hidden = btn.attr('data-tertinggal') !== '1';
});
```

- Nilai dibaca dengan `attr()`, bukan `data()`, dengan alasan yang sama seperti komentar yang
  sudah ada pada handler TIMDA: teks yang kebetulan berupa angka atau diawali `{` tidak boleh
  dikonversi jQuery.
- Isi diset dengan `.text()`, bukan `.html()`, sehingga teks catatan tidak pernah dieksekusi
  sebagai HTML. Baris baru dipertahankan lewat `style="white-space: pre-wrap;"` pada elemen
  catatan — pola yang sama dengan modal TIMDA read-only.

### 8.4 Dampak pada DataTables

Tidak ada kolom yang ditambah atau digeser, sehingga konfigurasi di `report/index.blade.php`
tetap sahih tanpa perubahan: `columnDefs.targets: [-1]` masih menunjuk kolom Aksi dan
`order: [[1, "asc"]]` masih menunjuk kolom No. IKK. Filter periode berbasis `data-period` pada
`<tr>` juga tidak terpengaruh.

Efek samping yang diterima: teks tombol ikut menjadi bagian nilai sortir/pencarian kolom Status
(mis. `Disetujui Lihat`). Karena imbuhannya seragam untuk semua baris bertombol, urutan relatif
antar status tidak berubah.

---

## 9. Route dan Controller

- **Tidak ada route baru.** Seluruh data sudah tersedia pada baris `ikk_reports` yang dirender
  `LaporanController::index`, sehingga modal tidak melakukan request apa pun.
- `LaporanController` tidak berubah sama sekali.
- `LaporanPengawasController::storeReviu` — satu baris ditambahkan pada `$report->update([...])`:

```php
'reviu_at' => now(),
```

Tidak ada perubahan lain pada method itu: `reviu`, `status`, `keterangan`, dan pembuatan
`ReportHistory` tetap apa adanya.

---

## 10. Edge Cases

| ID    | Kasus                                                     | Perilaku yang ditetapkan                                                                          |
| ----- | --------------------------------------------------------- | -------------------------------------------------------------------------------------------------- |
| EC-01 | Laporan belum ada ("Belum Lapor")                         | Badge `Belum Lapor`, tanpa tombol.                                                                  |
| EC-02 | Laporan `Dikirim`, belum pernah direviu                   | Badge `Menunggu`, tanpa tombol (`reviu` dan `reviu_at` `NULL`).                                     |
| EC-03 | Laporan `Disetujui` dengan `keterangan` kosong            | Tombol muncul; modal menampilkan badge `Disetujui` dan teks `Tidak ada catatan dari APIP`.           |
| EC-04 | Laporan `Revisi`                                          | Tombol muncul; modal menampilkan badge `Revisi` dan catatan perbaikan.                               |
| EC-05 | SKPD sudah kirim ulang (`Dikirim Ulang`)                  | Tombol tetap muncul; modal menampilkan blok peringatan catatan tertinggal (§8.2).                    |
| EC-06 | APIP mereviu ulang setelah pengiriman ulang               | `reviu`, `keterangan`, dan `reviu_at` diperbarui; blok peringatan hilang karena status berubah.      |
| EC-07 | Laporan direviu **sebelum** migration                     | `reviu_at` diisi backfill dari `report_histories`; tombol langsung muncul dengan waktu reviu lama.   |
| EC-08 | Catatan APIP memuat HTML, kutip, atau baris baru          | Di-escape Blade pada atribut `data-*` dan diisi dengan `.text()`; baris baru tampil `pre-wrap`.      |
| EC-09 | Catatan APIP sangat panjang                               | Sel tabel tidak memuat ringkasan, hanya tombol; teks penuh tampil di badan modal yang dapat digulir. |
| EC-10 | Skema triwulanan                                          | Tiap periode punya baris laporan sendiri, jadi tombol dan isinya berdiri sendiri per periode.        |
| EC-11 | Super Admin menghapus laporan                             | Baris hilang dari tabel; tidak ada penanganan khusus.                                                |
| EC-12 | Super Admin mengisi Evaluasi TIMDA pada laporan yang sama | `updateTimda` tidak menyentuh `reviu`/`keterangan`/`reviu_at`; kedua modal hidup berdampingan.       |
| EC-13 | `report_lock_status = Locked`                             | Membaca hasil reviu tidak terpengaruh penguncian; tombol tetap berfungsi.                            |
| EC-14 | Laporan direviu tetapi riwayatnya sudah terhapus          | Backfill tidak menemukan waktu; `reviu_at` tetap `NULL` dan tombol tidak muncul sampai direviu ulang. |

---

## 11. Kompatibilitas

1. **Data lama:** `reviu_at` nullable tanpa default, jadi seluruh baris `ikk_reports` yang ada
   tetap valid. Laporan yang sudah direviu langsung mendapat waktu reviu dari backfill.
2. **Migration:** additive; satu kolom ditambahkan dan hanya kolom itu yang ditulis backfill.
   Tidak ada `dropColumn`, `change()`, atau perubahan index, dan tidak ada kolom lain yang
   disentuh. Aman dijalankan di environment lain, dan tidak menyentuh migration lama.
3. **`report_histories`:** `createHistory` menyalin `$report->toArray()`, sehingga snapshot yang
   dibuat setelah migrasi ikut memuat `reviu_at`. Snapshot lama tetap terbaca karena
   `report/history.blade.php` tidak mengasumsikan daftar kunci tertentu. Tidak ada perubahan kode
   pada jalur riwayat.
4. **Test yang ada:** `tests/Feature/IkkUploadValidationTest.php` dan
   `tests/Feature/EvaluasiTimdaTest.php` membuat `IkkReport` secara langsung; kolom baru nullable
   sehingga keduanya tidak perlu diubah.
5. **Public API:** tidak ada route yang ditambah, diubah, atau dihapus.
6. **Tampilan role lain:** cabang tabel non-`User`, `pengawas/detail.blade.php`,
   `report/edit.blade.php`, `user/index.blade.php`, dan `/riwayat-penilaian` tidak disentuh.

---

## 12. Acceptance Criteria

- **AC-01** Migration `add_reviu_at_to_ikk_reports_table` menambahkan `reviu_at` sebagai kolom
  timestamp nullable pada `ikk_reports`, dan `php artisan migrate` berjalan bersih di database
  berisi data lama.
- **AC-02** Aksi **Setuju** oleh APIP mengisi `reviu_at` dengan waktu saat itu.
- **AC-03** Aksi **Minta Perbaikan** oleh APIP mengisi `reviu_at` dengan waktu saat itu.
- **AC-04** Reviu ulang memperbarui `reviu_at` ke waktu reviu terbaru.
- **AC-05** Pada `/laporan/ikk` sebagai SKPD, laporan yang sudah direviu menampilkan tombol
  **Lihat** di dalam kolom Status, di bawah badge status.
- **AC-06** Laporan yang belum pernah direviu tidak menampilkan tombol; badge status tetap
  seperti sekarang.
- **AC-15** Setelah migration, laporan yang sudah direviu sebelumnya memiliki `reviu_at` sama
  dengan waktu baris `report_histories` terakhir berstatus `Disetujui`/`Revisi` miliknya, dan
  langsung menampilkan tombol. Laporan yang riwayat reviunya tidak ada tetap `NULL`.
- **AC-07** Modal menampilkan hasil reviu (badge hijau `Disetujui` / merah `Revisi`), catatan
  perbaikan, dan waktu reviu berformat `d M Y H:i`.
- **AC-16** Area judul modal memuat nomor IKK (dan periode bila triwulanan) pada baris pertama
  dan nama outcome IKK selengkapnya pada baris kedua.
- **AC-08** Laporan `Disetujui` tanpa catatan menampilkan teks `Tidak ada catatan dari APIP`.
- **AC-09** Setelah SKPD mengirim ulang, tombol tetap ada dan modal menampilkan blok peringatan
  bahwa catatan berasal dari reviu sebelum pengiriman ulang.
- **AC-10** Setelah APIP mereviu ulang, blok peringatan tidak lagi tampil dan waktu reviu
  menunjukkan reviu terbaru.
- **AC-11** Membuka modal tidak mengubah data apa pun dan tidak menambah baris `report_histories`.
- **AC-12** Tabel Super Admin dan APIP tidak berubah: tidak ada tombol Lihat Reviu pada kolom
  Status, dan tombol Lihat ke halaman detail tetap ada di kolom Aksi.
- **AC-13** Jumlah kolom tabel tidak berubah; sortir default dan filter periode tetap berfungsi
  pada skema tahunan maupun triwulanan.
- **AC-14** `php artisan test` dan `./vendor/bin/pint --test` lulus.

---

## 13. Rencana Pengujian Otomatis

Berkas baru `tests/Feature/ReviuApipTest.php`, memakai helper `userWithRole()` dari
`tests/Pest.php` dan mengikuti gaya `tests/Feature/EvaluasiTimdaTest.php`.

**Batasan lingkungan uji.** Seperti dicatat pada komentar
`tests/Feature/IkkUploadValidationTest.php:8-14`, kolom `ikk_masters.calculation_type`,
`ikk_masters.calculation_meta`, dan `ikk_reports.input_data` dipakai kode tetapi tidak punya
migration, sehingga database uji tidak memilikinya. Akibatnya **render `/laporan/ikk` tidak dapat
diuji otomatis**; verifikasi tampilan tombol dan modal dilakukan manual (§14). Test otomatis
dibatasi pada jalur `storeReviu` dan pada dua method model penentu tampilan.

| #   | Kasus uji                                                                            | AC terkait   |
| --- | ------------------------------------------------------------------------------------ | ------------ |
| 1   | APIP menyetujui laporan → `reviu_at` terisi, `reviu` = `Disetujui`                    | AC-02        |
| 2   | APIP meminta perbaikan → `reviu_at` terisi, `reviu` = `Revisi`, catatan tersimpan     | AC-03        |
| 3   | Reviu kedua memperbarui `reviu_at` ke waktu yang lebih baru                           | AC-04        |
| 4   | `hasReviuApip()` `false` bila `reviu` `NULL`                                          | AC-06        |
| 5   | `hasReviuApip()` `false` bila `reviu` terisi tetapi `reviu_at` `NULL` (riwayat hilang) | AC-06, EC-14 |
| 6   | `hasReviuApip()` `true` bila keduanya terisi                                          | AC-05        |
| 7   | `reviuTertinggal()` `true` untuk laporan `Dikirim Ulang` yang sudah direviu           | AC-09        |
| 8   | `reviuTertinggal()` `false` untuk laporan berstatus `Revisi`/`Disetujui`              | AC-10        |
| 9   | `storeReviu` tidak menyentuh kolom evaluasi TIMDA                                     | EC-12        |

Pembuatan baris laporan uji memakai pola `laporanUntukTimda()` dari `EvaluasiTimdaTest.php`
(helper serupa dibuat lokal di berkas baru agar tidak ada ketergantungan lintas berkas test).

**Backfill tidak diuji otomatis.** `RefreshDatabase` menjalankan migration pada database kosong,
sehingga tidak ada data lama untuk dibackfill. Verifikasinya manual, pada §14 langkah 1a.

---

## 14. Verifikasi End-to-End (Manual)

Prasyarat: satu SKPD dengan pemetaan IKK, satu akun Super Admin, satu akun User SKPD, satu akun
APIP, dan satu laporan IKK yang sudah dikirim.

1. `php artisan migrate` → migration `reviu_at` berjalan tanpa galat pada database berisi data lama.
1a. Periksa hasil backfill:

    ```sql
    SELECT r.id, r.reviu, r.reviu_at,
           (SELECT MAX(rh.created_at) FROM report_histories rh
             WHERE rh.ikk_report_id = r.id AND rh.status IN ('Disetujui','Revisi')) AS riwayat_terakhir
      FROM ikk_reports r WHERE r.reviu IS NOT NULL;
    ```

    `reviu_at` harus sama dengan `riwayat_terakhir` pada tiap baris, dan `NULL` hanya bila
    `riwayat_terakhir` juga `NULL`. Laporan yang `reviu`-nya `NULL` tetap ber-`reviu_at` `NULL`.
2. Login **User SKPD** → `/laporan/ikk`: laporan yang belum direviu menampilkan badge `Menunggu`
   **tanpa** tombol Lihat; baris "Belum Lapor" juga tanpa tombol. Laporan lama yang sudah direviu
   sebelum migration menampilkan tombol Lihat dengan waktu reviu hasil backfill.
3. Login **APIP** → `/laporan/detail/ikk/{id}` → **Minta Perbaikan** dengan catatan
   "Data dukung belum dilampirkan" → notifikasi sukses.
4. Login **User SKPD** → `/laporan/ikk`: badge `Revisi` kini disertai tombol **Lihat**.
5. Klik **Lihat** → modal terbuka: judul memuat nomor IKK (dan periode bila triwulanan) dengan
   nama outcome pada baris di bawahnya, badge merah `Revisi`, catatan sesuai isian APIP, baris
   `Direviu: <tanggal jam>`, tanpa blok peringatan, dan hanya ada tombol Tutup. Uji juga pada
   IKK dengan outcome terpanjang: judul tetap rapi dan tidak menutupi tombol tutup.
6. Tutup modal, klik **Lihat** pada baris IKK lain yang juga sudah direviu → isi modal berganti
   sesuai baris itu (bukan sisa isi baris sebelumnya).
7. Sebagai User SKPD, edit laporan itu dan kirim ulang → badge kembali `Menunggu`, tombol
   **Lihat** tetap ada, dan modal kini menampilkan blok peringatan catatan tertinggal.
8. Buka `/riwayat-penilaian` → tidak ada entri riwayat baru yang berasal dari langkah 5–6.
9. Sebagai APIP, reviu ulang laporan itu dengan aksi **Setuju** tanpa mengisi catatan → sebagai
   SKPD, modal menampilkan badge hijau `Disetujui`, teks `Tidak ada catatan dari APIP`, waktu
   reviu terbaru, dan blok peringatan sudah hilang.
10. Login **Super Admin** → `/laporan/ikk`: kolom Status tetap berisi badge saja; kolom Evaluasi
    TIMDA dan tombol Lihat di kolom Aksi berfungsi seperti sebelumnya.
11. Login **APIP** → `/laporan/ikk`: kolom Status tetap berisi badge saja; tidak ada kolom atau
    tombol baru.
12. Sebagai Super Admin, isi Evaluasi TIMDA pada laporan yang sama → sebagai SKPD, kedua tombol
    (Lihat reviu pada kolom Status dan Lihat pada kolom Evaluasi TIMDA) membuka modal
    masing-masing dengan isi yang benar.
13. Pada skema triwulanan (`report_scheme_{year} = quarterly`), reviu TW1 dan Tahunan dengan
    catatan berbeda → tombol pada tiap baris menampilkan catatan periodenya sendiri; filter
    periode dan sortir tabel tetap berfungsi.
14. Catatan APIP yang memuat `<b>tebal</b>` dan baris baru → tampil apa adanya sebagai teks (tag
    tidak dieksekusi), baris baru dipertahankan.
15. `php artisan test` dan `./vendor/bin/pint --test` lulus.

---

## 15. Risiko dan Trade-off

| ID   | Risiko / trade-off                                                                                                                                                          | Mitigasi                                                                                                                                                          |
| ---- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| R-01 | Backfill menulis massal ke `ikk_reports` saat migration, dan waktunya berasal dari `report_histories.created_at` — bukan catatan waktu reviu yang sesungguhnya bila riwayat pernah disunting.  | Hanya kolom `reviu_at` yang ditulis dan hanya pada baris ber-`reviu`; `report_histories` adalah satu-satunya jejak waktu reviu yang tersedia. Hasilnya diperiksa dengan kueri §14 langkah 1a. |
| R-01b | Laporan yang riwayat reviunya sudah terhapus (mis. lewat `LaporanController::destroy` pada laporan lain, atau pembersihan manual) tetap tidak menampilkan tombol.               | Catatan lama tetap terbaca lewat halaman edit laporan dan dashboard user yang tidak diubah (§3 poin 2); tombol muncul begitu APIP mereviu ulang.                      |
| R-02 | Catatan reviu tetap ditampilkan setelah SKPD kirim ulang, berpotensi dibaca sebagai penilaian atas berkas terbaru.                                                             | Blok peringatan `alert-warning` pada modal (§8.2), aktif tepat saat `status = 'Dikirim Ulang'`.                                                                      |
| R-03 | `reviuTertinggal()` bergantung pada nilai literal status `'Dikirim Ulang'`; bila enum status berubah, penanda diam-diam berhenti bekerja.                                      | Nilai itu sudah dipakai literal di `LaporanController::update`. Ditutup oleh test #7/#8 (§13) yang gagal bila status berganti nama.                                  |
| R-04 | Teks tombol ikut terindeks pencarian dan sortir DataTables pada kolom Status.                                                                                                 | Imbuhan seragam untuk semua baris bertombol; urutan relatif antar status tidak berubah. Alternatifnya (kolom baru) justru menggeser indeks kolom.                     |
| R-05 | Bertambahnya tombol pada kolom Status membuat baris tabel lebih tinggi di layar kecil.                                                                                         | Tombol memakai `btn-sm` dan diletakkan di baris kedua sel; tabel sudah berada di `table-responsive`.                                                                 |
| R-06 | Tampilan tombol/modal tidak tercakup test otomatis karena keterbatasan skema database uji.                                                                                     | Diuji manual pada §14 langkah 2–9; logika penentu tampilannya dipindahkan ke method model yang diuji otomatis (test #4–#8).                                          |
| R-07 | Modal tunggal yang diisi lewat `data-*` bergantung pada jQuery dan escaping atribut yang benar untuk teks panjang atau berkutip.                                               | Memakai Blade `{{ }}` pada atribut (otomatis di-escape) dan `.text()` untuk mengisi, bukan `.html()` — pola yang sama dengan modal TIMDA yang sudah berjalan.        |
| R-08 | Dua kanal keterangan berdampingan (catatan APIP dan catatan TIMDA) berpotensi membingungkan SKPD.                                                                              | Judul modal menyebut sumbernya secara eksplisit: "Hasil Reviu APIP" versus "Evaluasi TIMDA".                                                                         |

---

## 16. Daftar File yang Terpengaruh

| File                                                                         | Jenis | Perubahan                                                                                                     |
| ---------------------------------------------------------------------------- | ----- | ------------------------------------------------------------------------------------------------------------- |
| `database/migrations/2026_09_10_000001_add_reviu_at_to_ikk_reports_table.php` | Baru  | Kolom `reviu_at` nullable pada `ikk_reports` + backfill dari `report_histories`                                |
| `app/Models/IkkReport.php`                                                   | Ubah  | Cast `reviu_at` + method `hasReviuApip()` dan `reviuTertinggal()`                                              |
| `app/Http/Controllers/Pengawas/LaporanPengawasController.php`                | Ubah  | `storeReviu` mengisi `reviu_at = now()`                                                                        |
| `resources/views/report/index.blade.php`                                     | Ubah  | Tombol Lihat pada sel Status cabang User, modal `#reviuModal`, handler JS, rename `$timdaLabel` → `$rowLabel`  |
| `tests/Feature/ReviuApipTest.php`                                            | Baru  | 9 kasus uji §13                                                                                                |
| `docs/specs/lihat-reviu-apip-ikk.md`                                         | Baru  | Dokumen ini                                                                                                    |

Tidak ada perubahan pada `LaporanController`, `routes/web.php`,
`report/partials/timda-cell.blade.php`, `pengawas/detail.blade.php`, `report/edit.blade.php`,
`user/index.blade.php`, modul SPM/LKPJ, konfigurasi, maupun dependency.

Catatan dokumentasi: `CLAUDE.md` tidak perlu diubah — fitur ini tidak menambah route, tidak
mengubah status machine, dan tidak menyentuh aturan penguncian laporan.
