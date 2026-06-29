@extends('admin.admin_master')
@section('admin')
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

<div class="content">

    <!-- Start Content-->
    <div class="container-xxl">

        <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0">Tambah Pengguna</h4>
            </div>

            <div class="text-end">
                <ol class="breadcrumb m-0">
                     <a href="{{ route('all.admin') }}" class="btn btn-dark">Kembali</a>
                </ol>
            </div>
        </div>

        <!-- Form Validation -->
        <div class="row">
            <div class="col-xl-12">
                <div class="card">

<div class="card-body">
    <form action="{{ route('store.admin') }}" method="post" class="row g-3" enctype="multipart/form-data">
        @csrf

        <div class="col-md-6">
            <label for="validationDefault01" class="form-label">Nama <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="name" value="{{ old('name') }}">
            @error('name')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="validationDefault01" class="form-label">Username <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="username">
            @error('username')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

          <div class="col-md-6">
            <label for="validationDefault01" class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" class="form-control" name="email"  >
            @error('email')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

          <div class="col-md-6">
            <label for="validationDefault01" class="form-label">Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control" name="password">
            @error('password')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

          <div class="col-md-6">
            <label for="validationDefault01" class="form-label">Peran <span class="text-danger">*</span> </label>
            <select name="roles" class="form-select" id="roles-select">
                <option value="" selected>Pilih Peran</option>
                 @foreach ($roles as $role)
                <option value="{{ $role->id }}" data-name="{{ $role->name }}">{{ $role->name }}</option>
                  @endforeach
            </select>
        </div>

        <div class="col-md-6" id="agency-field" style="display: none;">
            <label for="agency_id" class="form-label">SKPD <span class="text-danger">*</span></label>
            <select name="agency_id" id="agency_id" class="form-select">
                <option value="">-- Pilih SKPD --</option>
                @foreach ($agencies as $agency)
                    <option value="{{ $agency->id }}" {{ old('agency_id') == $agency->id ? 'selected' : '' }}>
                        {{ $agency->name }}
                    </option>
                @endforeach
            </select>
            @error('agency_id')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>


        <div class="col-12 text-end">
            <button class="btn btn-primary" type="submit">Simpan</button>
        </div>
    </form>
</div> <!-- end card-body -->
                </div> <!-- end card-->
            </div> <!-- end col -->

          
        </div>

        

    </div> <!-- container-fluid -->

</div>
 

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const rolesSelect = document.getElementById('roles-select');
        const agencyField = document.getElementById('agency-field');
        const agencySelect = document.getElementById('agency_id');

        function toggleAgencyField() {
            const selectedOption = rolesSelect.options[rolesSelect.selectedIndex];
            const isUser = selectedOption.dataset.name === 'User';
            agencyField.style.display = isUser ? 'block' : 'none';
            agencySelect.required = isUser;
            if (!isUser) agencySelect.value = '';
        }

        rolesSelect.addEventListener('change', toggleAgencyField);
        toggleAgencyField();
    });
</script>

@endsection