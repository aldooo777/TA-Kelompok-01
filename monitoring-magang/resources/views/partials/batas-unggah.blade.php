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
    form.querySelectorAll('input[type=file]').forEach(function (isian) {
        Array.from(isian.files || []).forEach(function (berkas) { total += berkas.size; });
    });

    if (total > BATAS) {
        e.preventDefault();
        e.stopImmediatePropagation();
        alert('Total berkas yang dipilih ' + (total / 1048576).toFixed(1) + ' MB, melebihi batas 9 MB sekali simpan.\n'
            + 'Kurangi jumlah berkas atau kompres berkas terlebih dahulu, lalu simpan bertahap.');
    }
}, true);
</script>
