<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\LkpjDocument;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LkpjController extends Controller
{
    private const DISK = 'local';
    private const DIRECTORY = 'lkpj';

    /**
     * Dua slot dokumen tingkat Pemda per tahun, dipetakan ke kolom dan awalan nama berkasnya.
     */
    private const SLOTS = [
        'lkpj' => ['column' => 'file_lkpj', 'prefix' => 'lkpj', 'label' => 'Dokumen LKPJ'],
        'rekomendasi' => ['column' => 'file_rekomendasi', 'prefix' => 'rekomendasi-lkpj', 'label' => 'Rekomendasi DPRD atas LKPJ'],
    ];

    public function index()
    {
        $year = (int) session('selected_year', date('Y'));
        $isAdmin = Auth::user()->hasRole('Super Admin');
        $published = $this->isPublished($year);

        // Tahun yang belum diterbitkan tampil kepada role lain persis seperti tahun yang
        // memang belum terisi, sehingga keberadaan dokumen yang disembunyikan tidak bocor.
        $document = ($isAdmin || $published)
            ? LkpjDocument::where('year', $year)->first()
            : null;

        return view('lkpj.index', [
            'slots' => self::SLOTS,
            'document' => $document,
            'year' => $year,
            'isAdmin' => $isAdmin,
            'published' => $published,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'jenis' => 'required|in:' . implode(',', array_keys(self::SLOTS)),
            'file'  => config('upload.rules.required'),
        ]);

        $year = (int) session('selected_year', date('Y'));
        $slot = self::SLOTS[$request->jenis];

        $document = LkpjDocument::firstOrCreate(
            ['year' => $year],
            ['uploaded_by' => Auth::id()]
        );

        $file = $request->file('file');
        $path = $file->storeAs(
            self::DIRECTORY,
            $this->fileName($slot['prefix'], $year, $file->getClientOriginalExtension()),
            self::DISK
        );

        $previous = $document->{$slot['column']};
        if ($previous && $previous !== $path) {
            Storage::disk(self::DISK)->delete($previous);
        }

        $document->update([
            $slot['column'] => $path,
            'uploaded_by'   => Auth::id(),
        ]);

        $notification = ['message' => $slot['label'] . ' berhasil diunggah', 'alert-type' => 'success'];
        return redirect()->route('lkpj.index')->with($notification);
    }

    public function destroyFile($id, $jenis)
    {
        $this->authorizeAdmin();

        abort_unless(isset(self::SLOTS[$jenis]), 404);

        $document = LkpjDocument::findOrFail($id);
        $slot = self::SLOTS[$jenis];
        $path = $document->{$slot['column']};

        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }

        $document->update([$slot['column'] => null]);

        $notification = ['message' => $slot['label'] . ' berhasil dihapus', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }

    public function downloadFile($id, $jenis)
    {
        abort_unless(isset(self::SLOTS[$jenis]), 404);

        $document = LkpjDocument::findOrFail($id);

        abort_unless(
            Auth::user()->hasRole('Super Admin') || $this->isPublished((int) $document->year),
            403
        );

        $slot = self::SLOTS[$jenis];
        $path = $document->{$slot['column']};

        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->download($path, $slot['label'] . ' ' . $document->year . '.pdf');
    }

    public function updatePublication(Request $request)
    {
        $this->authorizeAdmin();

        $availableYears = $this->availableYears();

        $request->validate([
            // Bila daftar tahun belum dikonfigurasi, hanya batas min/max yang berlaku.
            'year'   => array_merge(
                ['required', 'integer', 'min:2020', 'max:2100'],
                $availableYears ? [Rule::in($availableYears)] : []
            ),
            'status' => 'required|in:Terbit,Sembunyi',
        ]);

        SystemSetting::updateOrCreate(
            ['key' => 'lkpj_publish_' . (int) $request->year],
            ['value' => $request->status]
        );

        $notification = [
            'message' => 'Status publikasi LKPJ tahun ' . (int) $request->year . ' berhasil diperbarui',
            'alert-type' => 'success',
        ];
        return redirect()->back()->with($notification);
    }

    private function fileName(string $prefix, int $year, string $extension): string
    {
        return $prefix . '_' . $year . '.' . $extension;
    }

    private function isPublished(int $year): bool
    {
        $setting = SystemSetting::where('key', 'lkpj_publish_' . $year)->first();

        return $setting && $setting->value === 'Terbit';
    }

    private function availableYears(): array
    {
        $setting = SystemSetting::where('key', 'available_years')->first();

        return $setting ? (json_decode($setting->value, true) ?? []) : [];
    }

    /**
     * Guard kedua di samping middleware role pada route: aksi tulis LKPJ tidak punya
     * pembatas lain seperti kepemilikan SKPD, sehingga salah menempatkan satu baris route
     * saja sudah cukup untuk membuka akses tulis ke seluruh pengguna.
     */
    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()->hasRole('Super Admin'), 403);
    }
}
