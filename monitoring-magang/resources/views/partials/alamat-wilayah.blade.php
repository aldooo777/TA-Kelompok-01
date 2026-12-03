{{--
    Alamat lengkap: jalan + desa/kelurahan, kecamatan, kabupaten/kota, provinsi.
    Pilihan wilayah dibaca dari public/data/wilayah (lihat SUMBER.txt di folder itu).
    Hasilnya digabung ke satu isian tersembunyi "{{ $nama }}", mis.
    "Jl. Sisingamangaraja No. 1, Desa Sitoluama, Kec. Laguboti, Kabupaten Toba, Sumatera Utara".
--}}
<div class="p-alamat" data-alamat data-sumber="{{ asset('data/wilayah') }}">
    <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}" data-hasil>

    <div class="p-form-grid">
        <div class="p-field">
            <label for="{{ $nama }}_provinsi" class="p-sublabel">Provinsi</label>
            <select id="{{ $nama }}_provinsi" class="p-select" data-tingkat="provinsi"><option value="">Memuat…</option></select>
        </div>
        <div class="p-field">
            <label for="{{ $nama }}_kabupaten" class="p-sublabel">Kabupaten / Kota</label>
            <select id="{{ $nama }}_kabupaten" class="p-select" data-tingkat="kabupaten" disabled><option value="">Pilih provinsi dulu</option></select>
        </div>
        <div class="p-field">
            <label for="{{ $nama }}_kecamatan" class="p-sublabel">Kecamatan</label>
            <select id="{{ $nama }}_kecamatan" class="p-select" data-tingkat="kecamatan" disabled><option value="">Pilih kabupaten/kota dulu</option></select>
        </div>
        <div class="p-field">
            <label for="{{ $nama }}_desa" class="p-sublabel">Desa / Kelurahan</label>
            <select id="{{ $nama }}_desa" class="p-select" data-tingkat="desa" disabled><option value="">Pilih kecamatan dulu</option></select>
        </div>
        <div class="p-field p-span-2">
            <label for="{{ $nama }}_jalan" class="p-sublabel">Jalan, nomor, RT/RW</label>
            <input id="{{ $nama }}_jalan" class="p-input" maxlength="120" data-tingkat="jalan" placeholder="Contoh: Jl. Sisingamangaraja No. 1">
        </div>
    </div>
    <p class="p-help" data-pratinjau>{{ $nilai ? 'Alamat tersimpan: ' . $nilai : 'Alamat akan tersusun otomatis dari pilihan di atas.' }}</p>
</div>

