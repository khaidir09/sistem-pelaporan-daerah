<script>
    document.addEventListener('DOMContentLoaded', function () {
        const target = document.getElementById('target');
        const capaian = document.getElementById('capaian');
        const persentase = document.getElementById('persentase');

        // Nilai persentase tetap boleh ditimpa manual, jadi perhitungan otomatis berhenti
        // begitu pengguna mengetik sendiri di kolom persentase.
        let manualOverride = persentase.value !== '';

        persentase.addEventListener('input', function () {
            manualOverride = true;
        });

        function hitung() {
            if (manualOverride) return;

            const t = parseFloat(target.value);
            const c = parseFloat(capaian.value);

            if (isNaN(t) || isNaN(c)) {
                persentase.value = '';
                return;
            }

            persentase.value = t !== 0 ? (c / t * 100).toFixed(2) : 0;
        }

        target.addEventListener('input', hitung);
        capaian.addEventListener('input', hitung);
    });
</script>
