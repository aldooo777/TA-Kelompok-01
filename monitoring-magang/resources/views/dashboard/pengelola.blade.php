@extends('layouts.pdlk')

{{--
    Dashboard pengelola:
    - Staf UPT PP-ESTEM          : seluruh data PDLK
    - Koordinator PDLK Prodi /
      Koordinator Program Studi  : terbatas pada program studinya
--}}
@php
    use App\Support\Label;
    use App\Support\Peran;

    $peran = Peran::aktif();
    $staf = $peran === 'upt_staff';
    $cisUser = session('cis_user', []);
    $nama = trim((string) ($user?->name ?? $cisUser['nama'] ?? $cisUser['username'] ?? 'Pengguna'));

    $aktif = (int) ($statistikPeserta['active'] ?? 0);
    $selesai = (int) ($statistikPeserta['completed'] ?? 0);
    $tidakAktif = (int) ($statistikPeserta['inactive'] ?? 0);
    $perluDiproses = (int) (($statistikPendaftaran['registered'] ?? 0) + ($statistikPendaftaran['processing'] ?? 0));
    $maksJenis = max(1, (int) $pesertaPerJenis->max('total'));
@endphp

@section('title', 'Dashboard | Sistem Informasi PDLK')

@push('styles')
<style>
    .d-bars { display: grid; gap: 12px; }
    .d-bar-row { display: grid; grid-template-columns: 140px 1fr 36px; gap: 10px; align-items: center; font-size: 13px; }
    .d-bar-row span:first-child { color: var(--pd-text-soft); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .d-bar { height: 8px; border-radius: 99px; background: var(--pd-bg); overflow: hidden; }
    .d-bar i { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--pd-primary), var(--pd-accent)); }
    .d-bar-row b { text-align: right; }
    .d-date { flex: none; width: 46px; text-align: center; border-radius: 8px; background: var(--pd-primary-soft); color: var(--pd-primary); padding: 4px 0; line-height: 1.1; }
    .d-date b { display: block; font-size: 16px; }
    .d-date small { font-size: 11px; text-transform: uppercase; }
    .d-row-main { display: flex; gap: 12px; align-items: center; min-width: 0; }
</style>
@endpush

