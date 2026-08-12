<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\LkpjDocument;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LkpjController extends Controller
{
    private const DISK = 'local';
    private const DIRECTORY = 'lkpj';

    /**
     * Dua slot dokumen per SKPD per tahun, dipetakan ke kolom dan awalan nama berkasnya.
     */
    private const SLOTS = [
        'lkpj' => ['column' => 'file_lkpj', 'prefix' => 'lkpj', 'label' => 'Dokumen LKPJ'],
        'rekomendasi' => ['column' => 'file_rekomendasi', 'prefix' => 'rekomendasi-lkpj', 'label' => 'Rekomendasi DPRD atas LKPJ'],
    ];

    public function index()
    {
        $user = Auth::user();
        $year = (int) session('selected_year', date('Y'));

        $document = LkpjDocument::where('agency_id', $user->agency_id)
            ->where('year', $year)
            ->first();

        return view('lkpj.index', compact('document', 'year'));
    }

    public function store(Request $request)
    {
        if ($notification = $this->lockNotification()) {
            return redirect()->back()->with($notification);
        }

        $user = Auth::user();
        $year = (int) session('selected_year', date('Y'));

        if ($notification = $this->inactiveYearNotification($year)) {
            return redirect()->back()->with($notification);
        }

        $request->validate([
            'jenis' => 'required|in:' . implode(',', array_keys(self::SLOTS)),
            'file'  => config('upload.rules.required'),
        ]);

        $slot = self::SLOTS[$request->jenis];

        $document = LkpjDocument::firstOrCreate(
            ['agency_id' => $user->agency_id, 'year' => $year],
            ['uploaded_by' => $user->id]
        );

        $file = $request->file('file');
        $path = $file->storeAs(
            self::DIRECTORY,
            $slot['prefix'] . '_' . Str::slug($user->agency->name) . '_' . $year . '.' . $file->getClientOriginalExtension(),
            self::DISK
        );

        $previous = $document->{$slot['column']};
        if ($previous && $previous !== $path) {
            Storage::disk(self::DISK)->delete($previous);
        }

        $document->update([
            $slot['column'] => $path,
            'uploaded_by'   => $user->id,
        ]);

        $notification = ['message' => $slot['label'] . ' berhasil diunggah', 'alert-type' => 'success'];
        return redirect()->route('lkpj.index')->with($notification);
    }

    public function destroyFile($id, $jenis)
    {
        if ($notification = $this->lockNotification()) {
            return redirect()->back()->with($notification);
        }

        abort_unless(isset(self::SLOTS[$jenis]), 404);

        $document = LkpjDocument::findOrFail($id);
        abort_if((int) $document->agency_id !== (int) Auth::user()->agency_id, 403);

        $slot = self::SLOTS[$jenis];
        $path = $document->{$slot['column']};

        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }

        $document->update([$slot['column'] => null]);

        $notification = ['message' => $slot['label'] . ' berhasil dihapus', 'alert-type' => 'success'];
        return redirect()->back()->with($notification);
    }

    public function rekap()
    {
        $year = (int) session('selected_year', date('Y'));

        $agencies = Agency::with(['lkpjDocuments' => fn($q) => $q->where('year', $year)])
            ->orderBy('name')
            ->get();

        return view('lkpj.rekap', compact('agencies', 'year'));
    }

    public function downloadFile($id, $jenis)
    {
        abort_unless(isset(self::SLOTS[$jenis]), 404);

        $document = LkpjDocument::with('agency')->findOrFail($id);

        $user = Auth::user();
        abort_unless(
            $user->hasRole('Super Admin') || (int) $document->agency_id === (int) $user->agency_id,
            403
        );

        $slot = self::SLOTS[$jenis];
        $path = $document->{$slot['column']};

        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404);

        $downloadName = $slot['label'] . ' ' . $document->year . ' - ' . $document->agency->name . '.pdf';

        return Storage::disk(self::DISK)->download($path, $downloadName);
    }

    private function lockNotification(): ?array
    {
        $setting = SystemSetting::where('key', 'lkpj_lock_status')->first();

        if ($setting && $setting->value == 'Locked') {
            return ['message' => 'Akses LKPJ sedang dikunci', 'alert-type' => 'error'];
        }

        return null;
    }

    private function inactiveYearNotification(int $year): ?array
    {
        $setting = SystemSetting::where('key', 'active_years')->first();
        $activeYears = $setting ? (json_decode($setting->value, true) ?? []) : [];

        if (!empty($activeYears) && !in_array($year, $activeYears)) {
            return ['message' => 'Pengisian laporan untuk tahun ' . $year . ' tidak dibuka', 'alert-type' => 'error'];
        }

        return null;
    }
}
