<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#082752">
    <title>Masuk | RAPID</title>
    <link rel="icon" href="{{ asset('img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v=opt1">
    <script>try{if(localStorage.getItem('rapid-theme')==='dark')document.documentElement.dataset.theme='dark';}catch(e){}</script>
    <link rel="stylesheet" href="{{ asset('css/rombel-sandi.css') }}?v=1">
    <script defer src="{{ asset('js/sandi-toggle.js') }}?v=1"></script>
    <link rel="stylesheet" href="{{ asset('css/morph.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/masuk-baru.css') }}?v=1">
    <script defer src="{{ asset('js/morph.js') }}?v=3"></script>
    @if (!$errors->any())
    <script>try{if(sessionStorage.getItem('rapid-morph')==='enter'&&!matchMedia('(prefers-reduced-motion: reduce)').matches)document.documentElement.classList.add('rapid-morph-pending');}catch(e){}</script>
    @endif
</head>
<body class="gate rapid-login">

<button class="theme-toggle gate-theme" type="button" data-theme-toggle aria-pressed="false" aria-label="Ganti tema warna"><span>Mode gelap</span></button>

<main class="gate-shell">
    <section class="gate-intro" aria-labelledby="judul">
        <div class="rapid-login-brand"><img class="logo" src="{{ asset('img/logo-rapid.png') }}" alt="RAPID, Rapor Pintar Digital"></div>
        <div class="rapid-login-copy"><h1 id="judul">Kelola rapor dengan lebih mudah.</h1><p>Pengelolaan data siswa, penilaian, dan rapor sekolah dalam satu platform yang terintegrasi.</p></div>
        <div class="rapid-login-links"><a href="{{ url('/masuk') }}#bantuan">Butuh Bantuan?</a><a href="{{ url('/masuk') }}" data-morph-back>Kembali</a></div>
    </section>

    <form class="gate-card" method="post" action="{{ url('/masuk') }}" id="gerbang">
        @csrf
        @if ($errors->any())
            <div class="gate-error" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        @endif

        @php $mA = $daftarBuka ? old('mode_akun', $awal ? 'daftar' : 'masuk') : 'masuk'; @endphp
        <div class="stage">
            <section class="on" aria-labelledby="h-akun">
                <h2 id="h-akun">Masuk</h2>
                <p class="sub">
                    @if ($awal) Belum ada akun di instalasi ini. Buat akun Operator Sekolah pertama untuk memulai.
                    @else Masuk dengan username dan kata sandi dari operator sekolah. @endif
                </p>
                @if ($daftarBuka)
                    <div class="seg" data-v="{{ $mA === 'daftar' ? 1 : 0 }}" role="radiogroup" aria-label="Jenis akun">
                        <span class="knob"></span>
                        <input type="radio" name="mode_akun" id="ma-masuk" value="masuk" {{ $mA === 'masuk' ? 'checked' : '' }}><label for="ma-masuk">Masuk</label>
                        <input type="radio" name="mode_akun" id="ma-daftar" value="daftar" {{ $mA === 'daftar' ? 'checked' : '' }}><label for="ma-daftar">{{ $awal ? 'Pengaturan awal' : 'Daftar akun baru' }}</label>
                    </div>
                @else
                    <input type="hidden" name="mode_akun" value="masuk">
                @endif

                <div class="pane" data-pane="masuk" {{ $mA === 'masuk' ? '' : 'hidden' }}>
                    <div class="form-grid">
                        <div class="field full"><label for="username">Username</label><input id="username" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required></div>
                        <div class="field full"><label for="password">Kata sandi</label><input id="password" type="password" name="password" autocomplete="current-password" required></div>
                        <p class="form-hint full">Lupa kata sandi? Minta operator sekolah untuk mengatur ulang.</p>
                    </div>
                </div>

                @if ($daftarBuka)
                <div class="pane" data-pane="daftar" {{ $mA === 'daftar' ? '' : 'hidden' }}>
                    <div class="form-grid">
                        <div class="field full"><label for="akun_nama">Nama lengkap</label><input id="akun_nama" name="akun_nama" value="{{ old('akun_nama') }}" autocomplete="name" placeholder="Contoh: Siti Aminah, S.Pd."></div>
                        @if ($awal)
                            <input type="hidden" name="akun_peran" value="Operator Sekolah">
                        @else
                            <div class="field"><label for="akun_peran">Peran</label>
                                <select id="akun_peran" name="akun_peran">@foreach ($peran as $p)<option {{ old('akun_peran') === $p ? 'selected' : '' }}>{{ $p }}</option>@endforeach</select></div>
                        @endif
                        <div class="field {{ $awal ? 'full' : '' }}"><label for="reg_username">Username</label><input id="reg_username" name="reg_username" value="{{ old('reg_username') }}" autocomplete="username" autocapitalize="none" spellcheck="false"></div>
                        <div class="field full"><label for="reg_password">Kata sandi (minimal {{ config('rapor.sandi_min', 10) }} karakter, huruf dan angka)</label><input id="reg_password" type="password" name="reg_password" autocomplete="new-password" minlength="{{ config('rapor.sandi_min', 10) }}"></div>
                        <div class="field full"><label for="sekolah_nama">Nama sekolah</label><input id="sekolah_nama" name="sekolah_nama" value="{{ old('sekolah_nama') }}" placeholder="Contoh: SDN Sungai Miai 5"></div>
                        <p class="form-hint full">Setiap akun punya database sendiri. @if ($awal) Akun ini menjadi operator yang membuatkan akun guru dan wali kelas. @endif</p>
                    </div>
                </div>
                @endif
            </section>
        </div>

        <div class="gate-actions">
            <button class="button button-primary" type="submit" id="mulai">Masuk</button>
        </div>
    </form>
</main>

<script>
(() => {
    const root = document.documentElement, tt = document.querySelector('[data-theme-toggle]');
    const paintTheme = () => { tt.querySelector('span').textContent = root.dataset.theme === 'dark' ? 'Mode terang' : 'Mode gelap'; tt.setAttribute('aria-pressed', String(root.dataset.theme === 'dark')); };
    paintTheme();
    tt.addEventListener('click', () => {
        if (root.dataset.theme === 'dark') root.removeAttribute('data-theme'); else root.dataset.theme = 'dark';
        try { localStorage.setItem('rapid-theme', root.dataset.theme === 'dark' ? 'dark' : 'light'); } catch (e) {}
        paintTheme();
    });

    const f = document.getElementById('gerbang'), tombol = document.getElementById('mulai');
    f.querySelectorAll('.seg').forEach((seg) => {
        const radios = [...seg.querySelectorAll('input')], panes = [...f.querySelectorAll('.pane')];
        const sync = () => {
            const m = radios.find((r) => r.checked)?.value;
            seg.dataset.v = m === 'daftar' ? 1 : 0;
            panes.forEach((p) => {
                p.hidden = p.dataset.pane !== m;
                p.querySelectorAll('input[name="username"], input[name="password"]').forEach((i) => { i.required = !p.hidden; });
            });
            tombol.textContent = m === 'daftar' ? 'Buat akun dan masuk' : 'Masuk';
        };
        radios.forEach((r) => r.addEventListener('change', sync));
        sync();
    });
    f.addEventListener('submit', () => { try { sessionStorage.removeItem('rapid-awal'); } catch (e) {} tombol.disabled = true; setTimeout(() => { tombol.disabled = false; }, 4000); });
})();
</script>
</body>
</html>
