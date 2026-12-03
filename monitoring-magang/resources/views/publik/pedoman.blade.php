@extends('layouts.publik')

@section('title', 'Pedoman PDLK')

@section('fullwidth')
@php
    $pedoman = $pedoman ?? collect();
    $daftarTahun = $daftarTahun ?? collect();
    $tahun = $tahun ?? '';
    $q = $q ?? '';
@endphp

<div class="flex flex-col w-full">

    {{-- 1. BANNER HALAMAN --}}
    <section class="relative w-full overflow-hidden"
             style="background: linear-gradient(135deg, rgba(0, 53, 128, 0.92) 0%, rgba(0, 85, 165, 0.88) 100%), url('{{ asset('images/kampus-del.jpg') }}'); background-size: cover; background-position: center;">
        <div class="absolute inset-0 pointer-events-none" style="background-image: radial-gradient(rgba(255, 255, 255, 0.12) 1.5px, transparent 1.5px); background-size: 24px 24px;"></div>

        <div class="relative z-10 max-w-7xl mx-auto px-margin-mobile md:px-margin pt-10 pb-16">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-[#8cc5dd] mb-3">
                <a class="hover:text-white transition-colors text-[#8cc5dd]" href="{{ route('beranda') }}">Beranda</a>
                <span>/</span>
                <span class="text-white font-semibold">Pedoman PDLK</span>
            </nav>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded bg-[#46166c] text-white font-label-sm text-label-sm uppercase tracking-wider mb-3 shadow-sm font-semibold">
                <i class="bi bi-journal-text"></i> DOKUMEN RESMI
            </span>

            <h1 class="text-white font-display-lg text-display-lg tracking-tight leading-tight mb-2">
                Pedoman &amp; Panduan PDLK
            </h1>
            <p class="text-white/90 font-body-lg text-body-lg max-w-3xl leading-relaxed">
                Unduh buku panduan pelaksanaan, pedoman teknis logbook, serta ketentuan Pembelajaran di Luar Kampus Institut Teknologi Del.
            </p>
        </div>

        <div class="relative w-full overflow-hidden leading-none z-10 -mb-1">
            <svg class="w-full h-12 block" preserveAspectRatio="none" viewBox="0 0 1440 60" xmlns="http://www.w3.org/2000/svg">
                <path d="M0,20 Q360,50 720,20 T1440,20 L1440,60 L0,60 Z" fill="#ffffff"></path>
            </svg>
        </div>
    </section>

    {{-- 2. FILTER & PENCARIAN --}}
    <section class="w-full bg-white border-b border-outline-variant/30 py-6 px-margin-mobile md:px-margin shadow-sm">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 overflow-x-auto w-full md:w-auto pb-1 md:pb-0">
                <a href="{{ route('pedoman.index', array_filter(['q' => $q])) }}"
                   class="px-5 py-2 rounded-full font-medium text-sm transition-all shrink-0 no-underline {{ $tahun === '' ? 'bg-[#1a81c2] text-white shadow-sm' : 'bg-white border border-outline-variant/40 text-on-surface-variant hover:bg-surface-container' }}">
                    Semua Tahun
                </a>
                @foreach ($daftarTahun as $dt)
                    @php $th = (string) $dt->tahun; @endphp
                    <a href="{{ route('pedoman.index', array_filter(['tahun' => $th, 'q' => $q])) }}"
                       class="px-5 py-2 rounded-full font-medium text-sm transition-all shrink-0 no-underline {{ $tahun === $th ? 'bg-[#1a81c2] text-white shadow-sm' : 'bg-white border border-outline-variant/40 text-on-surface-variant hover:bg-surface-container' }}">
                        {{ $th }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('pedoman.index') }}" class="relative w-full md:w-80">
                @if ($tahun !== '')
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                @endif
                <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-sm"></i>
                <input name="q" value="{{ $q }}"
                       class="w-full pl-10 pr-16 py-2 text-sm rounded-lg border border-outline-variant/40 bg-surface focus:bg-white focus:outline-none focus:border-[#1a81c2] transition-colors text-on-surface"
                       placeholder="Cari judul pedoman..." type="text">
                @if ($q !== '' || $tahun !== '')
                    <a href="{{ route('pedoman.index') }}"
                       class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-[#664780] font-semibold hover:underline">Reset</a>
                @endif
            </form>
        </div>
    </section>

    {{-- 3. DAFTAR DOKUMEN PEDOMAN --}}
    <section class="w-full bg-[#dce3eb] py-12 px-margin-mobile md:px-margin flex-1">
        <div class="max-w-7xl mx-auto">
            <div class="mb-8">
                <span class="font-label-sm text-label-sm text-[#46166c] uppercase tracking-widest font-bold block mb-1">REPOSITORI DOKUMEN</span>
                <h2 class="font-headline-lg text-headline-lg text-[#003580] tracking-tight">Daftar Dokumen Pedoman PDLK</h2>
                <div class="flex items-center gap-1 mt-2">
                    <span class="w-10 h-1 bg-[#1a81c2] rounded-full inline-block"></span>
                    <span class="w-5 h-1 bg-[#46166c] rounded-full inline-block"></span>
                </div>
            </div>

            @if ($pedoman->isEmpty())
                <div class="bg-white rounded-xl p-10 text-center text-on-surface-variant shadow-sm">
                    <i class="bi bi-journal-text text-4xl text-outline/40 block mb-2"></i>
                    <p class="font-headline-sm text-headline-sm text-[#003580]">Belum ada dokumen pedoman yang tersedia</p>
                    <p class="font-body-sm text-body-sm mt-1">Dokumen panduan yang dipublikasikan oleh Staf UPT PP-ESTEM akan tampil di sini.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ($pedoman as $g)
                        @php
                            $ukuran = $g->file_size
                                ? ($g->file_size >= 1048576 ? number_format($g->file_size / 1048576, 2) . ' MB' : max(1, (int) round($g->file_size / 1024)) . ' KB')
                                : null;
                            $isGanjil = $loop->iteration % 2 === 1;
                            $aksen = $isGanjil ? '#1a81c2' : '#46166c';
                        @endphp
                        <article class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all border border-outline-variant/20 overflow-hidden flex flex-col justify-between">
                            <div class="h-1 w-full" style="background-color: {{ $aksen }};"></div>
                            <div class="p-6 flex flex-col flex-1 justify-between gap-4">
                                <div class="flex items-start gap-4">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl shrink-0 {{ $isGanjil ? 'bg-sky-50 text-[#1a81c2]' : 'bg-purple-50 text-[#46166c]' }}">
                                        <i class="bi bi-file-earmark-pdf-fill"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                            @if ($g->document_year)
                                                <span class="px-2.5 py-0.5 rounded bg-[#46166c] text-white font-label-sm text-[11px] font-semibold">
                                                    Tahun {{ $g->document_year }}
                                                </span>
                                            @endif
                                            @if ($ukuran)
                                                <span class="px-2.5 py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-[11px]">
                                                    {{ $ukuran }}
                                                </span>
                                            @endif
                                        </div>
                                        <h3 class="font-headline-sm text-headline-sm text-[#003580] font-bold leading-snug mb-1.5">
                                            {{ $g->title }}
                                        </h3>
                                        @if ($g->description)
                                            <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed m-0">
                                                {{ teks_inline($g->description) }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <div class="pt-4 border-t border-surface-container flex flex-wrap items-center justify-between gap-3">
                                    <span class="text-xs text-on-surface-variant truncate max-w-[240px]" title="{{ $g->file_name }}">
                                        <i class="bi bi-paperclip text-[#1a81c2]"></i> {{ $g->file_name ?? 'Dokumen PDF' }}
                                    </span>

                                    <div class="flex items-center gap-2 shrink-0">
                                        @if ($g->file_path)
                                            <a href="{{ file_url($g->file_path) }}" target="_blank" rel="noopener"
                                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-[#003580] text-[#003580] hover:bg-[#003580] hover:text-white text-xs font-semibold transition-colors no-underline">
                                                <i class="bi bi-eye"></i><span>Lihat</span>
                                            </a>
                                            <a href="{{ route('pedoman.unduh', $g->id) }}"
                                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#003580] hover:bg-[#0055A5] text-white text-xs font-semibold transition-colors shadow-sm no-underline">
                                                <i class="bi bi-download"></i><span>Unduh</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

</div>
@endsection
