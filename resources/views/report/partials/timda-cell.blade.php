@php
    $timdaRingkas = $report && $report->hasEvaluasiTimda()
        ? Str::limit($report->hasil_evaluasi_timda ?: $report->catatan_evaluasi_timda, 80)
        : null;
@endphp
<td>
    @if (!$report || (!$canEdit && !$timdaRingkas))
        -
    @else
        @if ($timdaRingkas)
            <div class="mb-1">{{ $timdaRingkas }}</div>
        @endif
        <button type="button"
            class="btn btn-sm {{ $timdaRingkas ? 'btn-outline-primary' : 'btn-primary' }} timda-trigger"
            data-bs-toggle="modal" data-bs-target="#timdaModal"
            data-report-id="{{ $report->id }}"
            data-label="{{ $label }}"
            data-hasil="{{ $report->hasil_evaluasi_timda }}"
            data-catatan="{{ $report->catatan_evaluasi_timda }}"
            data-updated="{{ $report->evaluasi_timda_updated_at?->format('d M Y H:i') }}">
            {{ $canEdit ? ($timdaRingkas ? 'Lihat/Edit' : 'Isi') : 'Lihat' }}
        </button>
    @endif
</td>