@section('content')
<div class="p-stack">
    @include('partials.flash')

    {{-- Sambutan --}}
    <section class="p-hero">
        <h2>Selamat datang, {{ $nama }}</h2>
        <p>
            {{ $staf
                ? 'Kelola lowongan, konten, dan data PDLK UPT PP-ESTEM dari satu tempat.'
                : 'Pantau mahasiswa PDLK pada program studi Anda.' }}
        </p>
        <div class="p-hero-meta">
            <span class="p-hero-chip"><i class="bi bi-person-badge"></i>{{ Peran::label() }}</span>
            @unless ($staf)
                <span class="p-hero-chip"><i class="bi bi-mortarboard"></i>{{ $namaProdiCakupan }}</span>
            @endunless
            @if ($periodeAktif)
                <span class="p-hero-chip"><i class="bi bi-flag"></i>{{ $periodeAktif->name }}</span>
            @endif
            <span class="p-hero-chip"><i class="bi bi-calendar3"></i>{{ tgl(now()->toDateString()) }}</span>
        </div>
    </section>

    {{-- Angka ringkasan --}}
    <div class="p-stats">
        @if ($staf)
            <a href="{{ route('kelola.lowongan.index') }}" class="p-stat">
                <span class="p-stat-icon"><i class="bi bi-briefcase"></i></span>
                <div><div class="p-stat-label">Lowongan dibuka</div><div class="p-stat-value">{{ $jumlahLowonganDibuka }}</div></div>
            </a>
            <div class="p-stat">
                <span class="p-stat-icon {{ $jumlahLowonganMendesak > 0 ? 'is-orange' : '' }}"><i class="bi bi-alarm"></i></span>
                <div><div class="p-stat-label">Tutup ≤ 7 hari</div><div class="p-stat-value">{{ $jumlahLowonganMendesak }}</div></div>
            </div>
            <a href="{{ route('kelola.postingan.index') }}" class="p-stat">
                <span class="p-stat-icon"><i class="bi bi-newspaper"></i></span>
                <div><div class="p-stat-label">Berita terbit</div><div class="p-stat-value">{{ $jumlahBerita }}</div></div>
            </a>
            <a href="{{ route('kelola.master.index', 'mitra') }}" class="p-stat">
                <span class="p-stat-icon is-green"><i class="bi bi-buildings"></i></span>
                <div><div class="p-stat-label">Mitra terdaftar</div><div class="p-stat-value">{{ (int) ($mitraStat->total ?? 0) }}</div></div>
            </a>
        @endif
        @if (sprint(2))
            @if ($staf)
                <a href="{{ route('kelola.pendaftaran.index') }}" class="p-stat">
                    <span class="p-stat-icon {{ $perluDiproses > 0 ? 'is-orange' : '' }}"><i class="bi bi-inbox"></i></span>
                    <div><div class="p-stat-label">Perlu diproses</div><div class="p-stat-value">{{ $perluDiproses }}</div></div>
                </a>
            @endif
            <a href="{{ route('peserta.index') }}" class="p-stat">
                <span class="p-stat-icon is-green"><i class="bi bi-person-check"></i></span>
                <div><div class="p-stat-label">Peserta berjalan</div><div class="p-stat-value">{{ $aktif }}</div></div>
            </a>
            @unless ($staf)
                <div class="p-stat">
                    <span class="p-stat-icon"><i class="bi bi-patch-check"></i></span>
                    <div><div class="p-stat-label">Selesai</div><div class="p-stat-value">{{ $selesai }}</div></div>
                </div>
                <div class="p-stat">
                    <span class="p-stat-icon is-red"><i class="bi bi-person-x"></i></span>
                    <div><div class="p-stat-label">Tidak aktif</div><div class="p-stat-value">{{ $tidakAktif }}</div></div>
                </div>
            @endunless
        @elseif (! $staf)
            <div class="p-stat">
                <span class="p-stat-icon"><i class="bi bi-briefcase"></i></span>
                <div><div class="p-stat-label">Lowongan dibuka</div><div class="p-stat-value">{{ $jumlahLowonganDibuka }}</div></div>
            </div>
            <div class="p-stat">
                <span class="p-stat-icon is-green"><i class="bi bi-buildings"></i></span>
                <div><div class="p-stat-label">Mitra</div><div class="p-stat-value">{{ (int) ($mitraStat->total ?? 0) }}</div></div>
            </div>
        @endif
    </div>

    <div class="p-grid-main">
        {{-- ================= KOLOM UTAMA ================= --}}
        <div class="p-stack">
            @if ($staf)
                {{-- Lowongan segera ditutup --}}
                <section class="p-card">
                    <div class="p-card-header">
                        <h2 class="p-card-title"><i class="bi bi-alarm"></i>Lowongan Segera Ditutup</h2>
                        <a href="{{ route('kelola.lowongan.index') }}" class="p-card-link">Kelola lowongan →</a>
                    </div>
                    @if ($lowonganSegeraTutup->isEmpty())
                        <p class="p-muted" style="margin:0">Tidak ada lowongan dengan batas pendaftaran dalam waktu dekat.</p>
                    @else
                        <ul class="p-list">
                            @foreach ($lowonganSegeraTutup as $low)
                                @php $tgl = \Carbon\Carbon::parse($low->registration_deadline); @endphp
                                <li>
                                    <div class="d-row-main">
                                        <span class="d-date"><b>{{ $tgl->format('d') }}</b><small>{{ $tgl->translatedFormat('M') }}</small></span>
                                        <div style="min-width:0">
                                            <div class="p-list-title">{{ $low->title }}</div>
                                            <div class="p-muted">{{ $low->partner_name }}</div>
                                        </div>
                                    </div>
                                    @if (sprint(2))
                                        <span class="p-badge">{{ $low->jumlah_pelamar }} pelamar</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Pelamar perlu diproses --}}
                @if (sprint(2))
                    <section class="p-card">
                        <div class="p-card-header">
                            <h2 class="p-card-title"><i class="bi bi-inbox"></i>Pelamar Perlu Diproses</h2>
                            <a href="{{ route('kelola.pendaftaran.index') }}" class="p-card-link">Kelola Pelamar →</a>
                        </div>
                        @if ($pelamarTerbaru->isEmpty())
                            <p class="p-muted" style="margin:0">Semua pendaftaran sudah diproses.</p>
                        @else
                            <div class="p-table-wrap">
                                <table class="p-table">
                                    <thead><tr><th>Pelamar</th><th>Lowongan</th><th>Status</th></tr></thead>
                                    <tbody>
                                        @foreach ($pelamarTerbaru as $p)
                                            <tr>
                                                <td><strong>{{ $p->name }}</strong><span class="p-muted">{{ $p->nim }} · {{ $p->prodi }}</span></td>
                                                <td>{{ $p->vacancy_title }}<span class="p-muted">{{ $p->partner_name }}</span></td>
                                                <td><span class="p-badge p-badge-{{ $p->status }}">{{ Label::of(Label::APPLICATION_STATUS, $p->status) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                @endif
            @else
                {{-- Daftar mahasiswa prodi --}}
                @if (sprint(2))
                    <section class="p-card">
                        <div class="p-card-header">
                            <h2 class="p-card-title"><i class="bi bi-mortarboard"></i>Mahasiswa PDLK Prodi</h2>
                            <a href="{{ route('peserta.index') }}" class="p-card-link">Lihat semua →</a>
                        </div>
                        @if ($daftarPesertaProdi->isEmpty())
                            <p class="p-muted" style="margin:0">Belum ada mahasiswa PDLK pada program studi ini.</p>
                        @else
                            <div class="p-table-wrap">
                                <table class="p-table">
                                    <thead><tr><th>Mahasiswa</th><th>Mitra / Kegiatan</th><th>Status</th><th></th></tr></thead>
                                    <tbody>
                                        @foreach ($daftarPesertaProdi as $p)
                                            <tr>
                                                <td><strong>{{ $p->name }}</strong><span class="p-muted">{{ $p->nim }}</span></td>
                                                <td>{{ $p->partner_name ?? '-' }}<span class="p-muted">{{ $p->activity_name ?? '-' }}</span></td>
                                                <td><span class="p-badge p-badge-{{ $p->status }}">{{ Label::of(Label::PARTICIPANT_STATUS, $p->status) }}</span></td>
                                                <td><a href="{{ route('peserta.show', $p->id) }}" class="p-btn p-btn-light p-btn-sm">Detail</a></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                @else
                    <section class="p-card">
                        <h2 class="p-card-title"><i class="bi bi-info-circle"></i>Pemantauan mahasiswa</h2>
                        <p class="p-card-subtitle">
                            Daftar mahasiswa PDLK program studi Anda akan tampil di sini setelah data peserta tersedia.
                            Sementara itu, Anda dapat melihat rekapitulasi dan lowongan yang sedang dibuka.
                        </p>
                        <div class="p-space-md" style="display:flex;gap:8px;flex-wrap:wrap">
                            <a href="{{ route('rekapitulasi') }}" class="p-btn p-btn-primary"><i class="bi bi-bar-chart"></i>Rekapitulasi</a>
                            <a href="{{ route('portal.lowongan.index') }}" class="p-btn p-btn-light"><i class="bi bi-briefcase"></i>Lowongan PDLK</a>
                        </div>
                    </section>
                @endif

                {{-- Belum mengisi monev --}}
                @if (sprint(3))
                    <section class="p-card">
                        <div class="p-card-header">
                            <h2 class="p-card-title"><i class="bi bi-exclamation-circle"></i>Belum Mengisi Monev</h2>
                        </div>
                        @if ($belumMonevProdi->isEmpty())
                            <p class="p-muted" style="margin:0">Tidak ada mahasiswa yang tertinggal pengisian monev.</p>
                        @else
                            <ul class="p-list">
                                @foreach ($belumMonevProdi as $b)
                                    <li>
                                        <div>
                                            <div class="p-list-title">{{ $b->name }}</div>
                                            <div class="p-muted">{{ $b->nim }} · {{ $b->partner_name ?? '-' }}</div>
                                        </div>
                                        <span class="p-badge p-badge-processing">{{ Label::of(Label::MONEV_TYPE, $b->type) }}{{ $b->deadline_at ? ' · ' . tgl($b->deadline_at, 'd M') : '' }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endif
            @endif

            {{-- Riwayat status terbaru --}}
            @if (sprint(2))
                <section class="p-card">
                    <div class="p-card-header">
                        <h2 class="p-card-title"><i class="bi bi-clock-history"></i>Perubahan Status Terbaru</h2>
                    </div>
                    @if ($riwayatStatus->isEmpty())
                        <p class="p-muted" style="margin:0">Belum ada perubahan status.</p>
                    @else
                        <ul class="p-list">
                            @foreach ($riwayatStatus as $r)
                                <li>
                                    <div>
                                        <div class="p-list-title">{{ $r->participant_name }}</div>
                                        <div class="p-muted">{{ $r->nim }} · {{ tgl($r->created_at, 'd M Y H:i') }}{{ $r->actor_name ? ' · oleh ' . $r->actor_name : '' }}</div>
                                    </div>
                                    <span class="p-badge p-badge-{{ $r->new_status }}">{{ Label::of(Label::PARTICIPANT_STATUS, $r->new_status) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        </div>

        {{-- ================= KOLOM SAMPING ================= --}}
        <div class="p-stack">
            @if ($staf)
                <section class="p-card">
                    <h2 class="p-card-title" style="margin-bottom:14px"><i class="bi bi-lightning"></i>Akses Cepat</h2>
                    <div class="p-quick">
                        <a href="{{ route('kelola.lowongan.create') }}"><i class="bi bi-plus-square"></i>Tambah lowongan</a>
                        <a href="{{ route('kelola.postingan.create') }}"><i class="bi bi-newspaper"></i>Tulis berita</a>
                        <a href="{{ route('kelola.galeri.create') }}"><i class="bi bi-images"></i>Album galeri</a>
                        <a href="{{ route('kelola.pengguna.index') }}"><i class="bi bi-people"></i>Pengguna &amp; Peran</a>
                    </div>
                </section>
            @endif

            @if (sprint(2))
                <section class="p-card">
                    <h2 class="p-card-title" style="margin-bottom:14px"><i class="bi bi-pie-chart"></i>Peserta per Jenis Kegiatan</h2>
                    <div class="d-bars">
                        @foreach ($pesertaPerJenis as $j)
                            <div class="d-bar-row">
                                <span title="{{ $j->name }}">{{ $j->name }}</span>
                                <div class="d-bar"><i style="width: {{ round($j->total / $maksJenis * 100) }}%"></i></div>
                                <b>{{ $j->total }}</b>
                            </div>
                        @endforeach
                    </div>
                    <p class="p-muted p-space-md" style="margin-bottom:0">
                        Flagship {{ (int) ($skemaPeserta->flagship ?? 0) }} · Mandiri {{ (int) ($skemaPeserta->mandiri ?? 0) }}
                    </p>
                </section>
            @endif

            @if (sprint(3) && $jadwalMonev->isNotEmpty())
                <section class="p-card">
                    <h2 class="p-card-title" style="margin-bottom:14px"><i class="bi bi-calendar-check"></i>Jadwal Monev</h2>
                    <ul class="p-list">
                        @foreach ($jadwalMonev as $j)
                            <li>
                                <div>
                                    <div class="p-list-title">{{ Label::of(Label::MONEV_TYPE, $j->type) }}</div>
                                    <div class="p-muted">{{ tgl($j->open_at, 'd M') }} – {{ $j->deadline_at ? tgl($j->deadline_at, 'd M Y') : 'tanpa tenggat' }}</div>
                                </div>
                                <span class="p-badge">{{ $j->jumlah_kirim }} terkirim</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (! $staf && sprint(2) && $sebaranMitraProdi->isNotEmpty())
                <section class="p-card">
                    <h2 class="p-card-title" style="margin-bottom:14px"><i class="bi bi-buildings"></i>Mitra Terbanyak</h2>
                    <ul class="p-list">
                        @foreach ($sebaranMitraProdi as $m)
                            <li><span>{{ $m->name }}</span><span class="p-badge">{{ $m->total }} mahasiswa</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (! $staf && sprint(3) && $skorMonevBagian->isNotEmpty())
                <section class="p-card">
                    <h2 class="p-card-title" style="margin-bottom:14px"><i class="bi bi-graph-up"></i>Rata-rata Skor Monev</h2>
                    <div class="d-bars">
                        @foreach ($skorMonevBagian as $s)
                            <div class="d-bar-row">
                                <span title="{{ $s->bagian }}">{{ $s->bagian }}</span>
                                <div class="d-bar"><i style="width: {{ min(100, round($s->rata_rata / 5 * 100)) }}%"></i></div>
                                <b>{{ $s->rata_rata }}</b>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if (! sprint(2))
                <section class="p-card">
                    <h2 class="p-card-title" style="margin-bottom:6px"><i class="bi bi-buildings"></i>Mitra PDLK</h2>
                    <p class="p-card-subtitle" style="margin-top:0">
                        {{ (int) ($mitraStat->total ?? 0) }} mitra terdaftar, {{ (int) ($mitraStat->cooperating ?? 0) }} bekerja sama,
                        {{ (int) ($mitraStat->in_process ?? 0) }} dalam proses.
                    </p>
                </section>
            @endif
        </div>
    </div>
</div>
@endsection
