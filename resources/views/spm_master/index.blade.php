@extends('admin.admin_master')
@section('admin')

<div class="content">

    <!-- Start Content-->
    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Indikator SPM</h4>
            </div>

            <div class="text-end">
                <ol class="breadcrumb m-0 py-0">
                     <a href="{{ route('spm-master.create') }}" class="btn btn-primary">Tambah Indikator</a>
                </ol>
            </div>
        </div>

        <!-- Datatables  -->
        <div class="row">
            <div class="col-12">
                <div class="card">

                    <div class="card-body">
                        <div class="table-responsive">
                        <table id="datatable" class="table table-bordered dt-responsive table-responsive dt-nowrap">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>SKPD Pengampu</th>
                                <th>Jenis Pelayanan</th>
                                <th>No.</th>
                                <th>Nama Indikator</th>
                                <th>Jumlah Data</th>
                                <th>Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            @php
                                $i = 1;
                            @endphp
                            @foreach ($spmMasters as $item)
                                <tr>
                                    <td>{{ $i++ }}</td>
                                    <td>{{ $item->agency->name }}</td>
                                    <td>{{ $item->jenis_pelayanan }}</td>
                                    <td>{{ $item->urutan }}</td>
                                    <td>{{ $item->nama_indikator }}</td>
                                    <td>{{ $item->spm_reports_count }}</td>
                                    <td>
                                        <a href="{{ route('spm-master.edit', $item->id) }}" class="btn btn-dark btn-sm">Edit</a>
                                        <a href="{{ route('spm-master.destroy', $item->id) }}" class="btn btn-danger btn-sm" id="delete">Hapus</a>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div> <!-- container-fluid -->
</div> <!-- content -->
@endsection

@push('scripts')
    <script>
        $("#datatable").dataTable({
            "columnDefs": [{
                "sortable": false,
                "targets": [4]
            }],
            "order": [[1, "asc"]]
        });
    </script>
@endpush
