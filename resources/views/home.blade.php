@extends('layout')
@section('title', 'Beranda | RAPID')
@section('content')
<section class="hero" aria-labelledby="dashboard-title">
    <div class="hero-copy">
        <p class="hero-kicker">RAPID / RAPOR PINTAR</p>
        <h1 id="dashboard-title">Urus hasil belajar, lebih teratur.</h1>
        <p>Kelola data siswa, input nilai, catatan perkembangan, dan rapor kelas {{ $sk['kelas'] }} dari satu ruang kerja.</p>
        <div class="hero-actions">
            <a class="button button-primary" href="{{ url('/nilai') }}">Input nilai kelas</a>
            <a class="button button-quiet" href="{{ url('/siswa') }}">Kelola data siswa</a>
        </div>
    </div>
    <div class="hero-visual">
        @include('partials.tokoh')
    </div>
</section>

<section class="metric-strip" aria-label="Ringkasan kelas">
    <div class="metric">
        <small>Siswa terdaftar</small>
        <strong>{{ number_format($stat['siswa']) }}</strong>
        <span>Data peserta didik</span>
    </div>
    <div class="metric">
        <small>Mata pelajaran</small>
        <strong>{{ number_format($stat['mapel']) }}</strong>
        <span>Dalam daftar kelas</span>
    </div>
    <div class="metric">
        <small>Tujuan pembelajaran</small>
        <strong>{{ number_format($stat['tp']) }}</strong>
        <span>Formatif dan sumatif</span>
    </div>
    <div class="metric">
        <small>Rata-rata nilai</small>
        <strong>{{ $stat['rata'] === null ? 'Belum ada' : number_format($stat['rata'], 1, ',', '.') }}</strong>
        <span>Dari nilai rapor yang terisi</span>
    </div>
</section>

<div class="dashboard-grid">
    <section class="panel" aria-labelledby="student-list-title">
        <div class="panel-header">
            <div>
                <h2 id="student-list-title">Daftar siswa</h2>
                <p>Pilih siswa untuk melihat dan mencetak rapornya.</p>
            </div>
            <a class="text-link" href="{{ url('/siswa') }}">Kelola data siswa</a>
        </div>
        <div class="panel-body">
            @if (count($siswa))
                <div class="table-wrap">
                    <table>
                        <caption class="sr-only">Daftar siswa dan tautan untuk membuka rapor</caption>
                        <thead>
                            <tr><th scope="col">No.</th><th scope="col">Nama siswa</th><th scope="col">NISN</th><th scope="col">Rapor</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($siswa as $i => $s)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td><span class="student-name">{{ $s['nama'] }}</span></td>
                                    <td>{{ $s['nisn'] ?: 'Belum diisi' }}</td>
                                    <td><a class="text-link" href="{{ url('/rapor/' . $s['id']) }}">Buka rapor</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">
                    <strong>Belum ada data siswa</strong>
                    <p>Tambahkan daftar siswa terlebih dahulu agar nilai dan rapor dapat dikelola.</p>
                    <a class="button button-primary" href="{{ url('/siswa') }}">Tambah siswa pertama</a>
                </div>
            @endif
        </div>
    </section>

    <aside class="panel" aria-labelledby="quick-actions-title">
        <div class="panel-header">
            <div>
                <h2 id="quick-actions-title">Pekerjaan kelas</h2>
                <p>Akses bagian yang sering digunakan.</p>
            </div>
        </div>
        <div class="quick-list">
            <a class="quick-action" href="{{ url('/siswa') }}">
                <span class="quick-number">01</span>
                <span><strong>Data siswa</strong><small>Tambah, ubah, atau periksa identitas siswa.</small></span>
            </a>
            <a class="quick-action" href="{{ url('/nilai') }}">
                <span class="quick-number">02</span>
                <span><strong>Input nilai</strong><small>Isi nilai formatif, sumatif, dan SAS.</small></span>
            </a>
            <a class="quick-action" href="{{ url('/catatan') }}">
                <span class="quick-number">03</span>
                <span><strong>Catatan kelas</strong><small>Lengkapi kehadiran dan perkembangan siswa.</small></span>
            </a>
            <a class="quick-action" href="{{ url('/leger') }}">
                <span class="quick-number">04</span>
                <span><strong>Leger &amp; piagam</strong><small>Rekap nilai, peringkat, dan piagam setiap siswa.</small></span>
            </a>
            <a class="quick-action" href="{{ url('/soal') }}">
                <span class="quick-number">05</span>
                <span><strong>Buat soal UTS/UAS</strong><small>Susun soal dari TP dan unduh sebagai Word.</small></span>
            </a>
        </div>
    </aside>
</div>
@endsection
