@extends('admin.admin_master')
@section('admin')

<div class="content">

    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Rekap Capaian SPM {{ $year }}</h4>
            </div>
        </div>

        @if ($spmMasters->isEmpty())
            <div class="alert alert-info">Belum ada indikator SPM. Tambahkan lebih dulu di menu Indikator SPM.</div>
        @else
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="datatable" class="table table-bordered table-striped dt-responsive table-responsive">
                                    <thead>
                                        <tr>
                                            <th>SKPD</th>
                                            <th>Jenis Pelayanan</th>
                                            <th class="text-center">No.</th>
                                            <th>Indikator</th>
                                            @foreach (['TW1','TW2','TW3','TW4','annual'] as $period)
                                                <th class="text-center">{{ $period === 'annual' ? 'Tahunan' : $period }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($spmMasters as $item)
                                        @php $reports = $item->spmReports->keyBy('period'); @endphp
                                        <tr>
                                            <td>{{ $item->agency->name }}</td>
                                            <td>{{ $item->jenis_pelayanan }}</td>
                                            <td class="text-center">{{ $item->urutan }}</td>
                                            <td>{{ $item->nama_indikator }}</td>
                                            @foreach (['TW1','TW2','TW3','TW4','annual'] as $period)
                                                @php $report = $reports->get($period); @endphp
                                                <td class="text-center">
                                                    @if ($report)
                                                        {{ number_format($report->persentase, 2) }} %
                                                        @if ($report->file)
                                                            <br>
                                                            <a href="{{ route('spm.file.download', $report->id) }}" class="btn btn-success btn-sm mt-1">Unduh</a>
                                                        @endif
                                                    @else
                                                        &mdash;
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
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
        $("#datatable").dataTable({
            "columnDefs": [{
                "sortable": false,
                "targets": [4, 5, 6, 7, 8]
            }],
            "order": [[0, "asc"]]
        });
    </script>
@endpush
