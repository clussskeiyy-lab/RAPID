<!doctype html>
<html lang="id" class="rapid-public"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>RAPID · Rapor Pintar Digital</title>
<link rel="icon" href="{{ asset('img/favicon.png') }}"><link rel="stylesheet" href="{{ asset('css/morph.css') }}?v=4"><link rel="stylesheet" href="{{ asset('css/landing.css') }}?v=opt2"><script defer src="{{ asset('js/morph.js') }}?v=3"></script><script defer src="{{ asset('js/landing.js') }}?v=opt1"></script></head>
<body class="rapid-landing">
<header class="rapid-header"><nav class="rapid-nav" aria-label="Menu utama"><a class="rapid-brand" href="#awal" aria-label="Beranda RAPID"><img src="{{ asset('img/logo-rapid.png') }}" alt="RAPID"></a><div class="rapid-links"><a href="#fitur">Fitur</a><a href="#solusi">Solusi</a><a href="#pengguna">Pengguna</a><a href="#bantuan">Bantuan</a></div><a class="rapid-btn rapid-nav-login" data-morph-enter href="{{ url('/masuk') . '?akun=1' }}">Masuk</a></nav></header>
<main>
@php
    $videoIds = array_values(array_filter((array) config('beranda.video_youtube_ids', []), fn ($id) => is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)));
    $tutorialId = (string) config('beranda.tutorial_youtube_id', '');
    $tutorialId = preg_match('/^[A-Za-z0-9_-]{11}$/D', $tutorialId) ? $tutorialId : '';
@endphp
<section class="rapid-showcase" data-showcase aria-label="Informasi RAPID" aria-roledescription="karusel">
    <div class="rapid-showcase-window">
        <div class="rapid-showcase-track" data-track>
            <article class="rapid-showcase-slide rapid-showcase-video" data-slide aria-label="1 dari 3: RAPID untuk semua">
                <div class="rapid-showcase-copy">
                    <h2>RAPID untuk Semua</h2>
                    <p>Akses di mana pun, kapan pun.</p>
                </div>
                <div class="rapid-showcase-media rapid-showcase-autoplay">
                    <div class="rapid-video-frame" data-video-frame data-video-ids="{{ implode(',', $videoIds) }}" data-video-title="Video pengenalan RAPID"></div>
                </div>
            </article>
            <article class="rapid-showcase-slide rapid-showcase-users" data-slide aria-label="2 dari 3: Pengguna RAPID" aria-hidden="true" inert>
                <div class="rapid-showcase-copy">
                    <h2>Pengguna RAPID</h2>
                    <p>Mempermudah setiap peran.</p>
                    <a href="#pengguna" class="rapid-showcase-link">Lihat pengguna <span aria-hidden="true">→</span></a>
                </div>
                <div class="rapid-showcase-media rapid-showcase-people">
                    <img src="{{ asset('img/ui/pengguna-dashboard.webp') }}" alt="Dua pengguna RAPID sedang berdiskusi menggunakan perangkat digital">
                </div>
            </article>
            <article class="rapid-showcase-slide rapid-showcase-tutorial" data-slide aria-label="3 dari 3: Tutorial penggunaan akun" aria-hidden="true" inert>
                <div class="rapid-showcase-copy">
                    <h2>Tutorial Penggunaan Akun</h2>
                    <p>Pelajari langkah-langkah menggunakan RAPID melalui panduan video.</p>
                </div>
                <div class="rapid-showcase-media rapid-showcase-autoplay">
                    <div class="rapid-video-frame" data-video-frame data-video-ids="{{ $tutorialId }}" data-video-title="Tutorial penggunaan akun RAPID"></div>
                </div>
            </article>
        </div>
    </div>
    <div class="rapid-showcase-controls" data-controls hidden>
        <button type="button" class="rapid-showcase-dot" data-index="0" aria-label="Slide 1: RAPID untuk Semua" aria-current="true"></button>
        <button type="button" class="rapid-showcase-dot" data-index="1" aria-label="Slide 2: Pengguna RAPID" aria-current="false"></button>
        <button type="button" class="rapid-showcase-dot" data-index="2" aria-label="Slide 3: Tutorial penggunaan akun" aria-current="false"></button>
        <button type="button" class="rapid-showcase-pause" data-pause aria-label="Jeda pergantian otomatis" title="Jeda pergantian otomatis"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5h3v14H8zm5 0h3v14h-3z"/></svg></button>
    </div>
