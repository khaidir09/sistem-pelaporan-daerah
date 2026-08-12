@extends('admin.admin_master')
@section('admin')

<div class="content">

    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Capaian SPM {{ $year }}</h4>
            </div>
            <div class="text-end">
                <span class="badge badge-outline-primary fs-12">{{ Auth::user()->agency->name }}</span>
            </div>
        </div>

        @if ($spmMasters->isEmpty())
            <div class="alert alert-info">SKPD Anda tidak memiliki indikator SPM.</div>
        @else
            <div class="mb-3 d-flex align-items-center gap-2 flex-wrap">
                <span class="fw-semibold">Filter periode:</span>
                <button class="btn btn-sm btn-primary period-filter active" data-period="all">Semua</button>
                @foreach (['TW1','TW2','TW3','TW4','annual'] as $p)
                    <button class="btn btn-sm btn-outline-primary period-filter" data-period="{{ $p }}">
                        {{ $p === 'annual' ? 'Tahunan' : $p }}
                    </button>
                @endforeach
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="datatable" class="table table-bordered table-striped dt-responsive table-responsive">
                                    <thead>
                                        <tr>
                                            <th>Jenis Pelayanan</th>
                                            <th class="text-center">No.</th>
                                            <th>Indikator</th>
                                            <th class="text-center">Periode</th>
                                            <th class="text-end">Target</th>
                                            <th class="text-end">Capaian</th>
                                            <th class="text-end">Persentase</th>
                                            <th class="text-center">Data Dukung</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($spmMasters as $item)
                                        @php $reports = $item->spmReports->keyBy('period'); @endphp
                                        @foreach (['TW1','TW2','TW3','TW4','annual'] as $period)
                                            @php
                                                $report = $reports->get($period);
                                                $periodLabel = $period === 'annual' ? 'Tahunan' : $period;
                                            @endphp
                                            <tr data-period="{{ $period }}">
                                                <td>{{ $item->jenis_pelayanan }}</td>
                                                <td class="text-center">{{ $item->urutan }}</td>
                                                <td>{{ $item->nama_indikator }}</td>
                                                <td class="text-center">
                                                    <span class="badge {{ $period === 'annual' ? 'bg-dark' : 'bg-secondary' }}">{{ $periodLabel }}</span>
                                                </td>
                                                <td class="text-end">{{ $report ? number_format($report->target, 2) : '-' }}</td>
                                                <td class="text-end">{{ $report ? number_format($report->capaian, 2) : '-' }}</td>
                                                <td class="text-end">{{ $report ? number_format($report->persentase, 2) . ' %' : '-' }}</td>
                                                <td class="text-center">
                                                    @if ($report && $report->file)
                                                        <a href="{{ route('spm.file.download', $report->id) }}" class="btn btn-success btn-sm">Unduh</a>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>
                                                    @if (!$report)
                                                        <a href="{{ route('spm.create', $item->id) }}?period={{ $period }}" class="btn btn-primary btn-sm">Isi</a>
                                                    @else
                                                        <div class="d-flex gap-1">
                                                            <a href="{{ route('spm.edit', $report->id) }}" class="btn btn-dark btn-sm">Edit</a>
                                                            <a href="{{ route('spm.destroy', $report->id) }}" class="btn btn-danger btn-sm" id="delete">Hapus</a>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
    var selectedPeriod = 'all';

    if (!$("#datatable").length) return;

    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'datatable') return true;
        if (selectedPeriod === 'all') return true;
        var node = $(settings.oInstance.api().row(dataIndex).node());
        return node.data('period') === selectedPeriod;
    });

    var table = $("#datatable").dataTable({
        "columnDefs": [{ "sortable": false, "targets": [-1] }],
        "order": [[0, "asc"]]
    });

    $(document).on('click', '.period-filter', function () {
        $('.period-filter').removeClass('active btn-primary').addClass('btn-outline-primary');
        $(this).addClass('active btn-primary').removeClass('btn-outline-primary');
        selectedPeriod = $(this).data('period');
        table.api().draw();
    });
}());
</script>
@endpush
