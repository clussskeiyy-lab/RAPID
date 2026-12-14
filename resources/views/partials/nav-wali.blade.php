@php
    // Menu Wali Kelas: semua halaman kelas dikelompokkan dalam satu navigasi (menggantikan "Menu lainnya" dan "Semua fitur kelas").
    $opsiNav = opsiRapor($sk);
    $grup = [
        'Data kelas' => ['Profil sekolah' => 'profil', 'Identitas siswa' => 'siswa', 'Arsip siswa' => 'siswa/arsip', 'Mapel, KKTP & bobot' => 'mapel'],
        'Penilaian' => ['Lingkup materi dan TP' => 'nilai/materi', 'Input nilai' => 'nilai', 'Unggah nilai Excel' => 'nilai/unggah', 'Buat soal UTS/UAS' => 'soal'],
        'Rekap dan cetak' => ['Rekap nilai semester' => 'leger', 'Grafik capaian' => 'grafik', 'Rapor akhir semester' => 'rapor', 'Piagam' => 'sertifikat', 'Buku induk & pindah' => 'buku-induk'],
    ];
    $grup['Kegiatan siswa'] = ['Ekstrakurikuler'=>'catatan?lembar=ekskul','Absensi'=>'catatan?lembar=absensi','Catatan guru'=>'catatan?lembar=saran'];
    if ($sk['semester']==2) $grup['Kegiatan siswa'][kls()===6?'Kelulusan':'Kenaikan kelas']='catatan?lembar=keputusan';
    if ($opsiNav['projek']) $grup['Projek P5'] = ['Skenario projek' => 'projek', 'Penilaian dan catatan proses' => 'projek/nilai', 'Rapor projek' => 'rapor-projek'];
    $jalur = trim(request()->path(), '/');
    $navCocok = function ($alamat) use ($jalur) {
        $bagian = explode('?', $alamat, 2);
        if ($jalur !== $bagian[0]) return false;
        if (!isset($bagian[1])) return true;
        return request()->query('lembar','absensi') === explode('=', $bagian[1], 2)[1];
    };
    $m = ['', 'Beranda', 'M3 12l9-9 9 9M5 10v10h14V10'];
@endphp
@include('partials.nav-item')
@foreach ($grup as $judul => $tautan)
    @php $buka = collect($tautan)->contains($navCocok); @endphp
    <details class="nav-lain nav-grup" @if ($buka) open @endif>
        <summary>{{ $judul }}</summary>
        @foreach ($tautan as $teks => $alamat)
            @if (boleh(strtok($alamat, '/?')))
                <a href="{{ url($alamat) }}" class="nav-link nav-sub {{ $navCocok($alamat) ? 'is-active' : '' }}" @if ($navCocok($alamat)) aria-current="page" @endif>{{ $teks }}</a>
            @endif
        @endforeach
    </details>
@endforeach
