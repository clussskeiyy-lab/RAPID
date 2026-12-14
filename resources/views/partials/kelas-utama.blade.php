@include('partials.banner-peran', ['bannerJenis'=>'wali','bannerJudul'=>'Kelas '.$sk['kelas'],'bannerSub'=>$siswa.' siswa · Semester '.$sk['semester'].' · '.$sk['tahun']])
<nav class="kelas-actions" aria-label="Pekerjaan utama kelas">
    <a href="{{ url('/siswa') }}"><strong>Data siswa</strong><small>Identitas dan daftar siswa</small></a>
    <a class="utama" href="{{ url('/nilai') }}"><strong>{{ $lihat ? 'Lihat nilai' : 'Isi nilai' }}</strong><small>Pilih mata pelajaran dan penilaian</small></a>
    @if (boleh('rapor'))
        <a href="{{ url('/rapor') }}"><strong>Cetak rapor</strong><small>Pilih siswa untuk dicetak</small></a>
    @else
        <a href="{{ url('/leger') }}"><strong>Rekap nilai</strong><small>Nilai akhir seluruh kelas</small></a>
    @endif
</nav>
