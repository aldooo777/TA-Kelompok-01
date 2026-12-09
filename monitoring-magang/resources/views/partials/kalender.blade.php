{{-- Kalender tanggal format dd/mm/yyyy untuk semua input date & datetime-local --}}
<link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/l10n/id.js') }}"></script>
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
