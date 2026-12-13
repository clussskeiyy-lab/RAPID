@php
    // Menu Wali Kelas: semua halaman kelas dikelompokkan dalam satu navigasi (menggantikan "Menu lainnya" dan "Semua fitur kelas").
    $opsiNav = opsiRapor($sk);
    $grup = [
        'Data kelas' => ['Profil sekolah' => 'profil', 'Identitas siswa' => 'siswa', 'Mapel, KKTP & bobot' => 'mapel'],
        'Penilaian' => ['Lingkup materi dan TP' => 'nilai/materi', 'Input nilai' => 'nilai', 'Unggah nilai Excel' => 'nilai/unggah', 'Buat soal UTS/UAS' => 'soal'],
        'Rekap dan cetak' => ['Leger umum' => 'leger', 'Grafik capaian' => 'grafik', 'Cetak rapor' => 'rapor', 'Piagam' => 'sertifikat', 'Buku induk & pindah' => 'buku-induk'],
    ];
    $grup['Kegiatan siswa'] = ['Ekstrakurikuler'=>'catatan?lembar=ekskul','Absensi'=>'catatan?lembar=absensi','Catatan guru'=>'catatan?lembar=saran'];
    if ($sk['semester']==2) $grup['Kegiatan siswa'][kls()===6?'Kelulusan':'Kenaikan kelas']='catatan?lembar=keputusan';
    if ($opsiNav['projek']) $grup['Projek P5'] = ['Skenario projek' => 'projek', 'Penilaian dan catatan proses' => 'projek/nilai', 'Rapor projek' => 'rapor-projek'];
    $jalur = trim(request()->path(), '/');
    $segmenIni = (string) request()->segment(1);
    $m = ['', 'Beranda', 'M3 12l9-9 9 9M5 10v10h14V10'];
@endphp
@include('partials.nav-item')
@foreach ($grup as $judul => $tautan)
    @php $buka = collect($tautan)->contains(fn($a)=>$jalur===strtok($a,'?') && (!str_contains($a,'?') || request('lembar')===explode('=',$a)[1])); @endphp
    <details class="nav-lain nav-grup" @if ($buka) open @endif>
        <summary>{{ $judul }}</summary>
        @foreach ($tautan as $teks => $alamat)
            @if (boleh(strtok($alamat, '/?')))
                <a href="{{ url($alamat) }}" class="nav-link nav-sub {{ request()->getRequestUri() === '/'.$alamat ? 'is-active' : '' }}" @if (request()->getRequestUri() === '/'.$alamat) aria-current="page" @endif>{{ $teks }}</a>
            @endif
        @endforeach
    </details>
@endforeach
