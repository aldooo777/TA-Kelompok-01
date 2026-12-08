{{--
    Server (Nginx) hanya menerima kiriman formulir maksimal 10 MB.
    Sebelum formulir berkas dikirim, total ukuran berkas dicek di browser
    agar pengguna mendapat pesan jelas, bukan halaman error 413.
--}}
<script>
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || form.enctype !== 'multipart/form-data') return;

    const BATAS = 9 * 1024 * 1024; // 9 MB
    let total = 0;
    let terlaluBesar = null;
    form.querySelectorAll('input[type=file]').forEach(function (isian) {
        const maksPerBerkas = parseFloat(isian.dataset.maksMb || '0') * 1024 * 1024;
        Array.from(isian.files || []).forEach(function (berkas) {
            total += berkas.size;
            if (maksPerBerkas && berkas.size > maksPerBerkas && !terlaluBesar) {
                terlaluBesar = berkas.name + ' (' + (berkas.size / 1048576).toFixed(1) + ' MB, maks. ' + isian.dataset.maksMb + ' MB)';
            }
        });
    });

    if (terlaluBesar) {
        e.preventDefault();
        e.stopImmediatePropagation();
        alert('Berkas terlalu besar: ' + terlaluBesar + '.\nKompres berkas tersebut terlebih dahulu, lalu pilih ulang.');
        return;
    }

    if (total > BATAS) {
        e.preventDefault();
        e.stopImmediatePropagation();
        alert('Total berkas yang dipilih ' + (total / 1048576).toFixed(1) + ' MB, melebihi batas 9 MB sekali simpan.\n'
            + 'Kurangi jumlah berkas atau kompres berkas terlebih dahulu, lalu simpan bertahap.');
    }
}, true);
</script>
