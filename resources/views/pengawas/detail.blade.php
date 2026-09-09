@extends('admin.admin_master')
@section('admin')

{{-- CSS Kustom untuk Panel Aksi Floating --}}
<style>
    .validation-panel {
        position: fixed;
        bottom: 0;
        left: 0;
        width: 100%;
        background-color: #ffffff;
        border-top: 1px solid #e0e0e0;
        padding: 15px 30px;
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
        z-index: 1000;
        display: flex;
        justify-content: flex-end; /* Mengatur item ke kanan */
        align-items: center;
        gap: 15px; /* Jarak antar elemen */
    }

    .validation-panel .form-control {
        flex-grow: 1; /* Membuat textarea mengambil sisa ruang */
    }
</style>

<div class="content">

    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Detail Laporan IKK</h4>
            </div>

            <div class="text-end">
                <ol class="breadcrumb m-0">
                    {{-- Ganti route ini sesuai dengan halaman daftar validasi --}}
                    <a href="{{ route('dashboard') }}" class="btn btn-dark">Kembali</a>
                </ol>
            </div>
        </div>

        @if ($report->status === 'Revisi')
            <div class="alert alert-danger" role="alert">
                <strong>Catatan Perbaikan:</strong> {{ $report->keterangan }}
            </div>
        @elseif ($report->status === 'Dikirim Ulang')
            <div class="alert alert-info" role="alert">
                Laporan ini telah dikirim ulang dan menunggu validasi.
            </div>
        @elseif ($report->status === 'Disetujui')
            <div class="alert alert-success" role="alert">
                Laporan ini telah disetujui.
            </div>
        @else
            <div class="alert alert-warning" role="alert">
                Laporan ini menunggu validasi.
            </div>
        @endif

        @if ($quarterlyReports->isNotEmpty())
            <div class="row mb-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-secondary text-white">
                            <h5 class="card-title mb-0">Capaian Triwulan (Konteks)</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm">
                                    <thead>
                                        <tr>
                                            <th>Periode</th>
                                            <th>Capaian</th>
                                            @if ($report->ikkMaster->calculation_type === 'formula' || $report->ikkMaster->calculation_type === 'deviasi')
                                                <th>{{ $report->ikkMaster->definisi_pembilang }}</th>
                                                <th>{{ $report->ikkMaster->definisi_penyebut }}</th>
                                            @endif
                                            <th>Penjelasan</th>
                                            <th>File</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach (['TW1','TW2','TW3','TW4'] as $p)
                                            @php $qr = $quarterlyReports->get($p); @endphp
                                            <tr>
                                                <td><span class="badge bg-secondary">{{ $p }}</span></td>
                                                <td>{{ $qr ? (float)$qr->capaian : '-' }}</td>
                                                @if ($report->ikkMaster->calculation_type === 'formula' || $report->ikkMaster->calculation_type === 'deviasi')
                                                    <td>{{ $qr ? (float)$qr->nilai_pembilang : '-' }}</td>
                                                    <td>{{ $qr ? (float)$qr->nilai_penyebut : '-' }}</td>
                                                @endif
                                                <td>{{ $qr ? Str::limit($qr->ikk_output, 80) : '-' }}</td>
                                                <td>
                                                    @if ($qr && $qr->file)
                                                        <a href="{{ asset('upload/laporan/' . $qr->file) }}" target="_blank" class="btn btn-info btn-sm">Lihat</a>
                                                    @else
                                                        -
                                                    @endif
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
        @endif

        <div class="row">
            {{-- Kolom Kiri: Detail Laporan --}}
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex align-items-center justify-content-between">
                        <h5 class="card-title mb-0">{{ $report->ikkMaster->ikk_outcome }}</h5>
                    </div>

                    @php
                        $periodLabel = match($report->period) {
                            'TW1' => 'Triwulan 1',
                            'TW2' => 'Triwulan 2',
                            'TW3' => 'Triwulan 3',
                            'TW4' => 'Triwulan 4',
                            default => 'Tahunan',
                        };
                    @endphp

                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label class="form-label text-muted small">Periode Laporan</label>
                            <div>
                                <span class="badge {{ $report->period === 'annual' ? 'bg-dark' : 'bg-primary' }} fs-13">
                                    {{ $periodLabel }} ({{ $report->year }})
                                </span>
                            </div>
                        </div>
                        <div class="form-group mb-3">
                            <label for="ikk_output" class="form-label">Penjelasan</label>
                            <textarea class="form-control" id="ikk_output" rows="5" disabled readonly>{!! $report->ikk_output !!}</textarea>
                        </div>

                        @if ($report->ikkMaster->calculation_type == 'formula')
                            <div class="form-group mb-3">
                                <label class="form-label">{{ $report->ikkMaster->definisi_pembilang }}</label>
                                <input type="text" class="form-control" value="{{ (float)$report->nilai_pembilang }}" disabled readonly>
                            </div>

                            <div class="form-group mb-3">
                                <label class="form-label">{{ $report->ikkMaster->definisi_penyebut }}</label>
                                <input type="text" class="form-control" value="{{ (float)$report->nilai_penyebut }}" disabled readonly>
                            </div>
                        @elseif ($report->ikkMaster->calculation_type == 'checklist')
                            @php
                                $calcMeta = $report->ikkMaster->calculation_meta;
                                if (is_string($calcMeta)) {
                                    $calcMeta = json_decode($calcMeta, true);
                                }
                                $answers = json_decode($report->input_data, true) ?? [];
                            @endphp
                            @if (isset($calcMeta['questions']))
                                @foreach ($calcMeta['questions'] as $index => $question)
                                    <div class="form-group mb-3">
                                        <label class="form-label">{{ $question['q'] }}</label>
                                        <input type="text" class="form-control" value="{{ isset($answers[$index]) && $answers[$index] == 1 ? 'Ya' : 'Tidak' }}" disabled readonly>
                                    </div>
                                @endforeach
                            @endif
                        @elseif ($report->ikkMaster->calculation_type == 'direct_input')
                            {{-- Untuk direct_input, hanya capaian yang ditampilkan, jadi tidak perlu field tambahan di sini --}}
                        @endif

                        <div class="form-group">
                            <label for="capaian" class="form-label">Capaian</label>
                            <div class="input-group">
                                <input type="text" class="form-control" value="{{ (float)$report->capaian }}" disabled readonly>
                            </div>
                        </div>
                    </div>
                </div> 
            </div> 

            {{-- Kolom Kanan: Preview File PDF --}}
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Data Dukung</h5>
                    </div>
                    <div class="card-body">
                        @if($report->file)
                            <embed type="application/pdf" src="{{ asset('upload/laporan/' . $report->file) }}" width="100%" class="vh-100"/>
                        @else
                            <div class="text-center p-5">
                                <p class="text-muted">Tidak ada data dukung yang diunggah.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if (Auth::user()->hasRole('Super Admin'))
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">Evaluasi TIMDA</h5>
                        </div>
                        <div class="card-body">
                            @if ($report->hasEvaluasiTimda())
                                <div class="form-group mb-3">
                                    <label class="form-label text-muted small">Hasil Evaluasi TIMDA</label>
                                    <div>{!! $report->hasil_evaluasi_timda ? nl2br(e($report->hasil_evaluasi_timda)) : '-' !!}</div>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="form-label text-muted small">Catatan Hasil Evaluasi TIMDA</label>
                                    <div>{!! $report->catatan_evaluasi_timda ? nl2br(e($report->catatan_evaluasi_timda)) : '-' !!}</div>
                                </div>
                                @if ($report->evaluasi_timda_updated_at)
                                    <small class="text-muted">Terakhir diubah: {{ $report->evaluasi_timda_updated_at->format('d M Y H:i') }}</small>
                                @endif
                            @else
                                <p class="text-muted mb-0">Belum ada evaluasi TIMDA.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>

