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
                                                    @else
                                                        <span class="badge bg-danger">Belum Lapor</span>
                                                    @endif
                                                </td>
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
}());
</script>
@endpush
