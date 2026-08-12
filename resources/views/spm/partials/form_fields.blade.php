<div class="form-group col-md-4">
    <label for="target" class="form-label">Target <span class="text-danger">*</span></label>
    <input type="number" step="any" min="0" class="form-control" name="target" id="target"
           placeholder="Jika ribuan, masukkan angka tanpa tanda pemisah titik"
           value="{{ old('target', $report->target ?? '') }}">
    @error('target')
        <p class="text-danger">{{ $message }}</p>
    @enderror
</div>

<div class="form-group col-md-4">
    <label for="capaian" class="form-label">Capaian <span class="text-danger">*</span></label>
    <input type="number" step="any" min="0" class="form-control" name="capaian" id="capaian"
           placeholder="Jika ribuan, masukkan angka tanpa tanda pemisah titik"
           value="{{ old('capaian', $report->capaian ?? '') }}">
    @error('capaian')
        <p class="text-danger">{{ $message }}</p>
    @enderror
</div>

<div class="form-group col-md-4">
    <label for="persentase" class="form-label">Persentase (%)</label>
    <input type="number" step="any" class="form-control" name="persentase" id="persentase"
           value="{{ old('persentase', $report->persentase ?? '') }}">
    <small class="text-muted">Terisi otomatis dari target dan capaian, tetapi masih dapat diubah manual.</small>
    @error('persentase')
        <p class="text-danger">{{ $message }}</p>
    @enderror
</div>

<div class="form-group col-md-12">
    <label for="file" class="form-label">
        Data Dukung (PDF, maks {{ config('upload.max_size_mb') }} MB) @if (!$report)<span class="text-danger">*</span>@endif
    </label>
    <input class="form-control" type="file" name="file" id="file" accept="application/pdf"
           data-max-kb="{{ config('upload.max_size_kb') }}">
    @if ($report && $report->file)
        <small class="text-muted">
            Berkas saat ini:
            <a href="{{ route('spm.file.download', $report->id) }}">unduh</a>.
            Biarkan kosong bila tidak ingin mengganti.
        </small>
    @endif
    @error('file')
        <p class="text-danger">{{ $message }}</p>
    @enderror
</div>
