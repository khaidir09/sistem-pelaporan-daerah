@extends('admin.admin_master')
@section('admin')

<div class="content">

    <!-- Start Content-->
    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Edit SKPD</h4>
            </div>

            <div class="text-end">
                <ol class="breadcrumb m-0">
                     <a href="{{ route('skpd.index') }}" class="btn btn-dark">Kembali</a>
                </ol>
            </div>
        </div>

        <!-- Form Validation -->
        <div class="row">
            <div class="col-xl-12">
                <div class="card">

<div class="card-body">
    <form id="myForm" action="{{ route('skpd.update', $agency->id) }}" method="post" class="row g-3">
        @csrf

        <div class="form-group col-12">
            <label for="name" class="form-label">Nama SKPD</label>
            <input type="text" name="name" id="name" class="form-control" value="{{ $agency->name }}">
        </div>

        <div class="col-12">
            <label class="form-label fw-semibold">Urusan yang Ditangani</label>
            @if($matters->isEmpty())
                <p class="text-muted">Belum ada data urusan.</p>
            @else
                <div class="row">
                    @foreach($matters as $matter)
                        <div class="col-md-4 col-sm-6 mb-2">
                            <div class="form-check">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="matter_ids[]"
                                    value="{{ $matter->id }}"
                                    id="matter_{{ $matter->id }}"
                                    {{ in_array($matter->id, $assignedMatterIds) ? 'checked' : '' }}
                                >
                                <label class="form-check-label" for="matter_{{ $matter->id }}">
                                    {{ $matter->name }}
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if($agency->ikkMaster->isNotEmpty())
        <div class="col-12">
            <label class="form-label fw-semibold">IKK yang Di-assign ke SKPD Ini</label>
            <ul class="list-group list-group-flush">
                @foreach($agency->ikkMaster as $ikk)
                    <li class="list-group-item px-0 py-1 text-muted small">{{ $ikk->ikk_outcome }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="col-12">
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
        </div>
    </form>
</div> <!-- end card-body -->
                </div> <!-- end card-->
            </div> <!-- end col -->


        </div>



    </div> <!-- container-fluid -->

</div>


@endsection