</section>
<section id="awal" class="rapid-page rapid-hero"><div class="rapid-hero-copy rapid-reveal"><h1>Transformasi rapor sekolah <span>dimulai dari RAPID.</span></h1><p>Kelola penilaian, data akademik, dan rapor siswa dalam satu platform digital yang mudah, praktis, dan terintegrasi.</p><a class="rapid-btn rapid-hero-login" data-morph-enter href="{{ url('/masuk') . '?akun=1' }}">Masuk</a></div><img class="rapid-phone rapid-reveal" src="{{ asset('img/morph/phone.webp') }}" alt="Ilustrasi ponsel RAPID dengan lingkaran biru"></section>
<section id="solusi" class="rapid-page rapid-roles"><div class="rapid-reveal"><h2>Dirancang untuk setiap peran.</h2><p class="rapid-sub">Menghubungkan setiap peran di sekolah untuk mewujudkan pengelolaan akademik<br class="desktop-break"> yang lebih mudah dan terintegrasi.</p></div><div class="rapid-role-grid rapid-reveal"><article><img src="{{ asset('img/morph/operator.webp') }}" alt=""><h3>Operator Sekolah</h3><p>Kelola data sekolah, mata pelajaran, kelas, dan akses pengguna dengan mudah.</p></article><article><img src="{{ asset('img/morph/guru.webp') }}" alt=""><h3>Guru Pengajar</h3><p>Input dan kelola nilai siswa sesuai kelas dan mata pelajaran yang diampu.</p></article><article><img src="{{ asset('img/morph/wali.webp') }}" alt=""><h3>Wali Kelas</h3><p>Tinjau hasil penilaian, lengkapi catatan, dan cetak rapor siswa.</p></article></div></section>
<section id="fitur" class="rapid-page rapid-features"><h2 class="rapid-reveal">Fitur yang memudahkan pekerjaan Anda.</h2><div class="rapid-feature-grid rapid-reveal">
@foreach ([['akses','Manajemen Akses','Atur pembagian tugas, kelas, dan mata pelajaran sesuai tanggung jawab setiap guru.'],['nilai','Pengelolaan Nilai','Input dan kelola nilai siswa dengan lebih cepat, mudah, dan terstruktur.'],['leger','Leger Digital','Akses rekapitulasi nilai seluruh siswa dalam satu tampilan yang terintegrasi.'],['catatan','Catatan Akademik','Kelola catatan perkembangan siswa, kehadiran, dan kegiatan ekstrakurikuler.'],['excel','Impor Excel','Impor data nilai langsung dari file Excel tanpa perlu memasukkan ulang secara manual.'],['rapor','Rapor Digital','Siapkan, tinjau, dan cetak rapor siswa langsung melalui RAPID.']] as [$ikon,$judul,$deskripsi])
<article><img src="{{ asset('img/morph/'.$ikon.'.webp') }}" alt=""><h3>{{ $judul }}</h3><p>{{ $deskripsi }}</p></article>
@endforeach
</div></section>
<section id="pengguna" class="rapid-page rapid-users"><h2 class="rapid-reveal">Pengguna RAPID</h2><div class="rapid-school rapid-reveal"><div class="rapid-seal"><img src="{{ asset('img/morph/sekolah.webp') }}" alt="Logo SD Negeri 7 Dirgahayu"></div><div class="rapid-school-card"><h3>SD NEGERI 7 DIRGAHAYU</h3><p>Jl. Komplek Misadja Desa Dirgahayu, Kec. Pulaulaut Utara, Kab. Kotabaru, Prov. Kalsel (73116)</p></div></div></section>
<section id="bantuan" class="rapid-page rapid-help"><div class="rapid-cloud" aria-hidden="true"></div><div class="rapid-help-inner rapid-reveal"><img src="{{ asset('img/morph/bantuan.webp') }}" alt="Ilustrasi petugas bantuan"><div><h2>SEGERA HUBUNGI KAMI</h2><p>Jika Anda membutuhkan demo sistem, penjelasan lebih detail, atau kebutuhan akan penggunaan RAPID dalam skala besar untuk komunitas instansi Anda, segera hubungi kami.</p><a class="rapid-contact-trigger" href="mailto:officialrapid11@gmail.com" data-contact-open><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 6 9 7 9-7"/></svg>Hubungi Kami</a></div></div></section>
</main>
<dialog class="rapid-contact-dialog" id="kontak-operator" aria-labelledby="kontak-judul" aria-describedby="kontak-deskripsi">
    <div class="rapid-contact-head">
        <div class="rapid-contact-emblem" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/></svg></div>
        <button class="rapid-contact-close" type="button" data-contact-close aria-label="Tutup popup">×</button>
        <h2 id="kontak-judul">Hubungi Kami</h2>
        <p id="kontak-deskripsi">Ada pertanyaan atau membutuhkan bantuan? Sampaikan kepada tim RAPID.</p>
    </div>
    <form class="rapid-contact-form" id="form-kontak-operator">
        <div class="rapid-contact-recipient"><span>Kepada</span><strong>officialrapid11@gmail.com</strong></div>
        <div class="rapid-contact-grid">
            <label>Nama lengkap <input name="nama" required maxlength="100" autocomplete="name" placeholder="Nama Anda"></label>
            <label>Nama sekolah <input name="sekolah" maxlength="150" autocomplete="organization" placeholder="Nama sekolah (opsional)"></label>
        </div>
        <label>Email Anda <input type="email" name="email" maxlength="254" autocomplete="email" placeholder="nama@email.com (opsional)"></label>
        <label>Subjek / keperluan <select name="topik" required><option value="" selected disabled>Pilih keperluan</option><option>Bantuan akun dan login</option><option>Kendala teknis</option><option>Permintaan demo</option><option>Saran dan masukan</option><option>Lainnya</option></select></label>
        <label>Pesan <textarea name="pesan" required maxlength="2000" rows="4" placeholder="Ceritakan keperluan Anda..."></textarea></label>
        <p class="rapid-contact-note">Jangan sertakan kata sandi atau data pribadi siswa. Pesan akan disiapkan di Gmail; Anda perlu menekan Kirim di sana.</p>
        <button class="rapid-contact-send" type="submit">Lanjut ke Gmail <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13"/></svg></button>
        <button class="rapid-contact-alt" type="button" data-contact-mailto>Gunakan aplikasi email lain</button>
    </form>
</dialog>
</body></html>
