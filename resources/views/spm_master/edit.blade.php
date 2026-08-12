@extends('admin.admin_master')
@section('admin')

<div class="content">

    <!-- Start Content-->
    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Edit Indikator SPM</h4>
            </div>

            <div class="text-end">
                <ol class="breadcrumb m-0">
                     <a href="{{ route('spm-master.index') }}" class="btn btn-dark">Kembali</a>
                </ol>
            </div>
        </div>

        @php
            $hasReports = $spmMaster->spm_reports_count > 0;
        @endphp

        <div class="row">
            <div class="col-xl-12">
                <div class="card">

                    <div class="card-body">
                        <form action="{{ route('spm-master.update', $spmMaster->id) }}" method="post" class="row g-3">
                            @csrf

                            <div class="form-group col-md-6">
                                <label for="agency_id" class="form-label">SKPD Pengampu <span class="text-danger">*</span></label>
                                <select name="agency_id" id="agency_id" class="form-select" {{ $hasReports ? 'disabled' : '' }}>
                                    <option value="">-- Pilih SKPD --</option>
                                    @foreach ($agencies as $agency)
                                        <option value="{{ $agency->id }}" {{ old('agency_id', $spmMaster->agency_id) == $agency->id ? 'selected' : '' }}>{{ $agency->name }}</option>
                                    @endforeach
                                </select>
                                @if ($hasReports)
                                    <input type="hidden" name="agency_id" value="{{ $spmMaster->agency_id }}">
                                    <small class="text-muted">SKPD pengampu tidak dapat diubah karena indikator ini sudah memiliki {{ $spmMaster->spm_reports_count }} data laporan.</small>
                                @endif
                                @error('agency_id')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group col-md-6">
                                <label for="jenis_pelayanan" class="form-label">Jenis Pelayanan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="jenis_pelayanan" id="jenis_pelayanan" value="{{ old('jenis_pelayanan', $spmMaster->jenis_pelayanan) }}">
                                @error('jenis_pelayanan')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group col-md-6">
                                <label for="urutan" class="form-label">Urutan <span class="text-danger">*</span></label>
                                <input type="number" min="1" class="form-control" name="urutan" id="urutan" value="{{ old('urutan', $spmMaster->urutan) }}">
                                @error('urutan')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group col-md-12">
                                <label for="nama_indikator" class="form-label">Nama Indikator <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="nama_indikator" id="nama_indikator" rows="3">{{ old('nama_indikator', $spmMaster->nama_indikator) }}</textarea>
                                @error('nama_indikator')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="col-12 text-end">
                                <button class="btn btn-primary" type="submit">Perbarui</button>
                            </div>
                        </form>
                    </div> <!-- end card-body -->

                </div> <!-- end card-->
            </div> <!-- end col -->
        </div>

    </div> <!-- container-fluid -->
</div>

@endsection
