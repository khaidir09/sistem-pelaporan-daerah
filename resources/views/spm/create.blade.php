@extends('admin.admin_master')
@section('admin')

<div class="content">

    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Capaian SPM {{ $year }}</h4>
            </div>
            <div class="text-end">
                <ol class="breadcrumb m-0">
                    <a href="{{ route('spm.index') }}" class="btn btn-dark">Kembali</a>
                </ol>
            </div>
        </div>

        @include('spm.partials.period_tabs', ['item' => $item, 'existingReports' => $existingReports, 'activePeriod' => $activePeriod])

        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            {{ $item->nama_indikator }}
                            &mdash; <span class="fw-normal">{{ $activePeriod === 'annual' ? 'Rekap Tahunan' : $activePeriod }}</span>
                        </h5>
                        <small>{{ $item->jenis_pelayanan }}</small>
                    </div>

                    <div class="card-body">
                        <form action="{{ route('spm.store') }}" method="post" class="row g-3" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="spm_master_id" value="{{ $item->id }}">
                            <input type="hidden" name="period" value="{{ $activePeriod }}">

                            @include('spm.partials.form_fields', ['report' => null])

                            <div class="col-12 text-end">
                                <button class="btn btn-primary" type="submit">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

@include('spm.partials.calc_script')

@endsection
