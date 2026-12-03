@extends('layouts.pdlk')

@php
    use App\Support\Label;
    $baru = $peserta === null;
    $p = $peserta;
@endphp

@section('title', ($baru ? 'Tambah' : 'Ubah') . ' Mahasiswa Aktif | Monitoring PDLK')
@section('breadcrumb', 'Mahasiswa Aktif PDLK')
@section('page-title', $baru ? 'Tambah Mahasiswa Aktif PDLK' : 'Ubah Data Mahasiswa PDLK')

@section('content')
<div class="p-stack">
    @include('partials.flash')

    @if ($baru)
        <div class="p-alert p-alert-info">
            Untuk mahasiswa <strong>PDLK mandiri</strong> atau yang mendaftar lewat <strong>tautan eksternal mitra</strong>.
            Mahasiswa yang mendaftar lewat formulir sistem otomatis tercatat saat statusnya diubah menjadi Lulus.
        </div>
    @endif

    <form method="POST" class="p-card" action="{{ $baru ? route('peserta.store') : route('peserta.update', $p->id) }}">
        @csrf
        @unless ($baru) @method('PUT') @endunless

        <div class="p-form-grid">
            <div class="p-field p-span-2">
                <label for="name">Nama mahasiswa <span class="p-required">*</span></label>
                <div class="p-cari-mhs">
                    <input id="name" name="name" class="p-input" required maxlength="150" autocomplete="off"
                           value="{{ old('name', $p?->name) }}"
                           @if ($baru) data-cari="{{ route('peserta.cari-mahasiswa') }}" placeholder="Ketik minimal 3 huruf nama mahasiswa, lalu pilih" @endif>
                    @if ($baru)<div class="p-cari-hasil" hidden></div>@endif
                </div>
                @if ($baru)
                    <p class="p-help">Data diambil dari CIS{{ \App\Support\Peran::cakupanProdi() !== null ? ' dan hanya mahasiswa dari program studi Anda' : '' }}. NIM dan program studi terisi otomatis setelah nama dipilih.</p>
                @endif
            </div>
            <div class="p-field">
                <label for="nim">NIM <span class="p-required">*</span></label>
                <input id="nim" name="nim" class="p-input" required maxlength="30" value="{{ old('nim', $p?->nim) }}">
                @error('nim')<p class="p-error">{{ $message }}</p>@enderror
            </div>
            <div class="p-field">
                <label for="study_program_id">Program studi <span class="p-required">*</span></label>
                <select id="study_program_id" name="study_program_id" class="p-select" required>
                    <option value="">Pilih program studi</option>
                    @foreach ($prodiList as $pr)
                        <option value="{{ $pr->id }}" @selected((int) old('study_program_id', $p?->study_program_id) === (int) $pr->id)>{{ $pr->label }}</option>
                    @endforeach
                </select>
                @error('study_program_id')<p class="p-error">{{ $message }}</p>@enderror
            </div>
            <div class="p-field">
                <label for="period_id">Periode</label>
                <select id="period_id" name="period_id" class="p-select">
                    <option value="">Tanpa periode</option>
                    @foreach ($periodeList as $pr)
                        <option value="{{ $pr->id }}" @selected((int) old('period_id', $p?->period_id) === (int) $pr->id)>{{ $pr->label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="p-field">
                <label for="activity_type_id">Bentuk kegiatan <span class="p-required">*</span></label>
                <select id="activity_type_id" name="activity_type_id" class="p-select" required>
                    <option value="">Pilih bentuk kegiatan</option>
                    @foreach ($jenisList as $j)
                        <option value="{{ $j->id }}" @selected((int) old('activity_type_id', $p?->activity_type_id) === (int) $j->id)>{{ $j->label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="p-field">
                <label for="program_category">Kategori program</label>
                <select id="program_category" name="program_category" class="p-select">
                    <option value="">Belum ditentukan</option>
                    @foreach (Label::PROGRAM_CATEGORY as $v => $l)
                        <option value="{{ $v }}" @selected(old('program_category', $p?->program_category) === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="p-field">
                <label for="nama_mitra">Mitra <span class="p-required">*</span></label>
                <input id="nama_mitra" name="nama_mitra" class="p-input" required list="daftarMitra" value="{{ old('nama_mitra', $p?->partner_name) }}">
                <datalist id="daftarMitra">@foreach ($mitraList as $m)<option value="{{ $m }}">@endforeach</datalist>
                <p class="p-help">Mitra baru otomatis tersimpan.</p>
            </div>
            <div class="p-field">
                <label for="position">Posisi</label>
                <input id="position" name="position" class="p-input" maxlength="150" value="{{ old('position', $p?->position) }}">
            </div>
            <div class="p-field">
                <label for="start_date">Tanggal mulai</label>
                <input type="date" id="start_date" name="start_date" class="p-input" value="{{ old('start_date', $p?->start_date) }}">
            </div>
            <div class="p-field">
                <label for="end_date">Tanggal selesai</label>
                <input type="date" id="end_date" name="end_date" class="p-input" value="{{ old('end_date', $p?->end_date) }}">
                @error('end_date')<p class="p-error">{{ $message }}</p>@enderror
            </div>
            <div class="p-field">
                <label for="mentor_name">Nama mentor (mitra)</label>
                <input id="mentor_name" name="mentor_name" class="p-input" maxlength="150" value="{{ old('mentor_name', $p?->mentor_name) }}">
            </div>
            <div class="p-field">
                <label for="advisor_name">Dosen pembimbing</label>
                <input id="advisor_name" name="advisor_name" class="p-input" maxlength="150" value="{{ old('advisor_name', $p?->advisor_name) }}">
            </div>
            <div class="p-field p-span-2">
                <label for="location">Lokasi pelaksanaan</label>
                <input id="location" name="location" class="p-input" maxlength="200" value="{{ old('location', $p?->location) }}">
            </div>
        </div>

        <div class="p-form-actions">
            <a href="{{ $baru ? route('peserta.index') : route('peserta.show', $p->id) }}" class="p-btn p-btn-light">← Kembali</a>
            <button class="p-btn p-btn-primary">{{ $baru ? 'Simpan sebagai Mahasiswa Aktif' : 'Simpan Perubahan' }}</button>
        </div>
    </form>
</div>
@endsection


@if ($baru)
@push('scripts')
<style>
    .p-cari-mhs { position: relative; }
    .p-cari-hasil { position: absolute; left: 0; right: 0; top: 100%; margin-top: 4px; z-index: 30; background: #fff;
        border: 1px solid #d3dce8; border-radius: 8px; box-shadow: 0 8px 24px rgba(0, 53, 128, .12); max-height: 280px; overflow-y: auto; }
    .p-cari-hasil button { display: block; width: 100%; text-align: left; padding: 9px 12px; border: 0; background: none; cursor: pointer; font: inherit; font-size: 14px; }
    .p-cari-hasil button:hover { background: #e7f3fa; }
    .p-cari-hasil small { display: block; color: #6c757d; font-size: 12px; }
    .p-cari-hasil .p-cari-info { padding: 9px 12px; color: #6c757d; font-size: 13px; }
</style>
<script>
// Cari nama mahasiswa di CIS, lalu isi NIM dan program studi otomatis.
(function () {
  const nama = document.querySelector('#name[data-cari]');
  if (!nama) return;
  const kotak = nama.parentElement.querySelector('.p-cari-hasil');
  const nim = document.getElementById('nim');
  const prodi = document.getElementById('study_program_id');
  let timer, urutan = 0;

  function tutup() { kotak.hidden = true; kotak.innerHTML = ''; }
  function info(teks) { kotak.innerHTML = '<div class="p-cari-info"></div>'; kotak.firstChild.textContent = teks; kotak.hidden = false; }

  function pilih(m) {
    nama.value = m.nama;
    nim.value = m.nim;
    if (m.prodi_id && prodi.querySelector('option[value="' + m.prodi_id + '"]')) prodi.value = String(m.prodi_id);
    tutup();
  }

  nama.addEventListener('input', function () {
    clearTimeout(timer);
    const kata = nama.value.trim();
    if (kata.length < 3) { tutup(); return; }
    timer = setTimeout(function () {
      const ke = ++urutan;
      info('Mencari di CIS…');
      fetch(nama.dataset.cari + '?q=' + encodeURIComponent(kata), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (h) {
          if (ke !== urutan) return; // ada pencarian yang lebih baru
          if (!h.ok) { info(h.d.pesan || 'Pencarian gagal.'); return; }
          if (!h.d.length) { info('Mahasiswa tidak ditemukan. Anda tetap dapat mengisi NIM dan program studi secara manual.'); return; }
          kotak.innerHTML = '';
          h.d.forEach(function (m) {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = m.nama;
            const ket = document.createElement('small');
            ket.textContent = m.nim + ' · ' + (m.prodi || '-') + (m.sudah_aktif ? ' · sudah tercatat aktif' : '');
            b.appendChild(ket);
            b.addEventListener('mousedown', function (e) { e.preventDefault(); pilih(m); });
            kotak.appendChild(b);
          });
          kotak.hidden = false;
        })
        .catch(function () { if (ke === urutan) info('Pencarian gagal. Periksa koneksi lalu coba lagi.'); });
    }, 400);
  });

  nama.addEventListener('blur', function () { setTimeout(tutup, 150); });
  nama.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
})();
</script>
@endpush
@endif
