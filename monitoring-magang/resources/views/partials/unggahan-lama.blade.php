{{--
    Berkas yang sudah dipilih sebelum formulir gagal validasi.
    Pakai di bawah input file: @include('partials.unggahan-lama', ['nama' => 'dokumen'])
    Untuk input multiple (name="lampiran[]") cukup tulis 'lampiran'.
--}}
@php
    $simpananLama = $errors->any() ? collect(session('unggahan_sementara', []))
        ->filter(fn ($d, $k) => $k === $nama || str_starts_with($k, $nama . '.')) : collect();
@endphp
@if ($simpananLama->isNotEmpty())
    <div class="p-upload-lama">
        @foreach ($simpananLama as $kunci => $d)
            <input type="hidden" name="_unggahan_lama[{{ $kunci }}]" value="1">
            <span><i class="bi bi-check-circle-fill"></i> {{ $d['nama'] }}</span>
        @endforeach
        <small>Berkas di atas sudah terunggah dan tetap dipakai. Pilih berkas lain hanya bila ingin mengganti.</small>
    </div>
    @php($namaInput = preg_replace('/\.([^.]+)/', '[$1]', $nama))
    <script>
        // Berkas lama sudah ada, jadi input file tidak wajib dipilih ulang
        document.querySelectorAll('input[type=file][name="{{ $namaInput }}"], input[type=file][name="{{ $namaInput }}[]"]')
            .forEach(function (el) { el.required = false; });
    </script>
@endif
