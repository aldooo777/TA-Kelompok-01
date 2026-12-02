@extends('layouts.pdlk')

@section('title', 'Kelola Pedoman PDLK | Sistem Informasi PDLK')
@section('breadcrumb', 'Konten Informasi / Pedoman PDLK')
@section('page-title', 'Pedoman PDLK')

@section('content')
<div class="p-stack">
    @include('partials.flash')

    <div class="p-card">
        <div class="p-card-header">
            <div>
                <h2 class="p-card-title">Daftar Dokumen Pedoman PDLK</h2>
                <p class="p-card-subtitle">Pedoman yang berstatus aktif dapat dilihat dan diunduh oleh publik (Guest).</p>
            </div>
            <a href="{{ route('kelola.pedoman.create') }}" class="p-btn p-btn-primary">+ Tambah Pedoman</a>
        </div>

        @if ($pedoman->isEmpty())
            <div class="p-empty">Belum ada dokumen pedoman. Klik <strong>+ Tambah Pedoman</strong> untuk mengunggah.</div>
        @else
            <div class="p-table-wrap">
                <table class="p-table">
                    <thead>
                        <tr>
                            <th>Urutan</th>
                            <th>Judul &amp; File</th>
                            <th>Tahun</th>
                            <th>Status Publik</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pedoman as $item)
                            @php
                                $ukuran = $item->file_size
                                    ? ($item->file_size >= 1048576 ? number_format($item->file_size / 1048576, 2) . ' MB' : max(1, (int) round($item->file_size / 1024)) . ' KB')
                                    : null;
                            @endphp
                            <tr>
                                <td>{{ $item->display_order ?? '—' }}</td>
                                <td>
                                    <strong>{{ $item->title }}</strong>
                                    @if ($item->description)
                                        <span class="p-muted">{{ ringkas($item->description, 90) }}</span>
                                    @endif
                                    @if ($item->file_name)
                                        <div class="p-muted" style="margin-top:4px">
                                            📄 {{ $item->file_name }}@if ($ukuran) ({{ $ukuran }})@endif
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $item->document_year ?? '—' }}</td>
                                <td>
                                    @if ($item->is_active)
                                        <span class="p-badge p-badge-published">Ditampilkan</span>
                                    @else
                                        <span class="p-badge p-badge-draft">Disembunyikan</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap">
                                    @if ($item->file_path)
                                        <a href="{{ file_url($item->file_path) }}" target="_blank" class="p-btn p-btn-light p-btn-sm">Lihat</a>
                                    @endif
                                    <a href="{{ route('kelola.pedoman.edit', $item->id) }}" class="p-btn p-btn-light p-btn-sm">Ubah</a>
                                    <form method="POST" action="{{ route('kelola.pedoman.toggle', $item->id) }}" style="display:inline">
                                        @csrf @method('PATCH')
                                        <button class="p-btn p-btn-light p-btn-sm">
                                            {{ $item->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('kelola.pedoman.destroy', $item->id) }}" style="display:inline"
                                          onsubmit="return confirm('Hapus dokumen pedoman ini secara permanen?')">
                                        @csrf @method('DELETE')
                                        <button class="p-btn p-btn-danger p-btn-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.paginasi', ['paginator' => $pedoman])
        @endif
    </div>
</div>
@endsection
