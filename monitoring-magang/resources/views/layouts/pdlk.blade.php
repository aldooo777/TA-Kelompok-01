@php
    $cisUser = session('cis_user', []);
    $peranAktif = \App\Support\Peran::aktif();
    $roleLabel = \App\Support\Peran::label();
    $semuaPeran = array_keys(\App\Support\Peran::semua());
    $pdlkUser = \App\Support\Peran::user();
    $username = $cisUser['username'] ?? 'Pengguna';
    $email = $pdlkUser?->email ?? ($cisUser['email'] ?? '');
    $nimUser = $pdlkUser?->nim ?? ($cisUser['nim'] ?? '');

    $displayName = trim((string) ($pdlkUser?->name ?? $cisUser['nama'] ?? $cisUser['name'] ?? $username));
    $nameParts = preg_split('/\s+/', $displayName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initial = strtoupper(
        substr($nameParts[0] ?? $username, 0, 1)
        . (count($nameParts) > 1 ? substr($nameParts[count($nameParts) - 1], 0, 1) : '')
    );
@endphp

@if ($peranAktif === 'student')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Mahasiswa | Sistem Informasi PDLK')</title>
    <link rel="icon" href="{{ asset('images/logo-del.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pdlk-app.css') }}">
    <style>
        :root {
            --primary: #003580; --secondary: #0055A5; --navbar-bg: #1a81c2; --accent: #8cc5dd;
            --accent-dark: #003580; --accent-soft: #e7f3fa; --purple-dark: #46166c; --purple-mid: #664780;
            --bg-content: #eef2f7; --text-main: #444444; --text-muted: #6c757d;
        }
        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-content); color: var(--text-main); margin: 0; min-height: 100vh; display: flex; flex-direction: column; }
        a { text-decoration: none; }
        .top-stripe { height: 4px; background-color: var(--purple-dark); width: 100%; position: sticky; top: 0; z-index: 1040; }
        .dashboard-navbar { background-color: var(--navbar-bg); min-height: 68px; box-shadow: 0 4px 14px rgba(0, 53, 128, 0.12); position: sticky; top: 4px; z-index: 1030; padding: 0.5rem 1rem; }
        .brand-container { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .brand-logo-wrap { width: 42px; height: 42px; background: #ffffff; border-radius: 10px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(0,0,0,0.15); border: 2px solid var(--accent); padding: 3px; overflow: hidden; flex-shrink: 0; }
        .brand-logo-wrap img { width: 100%; height: 100%; object-fit: contain; }
        .brand-title { line-height: 1.15; }
        .brand-title .main-text { font-size: 1.05rem; font-weight: 700; color: #ffffff; letter-spacing: 0.3px; display: block; }
        .brand-title .sub-text { font-size: 0.72rem; font-weight: 500; color: rgba(255, 255, 255, 0.9); }
        .nav-center .nav-link { color: #ffffff !important; font-size: 0.88rem; font-weight: 500; padding: 8px 14px !important; border-radius: 20px; transition: all 0.2s ease; display: inline-flex; align-items: center; gap: 6px; }
        .nav-center .nav-link:hover { background-color: rgba(255, 255, 255, 0.12); color: #ffffff !important; }
        .nav-center .nav-link.active { background-color: rgba(255, 255, 255, 0.18) !important; border-bottom: 3px solid var(--accent); border-bottom-left-radius: 4px; border-bottom-right-radius: 4px; font-weight: 600; }
        .dropdown-menu { border: none; border-radius: 12px; box-shadow: 0 10px 25px rgba(0, 53, 128, 0.14); padding: 8px; }
        .dropdown-item { font-size: 0.85rem; font-weight: 500; padding: 8px 14px; border-radius: 8px; color: var(--text-main); }
        .dropdown-item:hover { background-color: #f0f4fa; color: var(--primary); }
        .role-badge-pill { border: 1px solid rgba(255, 255, 255, 0.6); background: rgba(255, 255, 255, 0.12); color: #ffffff; font-size: 0.72rem; font-weight: 600; letter-spacing: 0.5px; padding: 6px 12px; border-radius: 20px; display: inline-flex; align-items: center; gap: 5px; }
        .profile-pill-btn { background: rgba(255, 255, 255, 0.16); border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 30px; padding: 4px 12px 4px 5px; display: flex; align-items: center; gap: 8px; cursor: pointer; color: #ffffff; text-decoration: none; transition: all 0.2s ease; }
        .profile-pill-btn:hover { background: rgba(255, 255, 255, 0.24); color: #ffffff; }
        .avatar-circle-sm { width: 30px; height: 30px; border-radius: 50%; background: var(--purple-dark); color: #ffffff; font-weight: 700; font-size: 0.75rem; display: flex; align-items: center; justify-content: center; border: 1.5px solid #ffffff; }
        .dashboard-container { padding-top: 24px; padding-bottom: 40px; flex-grow: 1; }
        .dashboard-footer { background: #ffffff; border-top: 1px solid #e2e8f0; padding: 18px 0; text-align: center; color: var(--text-muted); font-size: 0.8rem; }
    </style>
    @stack('styles')
</head>
<body>
    <div class="top-stripe"></div>

    <nav class="navbar navbar-expand-lg dashboard-navbar">
        <div class="container-fluid px-lg-4">
            <a class="brand-container me-3" href="{{ route('dashboard') }}">
                <div class="brand-logo-wrap"><img src="{{ asset('images/logo-del.png') }}" alt="Logo IT Del"></div>
                <div class="brand-title">
                    <span class="main-text">Sistem Informasi PDLK</span>
                    <span class="sub-text">Institut Teknologi Del</span>
                </div>
            </a>

            <button class="navbar-toggler border-0 text-white shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#dashboardNavbarContent" aria-controls="dashboardNavbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list fs-2 text-white"></i>
            </button>

            <div class="collapse navbar-collapse" id="dashboardNavbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 nav-center gap-1 py-2 py-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('portal.lowongan.*', 'mahasiswa.pendaftaran.*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-briefcase"></i> Lowongan PDLK
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('portal.lowongan.index') }}"><i class="bi bi-search me-2 text-primary"></i> Cari Lowongan PDLK</a></li>
                            <li><a class="dropdown-item" href="{{ route('mahasiswa.pendaftaran.index') }}"><i class="bi bi-clock-history me-2 text-primary"></i> Status Pendaftaran</a></li>
                        </ul>
                    </li>
                    @if (sprint(2))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('mahasiswa.progres.*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-journal-bookmark"></i> Kegiatan PDLK
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('dashboard') }}#kegiatan-saya"><i class="bi bi-card-checklist me-2 text-primary"></i> Kegiatan Saya</a></li>
                                <li><a class="dropdown-item" href="{{ route('mahasiswa.progres.edit') }}"><i class="bi bi-pencil-square me-2 text-primary"></i> Perbarui Progres</a></li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('monitoring.*') ? 'active' : '' }}" href="{{ route('monitoring.index') }}">
                                <i class="bi bi-clipboard-data"></i> Monev
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0 pb-2 pb-lg-0">
                    <span class="role-badge-pill d-none d-sm-inline-flex"><i class="bi bi-person-badge"></i> {{ strtoupper($roleLabel) }}</span>

                    <div class="dropdown">
                        <a class="profile-pill-btn dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="avatar-circle-sm">{{ $initial }}</div>
                            <span class="d-none d-md-inline fw-medium" style="font-size: 0.82rem;">{{ $displayName }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width: 240px;">
                            <li class="px-3 py-2 border-bottom mb-1">
                                <div class="fw-bold" style="font-size: 0.84rem; color: var(--primary);">{{ $displayName }}</div>
                                @if ($nimUser)<div class="text-muted" style="font-size: 0.72rem;">NIM: {{ $nimUser }}</div>@endif
                                @if ($email)<div class="text-muted" style="font-size: 0.72rem;">{{ $email }}</div>@endif
                            </li>
                            @if (count($semuaPeran) > 1)
                                <li class="px-3 pt-1 pb-1 text-muted" style="font-size: 0.72rem;">Ganti peran:</li>
                                @foreach ($semuaPeran as $kodePeran)
                                    @continue($kodePeran === $peranAktif)
                                    <li>
                                        <form method="POST" action="{{ route('peran.ganti', $kodePeran) }}">
                                            @csrf
                                            <button type="submit" class="dropdown-item"><i class="bi bi-arrow-left-right me-2 text-primary"></i> {{ \App\Support\Peran::label($kodePeran) }}</button>
                                        </form>
                                    </li>
                                @endforeach
                                <li><hr class="dropdown-divider my-1"></li>
                            @endif
                            <li><a class="dropdown-item" href="{{ route('beranda') }}"><i class="bi bi-globe me-2 text-primary"></i> Lihat Situs Informasi</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i> Keluar</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <main class="dashboard-container">
        <div class="container-fluid px-lg-4">
            @if (! request()->routeIs('dashboard'))
                <div class="mb-3">@include('partials.flash')</div>
            @endif
            @yield('content')
        </div>
    </main>

    <footer class="dashboard-footer">
        <div class="container-fluid px-lg-4">
            <div class="d-flex flex-column flex-sm-row align-items-center justify-content-center gap-2">
                <span>&copy; {{ date('Y') }} UPT PP-ESTEM Institut Teknologi Del</span>
                <span class="d-none d-sm-inline">·</span>
                <span>Sistem Informasi Pembelajaran di Luar Kampus</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>

@elseif ($peranAktif === 'upt_staff')
@php
    $masterSemua = \App\Support\MasterData::all();
    $sedangMasterNonKonten = request()->routeIs('kelola.master.*') && !in_array(request()->route('master'), ['struktur-organisasi', 'kontak'], true);
    $sedangKonten = request()->routeIs('kelola.postingan.*', 'kelola.hasil.*', 'kelola.galeri.*', 'kelola.pedoman.*')
        || (request()->routeIs('kelola.master.*') && in_array(request()->route('master'), ['struktur-organisasi', 'kontak'], true));
    $sedangPdlk = request()->routeIs('kelola.lowongan.*', 'kelola.pendaftaran.*', 'peserta.*');
    $sedangMonev = request()->routeIs('kelola.kuesioner.*', 'kelola.jadwal-monev.*', 'rekap-monev.*');
    $pelamarMenungguCount = (int) \App\Support\Sql::value("SELECT COUNT(*) FROM applications WHERE is_active = true AND status IN ('registered', 'processing')");
    $periodeNav = \App\Support\Sql::one('SELECT name FROM periods WHERE is_active = true ORDER BY start_date DESC, id DESC LIMIT 1');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Staf UPT | Sistem Informasi PDLK')</title>
    <link rel="icon" href="{{ asset('images/logo-del.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:ital,wght@0,300..900;1,300..900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
        }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 4px; }
        body { font-family: 'Poppins', 'Hanken Grotesk', sans-serif; background-color: #eef2f7; }

        .sidebar-collapsed { width: 76px !important; }
        .sidebar-collapsed .nav-text,
        .sidebar-collapsed .nav-chevron,
        .sidebar-collapsed .nav-badge,
        .sidebar-collapsed .sidebar-header-text,
        .sidebar-collapsed .section-label,
        .sidebar-collapsed .submenu { display: none !important; }
        .sidebar-collapsed .nav-item-btn { justify-content: center !important; padding-left: 0 !important; padding-right: 0 !important; }
        .sidebar-collapsed .sidebar-header { justify-content: center !important; padding: 1rem 0 !important; }
    </style>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "on-error-container": "#93000a", "on-secondary-fixed-variant": "#00468a",
                        "surface": "#fbf9f8", "secondary-container": "#72a9ff", "tertiary-container": "#502176",
                        "outline-variant": "#c4c6d3", "secondary-fixed": "#d6e3ff", "on-secondary-container": "#003d79",
                        "on-background": "#1b1c1c", "inverse-surface": "#303030", "primary-fixed-dim": "#b0c6ff",
                        "on-tertiary-fixed": "#2d004f", "secondary": "#175eae", "surface-variant": "#e4e2e2",
                        "error": "#ba1a1a", "surface-container-highest": "#e4e2e2", "background": "#fbf9f8",
                        "on-tertiary-container": "#c08ee9", "tertiary-fixed": "#f2daff", "on-surface": "#1b1c1c",
                        "on-error": "#ffffff", "primary-fixed": "#d9e2ff", "on-tertiary": "#ffffff",
                        "on-tertiary-fixed-variant": "#5e3085", "secondary-fixed-dim": "#a8c8ff",
                        "error-container": "#ffdad6", "on-primary-container": "#7fa1f2", "on-secondary": "#ffffff",
                        "surface-container-low": "#f5f3f3", "tertiary-fixed-dim": "#e0b7ff",
                        "surface-bright": "#fbf9f8", "surface-dim": "#dbd9d9", "inverse-primary": "#b0c6ff",
                        "inverse-on-surface": "#f2f0f0", "surface-container": "#f0eded", "on-primary-fixed-variant": "#1a438e",
                        "on-primary": "#ffffff", "primary-container": "#003580", "tertiary": "#39025f",
                        "surface-container-lowest": "#ffffff", "on-primary-fixed": "#001945",
                        "surface-container-high": "#eae8e7", "surface-tint": "#375ca8", "outline": "#747782",
                        "on-surface-variant": "#434651", "on-secondary-fixed": "#001b3c", "primary": "#002155"
                    },
                    borderRadius: { "DEFAULT": "0.125rem", "lg": "0.25rem", "xl": "0.5rem", "full": "0.75rem" },
                    spacing: { "space-lg": "1.5rem", "space-sm": "0.5rem", "gutter-mobile": "1rem", "gutter": "1.5rem", "space-xl": "2.5rem", "margin": "2rem", "margin-mobile": "1rem", "space-xs": "0.25rem", "space-md": "1rem" },
                    fontFamily: { "sans": ["Poppins", "Hanken Grotesk", "sans-serif"] }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="{{ asset('css/pdlk-app.css') }}">
    <style>
        :root { --accent: #1a81c2; --accent-dark: #003580; --accent-soft: #e7f3fa; }
    </style>
    @stack('styles')
</head>
<body class="bg-[#eef2f7] text-on-surface antialiased min-h-screen flex flex-row">

    {{-- Mobile Backdrop --}}
    <div class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden transition-opacity" id="mobileBackdrop"></div>

    {{-- SIDEBAR KIRI --}}
    <aside class="fixed top-0 left-0 bottom-0 w-[264px] bg-[#003580] text-white flex flex-col z-50 transition-all duration-300 -translate-x-full md:translate-x-0 shadow-xl overflow-hidden" id="mainSidebar">
        <div class="h-1 w-full bg-[#46166c] shrink-0"></div>

        <div class="absolute bottom-0 left-0 right-0 pointer-events-none opacity-25 overflow-hidden h-36 z-0">
            <svg class="absolute bottom-0 w-[500px] h-28 text-[#0055A5]" fill="currentColor" preserveAspectRatio="none" viewBox="0 0 500 150">
                <path d="M0.00,49.98 C149.99,150.00 349.81,-49.98 500.00,49.98 L500.00,150.00 L0.00,150.00 Z"></path>
            </svg>
            <svg class="absolute -bottom-2 w-[500px] h-20 text-[#1a81c2] opacity-40" fill="currentColor" preserveAspectRatio="none" viewBox="0 0 500 150">
                <path d="M0.00,20.00 C200.00,100.00 300.00,-20.00 500.00,40.00 L500.00,150.00 L0.00,150.00 Z"></path>
            </svg>
        </div>

        {{-- Header Sidebar --}}
        <div class="sidebar-header px-5 py-4 flex items-center justify-between border-b border-white/10 shrink-0 relative z-10">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 no-underline text-white min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white p-1 flex items-center justify-center border border-[#8cc5dd] shadow-inner shrink-0 overflow-hidden">
                    <img src="{{ asset('images/logo-del.png') }}" alt="Logo IT Del" class="w-full h-full object-contain">
                </div>
                <div class="sidebar-header-text flex flex-col overflow-hidden">
                    <span class="font-bold text-white text-[14px] tracking-tight leading-tight truncate">Sistem Informasi PDLK</span>
                    <span class="text-[11px] text-[#8cc5dd] font-medium tracking-wide mt-0.5 truncate">UPT PP-ESTEM · IT Del</span>
                </div>
            </a>
            <button class="md:hidden text-white/80 hover:text-white p-1 rounded-lg" id="sidebarCloseBtn" type="button">
                <i class="bi bi-x-lg text-lg"></i>
            </button>
        </div>

        {{-- Navigasi Berkelompok --}}
        <div class="flex-1 overflow-y-auto px-3 py-3 space-y-3 relative z-10 text-[13px] font-medium">
            {{-- GRUP 1: UTAMA --}}
            <div>
                <div class="section-label px-3 mb-1.5 text-[10px] uppercase font-bold tracking-wider text-[#8cc5dd]/80">Utama</div>
                <a class="nav-item-btn flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-150 no-underline {{ request()->routeIs('dashboard') ? 'bg-[#1a81c2] text-white border-l-4 border-[#8cc5dd] font-semibold shadow-sm' : 'text-white/85 hover:bg-white/10 hover:text-white' }}"
                   href="{{ route('dashboard') }}">
                    <i class="bi bi-speedometer2 text-base shrink-0"></i>
                    <span class="nav-text truncate">Dashboard</span>
                </a>
            </div>

            {{-- GRUP 2: DATA MASTER --}}
            <div>
                <button class="nav-item-btn w-full flex items-center justify-between px-3 py-2 rounded-lg transition-colors group {{ $sedangMasterNonKonten ? 'bg-white/15 text-white' : 'text-white/85 hover:bg-white/10' }}"
                        onclick="toggleSubmenu('submenu-master', 'chevron-master')" type="button">
                    <div class="flex items-center gap-3 min-w-0">
                        <i class="bi bi-database-gear text-base shrink-0 group-hover:text-white"></i>
                        <span class="nav-text truncate">Data Master</span>
                    </div>
                    <i class="nav-chevron bi bi-chevron-down text-[11px] text-[#8cc5dd] transition-transform duration-200 {{ $sedangMasterNonKonten ? 'rotate-180' : '' }}" id="chevron-master"></i>
                </button>
                <div class="submenu {{ $sedangMasterNonKonten ? '' : 'hidden' }} pl-7 pr-1 mt-1 space-y-1" id="submenu-master">
                    @foreach ($masterSemua as $kunci => $def)
                        @continue(in_array($kunci, ['struktur-organisasi', 'kontak'], true))
                        @php
                            $ikonMaster = match ($kunci) {
                                'periode' => 'bi-calendar-range',
                                'jenis-kegiatan' => 'bi-grid',
                                'mitra' => 'bi-building',
                                'program-studi' => 'bi-mortarboard',
                                'peran' => 'bi-shield-lock',
                                default => 'bi-circle',
                            };
                            $aktifMaster = request()->routeIs('kelola.master.*') && request()->route('master') === $kunci;
                        @endphp
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ $aktifMaster ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                           href="{{ route('kelola.master.index', $kunci) }}">
                            <i class="bi {{ $ikonMaster }} text-[13px] text-[#8cc5dd]"></i>
                            <span>{{ $def['title'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- GRUP 3: PENGGUNA --}}
            <div>
                <div class="section-label px-3 mb-1.5 text-[10px] uppercase font-bold tracking-wider text-[#8cc5dd]/80">Pengguna</div>
                <a class="nav-item-btn flex items-center gap-3 px-3 py-2 rounded-lg transition-colors no-underline {{ request()->routeIs('kelola.pengguna.*') ? 'bg-[#1a81c2] text-white border-l-4 border-[#8cc5dd] font-semibold' : 'text-white/85 hover:bg-white/10 hover:text-white' }}"
                   href="{{ route('kelola.pengguna.index') }}">
                    <i class="bi bi-people text-base shrink-0"></i>
                    <span class="nav-text truncate">Pengguna &amp; Peran</span>
                </a>
            </div>

            {{-- GRUP 4: KONTEN INFORMASI --}}
            @if (sprint(3))
                <div>
                    <button class="nav-item-btn w-full flex items-center justify-between px-3 py-2 rounded-lg transition-colors group {{ $sedangKonten ? 'bg-white/15 text-white' : 'text-white/90 bg-white/5 hover:bg-white/10' }}"
                            onclick="toggleSubmenu('submenu-konten', 'chevron-konten')" type="button">
                        <div class="flex items-center gap-3 min-w-0">
                            <i class="bi bi-file-earmark-richtext text-base shrink-0 text-[#8cc5dd]"></i>
                            <span class="nav-text font-medium truncate">Konten Informasi</span>
                        </div>
                        <i class="nav-chevron bi bi-chevron-down text-[11px] text-[#8cc5dd] transition-transform duration-200 {{ $sedangKonten || request()->routeIs('dashboard') ? 'rotate-180' : '' }}" id="chevron-konten"></i>
                    </button>
                    <div class="submenu {{ $sedangKonten || request()->routeIs('dashboard') ? '' : 'hidden' }} pl-7 pr-1 mt-1 space-y-1" id="submenu-konten">
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('kelola.postingan.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                           href="{{ route('kelola.postingan.index') }}">
                            <i class="bi bi-newspaper text-[13px] text-[#8cc5dd]"></i>
                            <span>Berita</span>
                        </a>
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('kelola.hasil.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                           href="{{ route('kelola.hasil.index') }}">
                            <i class="bi bi-award text-[13px] text-[#8cc5dd]"></i>
                            <span>Hasil Seleksi</span>
                        </a>
                        @if (\Illuminate\Support\Facades\Route::has('kelola.pedoman.index'))
                            <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('kelola.pedoman.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                               href="{{ route('kelola.pedoman.index') }}">
                                <i class="bi bi-journal-text text-[13px] text-[#8cc5dd]"></i>
                                <span>Pedoman PDLK</span>
                            </a>
                        @endif
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('kelola.galeri.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                           href="{{ route('kelola.galeri.index') }}">
                            <i class="bi bi-images text-[13px] text-[#8cc5dd]"></i>
                            <span>Galeri</span>
                        </a>
                        @if (isset($masterSemua['struktur-organisasi']))
                            <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->route('master') === 'struktur-organisasi' ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                               href="{{ route('kelola.master.index', 'struktur-organisasi') }}">
                                <i class="bi bi-diagram-3 text-[13px] text-[#8cc5dd]"></i>
                                <span>Struktur Organisasi</span>
                            </a>
                        @endif
                        @if (isset($masterSemua['kontak']))
                            <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->route('master') === 'kontak' ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                               href="{{ route('kelola.master.index', 'kontak') }}">
                                <i class="bi bi-telephone text-[13px] text-[#8cc5dd]"></i>
                                <span>Kontak</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- GRUP 5: PDLK --}}
            <div>
                <button class="nav-item-btn w-full flex items-center justify-between px-3 py-2 rounded-lg transition-colors group {{ $sedangPdlk ? 'bg-white/15 text-white' : 'text-white/85 hover:bg-white/10' }}"
                        onclick="toggleSubmenu('submenu-pdlk', 'chevron-pdlk')" type="button">
                    <div class="flex items-center gap-3 min-w-0">
                        <i class="bi bi-briefcase text-base shrink-0 group-hover:text-white"></i>
                        <span class="nav-text truncate">PDLK</span>
                    </div>
                    <i class="nav-chevron bi bi-chevron-down text-[11px] text-[#8cc5dd] transition-transform duration-200 {{ $sedangPdlk ? 'rotate-180' : '' }}" id="chevron-pdlk"></i>
                </button>
                <div class="submenu {{ $sedangPdlk ? '' : 'hidden' }} pl-7 pr-1 mt-1 space-y-1" id="submenu-pdlk">
                    <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('kelola.lowongan.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                       href="{{ route('kelola.lowongan.index') }}">
                        <i class="bi bi-megaphone text-[13px] text-[#8cc5dd]"></i>
                        <span>Lowongan PDLK</span>
                    </a>
                    <a class="flex items-center justify-between py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('kelola.pendaftaran.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                       href="{{ route('kelola.pendaftaran.index') }}">
                        <div class="flex items-center gap-2.5 truncate">
                            <i class="bi bi-person-lines-fill text-[13px] text-[#8cc5dd]"></i>
                            <span class="truncate">Pelamar</span>
                        </div>
                        @if ($pelamarMenungguCount > 0)
                            <span class="nav-badge px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-error text-white">{{ $pelamarMenungguCount }}</span>
                        @endif
                    </a>
                    @if (sprint(2))
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('peserta.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                           href="{{ route('peserta.index') }}">
                            <i class="bi bi-person-check text-[13px] text-[#8cc5dd]"></i>
                            <span>Peserta PDLK</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- GRUP 6: MONEV --}}
            @if (sprint(2))
                <div>
                    <button class="nav-item-btn w-full flex items-center justify-between px-3 py-2 rounded-lg transition-colors group {{ $sedangMonev ? 'bg-white/15 text-white' : 'text-white/85 hover:bg-white/10' }}"
                            onclick="toggleSubmenu('submenu-monev', 'chevron-monev')" type="button">
                        <div class="flex items-center gap-3 min-w-0">
                            <i class="bi bi-clipboard2-check text-base shrink-0 group-hover:text-white"></i>
                            <span class="nav-text truncate">Monev</span>
                        </div>
                        <i class="nav-chevron bi bi-chevron-down text-[11px] text-[#8cc5dd] transition-transform duration-200 {{ $sedangMonev ? 'rotate-180' : '' }}" id="chevron-monev"></i>
                    </button>
                    <div class="submenu {{ $sedangMonev ? '' : 'hidden' }} pl-7 pr-1 mt-1 space-y-1" id="submenu-monev">
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('kelola.kuesioner.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                           href="{{ route('kelola.kuesioner.index') }}">
                            <i class="bi bi-ui-checks text-[13px] text-[#8cc5dd]"></i>
                            <span>Kuesioner</span>
                        </a>
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('kelola.jadwal-monev.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                           href="{{ route('kelola.jadwal-monev.index') }}">
                            <i class="bi bi-clock text-[13px] text-[#8cc5dd]"></i>
                            <span>Jadwal Monev</span>
                        </a>
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-xs transition-colors no-underline {{ request()->routeIs('rekap-monev.*') ? 'bg-[#1a81c2] text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10' }}"
                           href="{{ route('rekap-monev.index') }}">
                            <i class="bi bi-bar-chart text-[13px] text-[#8cc5dd]"></i>
                            <span>Rekap Hasil Monev</span>
                        </a>
                    </div>
                </div>
            @endif

            {{-- GRUP 7: LAPORAN --}}
            @if (sprint(3))
                <div>
                    <button class="nav-item-btn w-full flex items-center justify-between px-3 py-2 rounded-lg text-white/85 hover:bg-white/10 transition-colors group"
                            onclick="toggleSubmenu('submenu-laporan', 'chevron-laporan')" type="button">
                        <div class="flex items-center gap-3 min-w-0">
                            <i class="bi bi-file-earmark-bar-graph text-base shrink-0 group-hover:text-white"></i>
                            <span class="nav-text truncate">Laporan</span>
                        </div>
                        <i class="nav-chevron bi bi-chevron-down text-[11px] text-[#8cc5dd] transition-transform duration-200" id="chevron-laporan"></i>
                    </button>
                    <div class="submenu hidden pl-7 pr-1 mt-1 space-y-1" id="submenu-laporan">
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-white/75 hover:text-white hover:bg-white/10 text-xs transition-colors no-underline"
                           href="{{ route('rekapitulasi') }}">
                            <i class="bi bi-table text-[13px] text-[#8cc5dd]"></i>
                            <span>Rekap Peserta</span>
                        </a>
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-white/75 hover:text-white hover:bg-white/10 text-xs transition-colors no-underline"
                           href="{{ route('kelola.pendaftaran.ekspor') }}">
                            <i class="bi bi-download text-[13px] text-[#8cc5dd]"></i>
                            <span>Ekspor Pendaftar</span>
                        </a>
                        <a class="flex items-center gap-2.5 py-1.5 px-2.5 rounded text-white/75 hover:text-white hover:bg-white/10 text-xs transition-colors no-underline"
                           href="{{ route('rekap-monev.index') }}">
                            <i class="bi bi-file-earmark-spreadsheet text-[13px] text-[#8cc5dd]"></i>
                            <span>Rekap Monev</span>
                        </a>
                    </div>
                </div>
            @endif
        </div>

        {{-- Bawah Sidebar --}}
        <div class="p-3 border-t border-white/10 bg-[#002660]/60 shrink-0 relative z-10 space-y-1 text-xs">
            <a class="nav-item-btn flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/85 hover:text-white hover:bg-white/10 transition-colors no-underline" href="{{ route('beranda') }}">
                <i class="bi bi-box-arrow-up-right text-sm text-[#8cc5dd]"></i>
                <span class="nav-text">Lihat Situs Publik</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-item-btn w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[#ffb3b3] hover:text-white hover:bg-red-500/20 transition-colors text-left">
                    <i class="bi bi-box-arrow-right text-sm"></i>
                    <span class="nav-text">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- KONTAINER UTAMA KANAN --}}
    <div class="flex-1 min-h-screen flex flex-col md:ml-[264px] transition-all duration-300 min-w-0" id="mainContentWrapper">
        {{-- TOPBAR --}}
        <header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 md:px-6 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3 min-w-0">
                <button aria-label="Toggle Sidebar" class="p-2 rounded-lg text-slate-700 hover:bg-slate-100 hover:text-primary transition-colors focus:outline-none shrink-0" id="sidebarToggleBtn" type="button">
                    <i class="bi bi-list text-2xl leading-none"></i>
                </button>
                <div class="flex flex-col min-w-0">
                    <h1 class="text-base md:text-xl font-bold text-[#003580] leading-tight truncate m-0">@yield('page-title', 'Dashboard')</h1>
                    <div class="flex items-center gap-1.5 text-[11px] text-slate-400 font-medium truncate">
                        <span>Sistem Informasi PDLK</span>
                        <span>/</span>
                        <span>@yield('breadcrumb', 'Dashboard')</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                @if ($periodeNav)
                    <div class="hidden sm:inline-flex items-center gap-1.5 bg-slate-100 border border-slate-200 rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-700">
                        <i class="bi bi-calendar-check text-[#1a81c2]"></i>
                        <span>{{ $periodeNav->name }}</span>
                    </div>
                @endif

                <div class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#46166c]/10 text-[#46166c] text-[11px] font-bold tracking-wider uppercase border border-[#46166c]/20">
                    <i class="bi bi-shield-check text-[12px]"></i>
                    <span>STAF UPT</span>
                </div>

                {{-- User Profile Pill (Klik untuk buka/tutup) --}}
                <div class="relative" data-portal-dropdown-wrap>
                    <button onclick="togglePortalMenu('staffProfileMenu', event)"
                            class="flex items-center gap-2.5 pl-1 pr-2 py-1 rounded-xl hover:bg-slate-100 transition-colors text-left focus:outline-none" type="button">
                        <div class="w-8 h-8 rounded-full bg-[#46166c] text-white flex items-center justify-center text-xs font-bold shadow-sm ring-2 ring-slate-100 shrink-0">
                            {{ $initial }}
                        </div>
                        <div class="hidden xl:flex flex-col">
                            <span class="text-xs font-semibold text-slate-800 leading-tight line-clamp-1 max-w-[130px]">{{ $displayName }}</span>
                            <span class="text-[10px] text-slate-500 leading-none">{{ $roleLabel }}</span>
                        </div>
                        <i class="bi bi-chevron-down text-[10px] text-slate-500"></i>
                    </button>

                    <div id="staffProfileMenu" data-portal-dropdown class="hidden absolute right-0 top-full mt-2 w-56 bg-white text-on-surface rounded-xl shadow-xl border border-slate-200 py-2 z-50">
                        <div class="px-4 py-2 border-b border-slate-100">
                            <p class="text-xs font-bold text-primary truncate m-0">{{ $displayName }}</p>
                            @if ($email)<p class="text-[11px] text-slate-500 truncate m-0">{{ $email }}</p>@endif
                        </div>

                        @if (count($semuaPeran) > 1)
                            <div class="px-4 pt-2 pb-1 text-[10px] uppercase tracking-wider text-outline font-bold">Ganti Peran</div>
                            @foreach ($semuaPeran as $kodePeran)
                                @continue($kodePeran === $peranAktif)
                                <form method="POST" action="{{ route('peran.ganti', $kodePeran) }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-1.5 text-xs text-slate-700 hover:bg-slate-50 hover:text-primary">
                                        <i class="bi bi-arrow-left-right text-sm"></i> {{ \App\Support\Peran::label($kodePeran) }}
                                    </button>
                                </form>
                            @endforeach
                            <div class="border-t border-slate-100 my-1"></div>
                        @endif

                        <a class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 hover:text-primary no-underline" href="{{ route('beranda') }}">
                            <i class="bi bi-box-arrow-up-right text-sm"></i> Lihat Situs Publik
                        </a>
                        <div class="border-t border-slate-100 my-1"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-xs text-error hover:bg-red-50">
                                <i class="bi bi-box-arrow-right text-sm"></i> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- AREA KONTEN UTAMA --}}
        <main class="w-full flex-1 p-4 md:p-6 bg-[#eef2f7]">
            @hasSection('page-actions')
                <div class="mb-4 flex justify-end gap-2 flex-wrap">@yield('page-actions')</div>
            @endif
            @yield('content')
        </main>

        {{-- FOOTER --}}
        <footer class="w-full bg-white border-t border-slate-200 py-3.5 px-6 shrink-0">
            <div class="text-center text-slate-500 text-xs">
                &copy; {{ date('Y') }} UPT PP-ESTEM Institut Teknologi Del · Sistem Informasi PDLK
            </div>
        </footer>
    </div>

    <script>
        function toggleSubmenu(id, chevronId) {
            const el = document.getElementById(id);
            const chevron = document.getElementById(chevronId);
            if (el) {
                el.classList.toggle('hidden');
                if (chevron) chevron.classList.toggle('rotate-180');
            }
        }

        function togglePortalMenu(id, event) {
            event.stopPropagation();
            const target = document.getElementById(id);
            if (!target) return;
            const willOpen = target.classList.contains('hidden');
            document.querySelectorAll('[data-portal-dropdown]').forEach(el => el.classList.add('hidden'));
            if (willOpen) target.classList.remove('hidden');
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('[data-portal-dropdown-wrap]')) {
                document.querySelectorAll('[data-portal-dropdown]').forEach(el => el.classList.add('hidden'));
            }
        });

        document.addEventListener("DOMContentLoaded", function () {
            const sidebar = document.getElementById('mainSidebar');
            const contentWrapper = document.getElementById('mainContentWrapper');
            const toggleBtn = document.getElementById('sidebarToggleBtn');
            const closeBtn = document.getElementById('sidebarCloseBtn');
            const backdrop = document.getElementById('mobileBackdrop');
            let isCollapsed = false;

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function () {
                    if (window.innerWidth < 768) {
                        sidebar.classList.toggle('-translate-x-full');
                        backdrop.classList.toggle('hidden');
                    } else {
                        isCollapsed = !isCollapsed;
                        if (isCollapsed) {
                            sidebar.classList.add('sidebar-collapsed');
                            sidebar.style.width = '76px';
                            contentWrapper.style.marginLeft = '76px';
                        } else {
                            sidebar.classList.remove('sidebar-collapsed');
                            sidebar.style.width = '264px';
                            contentWrapper.style.marginLeft = '264px';
                        }
                    }
                });
            }

            function closeMobileSidebar() {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
            if (closeBtn) closeBtn.addEventListener('click', closeMobileSidebar);
            if (backdrop) backdrop.addEventListener('click', closeMobileSidebar);

            window.addEventListener('resize', function () {
                if (window.innerWidth >= 768) {
                    backdrop.classList.add('hidden');
                    sidebar.classList.remove('-translate-x-full');
                    contentWrapper.style.marginLeft = isCollapsed ? '76px' : '264px';
                } else {
                    contentWrapper.style.marginLeft = '0px';
                }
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

@else
@php
    $cakupanProdiIds = \App\Support\Peran::cakupanProdi();
    $labelProdiNav = $cakupanProdiIds !== null && $cakupanProdiIds !== []
        ? \App\Support\Sql::all("SELECT level || ' ' || name AS label FROM study_programs WHERE id IN (" . implode(',', array_map('intval', $cakupanProdiIds)) . ') ORDER BY level, name')
            ->pluck('label')
            ->implode(', ')
        : 'Semua Prodi';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Koordinator Prodi | Sistem Informasi PDLK')</title>
    <link rel="icon" href="{{ asset('images/logo-del.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "on-primary-fixed-variant": "#1a438e", "error": "#ba1a1a", "surface-container-lowest": "#ffffff",
                        "secondary": "#1a81c2", "tertiary-fixed-dim": "#e0b7ff", "on-background": "#1b1c1c",
                        "on-surface-variant": "#434651", "tertiary-fixed": "#f2daff", "surface-container-high": "#eae8e7",
                        "on-tertiary-fixed": "#2d004f", "on-error": "#ffffff", "surface-container-highest": "#e4e2e2",
                        "on-primary-fixed": "#001945", "background": "#fbf9f8", "surface-bright": "#fbf9f8",
                        "primary": "#002155", "surface-dim": "#dbd9d9", "on-error-container": "#93000a",
                        "on-secondary-container": "#003d79", "tertiary": "#46166c", "on-primary-container": "#7fa1f2",
                        "on-primary": "#ffffff", "surface-container": "#f0eded", "on-tertiary-fixed-variant": "#5e3085",
                        "on-tertiary-container": "#c08ee9", "on-secondary-fixed": "#001b3c", "secondary-container": "#72a9ff",
                        "on-secondary-fixed-variant": "#00468a", "surface-variant": "#e4e2e2", "tertiary-container": "#502176",
                        "surface": "#fbf9f8", "primary-fixed-dim": "#b0c6ff", "surface-container-low": "#f5f3f3",
                        "secondary-fixed-dim": "#a8c8ff", "inverse-primary": "#b0c6ff", "outline": "#747782",
                        "primary-fixed": "#d9e2ff", "inverse-on-surface": "#f2f0f0", "error-container": "#ffdad6",
                        "primary-container": "#003580", "outline-variant": "#c4c6d3", "on-surface": "#1b1c1c",
                        "on-secondary": "#ffffff", "on-tertiary": "#ffffff", "surface-tint": "#375ca8",
                        "secondary-fixed": "#d6e3ff", "inverse-surface": "#303030"
                    },
                    fontFamily: { "sans": ["Hanken Grotesk", "sans-serif"] }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/pdlk-app.css') }}">
    <style>
        :root { --accent: #1a81c2; --accent-dark: #003580; --accent-soft: #e7f3fa; }
        body { font-family: 'Hanken Grotesk', sans-serif; background-color: #eef2f7; margin: 0; }
    </style>
    @stack('styles')
</head>
<body class="bg-[#eef2f7] font-body-md text-on-surface antialiased min-h-screen flex flex-col">
    <header class="sticky top-0 z-50 w-full shadow-[0_2px_4px_rgba(0,53,128,0.12)]">
        <div class="h-1 bg-[#46166c] w-full"></div>
        <div class="h-16 bg-[#1a81c2] text-white px-4 lg:px-8">
            <div class="max-w-7xl mx-auto h-full flex items-center justify-between gap-4">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 shrink-0 no-underline text-white">
                    <div class="w-10 h-10 rounded-lg bg-white p-1 flex items-center justify-center shadow-sm border border-[#8cc5dd] overflow-hidden">
                        <img src="{{ asset('images/logo-del.png') }}" alt="Logo IT Del" class="w-full h-full object-contain">
                    </div>
                    <div class="flex flex-col">
                        <span class="font-bold text-[15px] text-white leading-none tracking-tight">Sistem Informasi PDLK</span>
                        <span class="text-[10px] text-white/85 uppercase tracking-wider font-semibold mt-0.5">UPT PP-ESTEM · IT Del</span>
                    </div>
                </a>

                <nav class="hidden xl:flex items-center gap-1 h-full">
                    <a href="{{ route('dashboard') }}"
                       class="px-3 py-2 rounded-lg text-[13px] transition-colors flex items-center gap-1.5 no-underline {{ request()->routeIs('dashboard') ? 'bg-white/20 text-white font-semibold border-b-2 border-[#8cc5dd]' : 'text-white/90 hover:text-white hover:bg-white/10' }}">
                        Dashboard Prodi
                    </a>
                    <a href="{{ route('portal.lowongan.index') }}"
                       class="px-3 py-2 rounded-lg text-[13px] transition-colors flex items-center gap-1.5 no-underline {{ request()->routeIs('portal.lowongan.*') ? 'bg-white/20 text-white font-semibold border-b-2 border-[#8cc5dd]' : 'text-white/90 hover:text-white hover:bg-white/10' }}">
                        Lowongan PDLK
                    </a>
                    @if (sprint(2))
                        <div class="relative group h-full flex items-center">
                            <a href="{{ route('peserta.index') }}"
                               class="px-3 py-2 rounded-lg text-[13px] transition-colors flex items-center gap-1 no-underline {{ request()->routeIs('peserta.*') ? 'bg-white/20 text-white font-semibold border-b-2 border-[#8cc5dd]' : 'text-white/90 hover:text-white hover:bg-white/10' }}">
                                <span>Mahasiswa PDLK</span><span class="material-symbols-outlined text-[16px]">expand_more</span>
                            </a>
                            <div class="absolute top-full left-0 hidden group-hover:flex flex-col bg-white text-on-surface shadow-[0_8px_24px_rgba(0,53,128,0.16)] rounded-lg py-2 min-w-[210px] border-t-2 border-[#46166c] z-50">
                                <a class="px-4 py-2 text-xs text-on-surface-variant hover:bg-surface-container-high hover:text-primary no-underline" href="{{ route('peserta.index') }}">Daftar Mahasiswa Prodi</a>
                                @if ($peranAktif === 'pdlk_coordinator')
                                    <a class="px-4 py-2 text-xs text-on-surface-variant hover:bg-surface-container-high hover:text-primary no-underline" href="{{ route('peserta.create') }}">Tambah Peserta Prodi</a>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('rekap-monev.index') }}"
                           class="px-3 py-2 rounded-lg text-[13px] transition-colors flex items-center gap-1.5 no-underline {{ request()->routeIs('rekap-monev.*') ? 'bg-white/20 text-white font-semibold border-b-2 border-[#8cc5dd]' : 'text-white/90 hover:text-white hover:bg-white/10' }}">
                            Rekap Monev Prodi
                        </a>
                    @endif
                    @if (sprint(3))
                        <a href="{{ route('rekapitulasi') }}"
                           class="px-3 py-2 rounded-lg text-[13px] transition-colors flex items-center gap-1.5 no-underline text-white/90 hover:text-white hover:bg-white/10">
                            Rekapitulasi Data
                        </a>
                    @endif
                </nav>

                <div class="flex items-center gap-2.5 shrink-0">
                    <div class="hidden md:flex items-center gap-1.5">
                        <span class="bg-white/15 border border-white/40 text-white px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide whitespace-nowrap">
                            {{ $peranAktif === 'pdlk_coordinator' ? 'KOORDINATOR PDLK' : 'KAPRODI' }}
                        </span>
                        <span class="bg-[#46166c] text-white px-2.5 py-0.5 rounded-full text-[10px] font-semibold tracking-wide whitespace-nowrap max-w-[140px] truncate" title="{{ $labelProdiNav }}">
                            {{ $labelProdiNav }}
                        </span>
                    </div>

                    <div class="relative pl-2 border-l border-white/20" data-portal-dropdown-wrap>
                        <button type="button" onclick="togglePortalMenu('koorProfileMenu', event)" class="flex items-center gap-2 text-left focus:outline-none">
                            <div class="text-right hidden lg:block leading-tight">
                                <p class="text-xs text-white font-semibold m-0 truncate max-w-[130px]">{{ $displayName }}</p>
                                <p class="text-[10px] text-[#d6e3ff] m-0">{{ $roleLabel }}</p>
                            </div>
                            <div class="w-8 h-8 rounded-full bg-[#003580] text-white flex items-center justify-center text-xs font-bold border border-white/40 shrink-0">
                                {{ $initial }}
                            </div>
                        </button>
                        <div id="koorProfileMenu" data-portal-dropdown class="hidden absolute right-0 top-full mt-2 w-56 bg-white text-on-surface rounded-xl shadow-xl border border-outline-variant/20 py-2 z-50">
                            <div class="px-4 py-2 border-b border-surface-variant">
                                <p class="text-xs font-bold text-primary truncate m-0">{{ $displayName }}</p>
                                <p class="text-[11px] text-on-surface-variant truncate m-0">{{ $labelProdiNav }}</p>
                            </div>

                            @if (count($semuaPeran) > 1)
                                <div class="px-4 pt-2 pb-1 text-[10px] uppercase tracking-wider text-outline font-bold">Ganti Peran</div>
                                @foreach ($semuaPeran as $kodePeran)
                                    @continue($kodePeran === $peranAktif)
                                    <form method="POST" action="{{ route('peran.ganti', $kodePeran) }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-1.5 text-xs text-on-surface-variant hover:bg-surface-container hover:text-primary">
                                            <i class="bi bi-arrow-left-right text-sm"></i> {{ \App\Support\Peran::label($kodePeran) }}
                                        </button>
                                    </form>
                                @endforeach
                                <div class="border-t border-surface-variant my-1"></div>
                            @endif

                            <a class="flex items-center gap-2.5 px-4 py-2 text-xs text-on-surface-variant hover:bg-surface-container hover:text-primary no-underline" href="{{ route('beranda') }}">
                                <i class="bi bi-box-arrow-up-right text-sm"></i> Lihat Situs Informasi
                            </a>
                            <div class="border-t border-surface-variant my-1"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-xs text-error hover:bg-error-container hover:text-on-error-container">
                                    <i class="bi bi-box-arrow-right text-sm"></i> Keluar
                                </button>
                            </form>
                        </div>
                    </div>

                    <button type="button" onclick="document.getElementById('koorMobileMenu').classList.toggle('hidden')"
                            class="xl:hidden p-1.5 rounded-lg hover:bg-white/10 text-white" aria-label="Buka menu">
                        <i class="bi bi-list text-2xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <div id="koorMobileMenu" class="hidden xl:hidden bg-[#1a81c2] border-t border-white/15 px-4 py-3 space-y-1 text-xs shadow-lg">
            <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded font-semibold text-white hover:bg-white/15 no-underline">Dashboard Prodi</a>
            <a href="{{ route('portal.lowongan.index') }}" class="block px-3 py-2 rounded text-white hover:bg-white/15 no-underline">Lowongan PDLK</a>
            @if (sprint(2))
                <a href="{{ route('peserta.index') }}" class="block px-3 py-2 rounded text-white hover:bg-white/15 no-underline">Daftar Mahasiswa Prodi</a>
                @if ($peranAktif === 'pdlk_coordinator')
                    <a href="{{ route('peserta.create') }}" class="block px-3 py-2 rounded text-white hover:bg-white/15 no-underline">Tambah Peserta Prodi</a>
                @endif
                <a href="{{ route('rekap-monev.index') }}" class="block px-3 py-2 rounded text-white hover:bg-white/15 no-underline">Rekap Monev Prodi</a>
            @endif
            @if (sprint(3))
                <a href="{{ route('rekapitulasi') }}" class="block px-3 py-2 rounded text-white hover:bg-white/15 no-underline">Rekapitulasi Data</a>
            @endif
        </div>
    </header>

    <main class="w-full bg-[#eef2f7] flex-1 p-4 lg:p-6">
        <div class="max-w-[1400px] mx-auto">
            @if (! request()->routeIs('dashboard'))
                <div class="mb-4">
                    <div class="text-xs text-on-surface-variant mb-1">@yield('breadcrumb', 'Dashboard')</div>
                    <h1 class="text-xl font-bold text-[#003580] m-0">@yield('page-title', 'Pemantauan Prodi')</h1>
                </div>
            @endif
            @yield('content')
        </div>
    </main>

    <footer class="w-full bg-surface-container-lowest border-t border-outline-variant/30 py-6">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
            <p class="font-body-sm text-body-sm text-on-surface-variant m-0">&copy; {{ date('Y') }} UPT PP-ESTEM Institut Teknologi Del · Sistem Informasi PDLK</p>
            <div class="flex items-center gap-4 text-on-surface-variant font-label-sm text-label-sm">
                <a class="hover:text-primary transition-colors no-underline" href="{{ route('beranda') }}">Situs Publik PDLK</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
    <script>
        function togglePortalMenu(id, event) {
            event.stopPropagation();
            const target = document.getElementById(id);
            if (!target) return;
            const willOpen = target.classList.contains('hidden');
            document.querySelectorAll('[data-portal-dropdown]').forEach(el => el.classList.add('hidden'));
            if (willOpen) target.classList.remove('hidden');
        }
        document.addEventListener('click', function (e) {
            if (!e.target.closest('[data-portal-dropdown-wrap]')) {
                document.querySelectorAll('[data-portal-dropdown]').forEach(el => el.classList.add('hidden'));
            }
        });
    </script>
</body>
</html>
@endif