</div>

@if (Auth::user()->hasRole('APIP'))
    {{-- Panel Aksi Validasi Floating --}}
    <div class="validation-panel">
        {{-- Form ini akan mengirimkan data validasi ke controller --}}
        <form id="validationForm" action="{{ route('laporan-pengawas.update', $report->id) }}" method="POST" class="d-flex w-100 align-items-center" style="gap: 15px;">
            @csrf
            {{-- <input type="hidden" name="report_id" value="{{ $report->id }}"> --}}
            
            <textarea name="keterangan" id="keterangan" class="form-control" placeholder="Klik tombol Minta Perbaikan, lalu tuliskan catatan perbaikan di sini..." rows="1" disabled></textarea>
            
            {{-- Tombol Aksi --}}
            <button id="requestRevisionBtn" type="submit" name="action" value="Revisi" class="btn btn-dark flex-shrink-0">
                🔄 Minta Perbaikan
            </button>
            <button id="approveBtn" type="submit" name="action" value="Setuju" class="btn btn-success flex-shrink-0">
                ✅ Setujui Laporan
            </button>
        </form>
    </div>
@endif

{{-- Script untuk interaktivitas panel --}}
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    const validationForm = $('#validationForm');
    const catatanTextarea = $('#keterangan');

    // Aksi ketika tombol "Minta Perbaikan" di-klik
    $('#requestRevisionBtn').on('click', function(e) {
        // Aktifkan dan wajibkan textarea
        catatanTextarea.prop('disabled', false);
        catatanTextarea.prop('required', true);

        // Jika textarea kosong saat tombol diklik, hentikan submit dan beri fokus
        if (catatanTextarea.val().trim() === '') {
            e.preventDefault(); // Mencegah form untuk submit
            catatanTextarea.focus();
            // Anda bisa menambahkan notifikasi yang lebih baik seperti SweetAlert di sini
            alert('Catatan perbaikan wajib diisi!');
        }
    });

    // Aksi ketika tombol "Setujui Laporan" di-klik
    $('#approveBtn').on('click', function() {
        // Kosongkan, non-aktifkan, dan hapus atribut 'required'
        catatanTextarea.val('');
        catatanTextarea.prop('disabled', true);
        catatanTextarea.prop('required', false);
    });

    // Validasi akhir sebelum form disubmit
    validationForm.on('submit', function(e) {
        const action = $(document.activeElement).val();
        if (action === 'Revisi' && catatanTextarea.val().trim() === '') {
            e.preventDefault();
            catatanTextarea.focus();
            alert('Catatan perbaikan wajib diisi!');
        }
    });
});
</script>
@endsection