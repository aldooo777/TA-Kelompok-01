@extends('layouts.pdlk')

@section('title', 'Formulir Pendaftaran | Monitoring PDLK')
@section('breadcrumb', 'Formulir Pendaftaran')
@section('page-title', 'Formulir Pendaftaran PDLK')

@section('content')
    <div class="p-stack">
        @include('partials.flash')

        <div class="p-alert p-alert-info">
            Anda mendaftar pada <strong>{{ $lowongan->title }}</strong> — {{ $lowongan->partner_name }}
            ({{ $lowongan->activity_name }}).
            <a href="{{ route('portal.lowongan.show', $lowongan->slug) }}" target="_blank">Lihat kriteria</a>
        </div>

        <form method="POST" enctype="multipart/form-data" class="p-card"
            action="{{ route('mahasiswa.pendaftaran.store', $lowongan->slug) }}">
            @csrf

            <div class="p-card-header">
                <div>
                    <h2 class="p-card-title">Data Pendaftar</h2>
                    <p class="p-card-subtitle">NIM diverifikasi dengan data CIS akun Anda. Nama mengikuti data CIS.</p>
                </div>
            </div>

            <div class="p-form-grid">
                <div class="p-field">
                    <label for="nama">Nama</label>
                    <input id="nama" class="p-input" value="{{ $awal['nama'] }}" disabled>
                </div>

                <div class="p-field">
                    <label for="nim">NIM <span class="p-required">*</span></label>
                    <input id="nim" name="nim" class="p-input" required maxlength="30"
                        value="{{ old('nim', $awal['nim']) }}" @error('nim') aria-invalid="true" @enderror>
                    @error('nim')
                        <p class="p-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="p-field">
                    <label for="study_program_id">Program studi <span class="p-required">*</span></label>
                    <select id="study_program_id" name="study_program_id" class="p-select" required>
                        <option value="">Pilih program studi</option>
                        @foreach ($prodiList as $prodi)
                            <option value="{{ $prodi->id }}" @selected((int) old('study_program_id', $awal['study_program_id']) === (int) $prodi->id)>{{ $prodi->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="p-field">
                    <label for="semester">Semester <span class="p-required">*</span></label>
                    <input type="number" id="semester" name="semester" class="p-input" min="1" max="14"
                        required value="{{ old('semester') }}">
                </div>

                <div class="p-field">
                    <label for="gpa">IPK <span class="p-required">*</span></label>
                    <input type="text" id="gpa" name="gpa" class="p-input" inputmode="decimal" maxlength="4"
                        autocomplete="off" required value="{{ old('gpa') }}" placeholder="Contoh: 3.45" data-ipk>
                </div>

                <div class="p-field">
                    <label for="phone">No. HP / WhatsApp <span class="p-required">*</span></label>
                    <div class="p-input-group">
                        <span class="p-input-prefix">+62</span>
                        <input id="phone" name="phone" class="p-input" type="tel" inputmode="numeric"
                            autocomplete="tel-national" required value="{{ old('phone') }}" placeholder="81234567890"
                            maxlength="16">
                    </div>
                </div>

                <div class="p-field p-span-2">
                    <label for="email">Email <span class="p-required">*</span></label>
                    <input type="email" id="email" name="email" class="p-input" required
                        value="{{ old('email', $awal['email']) }}">
                </div>

                @if ($syarat->isEmpty())
                    <div class="p-field p-span-2">
                        <label for="dokumen">Berkas persyaratan (1 file PDF) <span class="p-required">*</span></label>
                        <input type="file" id="dokumen" name="dokumen" accept="application/pdf" class="p-input" required>
                        @include('partials.unggahan-lama', ['nama' => 'dokumen'])
                        <p class="p-help">
                            Gabungkan berkas berikut menjadi <strong>satu file PDF</strong> (maks. 9 MB):
                            KTM, KTP, CV, portofolio, transkrip nilai, dan surat pengantar.
                        </p>
                    </div>
                @else
                    <div class="p-span-2" style="border-top:1px solid var(--border);padding-top:16px">
                        <strong>Berkas persyaratan</strong>
                        <span class="p-optional">(setiap berkas 1 file PDF, maks. 2 MB; total maks. 9 MB)</span>
                    </div>
                    @foreach ($syarat as $b)
                        <div class="p-field">
                            <label for="berkas_{{ $b->id }}">
                                {{ $b->name }}
                                @if ($b->is_required)
                                    <span class="p-required">*</span>
                                @else
                                    <span class="p-optional">(tidak wajib)</span>
                                @endif
                            </label>
                            <input type="file" id="berkas_{{ $b->id }}" name="berkas[{{ $b->id }}]" accept="application/pdf"
                                class="p-input" data-maks-mb="2" @if ($b->is_required) required @endif>
                            @include('partials.unggahan-lama', ['nama' => 'berkas.' . $b->id])
                        </div>
                    @endforeach
                @endif

                @if ($fields->isNotEmpty())
                    <div class="p-span-2" style="border-top:1px solid var(--border);padding-top:16px">
                        <strong>Isian tambahan dari mitra</strong> <span class="p-optional">(tidak wajib)</span>
                    </div>
                    @foreach ($fields as $field)
                        <div class="p-field {{ $field->field_type === 'textarea' ? 'p-span-2' : '' }}">
                            <label for="tambahan_{{ $field->id }}">{{ $field->label }}</label>
                            @if ($field->field_type === 'textarea')
                                <textarea id="tambahan_{{ $field->id }}" name="tambahan[{{ $field->id }}]" class="p-textarea" rows="4">{{ old('tambahan.' . $field->id) }}</textarea>
                            @else
                                <input id="tambahan_{{ $field->id }}" name="tambahan[{{ $field->id }}]"
                                    class="p-input"
                                    type="{{ $field->field_type === 'number' ? 'number' : ($field->field_type === 'url' ? 'url' : 'text') }}"
                                    value="{{ old('tambahan.' . $field->id) }}">
                            @endif
                        </div>
                    @endforeach
                @endif

                <div class="p-field p-span-2">
                    <label class="p-check">
                        <input type="checkbox" name="persetujuan" value="1" @checked(old('persetujuan'))>
                        Saya menyatakan data yang diisi benar dan bersedia mengikuti PDLK hingga selesai bila dinyatakan
                        lulus.
                    </label>
                </div>
            </div>

            <div class="p-form-actions">
                <a href="{{ route('portal.lowongan.show', $lowongan->slug) }}" class="p-btn p-btn-light">← Kembali ke
                    lowongan</a>
                <button class="p-btn p-btn-primary">Kirim Pendaftaran →</button>
            </div>
        </form>
    </div>
@endsection


@push('scripts')
    <script>
        // IPK: hanya angka 0.00 - 4.00, titik desimal ditambahkan otomatis (345 -> 3.45).
        // Angka yang membuat IPK lebih dari 4.00 langsung ditolak dan muncul pesan merah.
        document.querySelectorAll('input[data-ipk]').forEach(function(el) {
            const pesan = document.createElement('p');
            pesan.className = 'p-error';
            pesan.hidden = true;
            pesan.textContent = 'IPK tidak boleh lebih dari 4.00.';
            el.after(pesan);
            let timer;

            function tampilkanTolak() {
                pesan.hidden = false;
                el.setAttribute('aria-invalid', 'true');
                clearTimeout(timer);
                timer = setTimeout(function() {
                    pesan.hidden = true;
                    el.removeAttribute('aria-invalid');
                }, 3000);
            }

            function rapikan(teks) {
                let angka = '',
                    ditolak = false;
                for (const c of String(teks).replace(',', '.').replace(/[^0-9]/g, '')) {
                    const calon = angka + c;
                    if (calon.length > 3) break;
                    const nilai = calon.length === 1 ? Number(calon) : Number(calon[0] + '.' + calon.slice(1));
                    if (nilai <= 4) angka = calon;
                    else ditolak = true;
                }
                return {
                    teks: angka.length <= 1 ? angka : angka[0] + '.' + angka.slice(1),
                    ditolak: ditolak
                };
            }

            el.addEventListener('input', function() {
                const h = rapikan(el.value);
                el.value = h.teks;
                if (h.ditolak) tampilkanTolak();
            });
            el.addEventListener('blur', function() {
                if (el.value !== '') el.value = Number(el.value).toFixed(2);
            });
            if (el.form) {
                el.form.addEventListener('submit', function(e) {
                    const n = Number(el.value);
                    if (el.value !== '' && (isNaN(n) || n < 0 || n > 4)) {
                        e.preventDefault();
                        tampilkanTolak();
                        el.focus();
                    }
                });
            }
            if (el.value !== '') el.value = rapikan(el.value).teks;
        });
    </script>
@endpush
