@extends('layouts.pdlk')

@php
    use App\Support\Label;

    $cisUser = session('cis_user', []);
    $namaMahasiswa = trim((string) ($pesertaAktif?->name ?? $user?->name ?? $cisUser['nama'] ?? $cisUser['username'] ?? 'Mahasiswa'));
    $namaDepan = explode(' ', $namaMahasiswa)[0];

    $totalDaftar = (int) ($statPendaftaran->total ?? 0);
    $totalDiproses = (int) ($statPendaftaran->diproses ?? 0);
    $totalLulus = (int) ($statPendaftaran->lulus ?? 0);
    $monevTertunda = (sprint(3) && $monev->isNotEmpty())
        ? $monev->filter(fn ($m) => $m->response_status !== 'submitted' && $m->open_at <= now()->toDateTimeString())->count()
        : 0;

    // Persentase durasi kegiatan
    $persen = null;
    if ($pesertaAktif && $pesertaAktif->start_date && $pesertaAktif->end_date) {
        $mulai = \Carbon\Carbon::parse($pesertaAktif->start_date)->startOfDay();
        $selesai = \Carbon\Carbon::parse($pesertaAktif->end_date)->endOfDay();
        $total = max(1, $mulai->diffInDays($selesai) + 1);
        $jalan = max(0, min($total, $mulai->diffInDays(now(), false) + 1));
        $persen = (int) round($jalan / $total * 100);
    }
@endphp

@section('title', 'Dashboard Mahasiswa | Sistem Informasi PDLK')

