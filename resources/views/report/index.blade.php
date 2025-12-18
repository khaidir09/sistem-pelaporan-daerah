@extends('admin.admin_master')
@section('admin')

<div class="content">

    <!-- Start Content-->
    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Laporan IKK</h4>
            </div>
            @if (Auth::user()->hasRole('User'))
                <div class="text-end">
                    <span class="badge badge-outline-primary fs-12">{{ Auth::user()->agency->name }}</span>
                </div>
            @endif
        </div>

        <!-- Datatables  -->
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
                                        <th class="text-center" >No. IKK</th>
                                        <th>Outcome</th>
                                        <th>Rumus</th>
                                        <th>Capaian</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($ikkMaster as $item)
                                        @php
                                            // 1. Cari laporan yang sesuai dan simpan ke dalam variabel $report
                                            $report = $item->ikkReports->where('user_id', Auth::user()->id)->where('year', date('Y'))->first();
                                        @endphp
                                        <tr>
                                            <td>{{ $item->matter->name }}</td>
                                            <td class="text-center">{{ $item->matter->category_id }}.{{ $item->matter->kode_urusan }}.{{ $item->urutan }}</td>
                                            <td>{{ $item->ikk_outcome }}</td>
                                            <td>
                                                @if ($item->calculation_type === 'formula')
                                                    {{ $item->definisi_pembilang }} = <strong>{{ $report->nilai_pembilang ?? '-' }}</strong> <br>
                                                    {{ $item->definisi_penyebut }} = <strong>{{ $report->nilai_penyebut ?? '-' }}</strong>
                                                @elseif ($item->calculation_type === 'checklist')
                                                    @php
                                                        $calcMeta = $item->calculation_meta;
                                                        if (is_string($calcMeta)) {
                                                            $calcMeta = json_decode($calcMeta, true);
                                                        }
                                                    @endphp
                                                    <ol>
                                                        @if(isset($calcMeta['questions']) && is_array($calcMeta['questions']))
                                                            @foreach($calcMeta['questions'] as $rumus)
                                                                <li class="mb-2">
                                                                    {{ $rumus['q'] ?? '' }} = <strong>
                                                                        @php
                                                                            $answers = ($report) ? (json_decode($report->input_data, true) ?? []) : [];
                                                                            $index = array_search($rumus, $calcMeta['questions']);
                                                                            echo isset($answers[$index]) && $answers[$index] == 1 ? 'Ya' : 'Tidak';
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
                                            <td>
                                                {{ $report->capaian ?? '-'}}
                                            </td>
                                            <td>
                                                @if ($report)
                                                    @if ($report->reviu != null)
                                                        <span class="badge bg-primary">{{ $report->reviu }}</span>
                                                    @else
                                                        <span class="badge bg-info">Menunggu</span>
                                                    @endif
                                                @else
                                                    <span class="badge bg-danger">Belum Lapor</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if (!$report)
                                                    {{-- Tombol "Buat" tetap menggunakan ID dari IkkMaster --}}
                                                    <a href="{{ route('laporan.create', $item->id) }}" class="btn btn-primary btn-sm">Buat</a>
                                                @else
                                                    <div class="d-flex gap-1">
                                                        {{-- 2. Tombol "Edit" sekarang menggunakan ID dari laporan yang ditemukan ($report->id) --}}
                                                        <a href="{{ route('laporan.edit', $report->id) }}" class="btn btn-dark btn-sm">Edit</a>
                                                        <a href="{{ route('laporan.destroy', $report->id) }}" class="btn btn-danger btn-sm" id="delete">Hapus</a>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <table id="datatable" class="table table-bordered table-striped dt-responsive table-responsive">
                                    <thead>
                                    <tr>
                                        <th class="text-center" >No. IKK</th>
                                        <th>Urusan</th>
                                        <th>Outcome</th>
                                        <th>Rumus</th>
                                        <th>Capaian</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($ikkMaster as $item)
                                        @php
                                            // 1. Cari laporan yang sesuai dan simpan ke dalam variabel $report
                                            $report = $item->ikkReports->where('year', date('Y'))->first();
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ $item->matter->category_id }}.{{ $item->matter->kode_urusan }}.{{ $item->urutan }}</td>
                                            <td>{{ $item->matter->name }}</td>
                                            <td>{{ $item->ikk_outcome }}</td>
                                            <td>
                                                @if ($item->calculation_type === 'formula')
                                                    {{ $item->definisi_pembilang }} = <strong>{{ $report->nilai_pembilang ?? '-' }}</strong> <br>
                                                    {{ $item->definisi_penyebut }} = <strong>{{ $report->nilai_penyebut ?? '-' }}</strong>
                                                @elseif ($item->calculation_type === 'checklist')
                                                    @php
                                                        $calcMeta = $item->calculation_meta;
                                                        if (is_string($calcMeta)) {
                                                            $calcMeta = json_decode($calcMeta, true);
                                                        }
                                                    @endphp
                                                    <ol>
                                                        @if(isset($calcMeta['questions']) && is_array($calcMeta['questions']))
                                                            @foreach($calcMeta['questions'] as $rumus)
                                                                <li class="mb-2">
                                                                    {{ $rumus['q'] ?? '' }}
                                                                </li>
                                                            @endforeach
                                                        @endif
                                                    </ol>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                {{ $report->capaian ?? '-'}}
                                            </td>
                                            <td>
                                                @if ($report)
                                                    @if ($report->reviu != null)
                                                        <span class="badge bg-primary">{{ $report->reviu }}</span>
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
                                                        {{-- Tombol "Buat" tetap menggunakan ID dari IkkMaster --}}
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
                                    </tbody>
                                </table>
                            @endif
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
                "targets": [6]
            }],
            "order": [[0, "asc"]]
        });
    </script>
@endpush