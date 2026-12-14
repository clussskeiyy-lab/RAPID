<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#082752">
    <link rel="icon" href="{{ asset('img/favicon.png') }}">
    <title>@yield('title', 'RAPID | Rapor Pintar')</title>
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v=opt1">
    <script>
        try {
            if (localStorage.getItem('rapid-theme') === 'dark') {
                document.documentElement.dataset.theme = 'dark';
            }
        } catch (error) {}
    </script>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}?v=opt1">
    <script defer src="{{ asset('js/dashboard.js') }}?v=opt1"></script>
    
    
    
    <script>try{if(!sessionStorage.getItem('rapid-awal')){document.documentElement.classList.add('rapid-awal');sessionStorage.setItem('rapid-awal','1');}}catch(e){}</script>
</head>
<body>

@php
    $menu = [
        ['', 'Beranda', 'M3 12l9-9 9 9M5 10v10h14V10'],
        ['profil', 'Profil sekolah', 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6'],
        ['siswa', 'Data siswa', 'M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8'],
        ['nilai', 'Input nilai', 'M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z'],
        ['catatan', 'Catatan kelas', 'M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM14 3v6h6'],
        ['mapel', 'Mapel & KKTP', 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 19.5V5a2 2 0 0 1 2-2h14v14H6.5A2.5 2.5 0 0 0 4 19.5Z'],
        ['projek', 'Projek P5', 'M12 2l3 7h7l-5.5 4.5L18 21l-6-4-6 4 1.5-7.5L2 9h7z'],
        ['leger', 'Leger & piagam', 'M3 3v18h18M7 14l4-4 4 4 5-6'],
        ['buku-induk', 'Buku induk & pindah', 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 19.5V5a2 2 0 0 1 2-2h14v14H6.5A2.5 2.5 0 0 0 4 19.5Z'],
        ['grafik', 'Grafik capaian', 'M18 20V10M12 20V4M6 20v-6'],
        ['soal', 'Buat soal UTS/UAS', 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11'],
    ];
    $menu[] = ['operator', 'Operator sekolah', 'M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4zM9 12l2 2 4-4'];
    // Menu mengikuti peran akun (config/peran.php).
    $menuPeran = config('peran.' . peranEfektif() . '.menu', []);
    $menu = array_values(array_filter($menu, fn($m) => in_array($m[0], $menuPeran)));
    $sk = array_merge([
        'nama' => 'Nama sekolah belum diatur',
        'kelas' => '-',
        'tahun' => '-',
        'semester' => 1,
    ], sekolah());
    $currentPath = request()->path();
@endphp
<div class="app-shell">
    <aside class="sidebar" id="main-sidebar" aria-label="Navigasi utama">
        <div class="brand">
            <img class="brand-logo" src="{{ asset('img/logo-mark.png') }}" alt="">
            <span>
                <span class="brand-name">RAPID</span>
                <span class="brand-caption">Rapor Pintar Digital</span>
            </span>
            <button class="sidebar-close" type="button" data-menu-close aria-label="Tutup menu navigasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <p class="sidebar-label">{{ peranEfektif() }}</p>
        <nav class="nav-list">
            @if (peranEfektif() === 'Guru Mapel')
                @php $guruAktif = request()->is('soal','soal/*') ? 'soal' : (request()->is('kurikulum*') ? 'kurikulum' : (request()->is('mengajar/*') ? 'input' : request()->query('bagian','kelas'))); @endphp
                @foreach ([
                    'kelas'=>['Kelas mengajar saya','M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6'],
                    'kurikulum'=>['Kurikulum & Pembelajaran','M4 19V5h16v14H4m0-3h16M8 8h8m-8 4h5'],
                    'input'=>['Input nilai','M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z'],
                    'soal'=>['Buat soal UTS/UAS','M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11'],
                    'rekap'=>['Rekap nilai','M3 3v18h18M7 16v-5m5 5V7m5 9v-7'],
                    'profil'=>['Profil saya','M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8'],
                ] as $key=>$item)
                    @include('partials.nav-link', ['navHref'=>in_array($key,['kurikulum','soal'],true) ? url('/'.$key) : url('/').'?bagian='.$key, 'navLabel'=>$item[0], 'navIcon'=>$item[1], 'navActive'=>$guruAktif===$key])
                @endforeach
            @elseif (peranEfektif() === 'Wali Kelas') @include('partials.nav-wali') @else
            @php
                $utama = ['', 'siswa', 'nilai', 'catatan', 'leger', 'operator'];
                if (count($menu) <= 4) $utama = array_column($menu, 0);
                $lain = array_filter($menu, fn($m) => !in_array($m[0], $utama, true));
            @endphp
            @foreach ($menu as $m)
                @if (in_array($m[0], $utama, true)) @include('partials.nav-item') @endif
            @endforeach
            @if ($lain)
                <details class="nav-lain" @if (in_array(request()->segment(1), array_column($lain, 0), true)) open @endif>
                    <summary>Menu lainnya</summary>
                    @foreach ($lain as $m) @include('partials.nav-item') @endforeach
                </details>
            @endif
            @endif
            @if (in_array(peranEfektif(), ['Operator Sekolah','Kepala Sekolah','Wali Kelas']) && !session('kelola_akun_id'))
                @include('partials.nav-link', ['navHref'=>url('/finalisasi'), 'navLabel'=>'Finalisasi rapor', 'navIcon'=>'M9 12l2 2 4-4M7 3h10v4h3v14H4V7h3z', 'navActive'=>request()->is('finalisasi','finalisasi/*')])
            @endif
            @if (in_array(peranEfektif(), ['Operator Sekolah','Kepala Sekolah']) && !session('kelola_akun_id'))
                @include('partials.nav-link', ['navHref'=>url('/kurikulum/sekolah'), 'navLabel'=>'Kurikulum & CP', 'navIcon'=>'M4 19V5h16v14H4m0-3h16M8 8h8m-8 4h5', 'navActive'=>request()->is('kurikulum','kurikulum/*')])
            @endif
            @if (peranEfektif() === 'Operator Sekolah')
                @foreach ([
                    ['operator/riwayat-nilai','Riwayat perubahan nilai','M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5m4-1v5l3 2'],
                    ['operator/cadangan','Cadangan & pemulihan','M12 3c5 0 9 1.5 9 4s-4 4-9 4-9-1.5-9-4 4-4 9-4zM3 7v10c0 2.5 4 4 9 4s9-1.5 9-4V7M3 12c0 2.5 4 4 9 4s9-1.5 9-4'],
                    ['operator/master-siswa','Master siswa & alumni','M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8m8 4a4 4 0 0 1 5 4v2m-5-18a4 4 0 0 1 0 8'],
                    ['operator/siklus','Kenaikan kelas & kelulusan','M3 18l6-6 4 4 8-10m-6 0h6v6'],
                    ['operator/arsip-siswa','Arsip siswa sekolah','M3 4h18v4H3zM5 8v12h14V8m-10 4h6'],
                ] as $item)
                    @include('partials.nav-link', ['navHref'=>url($item[0]), 'navLabel'=>$item[1], 'navIcon'=>$item[2], 'navActive'=>request()->is($item[0],$item[0].'/*')])
                @endforeach
            @elseif (peranAktor() === 'Wali Kelas')
                @include('partials.nav-link', ['navHref'=>url('/').'#kelas-saya', 'navLabel'=>'Tugas mengajar', 'navIcon'=>'M4 4h16v12H4zM8 20h8m-4-4v4', 'navActive'=>false])
            @endif
        </nav>

    </aside>

    <button class="sidebar-backdrop" type="button" data-menu-backdrop aria-label="Tutup menu navigasi" tabindex="-1"></button>

    <div class="workspace">
        <header class="topbar no-print">
            <button class="mobile-menu-button" type="button" data-menu-toggle aria-controls="main-sidebar" aria-expanded="false" aria-label="Buka menu navigasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            @if ($logoSekolah = \App\Services\MediaSekolah::sumber($sk, 'logo_sekolah'))
                <span class="logo-sekolah rapid-logo-sekolah"><img src="{{ $logoSekolah }}" alt="Logo {{ $sk['nama'] }}"></span>
            @else
                <span class="logo-sekolah" aria-hidden="true">LO<br>GO</span>
            @endif
            <div class="ringkas-atas"><strong>{{ $sk['nama'] }}</strong><small>{{ peranEfektif() }} @if (peranEfektif()==='Wali Kelas') · Kelas {{ $sk['kelas'] }} @endif</small></div>
            <button id="buka-setelan" type="button" class="button button-secondary" aria-haspopup="dialog" aria-controls="panel-akun" aria-expanded="false">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 6h7m4 0h7M3 17h12m4 0h2"/><circle cx="12" cy="6" r="2.5"/><circle cx="17" cy="17" r="2.5"/></svg>Menu akun</button>
            <dialog id="panel-akun" aria-labelledby="judul-akun">
            <div class="kepala-panel"><h2 id="judul-akun">Menu akun</h2><button class="button button-secondary" id="tutup-setelan" type="button" aria-label="Tutup menu akun" autofocus>×</button></div>
            <div class="opsi-akun">
            <div class="nama-panel"><strong>{{ akun()['nama'] }}</strong><small>{{ peranAktor() }}</small></div>
            <div class="school-info">
                <strong>{{ $sk['nama'] }}</strong>
                <small>Tahun pelajaran {{ $sk['tahun'] }}</small>
            </div>
            @unless (in_array(peranAktor(), ['Operator Sekolah', 'Kepala Sekolah', 'Guru Mapel']) && !session('kelola_akun_id'))
            <form class="kelas-switch" method="post" action="{{ url('/kelas') }}">
                @csrf
                <label class="label-kelas" for="pilih-kelas">Pilih kelas</label>
                <select id="pilih-kelas" name="kelas" onchange="this.form.submit()">
                    @for ($i = 1; $i <= 6; $i++)
                        <option value="{{ $i }}" {{ $i === kls() ? 'selected' : '' }}>Kelas {{ $i }}{{ $i === kls() && ($sk['rombel'] ?? '') ? ' ' . $sk['rombel'] : '' }}</option>
                    @endfor
                </select>
            </form>
            @endunless
            <div class="header-context" aria-label="Informasi semester">
                <span class="context-chip">Semester {{ $sk['semester'] }}</span>
            </div>
            <a class="button button-secondary button-small" href="{{ url('/sandi') }}" title="Ganti kata sandi">Ganti kata sandi</a>
            @php $ak = akun(); @endphp
            <form method="post" action="{{ url('/keluar') }}">
                @csrf
                <button class="ganti-akun" type="submit" title="Ganti akun atau sekolah">
                    <span class="avatar">{{ mb_strtoupper(mb_substr($ak['nama'] ?? '?', 0, 1)) }}</span>
                    <span class="">Keluar / ganti akun</span>
                </button>
            </form>
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Ganti tema warna" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.2 15.1A8.5 8.5 0 0 1 8.9 3.8 8.5 8.5 0 1 0 20.2 15.1Z"/></svg>
                <span>Mode gelap</span>
            </button>
            </div></dialog>
        </header>

        <main class="page-content">
            @if (session('kelola_akun_id'))
                @php $kelola = \Illuminate\Support\Facades\DB::connection('pusat')->table('akun')->where('id', session('kelola_akun_id'))->first(); @endphp
                <div class="banner-kelola" role="status">
                    <span>@if (modeLihat())Mode lihat (hanya baca): data <strong>{{ $kelola->nama ?? 'akun' }}</strong> ({{ $kelola->peran ?? '' }}), kelas {{ romawi(kls()) }}. Perubahan tidak dapat disimpan.@else Anda sedang mengelola data <strong>{{ $kelola->nama ?? 'akun' }}</strong> ({{ $kelola->peran ?? '' }}), kelas {{ romawi(kls()) }}. Semua perubahan tersimpan di data akun tersebut.@endif</span>
                    <form method="post" action="{{ url('/kelola/selesai') }}">@csrf<button class="button button-secondary button-small" type="submit">{{ modeLihat() ? 'Selesai melihat' : 'Selesai mengelola' }}</button></form>
                </div>
            @endif
            @if (session('status'))
                <div class="flash flash-success" role="status">
                    <strong>✓</strong>
                    <span>{{ session('status') }}</span>
                </div>
            @endif
            @if (session('galat'))
                <div class="flash flash-error" role="alert"><strong>!</strong><span>{{ session('galat') }}</span></div>
            @endif
            @if (session('error'))
                <div class="flash flash-error" role="alert">
                    <strong>!</strong>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="flash flash-error" role="alert">
                    <div>
                        <strong>Periksa kembali data yang diisi.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            @yield('content')
        </main>
        <footer class="app-footer no-print"><strong>RAPID</strong> · Pengelolaan hasil belajar kelas</footer>
    </div>
</div>

<script>
(() => {
    const sidebar = document.getElementById('main-sidebar');
    const toggle = document.querySelector('[data-menu-toggle]');
    const closeButtons = document.querySelectorAll('[data-menu-close], [data-menu-backdrop]');
    const themeToggle = document.querySelector('[data-theme-toggle]');

    if (themeToggle) {
        const setTheme = (theme, persist = true) => {
            const dark = theme === 'dark';
            if (dark) document.documentElement.dataset.theme = 'dark';
            else document.documentElement.removeAttribute('data-theme');
            themeToggle.setAttribute('aria-pressed', String(dark));
            themeToggle.querySelector('span').textContent = dark ? 'Mode terang' : 'Mode gelap';
            themeToggle.querySelector('svg').innerHTML = dark
                ? '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>'
                : '<path d="M20.2 15.1A8.5 8.5 0 0 1 8.9 3.8 8.5 8.5 0 1 0 20.2 15.1Z"/>';
            if (persist) {
                try { localStorage.setItem('rapid-theme', dark ? 'dark' : 'light'); } catch (error) {}
            }
        };

        setTheme(document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light', false);
        themeToggle.addEventListener('click', () => {
            setTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark');
        });
    }

    if (sidebar && toggle) {
        const setMenuOpen = (open) => {
            sidebar.classList.toggle('is-open', open);
            document.querySelector('[data-menu-backdrop]')?.classList.toggle('is-visible', open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            document.body.classList.toggle('menu-open', open);
        };

        toggle.addEventListener('click', () => setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true'));
        closeButtons.forEach((button) => button.addEventListener('click', () => setMenuOpen(false)));
        sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenuOpen(false)));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                setMenuOpen(false);
                toggle.focus();
            }
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth > 860) setMenuOpen(false);
        });
    }

    // Jangan menonaktifkan submitter asli: name/value dan formaction harus tetap ikut POST.
    // Unduhan tidak memakai pengunci (halaman tidak berpindah).
    const pending = new Map();
    const resetLoading = () => {
        pending.forEach(({button, html}, form) => {
            form.removeAttribute('aria-busy');
            button.removeAttribute('aria-disabled');
            button.innerHTML = html;
        });
        pending.clear();
    };
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches('form[data-loading-form]') || event.defaultPrevented) return;
        if (pending.has(form)) { event.preventDefault(); return; }
        const button = event.submitter;
        if (!button || button.disabled || button.tagName !== 'BUTTON') return;
        pending.set(form, {button, html: button.innerHTML});
        form.setAttribute('aria-busy', 'true');
        button.setAttribute('aria-disabled', 'true');
        button.textContent = 'Memproses...';
    });
    window.addEventListener('pageshow', resetLoading);

})();
</script>
</body>
</html>
