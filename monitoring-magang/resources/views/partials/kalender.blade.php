{{-- Kalender tanggal format dd/mm/yyyy untuk semua input date & datetime-local --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script>
if (window.flatpickr) {
  document.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(function (el) {
    const pakaiJam = el.type === 'datetime-local';
    flatpickr(el, {
      locale: 'id', altInput: true,
      altFormat: pakaiJam ? 'd/m/Y H:i' : 'd/m/Y',
      dateFormat: pakaiJam ? 'Y-m-d\\TH:i' : 'Y-m-d',
      enableTime: pakaiJam, time_24hr: true, allowInput: true,
      parseDate: function (teks, format) {
        const m = teks.trim().match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\s+(\d{1,2}):(\d{2}))?$/);
        return m ? new Date(m[3], m[2] - 1, m[1], m[4] || 0, m[5] || 0) : flatpickr.parseDate(teks, format);
      },
    });
  });
}
</script>
