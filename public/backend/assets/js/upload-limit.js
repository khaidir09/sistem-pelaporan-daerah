$(function () {
    // Pemeriksaan awal di browser supaya pengguna tidak menunggu unggahan besar
    // berjalan sampai selesai hanya untuk ditolak server. Validasi server tetap
    // penentu akhir. Opt-in lewat atribut data-max-kb agar input file lain
    // (mis. foto profil) tidak ikut terpengaruh.
    $(document).on("change", 'input[type="file"][data-max-kb]', function () {
        var maxKb = parseInt($(this).data("max-kb"), 10);
        var file = this.files && this.files[0];

        if (!file || !maxKb || file.size / 1024 <= maxKb) {
            return;
        }

        this.value = "";

        Swal.fire({
            icon: "error",
            title: "Berkas terlalu besar",
            text:
                "Ukuran maksimal " +
                Math.floor(maxKb / 1024) +
                " MB, sedangkan berkas Anda " +
                (file.size / 1048576).toFixed(1) +
                " MB. Perkecil atau bagi berkas terlebih dahulu.",
        });
    });
});
