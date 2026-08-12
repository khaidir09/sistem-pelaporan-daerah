@extends('admin.admin_master')
@section('admin')
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

<div class="content">

    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Pengaturan Sistem</h4>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Status Penguncian Laporan</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('system.setting.update') }}" method="post" class="row g-3">
                            @csrf
                            <div class="form-group">
                                <label for="report_lock_status" class="form-label">Status Penguncian Laporan</label>
                                <select name="status" id="report_lock_status" class="form-select">
                                    <option value="Unlocked" {{ $setting?->value == 'Unlocked' ? 'selected' : '' }}>Unlocked</option>
                                    <option value="Locked" {{ $setting?->value == 'Locked' ? 'selected' : '' }}>Locked</option>
                                </select>
                            </div>
                            <div class="col-12 text-end">
                                <button class="btn btn-primary" type="submit">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Status Penguncian SPM &amp; LKPJ</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Kunci ini terpisah dari penguncian laporan IKK di atas.</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <form action="{{ route('system.setting.spm-lock') }}" method="post">
                                    @csrf
                                    <div class="form-group mb-3">
                                        <label for="spm_lock_status" class="form-label">Status Penguncian Capaian SPM</label>
                                        <select name="status" id="spm_lock_status" class="form-select">
                                            <option value="Unlocked" {{ $spmSetting?->value == 'Locked' ? '' : 'selected' }}>Unlocked</option>
                                            <option value="Locked" {{ $spmSetting?->value == 'Locked' ? 'selected' : '' }}>Locked</option>
                                        </select>
                                    </div>
                                    <button class="btn btn-primary" type="submit">Simpan</button>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <form action="{{ route('system.setting.lkpj-lock') }}" method="post">
                                    @csrf
                                    <div class="form-group mb-3">
                                        <label for="lkpj_lock_status" class="form-label">Status Penguncian Dokumen LKPJ</label>
                                        <select name="status" id="lkpj_lock_status" class="form-select">
                                            <option value="Unlocked" {{ $lkpjSetting?->value == 'Locked' ? '' : 'selected' }}>Unlocked</option>
                                            <option value="Locked" {{ $lkpjSetting?->value == 'Locked' ? 'selected' : '' }}>Locked</option>
                                        </select>
                                    </div>
                                    <button class="btn btn-primary" type="submit">Simpan</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Tahun Laporan</h5>
                    </div>
                    <div class="card-body">

                        @if (!in_array(date('Y'), $availableYears) && !empty($availableYears))
                            <div class="alert alert-warning py-2">
                                <small>Tahun berjalan ({{ date('Y') }}) belum ditambahkan ke daftar tahun tersedia. SKPD tidak dapat memilih tahun berjalan.</small>
                            </div>
                        @endif

                        <div class="table-responsive mb-4">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Tahun</th>
                                        <th>Status Pengisian</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($availableYears as $yr)
                                        <tr>
                                            <td>{{ $yr }}</td>
                                            <td>
                                                @if (in_array($yr, $activeYears))
                                                    <span class="badge bg-success">Aktif</span>
                                                @else
                                                    <span class="badge bg-secondary">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td class="d-flex gap-2">
                                                <form method="POST" action="{{ route('system.setting.year.toggle', $yr) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                                        {{ in_array($yr, $activeYears) ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('system.setting.year.remove', $yr) }}"
                                                    onsubmit="return confirm('Hapus tahun {{ $yr }} dari konfigurasi? Data laporan tidak akan terhapus.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">Belum ada tahun yang dikonfigurasi.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <form action="{{ route('system.setting.year.add') }}" method="POST" class="row g-3">
                            @csrf
                            <div class="col-md-4">
                                <label for="year_input" class="form-label">Tambah Tahun</label>
                                <input type="number" class="form-control" name="year" id="year_input"
                                    min="2020" max="2100" placeholder="mis. 2027" required>
                            </div>
                            <div class="col-md-4 d-flex align-items-end gap-2">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="active" value="1" id="year_active" checked>
                                    <label class="form-check-label" for="year_active">Aktif untuk pengisian</label>
                                </div>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button class="btn btn-primary w-100" type="submit">Tambah Tahun</button>
                            </div>
                        </form>

                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Skema Pelaporan per Tahun</h5>
                    </div>
                    <div class="card-body">

                        <div class="table-responsive mb-4">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Tahun</th>
                                        <th>Skema</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($schemes as $year => $scheme)
                                        <tr>
                                            <td>{{ $year }}</td>
                                            <td>
                                                @if ($scheme === 'quarterly')
                                                    <span class="badge bg-info">Triwulan</span>
                                                @else
                                                    <span class="badge bg-secondary">Tahunan</span>
                                                @endif
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-dark btn-edit-scheme"
                                                    data-year="{{ $year }}"
                                                    data-scheme="{{ $scheme }}">
                                                    Ubah
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">Belum ada konfigurasi skema.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <form action="{{ route('system.setting.scheme') }}" method="post" class="row g-3" id="schemeForm">
                            @csrf
                            <div class="col-md-4">
                                <label for="scheme_year" class="form-label">Tahun</label>
                                <input type="number" class="form-control" name="year" id="scheme_year"
                                    min="2020" max="2100" placeholder="mis. 2027" required>
                            </div>
                            <div class="col-md-4">
                                <label for="scheme_value" class="form-label">Skema</label>
                                <select name="scheme" id="scheme_value" class="form-select" required>
                                    <option value="annual">Tahunan</option>
                                    <option value="quarterly">Triwulan</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button class="btn btn-primary w-100" type="submit">Simpan Skema</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

<script>
document.querySelectorAll('.btn-edit-scheme').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.getElementById('scheme_year').value = this.dataset.year;
        document.getElementById('scheme_value').value = this.dataset.scheme;
        document.getElementById('schemeForm').scrollIntoView({ behavior: 'smooth' });
    });
});
</script>

@endsection
