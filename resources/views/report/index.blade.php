@extends('admin.admin_master')
@section('admin')

<div class="content">

    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Laporan IKK {{ $year }}</h4>
            </div>
            @if (Auth::user()->hasRole('User'))
                <div class="text-end">
                    <span class="badge badge-outline-primary fs-12">{{ Auth::user()->agency->name }}</span>
                </div>
            @endif
        </div>

        @if ($scheme === 'quarterly')
            <div class="mb-3 d-flex align-items-center gap-2 flex-wrap">
                <span class="fw-semibold">Filter periode:</span>
                <button class="btn btn-sm btn-primary period-filter active" data-period="all">Semua</button>
                @foreach (['TW1','TW2','TW3','TW4','annual'] as $p)
                    <button class="btn btn-sm btn-outline-primary period-filter" data-period="{{ $p }}">
                        {{ $p === 'annual' ? 'Tahunan' : $p }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            @if (Auth::user()->hasRole('User'))
                                <table id="datatable" class="table table-bordered table-striped dt-responsive table-responsive">
                                    <thead>
                                        <tr>
                                            <th>Urusan</th>
                                            <th class="text-center">No. IKK</th>
                                            <th>Outcome</th>
                                            <th>Rumus</th>
                                            @if ($scheme === 'quarterly')
                                                <th class="text-center">Periode</th>
                                            @endif
                                            <th>Capaian</th>
                                            <th>Status</th>
                                            <th>Evaluasi TIMDA</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($ikkMaster as $item)
                                        @php
                                            $reports = $item->ikkReports->keyBy('period');
                                            $periodsToShow = $scheme === 'quarterly'
                                                ? ['TW1','TW2','TW3','TW4','annual']
                                                : ['annual'];
                                        @endphp
                                        @foreach ($periodsToShow as $period)
                                            @php
                                                $report = $reports->get($period);
                                                $periodLabel = $period === 'annual' ? 'Tahunan' : $period;
                                                $rowLabel = $item->matter->category_id . '.' . $item->matter->kode_urusan . '.' . $item->urutan
                                                    . ($scheme === 'quarterly' ? ' · ' . $periodLabel : '');
                                            @endphp
                                            <tr data-period="{{ $period }}">
                                                <td>{{ $item->matter->name }}</td>
                                                <td class="text-center">{{ $item->matter->category_id }}.{{ $item->matter->kode_urusan }}.{{ $item->urutan }}</td>
                                                <td>{{ $item->ikk_outcome }}</td>
                                                <td>
                                                    @if ($item->calculation_type === 'formula')
                                                        {{ $item->definisi_pembilang }} = <strong>{{ $report->nilai_pembilang ?? '-' }}</strong><br>
                                                        {{ $item->definisi_penyebut }} = <strong>{{ $report->nilai_penyebut ?? '-' }}</strong>
                                                    @elseif ($item->calculation_type === 'checklist')
                                                        @php
                                                            $calcMeta = $item->calculation_meta;
                                                            if (is_string($calcMeta)) { $calcMeta = json_decode($calcMeta, true); }
                                                        @endphp
                                                        <ol>
                                                            @if (isset($calcMeta['questions']))
                                                                @foreach ($calcMeta['questions'] as $idx => $rumus)
                                                                    <li class="mb-2">
                                                                        {{ $rumus['q'] ?? '' }} = <strong>
                                                                            @php
                                                                                $answers = $report ? (json_decode($report->input_data, true) ?? []) : [];
                                                                                echo isset($answers[$idx]) && $answers[$idx] == 1 ? 'Ya' : 'Tidak';
                                                                            @endphp
                                                                        </strong>
                                                                    </li>
                                                                @endforeach
                                                            @endif
                                                        </ol>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                @if ($scheme === 'quarterly')
                                                    <td class="text-center">
                                                        <span class="badge {{ $period === 'annual' ? 'bg-dark' : 'bg-secondary' }}">{{ $periodLabel }}</span>
                                                    </td>
                                                @endif
                                                <td>{{ $report->capaian ?? '-' }}</td>
                                                <td>
                                                    @if ($report)
                                                        @if ($report->status === 'Disetujui')
                                                            <span class="badge bg-success">Disetujui</span>
                                                        @elseif ($report->status === 'Revisi')
                                                            <span class="badge bg-danger">Revisi</span>
                                                        @else
                                                            <span class="badge bg-info">Menunggu</span>
                                                        @endif
                                                        @if ($report->hasReviuApip())
                                                            <div class="mt-1">
                                                                <button type="button" class="btn btn-sm btn-outline-secondary reviu-trigger"
                                                                    data-bs-toggle="modal" data-bs-target="#reviuModal"
                                                                    data-label="{{ $rowLabel }}"
                                                                    data-outcome="{{ $item->ikk_outcome }}"
                                                                    data-hasil="{{ $report->reviu }}"
                                                                    data-catatan="{{ $report->keterangan }}"
                                                                    data-reviu-at="{{ $report->reviu_at->format('d M Y H:i') }}"
                                                                    data-tertinggal="{{ $report->reviuTertinggal() ? '1' : '0' }}">
                                                                    Lihat
                                                                </button>
                                                            </div>
                                                        @endif
                                                    @else
                                                        <span class="badge bg-danger">Belum Lapor</span>
                                                    @endif
                                                </td>
                                                @include('report.partials.timda-cell', ['report' => $report, 'label' => $rowLabel, 'canEdit' => false])
                                                <td>
                                                    @if (!$report)
                                                        @php $createUrl = route('laporan.create', $item->id) . ($scheme === 'quarterly' ? '?period=' . $period : ''); @endphp
                                                        <a href="{{ $createUrl }}" class="btn btn-primary btn-sm">Buat</a>
                                                    @else
                                                        <div class="d-flex gap-1">
                                                            <a href="{{ route('laporan.edit', $report->id) }}" class="btn btn-dark btn-sm">Edit</a>
                                                            <a href="{{ route('laporan.destroy', $report->id) }}" class="btn btn-danger btn-sm" id="delete">Hapus</a>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                    </tbody>
                                </table>
                            @else
                                <table id="datatable" class="table table-bordered table-striped dt-responsive table-responsive">
                                    <thead>
                                        <tr>
                                            <th class="text-center">No. IKK</th>
                                            <th>Urusan</th>
                                            <th>Outcome</th>
                                            <th>Rumus</th>
                                            @if ($scheme === 'quarterly')
                                                <th class="text-center">Periode</th>
                                            @endif
                                            <th>Capaian</th>
                                            <th>Status</th>
                                            @if (Auth::user()->hasRole('Super Admin'))
                                                <th>Evaluasi TIMDA</th>
                                            @endif
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($ikkMaster as $item)
                                        @php
                                            $reports = $item->ikkReports->keyBy('period');
                                            $periodsToShow = $scheme === 'quarterly'
                                                ? ['TW1','TW2','TW3','TW4','annual']
                                                : ['annual'];
                                        @endphp
                                        @foreach ($periodsToShow as $period)
                                            @php
                                                $report = $reports->get($period);
                                                $periodLabel = $period === 'annual' ? 'Tahunan' : $period;
                                                $rowLabel = $item->matter->category_id . '.' . $item->matter->kode_urusan . '.' . $item->urutan
                                                    . ($scheme === 'quarterly' ? ' · ' . $periodLabel : '');
                                            @endphp
                                            <tr data-period="{{ $period }}">
                                                <td class="text-center">{{ $item->matter->category_id }}.{{ $item->matter->kode_urusan }}.{{ $item->urutan }}</td>
                                                <td>{{ $item->matter->name }}</td>
                                                <td>{{ $item->ikk_outcome }}</td>
                                                <td>
                                                    @if ($item->calculation_type === 'formula')
                                                        {{ $item->definisi_pembilang }}<br>{{ $item->definisi_penyebut }}
                                                    @elseif ($item->calculation_type === 'checklist')
                                                        @php
                                                            $calcMeta = $item->calculation_meta;
                                                            if (is_string($calcMeta)) { $calcMeta = json_decode($calcMeta, true); }
                                                        @endphp
                                                        <ol>
                                                            @if (isset($calcMeta['questions']))
                                                                @foreach ($calcMeta['questions'] as $rumus)
                                                                    <li class="mb-2">{{ $rumus['q'] ?? '' }}</li>
                                                                @endforeach
                                                            @endif
                                                        </ol>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                @if ($scheme === 'quarterly')
                                                    <td class="text-center">
                                                        <span class="badge {{ $period === 'annual' ? 'bg-dark' : 'bg-secondary' }}">{{ $periodLabel }}</span>
                                                    </td>
                                                @endif
                                                <td>{{ $report->capaian ?? '-' }}</td>
                                                <td>
                                                    @if ($report)
                                                        @if ($report->status === 'Disetujui')
                                                            <span class="badge bg-success">Disetujui</span>
                                                        @elseif ($report->status === 'Revisi')
                                                            <span class="badge bg-danger">Revisi</span>
                                                        @else
                                                            <span class="badge bg-info">Menunggu</span>
                                                        @endif
                                                    @else
                                                        <span class="badge bg-danger">Belum Lapor</span>
                                                    @endif
                                                </td>
                                                @if (Auth::user()->hasRole('Super Admin'))
                                                    @include('report.partials.timda-cell', ['report' => $report, 'label' => $rowLabel, 'canEdit' => true])
                                                @endif
                                                <td>
                                                    @if ($report)
                                                        <div class="d-flex gap-1">
                                                            <a href="{{ route('laporan-pengawas.show', $report->id) }}" class="btn btn-success btn-sm">Lihat</a>
                                                            @if (Auth::user()->hasRole('Super Admin'))
                                                                <a href="{{ route('laporan.destroy', $report->id) }}" class="btn btn-danger btn-sm" id="delete">Hapus</a>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <button class="btn btn-success btn-sm" disabled>Lihat</button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

@if (Auth::user()->hasRole('Super Admin') || Auth::user()->hasRole('User'))
    <div class="modal fade" id="timdaModal" tabindex="-1" aria-labelledby="timdaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="timdaModalLabel">Evaluasi TIMDA</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                @if (Auth::user()->hasRole('Super Admin'))
                    <form id="timdaForm" action="" method="post">
                        @csrf
                        <div class="modal-body">
                            <div class="form-group mb-3">
                                <label for="timdaHasil" class="form-label">Hasil Evaluasi TIMDA</label>
                                <textarea name="hasil_evaluasi_timda" id="timdaHasil" class="form-control" rows="4" maxlength="5000"></textarea>
                            </div>
                            <div class="form-group mb-3">
                                <label for="timdaCatatan" class="form-label">Catatan Hasil Evaluasi TIMDA</label>
                                <textarea name="catatan_evaluasi_timda" id="timdaCatatan" class="form-control" rows="6" maxlength="5000" placeholder="Keterangan kekurangan pada data dukung"></textarea>
                            </div>
                            <small class="text-muted" id="timdaUpdated"></small>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                @else
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Hasil Evaluasi TIMDA</label>
                            <div id="timdaHasil" style="white-space: pre-wrap;"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Catatan Hasil Evaluasi TIMDA</label>
                            <div id="timdaCatatan" style="white-space: pre-wrap;"></div>
                        </div>
                        <small class="text-muted" id="timdaUpdated"></small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif

@if (Auth::user()->hasRole('User'))
    <div class="modal fade" id="reviuModal" tabindex="-1" aria-labelledby="reviuModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="pe-3">
                        <h1 class="modal-title fs-5" id="reviuModalLabel">Hasil Reviu APIP</h1>
                        <div class="text-muted fs-13 mt-1" id="reviuOutcome"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning" id="reviuTertinggal" hidden>
                        Catatan ini berasal dari reviu sebelum pengiriman ulang; laporan Anda sedang menunggu reviu APIP terbaru.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold d-block">Hasil Reviu</label>
                        <span class="badge" id="reviuHasil"></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catatan Perbaikan</label>
                        <div id="reviuCatatan" style="white-space: pre-wrap;"></div>
                    </div>
                    <small class="text-muted" id="reviuWaktu"></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endif

@endsection

@push('scripts')
<script>
(function () {
    var selectedPeriod = 'all';
    var isQuarterly = {{ $scheme === 'quarterly' ? 'true' : 'false' }};

    if (isQuarterly) {
        $.fn.dataTable.ext.search.push(function (settings, data, dataIndex, rowData, counter) {
            if (settings.nTable.id !== 'datatable') return true;
            if (selectedPeriod === 'all') return true;
            var node = $(settings.oInstance.api().row(dataIndex).node());
            return node.data('period') === selectedPeriod;
        });
    }

    var table = $("#datatable").dataTable({
        "columnDefs": [{ "sortable": false, "targets": [-1] }],
        "order": [[1, "asc"]]
    });

    if (isQuarterly) {
        $(document).on('click', '.period-filter', function () {
            $('.period-filter').removeClass('active btn-primary').addClass('btn-outline-primary');
            $(this).addClass('active btn-primary').removeClass('btn-outline-primary');
            selectedPeriod = $(this).data('period');
            table.api().draw();
        });
    }

    // Modal TIMDA dipakai bersama seluruh baris; isinya diambil dari atribut data-*
    // tombol pemicu. Dibaca dengan attr(), bukan data(), agar teks yang kebetulan
    // berupa angka atau diawali kurung kurawal tidak dikonversi jQuery.
    function setTimdaField(selector, value) {
        var el = $(selector);
        if (!el.length) return;
        if (el.is('textarea')) {
            el.val(value || '');
        } else {
            el.text(value || '-');
        }
    }

    $(document).on('click', '.timda-trigger', function () {
        var btn = $(this);
        var updated = btn.attr('data-updated');

        $('#timdaForm').attr('action', '{{ route('laporan.timda.update', 'REPORT_ID') }}'.replace('REPORT_ID', btn.attr('data-report-id')));
        $('#timdaModalLabel').text('Evaluasi TIMDA — ' + btn.attr('data-label'));
        setTimdaField('#timdaHasil', btn.attr('data-hasil'));
        setTimdaField('#timdaCatatan', btn.attr('data-catatan'));
        $('#timdaUpdated').text(updated ? 'Terakhir diubah: ' + updated : '');
    });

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
}());
</script>
@endpush
