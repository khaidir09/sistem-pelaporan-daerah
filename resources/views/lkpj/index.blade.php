@extends('admin.admin_master')
@section('admin')

<div class="content">

    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Dokumen LKPJ {{ $year }}</h4>
            </div>
            <div class="text-end">
                <span class="badge badge-outline-primary fs-12">Dokumen Pemerintah Daerah</span>
            </div>
        </div>

        @if ($isAdmin)
            <div class="card mb-3">
                <div class="card-body">
                    <form action="{{ route('lkpj.publish') }}" method="post" class="row g-2 align-items-end">
                        @csrf
                        <input type="hidden" name="year" value="{{ $year }}">

                        <div class="col-md-4">
                            <label for="publish_status" class="form-label">Status Publikasi {{ $year }}</label>
                            <select name="status" id="publish_status" class="form-select">
                                <option value="Sembunyi" {{ $published ? '' : 'selected' }}>Sembunyi</option>
                                <option value="Terbit" {{ $published ? 'selected' : '' }}>Terbit</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-primary" type="submit">Simpan</button>
                        </div>
                    </form>

                    @unless ($published)
                        <div class="alert alert-warning mt-3 mb-0">
                            Dokumen tahun {{ $year }} belum diterbitkan &mdash; SKPD dan APIP belum dapat melihatnya.
                        </div>
                    @endunless
                </div>
            </div>
        @endif

        <div class="row">
            @foreach ($slots as $jenis => $slot)
                @php $path = $document ? $document->{$slot['column']} : null; @endphp
                <div class="col-xl-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">{{ $slot['label'] }} {{ $year }}</h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-3">
                                Status:
                                @if ($path)
                                    <span class="badge bg-success">Sudah tersedia</span>
                                    <br>
                                    <small class="text-muted">Diperbarui {{ $document->updated_at->format('d/m/Y H:i') }}</small>
                                @else
                                    <span class="badge bg-danger">Belum tersedia</span>
                                @endif
                            </p>

                            @if ($path)
                                <div class="d-flex gap-1 mb-3">
                                    <a href="{{ route('lkpj.file.download', [$document->id, $jenis]) }}" class="btn btn-success btn-sm">Unduh</a>
                                    @if ($isAdmin)
                                        <a href="{{ route('lkpj.file.destroy', [$document->id, $jenis]) }}" class="btn btn-danger btn-sm" id="delete">Hapus</a>
                                    @endif
                                </div>
                            @endif

                            @if ($isAdmin)
                                <form action="{{ route('lkpj.store') }}" method="post" enctype="multipart/form-data">
                                    @csrf
                                    <input type="hidden" name="jenis" value="{{ $jenis }}">

                                    <div class="form-group mb-3">
                                        <label for="file_{{ $jenis }}" class="form-label">Berkas PDF (maks {{ config('upload.max_size_mb') }} MB) <span class="text-danger">*</span></label>
                                        <input class="form-control" type="file" name="file" id="file_{{ $jenis }}" accept="application/pdf"
                                               data-max-kb="{{ config('upload.max_size_kb') }}">
                                    </div>

                                    <button class="btn btn-primary" type="submit">{{ $path ? 'Ganti Berkas' : 'Simpan' }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

    </div>
</div>

@endsection
