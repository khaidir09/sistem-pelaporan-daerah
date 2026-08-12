@extends('admin.admin_master')
@section('admin')

<div class="content">

    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Kelengkapan Dokumen LKPJ {{ $year }}</h4>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="datatable" class="table table-bordered table-striped dt-responsive table-responsive">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>SKPD</th>
                                        <th class="text-center">Dokumen LKPJ</th>
                                        <th class="text-center">Rekomendasi DPRD</th>
                                        <th>Terakhir Diunggah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @php $i = 1; @endphp
                                @foreach ($agencies as $agency)
                                    @php $document = $agency->lkpjDocuments->first(); @endphp
                                    <tr>
                                        <td>{{ $i++ }}</td>
                                        <td>{{ $agency->name }}</td>
                                        @foreach (['lkpj' => 'file_lkpj', 'rekomendasi' => 'file_rekomendasi'] as $jenis => $column)
                                            <td class="text-center">
                                                @if ($document && $document->{$column})
                                                    <span class="badge bg-success">&#10003;</span>
                                                    <br>
                                                    <a href="{{ route('lkpj.file.download', [$document->id, $jenis]) }}" class="btn btn-success btn-sm mt-1">Unduh</a>
                                                @else
                                                    &mdash;
                                                @endif
                                            </td>
                                        @endforeach
                                        <td>{{ $document ? $document->updated_at->format('d/m/Y H:i') : '-' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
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
        $("#datatable").dataTable({
            "columnDefs": [{
                "sortable": false,
                "targets": [2, 3]
            }],
            "order": [[1, "asc"]]
        });
    </script>
@endpush
