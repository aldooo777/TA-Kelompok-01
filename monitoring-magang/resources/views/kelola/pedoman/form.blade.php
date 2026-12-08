@extends('layouts.pdlk')

@php
    $baru = $pedoman === null;
@endphp

@section('title', ($baru ? 'Tambah' : 'Ubah') . ' Pedoman PDLK | Sistem Informasi PDLK')
@section('breadcrumb', 'Konten Informasi / Pedoman PDLK')
@section('page-title', $baru ? 'Tambah Pedoman PDLK' : 'Ubah Pedoman PDLK')

@section('content')
    <div class="p-stack">
        @include('partials.flash')

        <form method="POST" enctype="multipart/form-data" class="p-card"
            action="{{ $baru ? route('kelola.pedoman.store') : route('kelola.pedoman.update', $pedoman->id) }}">
            @csrf
            @unless ($baru)
                @method('PUT')
            @endunless

            <div class="p-card-header">
                <div>
                    <h2 class="p-card-title">Informasi Dokumen Pedoman</h2>
                    <p class="p-card-subtitle">Unggah panduan pelaksanaan atau pedoman teknis PDLK dalam format PDF/DOCX.</p>
                </div>
            </div>

            <div class="p-form-grid">
                <div class="p-field p-span-2">
                    <label for="title">Judul Pedoman <span class="p-required">*</span></label>
                    <input id="title" name="title" class="p-input" maxlength="255" required
                        value="{{ old('title', $pedoman?->title) }}"
                        placeholder="Contoh: Panduan Pelaksanaan PDLK IT Del 2026">
                </div>

                <div class="p-field">
                    <label for="document_year">Tahun Terbit <span class="p-optional">(opsional)</span></label>
                    <input id="document_year" name="document_year" type="number" min="2000" max="2100"
                        class="p-input" value="{{ old('document_year', $pedoman?->document_year ?? date('Y')) }}">
                </div>

                <div class="p-field">
                    <label for="display_order">Urutan Tampil <span class="p-optional">(angka kecil tampil lebih
                            atas)</span></label>
                    <input id="display_order" name="display_order" type="number" min="0" class="p-input"
                        value="{{ old('display_order', $pedoman?->display_order ?? 1) }}">
                </div>

                <div class="p-field p-span-2">
                    <label for="description">Deskripsi Singkat <span class="p-optional">(opsional)</span></label>
                    <textarea id="description" name="description" class="p-textarea" rows="4" data-editor
                        placeholder="Ringkasan isi atau peruntukan pedoman ini...">{{ old('description', $pedoman?->description) }}</textarea>
                </div>

                <div class="p-field p-span-2">
                    <label for="file">
                        File Pedoman @if ($baru)
                            <span class="p-required">*</span>
                        @else
                            <span class="p-optional">(kosongkan jika tidak ingin mengganti file)</span>
                        @endif
                        <span class="p-optional">(PDF/DOC/DOCX, maks. 9 MB)</span>
                    </label>
                    <input type="file" id="file" name="file" accept=".pdf,.doc,.docx,application/pdf"
                        class="p-input" @if ($baru) required @endif>
                    @if ($pedoman?->file_path)
                        <div class="p-muted" style="margin-top:8px">
                            File saat ini: <a href="{{ file_url($pedoman->file_path) }}"
                                target="_blank"><strong>{{ $pedoman->file_name }}</strong></a>
                        </div>
                    @endif
                </div>

                <div class="p-field p-span-2">
                    <input type="hidden" name="is_active" value="0">
                    <label class="p-check">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $baru || $pedoman->is_active))>
                        Tampilkan di halaman Pedoman publik (Guest)
                    </label>
                </div>
            </div>

            <div class="p-form-actions">
                <a href="{{ route('kelola.pedoman.index') }}" class="p-btn p-btn-light">← Kembali</a>
                <button class="p-btn p-btn-primary">{{ $baru ? 'Simpan Pedoman' : 'Simpan Perubahan' }}</button>
            </div>
        </form>
    </div>
@endsection
