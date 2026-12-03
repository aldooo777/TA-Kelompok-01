{{--
    Editor teks berformat (CKEditor 5) untuk setiap <textarea data-editor>.
    Berkas CKEditor (± 1,5 MB) hanya dimuat bila halaman memiliki isian tersebut.
    Hasilnya tetap dikirim lewat textarea yang sama, lalu dibersihkan di server (App\Support\TeksKaya).
--}}
<script>
(function () {
  const isian = document.querySelectorAll('textarea[data-editor]');
  if (!isian.length) return;

  const CDN = 'https://cdn.jsdelivr.net/npm/ckeditor5@43.3.1/dist';
  const css = document.createElement('link');
  css.rel = 'stylesheet';
  css.href = CDN + '/browser/ckeditor5.css';
  document.head.appendChild(css);

  function muat(src) {
    return new Promise(function (ok, gagal) {
      const s = document.createElement('script');
      s.src = src; s.onload = ok; s.onerror = gagal;
      document.head.appendChild(s);
    });
  }

  // Teks lama yang masih polos: setiap baris dijadikan paragraf agar tidak menyatu.
  function siapkan(nilai) {
    if (!nilai || /<\/?(p|br|strong|b|em|i|u|s|ul|ol|li|a|blockquote|h[1-6]|div|span)\b[^>]*>/i.test(nilai)) return nilai;
    const div = document.createElement('div');
    return nilai.split(/\r?\n/).filter(function (b) { return b.trim() !== ''; })
      .map(function (b) { div.textContent = b.trim(); return '<p>' + div.innerHTML + '</p>'; }).join('');
  }

  muat(CDN + '/browser/ckeditor5.umd.js')
    .then(function () { return muat(CDN + '/translations/id.umd.js').catch(function () {}); })
    .then(function () {
      const C = window.CKEDITOR;
      isian.forEach(function (ta) {
        const wajib = ta.hasAttribute('required');
        ta.removeAttribute('required'); // textarea disembunyikan editor; wajib-isi diperiksa di bawah dan di server
        ta.value = siapkan(ta.value);

        C.ClassicEditor.create(ta, {
          plugins: [C.Essentials, C.Paragraph, C.Bold, C.Italic, C.Underline, C.List, C.Link, C.AutoLink, C.Autoformat, C.PasteFromOffice],
          toolbar: ['undo', 'redo', '|', 'bold', 'italic', 'underline', '|', 'bulletedList', 'numberedList', '|', 'link'],
          language: 'id',
          placeholder: ta.getAttribute('placeholder') || '',
          link: { defaultProtocol: 'https://' },
        }).then(function (editor) {
          editor.model.document.on('change:data', function () { ta.value = editor.getData(); });
          if (wajib && ta.form) {
            const pesan = document.createElement('p');
            pesan.className = 'p-error';
            pesan.hidden = true;
            pesan.textContent = 'Isian ini wajib diisi.';
            editor.ui.view.element.after(pesan);
            ta.form.addEventListener('submit', function (e) {
              const kosong = editor.getData().replace(/<[^>]*>|&nbsp;/g, '').trim() === '';
              pesan.hidden = !kosong;
              if (kosong) { e.preventDefault(); editor.editing.view.focus(); }
            });
          }
        }).catch(function (err) { console.error(err); if (wajib) ta.setAttribute('required', 'required'); });
      });
    })
    .catch(function () { /* CDN tidak dapat dimuat: textarea biasa tetap dapat dipakai */ });
})();
</script>