@push('styles')
<style>
    .m-progress { height: 8px; border-radius: 99px; background: var(--pd-border); overflow: hidden; }
    .m-progress span { display: block; height: 100%; background: linear-gradient(90deg, var(--pd-primary), var(--pd-accent)); }
    .m-kegiatan-head { display: flex; gap: 14px; align-items: center; }
    .m-kegiatan-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 22px; background: var(--pd-primary-soft); color: var(--pd-primary); flex: none; }
    .m-empty { text-align: center; padding: 18px 10px; }
    .m-empty i { font-size: 34px; color: #b7c3d4; }
    .m-empty h3 { margin: 10px 0 4px; font-size: 16px; }
    .m-empty p { margin: 0 0 14px; color: var(--pd-muted); }
</style>
@endpush

@section('content')
<div class="p-stack">
    @include('partials.flash')

    {{-- Sambutan --}}
    <section class="p-hero">
        <h2>Halo, {{ $namaDepan }}</h2>
        <p>Pantau pendaftaran dan kegiatan Pembelajaran di Luar Kampus (PDLK) kamu di sini.</p>
        <div class="p-hero-meta">
            <span class="p-hero-chip"><i class="bi bi-calendar3"></i>{{ tgl(now()->toDateString()) }}</span>
            @if ($periodeAktif)
                <span class="p-hero-chip"><i class="bi bi-flag"></i>{{ $periodeAktif->name }}</span>
            @endif
            @if ($nim)
                <span class="p-hero-chip"><i class="bi bi-person-vcard"></i>{{ $nim }}{{ $prodiMahasiswa ? ' · ' . $prodiMahasiswa : '' }}</span>
            @endif
        </div>
    </section>

    {{-- Ringkasan --}}
    <div class="p-stats">
        <div class="p-stat">
            <span class="p-stat-icon"><i class="bi bi-send"></i></span>
            <div><div class="p-stat-label">Pendaftaran dikirim</div><div class="p-stat-value">{{ $totalDaftar }}</div></div>
        </div>
        @if (sprint(2))
            <div class="p-stat">
                <span class="p-stat-icon is-orange"><i class="bi bi-hourglass-split"></i></span>
                <div><div class="p-stat-label">Sedang diproses</div><div class="p-stat-value">{{ $totalDiproses }}</div></div>
            </div>
            <div class="p-stat">
                <span class="p-stat-icon is-green"><i class="bi bi-patch-check"></i></span>
                <div><div class="p-stat-label">Diterima</div><div class="p-stat-value">{{ $totalLulus }}</div></div>
            </div>
        @endif
        @if (sprint(3))
            <div class="p-stat">
                <span class="p-stat-icon {{ $monevTertunda > 0 ? 'is-red' : 'is-green' }}"><i class="bi bi-clipboard-check"></i></span>
                <div><div class="p-stat-label">Monev belum diisi</div><div class="p-stat-value">{{ $monevTertunda }}</div></div>
            </div>
        @endif
    </div>

    <div class="p-grid-main">
        <div class="p-stack">
            {{-- Kegiatan PDLK saya --}}
            <section class="p-card" id="kegiatan-saya">
                <div class="p-card-header">
                    <h2 class="p-card-title"><i class="bi bi-person-workspace"></i>Kegiatan PDLK Saya</h2>
                    @if ($pesertaAktif)
                        <span class="p-badge p-badge-{{ $pesertaAktif->status }}">{{ Label::of(Label::PARTICIPANT_STATUS, $pesertaAktif->status) }}</span>
                    @endif
                </div>

                @if ($pesertaAktif)
                    <div class="m-kegiatan-head">
                        <span class="m-kegiatan-icon"><i class="bi bi-building"></i></span>
                        <div>
                            <div style="font-weight:700;font-size:16px">{{ $pesertaAktif->position ?: ($pesertaAktif->activity_name ?? 'Peserta PDLK') }}</div>
                            <div class="p-muted">{{ $pesertaAktif->partner_name ?? '-' }}{{ $pesertaAktif->activity_name ? ' · ' . $pesertaAktif->activity_name : '' }}</div>
                            <div class="p-muted">{{ $pesertaAktif->name }}</div>
                        </div>
                    </div>

                    @if ($persen !== null)
                        <div class="p-space-lg">
                            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px">
                                <span class="p-muted">{{ tgl($pesertaAktif->start_date) }} – {{ tgl($pesertaAktif->end_date) }}</span>
                                <strong>{{ $persen }}%</strong>
                            </div>
                            <div class="m-progress"><span style="width: {{ $persen }}%"></span></div>
                        </div>
                    @endif

                    <dl class="p-dl" style="margin-top:20px">
                        <dt>Periode</dt><dd>{{ $pesertaAktif->period_name ?? '-' }}</dd>
                        <dt>Lokasi</dt><dd>{{ $pesertaAktif->location ?? '-' }}</dd>
                        <dt>Pembimbing lapangan</dt><dd>{{ $pesertaAktif->mentor_name ?? '-' }}</dd>
                        <dt>Dosen pembimbing</dt><dd>{{ $pesertaAktif->advisor_name ?? '-' }}</dd>
                        @if ($pesertaAktif->stage)
                            <dt>Tahap</dt><dd>{{ Label::of(Label::STAGE, $pesertaAktif->stage) }}</dd>
                        @endif
                        @if ($pesertaAktif->work_mode)
                            <dt>Mode kerja</dt><dd>{{ Label::of(Label::WORK_MODE, $pesertaAktif->work_mode) }}</dd>
                        @endif
                    </dl>

                    @if ($pesertaAktif->status === 'inactive' && $pesertaAktif->inactive_reason)
                        <div class="p-alert p-alert-warning p-space-md"><strong>Keterangan:</strong> {{ $pesertaAktif->inactive_reason }}</div>
                    @endif

                    @if ($pesertaAktif->status === 'active' && (sprint(2) || sprint(3)))
                        <div class="p-space-lg" style="display:flex;gap:8px;flex-wrap:wrap">
                            @if (sprint(2))
                                <a href="{{ route('mahasiswa.progres.edit') }}" class="p-btn p-btn-primary"><i class="bi bi-pencil-square"></i>Perbarui progres</a>
                            @endif
                            @if (sprint(3))
                                <a href="{{ route('monitoring.index') }}" class="p-btn p-btn-light"><i class="bi bi-clipboard-check"></i>Isi monev</a>
                            @endif
                        </div>
                    @endif
                @else
                    <div class="m-empty">
                        <i class="bi bi-compass"></i>
                        <h3>Anda belum terdaftar sebagai peserta PDLK</h3>
                        <p>Cari lowongan yang sesuai minatmu, lalu kirim pendaftaran.</p>
                        <a href="{{ route('portal.lowongan.index') }}" class="p-btn p-btn-primary"><i class="bi bi-search"></i>Cari lowongan</a>
                    </div>
                @endif
            </section>

            {{-- Monitoring & evaluasi (Sprint 3) --}}
            @if (sprint(3) && $pesertaAktif)
                <section class="p-card">
                    <div class="p-card-header">
                        <h2 class="p-card-title"><i class="bi bi-clipboard-check"></i>Monitoring &amp; Evaluasi</h2>
                        <a href="{{ route('monitoring.index') }}" class="p-card-link">Lihat semua →</a>
                    </div>
                    @if ($monev->isEmpty())
                        <p class="p-muted" style="margin:0">Belum ada jadwal monev untuk periode ini.</p>
                    @else
                        <ul class="p-list">
                            @foreach ($monev as $m)
                                @php
                                    $sudahKirim = $m->response_status === 'submitted';
                                    $belumBuka = $m->open_at > now()->toDateTimeString();
                                @endphp
                                <li>
                                    <div>
                                        <div class="p-list-title">{{ Label::of(Label::MONEV_TYPE, $m->type) }}</div>
                                        <div class="p-muted">
                                            {{ $belumBuka ? 'Dibuka ' . tgl($m->open_at, 'd M Y') : ($m->deadline_at ? 'Tenggat ' . tgl($m->deadline_at, 'd M Y') : 'Tanpa tenggat') }}
                                        </div>
                                    </div>
                                    @if ($sudahKirim)
                                        <span class="p-badge p-badge-completed">Terkirim</span>
                                    @elseif ($belumBuka)
                                        <span class="p-badge">Belum dibuka</span>
                                    @else
                                        <a href="{{ route('monitoring.index') }}" class="p-btn p-btn-primary p-btn-sm">{{ $m->response_status === 'draft' ? 'Lanjutkan' : 'Isi sekarang' }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        </div>

        <div class="p-stack">
            {{-- Pendaftaran saya --}}
            <section class="p-card">
                <div class="p-card-header">
                    <h2 class="p-card-title"><i class="bi bi-send"></i>{{ sprint(2) ? 'Progres Pendaftaran' : 'Pendaftaran Saya' }}</h2>
                    @if (sprint(2))
                        <a href="{{ route('mahasiswa.pendaftaran.index') }}" class="p-card-link">Lihat semua →</a>
                    @endif
                </div>
                @if ($pendaftaranList->isEmpty())
                    <p class="p-muted" style="margin:0">Belum ada pendaftaran. <a href="{{ route('portal.lowongan.index') }}">Cari lowongan</a></p>
                @else
                    <ul class="p-list">
                        @foreach ($pendaftaranList as $item)
                            <li>
                                <div style="min-width:0">
                                    <div class="p-list-title">{{ $item->vacancy_title }}</div>
                                    <div class="p-muted">{{ $item->partner_name }} · {{ tgl($item->created_at, 'd M Y') }}</div>
                                    @if ($item->status === 'failed' && $item->notes)
                                        <div class="p-muted">Alasan: {{ $item->notes }}</div>
                                    @endif
                                    @if ($item->status === 'failed' && $item->notes)
                                        <div class="p-muted">Alasan: {{ $item->notes }}</div>
                                    @endif
                                </div>
                                @if (sprint(2))
                                    <span class="p-badge p-badge-{{ $item->status }}">{{ Label::of(Label::APPLICATION_STATUS, $item->status) }}</span>
                                @else
                                    <span class="p-badge p-badge-completed">Terkirim</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Lowongan terbaru --}}
            <section class="p-card">
                <div class="p-card-header">
                    <h2 class="p-card-title"><i class="bi bi-briefcase"></i>Lowongan Terbaru</h2>
                    <a href="{{ route('portal.lowongan.index') }}" class="p-card-link">Lihat semua →</a>
                </div>
                @if ($lowonganTerbaru->isEmpty())
                    <p class="p-muted" style="margin:0">Belum ada lowongan yang dibuka.</p>
                @else
                    <ul class="p-list">
                        @foreach ($lowonganTerbaru as $low)
                            @php
                                $sisa = $low->registration_deadline
                                    ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($low->registration_deadline)->startOfDay(), false)
                                    : null;
                            @endphp
                            <li>
                                <div style="min-width:0">
                                    <a href="{{ route('portal.lowongan.show', $low->slug) }}" class="p-list-title" style="text-decoration:none">{{ $low->title }}</a>
                                    <div class="p-muted">{{ $low->partner_name }}{{ $low->activity_name ? ' · ' . $low->activity_name : '' }}</div>
                                </div>
                                @if ($sisa !== null)
                                    <span class="p-badge {{ $sisa <= 7 ? 'p-badge-processing' : '' }}">{{ $sisa === 0 ? 'Hari ini' : $sisa . ' hari' }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