@once
@push('scripts')
<style>
    .p-alamat { border: 1px solid #d3dce8; border-radius: 10px; padding: 14px; background: #f8fafc; }
    .p-alamat * { box-sizing: border-box; }
    .p-alamat .p-form-grid { gap: 12px; }
    .p-sublabel { font-size: 13px; font-weight: 600; }
</style>
<script>
document.querySelectorAll('[data-alamat]').forEach(function (kotak) {
  const sumber = kotak.dataset.sumber;
  const hasil = kotak.querySelector('[data-hasil]');
  const pratinjau = kotak.querySelector('[data-pratinjau]');
  const el = {};
  kotak.querySelectorAll('[data-tingkat]').forEach(function (x) { el[x.dataset.tingkat] = x; });
  const cache = {};
  let dataProv = null;

  function ambil(berkas) {
    if (!cache[berkas]) cache[berkas] = fetch(sumber + '/' + berkas).then(function (r) { if (!r.ok) throw r; return r.json(); });
    return cache[berkas];
  }
  function isi(sel, daftar, kosong) {
    sel.innerHTML = '';
    const o = document.createElement('option'); o.value = ''; o.textContent = kosong; sel.appendChild(o);
    daftar.forEach(function (d, i) { const op = document.createElement('option'); op.value = String(i); op.textContent = d; sel.appendChild(op); });
    sel.disabled = daftar.length === 0;
  }
  function kosongkan(sel, teks) { isi(sel, [], teks); }
  const namaDesa = function (d) { return d.slice(1); };                       // "DSibuea" -> "Sibuea"
  const awalanDesa = function (d) { return d[0] === 'K' ? 'Kel. ' : 'Desa '; }; // K = kelurahan, D = desa

  // Gabungkan pilihan menjadi satu alamat untuk disimpan
  function susun() {
    if (!el.provinsi.value) return; // belum memilih apa pun: nilai lama tetap
    const kab = dataProv && el.kabupaten.value ? dataProv[el.kabupaten.value] : null;
    const kec = kab && el.kecamatan.value ? kab.kec[el.kecamatan.value] : null;
    const desa = kec && el.desa.value ? kec.desa[el.desa.value] : null;
    const bagian = [
      el.jalan.value.trim(),
      desa ? awalanDesa(desa) + namaDesa(desa) : '',
      kec ? 'Kec. ' + kec.n : '',
      kab ? kab.n : '',
      el.provinsi.selectedOptions[0].textContent,
    ].filter(Boolean);
    hasil.value = bagian.join(', ');
    pratinjau.textContent = 'Alamat yang disimpan: ' + hasil.value;
  }

  el.provinsi.addEventListener('change', function () {
    dataProv = null;
    kosongkan(el.kabupaten, 'Pilih provinsi dulu'); kosongkan(el.kecamatan, 'Pilih kabupaten/kota dulu'); kosongkan(el.desa, 'Pilih kecamatan dulu');
    const kode = el.provinsi.selectedOptions[0].dataset.kode;
    if (!kode) { susun(); return; }
    return ambil(kode + '.json').then(function (d) {
      dataProv = d;
      isi(el.kabupaten, d.map(function (x) { return x.n; }), 'Pilih kabupaten/kota');
      susun();
    });
  });
  el.kabupaten.addEventListener('change', function () {
    kosongkan(el.desa, 'Pilih kecamatan dulu');
    const kab = el.kabupaten.value ? dataProv[el.kabupaten.value] : null;
    if (kab) isi(el.kecamatan, kab.kec.map(function (x) { return x.n; }), 'Pilih kecamatan'); else kosongkan(el.kecamatan, 'Pilih kabupaten/kota dulu');
    susun();
  });
  el.kecamatan.addEventListener('change', function () {
    const kec = el.kecamatan.value ? dataProv[el.kabupaten.value].kec[el.kecamatan.value] : null;
    if (kec) isi(el.desa, kec.desa.map(namaDesa), 'Pilih desa/kelurahan'); else kosongkan(el.desa, 'Pilih kecamatan dulu');
    susun();
  });
  el.desa.addEventListener('change', susun);
  el.jalan.addEventListener('input', susun);

  // Isi pilihan provinsi, lalu pilih ulang wilayah dari alamat yang sudah tersimpan (saat Ubah)
  function pilih(sel, teks) {
    teks = (teks || '').toLowerCase();
    const op = Array.from(sel.options).find(function (o) { return o.value !== '' && o.textContent.toLowerCase() === teks; });
    if (op) { sel.value = op.value; sel.dispatchEvent(new Event('change')); return true; }
    return false;
  }
  ambil('provinsi.json').then(function (prov) {
    el.provinsi.innerHTML = '<option value="">Pilih provinsi</option>';
    prov.forEach(function (p, i) { const o = document.createElement('option'); o.value = String(i); o.dataset.kode = p.k; o.textContent = p.n; el.provinsi.appendChild(o); });

    const lama = hasil.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    if (lama.length < 2 || !pilih(el.provinsi, lama[lama.length - 1])) return; // alamat lama bukan format wilayah: biarkan
    const sisa = lama.slice(0, -1);
    const tunggu = function () { return new Promise(function (ok) { setTimeout(ok, 0); }); };
    (dataProv ? Promise.resolve() : ambil(el.provinsi.selectedOptions[0].dataset.kode + '.json').then(tunggu)).then(function () {
      if (!pilih(el.kabupaten, sisa[sisa.length - 1])) { el.jalan.value = sisa.join(', '); susun(); return; }
      sisa.pop();
      if (sisa.length && /^Kec\. /.test(sisa[sisa.length - 1]) && pilih(el.kecamatan, sisa[sisa.length - 1].slice(5))) {
        sisa.pop();
        if (sisa.length && /^(Desa|Kel\.) /.test(sisa[sisa.length - 1]) && pilih(el.desa, sisa[sisa.length - 1].replace(/^(Desa|Kel\.) /, ''))) sisa.pop();
      }
      el.jalan.value = sisa.join(', ');
      susun();
    });
  }).catch(function () {
    el.provinsi.innerHTML = '<option value="">Data wilayah tidak dapat dimuat</option>';
    pratinjau.textContent = 'Data wilayah tidak dapat dimuat. Alamat lama tetap tersimpan.';
  });
});
</script>
@endpush
@endonce
