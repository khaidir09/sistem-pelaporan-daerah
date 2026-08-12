# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Sistem Pelaporan Daerah** — A regional government (Pemda) web application for Indonesian agencies (SKPD) to submit and manage IKK (Indikator Kinerja Kunci / Key Performance Indicators) reports. APIP (internal auditors) review and validate submissions.

Three user roles: **Super Admin** (full access), **User** (SKPD staff submitting reports), **APIP** (auditor reviewing reports).

## Commands

```bash
# Install dependencies
composer install && npm install

# Setup
php artisan key:generate
php artisan migrate
php artisan db:seed

# Development (runs server + queue + Vite concurrently)
composer run dev

# Or individually:
php artisan serve
php artisan queue:listen --tries=1
npm run dev

# Production build
npm run build

# Tests
php artisan test

# Code style
./vendor/bin/pint
```

## Architecture

**Stack:** Laravel 12, Blade + Alpine.js + Tailwind CSS, Vite, MySQL. No API routes — purely server-rendered web app.

**Key packages:** `spatie/laravel-permission` (roles/permissions), `barryvdh/laravel-dompdf` (PDF export), `intervention/image` (photo uploads).

### Controller Namespaces

- `App\Http\Controllers\` — top-level (Dashboard, Admin, Profile)
- `App\Http\Controllers\Backend\` — admin CRUD for master data and reports
- `App\Http\Controllers\Pengawas\` — APIP review controllers
- `App\Http\Controllers\Auth\` — Breeze auth

### Core Domain Models

| Model           | Table              | Purpose                                               |
| --------------- | ------------------ | ----------------------------------------------------- |
| `IkkMaster`     | `ikk_masters`      | IKK indicator definitions with calculation type       |
| `IkkReport`     | `ikk_reports`      | SKPD submissions against an IKK indicator             |
| `ReportHistory` | `report_histories` | Full audit trail with JSON snapshot per status change |
| `Agency`        | `agencies`         | Government agencies (SKPD)                            |
| `Matter`        | `matters`          | Government affairs/urusan                             |
| `SystemSetting` | `system_settings`  | Key-value config (e.g., report lock toggle)           |

### Report Lifecycle

IKK reports follow a status machine: `Dikirim` → (`Revisi` | `Disetujui`) → `Dikirim Ulang`

- Status changes are set by APIP via `LaporanPengawasController`
- Every change creates a `ReportHistory` record with `data_snapshot` (JSON of full report state)

### IKK Calculation Types

`IkkMaster.calculation_type` has four modes:

- `formula` — percentage: `(pembilang / penyebut) * 100`
- `deviasi` — deviation: `(pembilang / penyebut - 1) * 100`
- `checklist` — counts "Yes" from a JSON question set in `calculation_meta`
- `direct_input` — raw value entered by user

### Report Locking

Every report create/update/delete checks `SystemSetting` for `report_lock_status` (`Locked`/`Unlocked`). Admins toggle this at `/setting/system`.

### Dashboard Branching

`DashboardController::dashboard()` checks the authenticated user's role and renders one of three views: `admin.index`, `user.index`, or `pengawas.index`.

### File Uploads

Report PDFs → `public/upload/laporan/` with naming: `{category_id}.{kode_urusan}.{urutan}_{agency_slug}_{year}.{ext}`
User photos → `public/upload/user_images/`

Size/type limits for data dukung come from `config/upload.php` — use `config('upload.rules.required')` / `config('upload.rules.optional')` in validation and `config('upload.max_size_mb')` / `data-max-kb="{{ config('upload.max_size_kb') }}"` in Blade. Never hardcode the limit again.

### Flash Notification Pattern

Controllers pass notifications as:

```php
$notification = ['message' => '...', 'alert-type' => 'success|error'];
return redirect()->back()->with($notification);
```

## IMPORTANT

- Gunakan package manager yang sudah dipakai proyek.
- Jangan mengganti framework atau dependency utama tanpa persetujuan.
- Jangan melakukan upgrade dependency massal sebagai bagian dari tugas lain.

### Architecture Rules

Sebelum menambahkan implementasi baru:

1. Cari implementasi serupa dalam codebase.
2. Jelaskan pola yang ditemukan.
3. Gunakan kembali abstraction yang ada jika sesuai.
4. Jangan membuat duplicate utility atau duplicate service.

### Coding Conventions

- Ikuti style kode yang sudah digunakan pada file di area yang sedang dikerjakan
- Pertahankan public API yang sudah ada kecuali perubahan breaking memang diminta
- Hindari any, suppress error, empty catch, dan hardcoded configuration.
- Jangan menambahkan komentar yang hanya mengulang isi kode.
- Beri komentar hanya untuk keputusan atau perilaku yang tidak mudah dipahami.
- Jangan melakukan refactor di luar ruang lingkup tugas.

### Database Rules

- Jangan menghapus tabel, kolom, atau data.
- Jangan menjalankan destructive migration tanpa persetujuan.
- Migration harus backward-compatible jika memungkinkan.
- Jangan mengubah migration lama yang sudah pernah digunakan di environment lain.
- Tambahkan migration baru untuk perubahan schema.

### Workflow for Non-Trivial Tasks

Untuk tugas yang memengaruhi beberapa file atau mengubah perilaku aplikasi:

1. Pelajari implementasi yang relevan.
2. Jelaskan current flow.
3. Identifikasi file yang kemungkinan berubah.
4. Tulis implementation plan.
5. Tunggu sampai plan disetujui sebelum mengubah kode.
6. Implementasikan perubahan secara bertahap.
7. Jalankan test dan pemeriksaan terkait.
8. Tinjau git diff.
9. Laporkan: file yang berubah, keputusan teknis, test yang dijalankan, risiko atau pekerjaan lanjutan.

### Definition of Done

Sebuah tugas belum selesai sampai:

- kebutuhan dan acceptance criteria terpenuhi;
- implementasi mengikuti arsitektur yang ada;
- tidak ada perubahan di luar scope;
- test terkait lulus;
- lint dan type check lulus;
- build lulus jika relevan;
- tidak ada credential atau debug code tertinggal;
- git diff sudah diperiksa;
- dokumentasi diperbarui jika perilaku publik berubah.
