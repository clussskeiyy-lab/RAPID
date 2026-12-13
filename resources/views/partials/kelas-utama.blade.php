<header class="kelas-heading">
    <h1>Kelas {{ $sk['kelas'] }}</h1>
    <p>{{ $siswa }} siswa · Semester {{ $sk['semester'] }} · {{ $sk['tahun'] }}</p>
</header>
<nav class="kelas-actions" aria-label="Pekerjaan utama kelas">
    <a href="{{ url('/siswa') }}"><strong>Data siswa</strong><small>Identitas dan daftar siswa</small></a>
    <a class="utama" href="{{ url('/nilai') }}"><strong>{{ $lihat ? 'Lihat nilai' : 'Isi nilai' }}</strong><small>Pilih mata pelajaran dan penilaian</small></a>
    @if (boleh('rapor'))
        <a href="{{ url('/rapor') }}"><strong>Cetak rapor</strong><small>Pilih siswa dan semester</small></a>
    @else
        <a href="{{ url('/leger') }}"><strong>Rekap nilai</strong><small>Nilai akhir seluruh kelas</small></a>
    @endif
</nav>
