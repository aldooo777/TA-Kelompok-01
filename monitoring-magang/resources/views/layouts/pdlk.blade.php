{{--
    Kerangka halaman setelah login untuk SEMUA peran
    (Mahasiswa, Staf UPT, Koordinator PDLK Prodi, Koordinator Program Studi).
    Menu ditentukan oleh peran aktif; tampilan memakai public/css/pdlk-app.css.
--}}
@php
    $cisUser = session('cis_user', []);
    $peranAktif = \App\Support\Peran::aktif();
    $roleLabel = \App\Support\Peran::label();
    $semuaPeran = array_keys(\App\Support\Peran::semua());
    $pdlkUser = \App\Support\Peran::user();
    $username = $cisUser['username'] ?? 'Pengguna';
    $email = $pdlkUser?->email ?? ($cisUser['email'] ?? '');

    $displayName = trim((string) ($pdlkUser?->name ?? $cisUser['nama'] ?? $cisUser['name'] ?? $username));
    $nameParts = preg_split('/\s+/', $displayName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initial = strtoupper(
        substr($nameParts[0] ?? $username, 0, 1)
        . (count($nameParts) > 1 ? substr($nameParts[count($nameParts) - 1], 0, 1) : '')
    );

    // Cakupan prodi untuk koordinator / kaprodi
    $cakupan = in_array($peranAktif, ['pdlk_coordinator', 'program_head'], true) ? \App\Support\Peran::cakupanProdi() : null;
    $labelCakupan = $cakupan
        ? \App\Support\Sql::all("SELECT level || ' ' || name AS label FROM study_programs WHERE id IN (" . implode(',', array_map('intval', $cakupan)) . ') ORDER BY level, name')->pluck('label')->implode(', ')
        : null;

    // Data master yang tampil di menu "Data Master" (struktur & kontak masuk menu Konten)
    $masterMenu = collect(\App\Support\MasterData::all())->except(['struktur-organisasi', 'kontak']);

    /*
     * Menu per peran: [label, ikon, url, aktif?, submenu[]]
     * Submenu: [label, url]
     */
    $menu = [];
    $menu[] = ['Dashboard', 'bi-grid', route('dashboard'), request()->routeIs('dashboard'), []];

    if ($peranAktif === 'student') {
        $menu[] = ['Lowongan PDLK', 'bi-briefcase', route('portal.lowongan.index'), request()->routeIs('portal.lowongan.*', 'mahasiswa.pendaftaran.*'), array_filter([
            ['Cari Lowongan', route('portal.lowongan.index')],
            ['Status Pendaftaran', route('mahasiswa.pendaftaran.index')],
        ])];
        // Sprint 2: tahap & mode pelaksanaan (PB-09) dan isi monev (PB-11)
        if (sprint(2)) {
            $menu[] = ['Kegiatan Saya', 'bi-person-workspace', route('mahasiswa.progres.edit'), request()->routeIs('mahasiswa.progres.*'), []];
            $menu[] = ['Monev', 'bi-clipboard-check', route('monitoring.index'), request()->routeIs('monitoring.*'), []];
        }
    } elseif ($peranAktif === 'upt_staff') {
        $menu[] = ['Data Master', 'bi-database', '#', request()->routeIs('kelola.master.*') && ! in_array(request()->route('master'), ['struktur-organisasi', 'kontak'], true),
            $masterMenu->map(fn ($def, $kunci) => [$def['title'], route('kelola.master.index', $kunci)])->values()->all()];
        $menu[] = ['Pengguna', 'bi-people', route('kelola.pengguna.index'), request()->routeIs('kelola.pengguna.*'), []];
        $menu[] = ['Lowongan', 'bi-briefcase', '#', request()->routeIs('kelola.lowongan.*', 'kelola.pendaftaran.*'), [
            ['Kelola Lowongan', route('kelola.lowongan.index')],
            ['Kelola Pelamar', route('kelola.pendaftaran.index')],
        ]];
        // Sprint 2: peserta (PB-08, PB-09) dan monev (PB-10)
        if (sprint(2)) {
            $menu[] = ['Peserta', 'bi-mortarboard', route('peserta.index'), request()->routeIs('peserta.*'), []];
            $menu[] = ['Monev', 'bi-clipboard-check', '#', request()->routeIs('kelola.kuesioner.*', 'kelola.jadwal-monev.*', 'rekap-monev.*'), [
                ['Kuesioner', route('kelola.kuesioner.index')],
                ['Jadwal Monev', route('kelola.jadwal-monev.index')],
                ['Pemantauan Pengisian', route('rekap-monev.index')],
            ]];
        }
        // Sprint 3: konten informasi (PB-13, PB-15, PB-17) serta rekapitulasi dan ekspor (PB-14)
        if (sprint(3)) {
            $menu[] = ['Konten', 'bi-newspaper', '#', request()->routeIs('kelola.postingan.*', 'kelola.hasil.*', 'kelola.galeri.*')
                || (request()->routeIs('kelola.master.*') && in_array(request()->route('master'), ['struktur-organisasi', 'kontak'], true)), [
                ['Berita', route('kelola.postingan.index')],
                ['Pengumuman Hasil', route('kelola.hasil.index')],
                ['Galeri Kegiatan', route('kelola.galeri.index')],
                ['Struktur Organisasi', route('kelola.master.index', 'struktur-organisasi')],
                ['Kontak', route('kelola.master.index', 'kontak')],
            ]];
            $menu[] = ['Laporan', 'bi-bar-chart', '#', request()->routeIs('rekapitulasi'), [
                ['Rekapitulasi Peserta', route('rekapitulasi')],
                ['Ekspor Data Pendaftar', route('kelola.pendaftaran.ekspor')],
            ]];
        }
    } elseif (in_array($peranAktif, ['pdlk_coordinator', 'program_head'], true)) {
        $menu[] = ['Lowongan PDLK', 'bi-briefcase', route('portal.lowongan.index'), request()->routeIs('portal.lowongan.*'), []];
        // Sprint 2: pemantauan peserta (PB-12) dan monev prodi (PB-10)
        if (sprint(2)) {
            $menu[] = ['Mahasiswa PDLK', 'bi-mortarboard', route('peserta.index'), request()->routeIs('peserta.*'), array_values(array_filter([
                ['Daftar Mahasiswa Prodi', route('peserta.index')],
                $peranAktif === 'pdlk_coordinator' ? ['Tambah Peserta', route('peserta.create')] : null,
            ]))];
            $menu[] = ['Monev Prodi', 'bi-clipboard-data', route('rekap-monev.index'), request()->routeIs('rekap-monev.*'), []];
        }
        // Sprint 3: rekapitulasi (PB-14)
        if (sprint(3)) {
            $menu[] = ['Rekapitulasi', 'bi-bar-chart', route('rekapitulasi'), request()->routeIs('rekapitulasi'), []];
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Informasi PDLK')</title>
    <link rel="icon" href="{{ asset('images/logo-del.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pdlk-app.css') }}">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--pd-bg);
            color: var(--pd-text);
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }
        a { color: var(--pd-primary); }
        h1, h2, h3, h4 { color: var(--pd-text); }

        /* ---------- Header ---------- */
        .pd-header { position: sticky; top: 0; z-index: 40; background: #fff; border-bottom: 1px solid var(--pd-border); }
        .pd-header::before { content: ""; display: block; height: 3px; background: linear-gradient(90deg, var(--pd-primary-dark), var(--pd-accent)); }
        .pd-bar { max-width: 1360px; margin: 0 auto; padding: 0 20px; height: 64px; display: flex; align-items: center; gap: 18px; }
        .pd-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; flex: none; }
        .pd-brand img { width: 36px; height: 36px; object-fit: contain; }
        .pd-brand b { display: block; font-size: 15px; color: var(--pd-text); line-height: 1.2; }
        .pd-brand small { display: block; font-size: 11px; color: var(--pd-muted); }

        .pd-nav { display: flex; align-items: center; gap: 2px; flex: 1; }
        .pd-nav > a, .pd-nav summary {
            display: flex; align-items: center; gap: 7px;
            padding: 8px 10px; border-radius: 8px;
            color: var(--pd-text-soft); font-weight: 600; font-size: 14px;
            text-decoration: none; cursor: pointer; list-style: none; white-space: nowrap;
        }
        .pd-nav summary::-webkit-details-marker { display: none; }
        .pd-nav > a:hover, .pd-nav summary:hover { background: var(--pd-bg); color: var(--pd-text); }
        .pd-nav .is-active, .pd-nav .is-active > summary { background: var(--pd-primary-soft); color: var(--pd-primary); }
        .pd-nav > a > .bi:first-child, .pd-nav summary > .bi:first-child { display: none; }
        .pd-nav .bi-chevron-down { font-size: 11px; opacity: .7; }

        details.pd-drop { position: relative; }
        .pd-menu {
            position: absolute; top: calc(100% + 6px); left: 0; min-width: 210px;
            background: #fff; border: 1px solid var(--pd-border); border-radius: 10px;
            box-shadow: 0 12px 28px rgba(16, 32, 64, .12); padding: 6px; z-index: 50;
        }
        .pd-menu a, .pd-menu button {
            display: flex; align-items: center; gap: 8px; width: 100%;
            padding: 8px 10px; border: 0; border-radius: 7px; background: none;
            color: var(--pd-text); font: inherit; font-size: 14px; text-align: left; text-decoration: none; cursor: pointer;
        }
        .pd-menu a:hover, .pd-menu button:hover { background: var(--pd-bg); color: var(--pd-primary); }
        .pd-menu hr { border: 0; border-top: 1px solid var(--pd-border); margin: 6px 0; }
        .pd-menu-label { padding: 6px 10px 2px; font-size: 11px; font-weight: 700; color: var(--pd-muted); text-transform: uppercase; letter-spacing: .04em; }

        .pd-tools { display: flex; align-items: center; gap: 8px; margin-left: auto; flex: none; }
        .pd-icon-btn > summary {
            position: relative; width: 38px; height: 38px; border-radius: 50%;
            display: grid; place-items: center; cursor: pointer; list-style: none; color: var(--pd-text-soft);
        }
        .pd-icon-btn > summary::-webkit-details-marker { display: none; }
        .pd-icon-btn > summary:hover { background: var(--pd-bg); }
        .pd-dot { position: absolute; top: 6px; right: 6px; min-width: 16px; height: 16px; padding: 0 4px; border-radius: 8px; background: var(--pd-danger); color: #fff; font-size: 10px; font-weight: 700; display: grid; place-items: center; }
        .pd-icon-btn .pd-menu { left: auto; right: 0; width: 300px; }

        .pd-user > summary { display: flex; align-items: center; gap: 10px; padding: 4px 8px 4px 4px; border-radius: 999px; cursor: pointer; list-style: none; border: 1px solid var(--pd-border); }
        .pd-user > summary::-webkit-details-marker { display: none; }
        .pd-user > summary:hover { background: var(--pd-bg); }
        .pd-avatar { width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; background: var(--pd-primary); color: #fff; font-weight: 700; font-size: 13px; flex: none; }
        .pd-user-text b { display: block; font-size: 13px; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pd-user-text small { display: block; font-size: 11px; color: var(--pd-primary); font-weight: 600; }
        .pd-user .pd-menu { left: auto; right: 0; width: 260px; }
        .pd-user-card { padding: 10px; }
        .pd-user-card b { display: block; }
        .pd-user-card span { display: block; font-size: 12px; color: var(--pd-muted); word-break: break-all; }

        .pd-burger { display: none; margin-left: auto; width: 40px; height: 40px; border: 1px solid var(--pd-border); border-radius: 8px; background: #fff; font-size: 20px; cursor: pointer; }

        /* ---------- Konten ---------- */
        .pd-main { flex: 1; width: 100%; max-width: 1280px; margin: 0 auto; padding: 28px 20px 48px; }
        .pd-flash > * { margin-bottom: 16px; }
        .pd-footer { border-top: 1px solid var(--pd-border); background: #fff; color: var(--pd-muted); font-size: 12px; }
        .pd-footer div { max-width: 1280px; margin: 0 auto; padding: 16px 20px; display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .pd-footer a { color: var(--pd-muted); }

        @media (max-width: 1200px) {
            .pd-burger { display: grid; place-items: center; }
            .pd-nav {
                display: none; position: absolute; left: 0; right: 0; top: 67px;
                flex-direction: column; align-items: stretch; gap: 2px;
                background: #fff; border-bottom: 1px solid var(--pd-border); padding: 10px 16px 16px;
                box-shadow: 0 12px 24px rgba(16, 32, 64, .08);
            }
            .pd-nav.is-open { display: flex; }
            .pd-menu { position: static; box-shadow: none; border: 0; padding: 0 0 0 26px; }
            .pd-tools { margin-left: 0; }
            .pd-user-text { display: none; }
            .pd-nav > a > .bi:first-child, .pd-nav summary > .bi:first-child { display: inline-block; width: 18px; }
        }
        @media (max-width: 520px) {
            .pd-brand small { display: none; }
            .pd-main { padding: 20px 14px 40px; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <header class="pd-header">
        <div class="pd-bar">
            <a href="{{ route('dashboard') }}" class="pd-brand">
                <img src="{{ asset('images/logo-del.png') }}" alt="Logo IT Del">
                <span><b>Sistem Informasi PDLK</b><small>UPT PP-ESTEM · Institut Teknologi Del</small></span>
            </a>

            <nav class="pd-nav" id="pdNav" aria-label="Menu utama">
                @foreach ($menu as [$label, $ikon, $url, $aktif, $sub])
                    @if (empty($sub))
                        <a href="{{ $url }}" class="{{ $aktif ? 'is-active' : '' }}"><i class="bi {{ $ikon }}"></i>{{ $label }}</a>
                    @else
                        <details class="pd-drop {{ $aktif ? 'is-active' : '' }}">
                            <summary><i class="bi {{ $ikon }}"></i>{{ $label }}<i class="bi bi-chevron-down"></i></summary>
                            <div class="pd-menu">
                                @foreach ($sub as [$subLabel, $subUrl])
                                    <a href="{{ $subUrl }}">{{ $subLabel }}</a>
                                @endforeach
                            </div>
                        </details>
                    @endif
                @endforeach
            </nav>

            <div class="pd-tools">

                <details class="pd-drop pd-user">
                    <summary>
                        <span class="pd-avatar">{{ $initial }}</span>
                        <span class="pd-user-text"><b>{{ $displayName }}</b><small>{{ $roleLabel }}</small></span>
                        <i class="bi bi-chevron-down" style="font-size:11px;color:var(--pd-muted)"></i>
                    </summary>
                    <div class="pd-menu">
                        <div class="pd-user-card">
                            <b>{{ $displayName }}</b>
                            @if ($email)<span>{{ $email }}</span>@endif
                            @if ($labelCakupan)<span>Prodi: {{ $labelCakupan }}</span>@endif
                        </div>
                        @if (count($semuaPeran) > 1)
                            <hr>
                            <div class="pd-menu-label">Ganti peran</div>
                            @foreach ($semuaPeran as $kodePeran)
                                @continue($kodePeran === $peranAktif)
                                <form method="POST" action="{{ route('peran.ganti', $kodePeran) }}">
                                    @csrf
                                    <button type="submit"><i class="bi bi-arrow-left-right"></i>{{ \App\Support\Peran::label($kodePeran) }}</button>
                                </form>
                            @endforeach
                        @endif
                        <hr>
                        <a href="{{ route('beranda') }}"><i class="bi bi-globe2"></i>Situs informasi PDLK</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" style="color:var(--pd-danger)"><i class="bi bi-box-arrow-right"></i>Keluar</button>
                        </form>
                    </div>
                </details>
            </div>

            <button type="button" class="pd-burger" aria-label="Buka menu"
                    onclick="document.getElementById('pdNav').classList.toggle('is-open')"><i class="bi bi-list"></i></button>
        </div>
    </header>

    <main class="pd-main">
        @hasSection('page-title')
            <div class="p-page-head">
                <div>
                    <div class="p-crumb">@yield('breadcrumb')</div>
                    <h1 class="p-page-title">@yield('page-title')</h1>
                </div>
                @hasSection('page-actions')
                    <div class="p-page-actions">@yield('page-actions')</div>
                @endif
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="pd-footer">
        <div>
            <span>&copy; {{ date('Y') }} UPT PP-ESTEM Institut Teknologi Del</span>
            <a href="{{ route('beranda') }}">Situs informasi PDLK</a>
        </div>
    </footer>

    <script>
        // Hanya satu menu tarik-turun terbuka; klik di luar menutup menu.
        document.addEventListener('click', function (e) {
            document.querySelectorAll('details.pd-drop[open]').forEach(function (d) {
                if (!d.contains(e.target)) d.removeAttribute('open');
            });
    {{-- Kalender: tanggal tampil sebagai hari/bulan/tahun (dd/mm/yyyy),
         sedangkan nilai yang dikirim ke server tetap yyyy-mm-dd --}}
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
    <script>
        if (window.flatpickr) {
            document.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(function (el) {
                const pakaiJam = el.type === 'datetime-local';
                flatpickr(el, {
                    locale: 'id',
                    altInput: true,
                    altFormat: pakaiJam ? 'd/m/Y H:i' : 'd/m/Y',
                    dateFormat: pakaiJam ? 'Y-m-d\\TH:i' : 'Y-m-d',
                    enableTime: pakaiJam,
                    time_24hr: true,
                    allowInput: true, // bisa diketik dd/mm/yyyy atau dikosongkan
                    parseDate: function (teks, format) {
                        const m = teks.trim().match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\s+(\d{1,2}):(\d{2}))?$/);
                        return m ? new Date(m[3], m[2] - 1, m[1], m[4] || 0, m[5] || 0) : flatpickr.parseDate(teks, format);
                    },
                });
            });
        }
    </script>
        });
    </script>
    @stack('scripts')
</body>
</html>
