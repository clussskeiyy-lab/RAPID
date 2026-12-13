@extends('layout')
@section('title', 'Piagam Penghargaan | RAPID')
@section('content')
<style>@page { size: legal landscape; margin: 3mm 6.35mm; }</style>
<div class="no-print format-cetak">Cetak · Legal mendatar · Skala 100% · Nonaktifkan header dan footer browser</div>
@php
    $kota = $sk['tempat_rapor'] ?: ($sk['kabupaten'] ?? '');
    $tgl = trim($kota . ($kota && $sk['tgl_rapor'] ? ', ' : '') . hariBulan($sk['tgl_rapor'] ?? ''));
@endphp
<div class="page-heading no-print">
    <div>
        <h1>Piagam penghargaan</h1>
        <p>{{ $satu ? 'Piagam untuk satu siswa.' : count($rows) . ' piagam, satu untuk setiap peringkat di leger.' }} Cetak dengan kertas A4 lanskap dan aktifkan “Grafik latar belakang” di pengaturan cetak.</p>
    </div>
    <div class="print-actions">
        <a class="button button-secondary" href="{{ url('/leger') }}">Kembali ke leger</a>
        @if (count($rows))<button class="button button-primary" type="button" onclick="window.print()">Cetak {{ count($rows) }} piagam</button>@endif
    </div>
</div>

@forelse ($rows as $r)
    <section class="sertif" style="background-image:url('{{ asset('img/sertifikat-bg.jpg') }}')" aria-label="Piagam {{ $r['nama'] }}">
        <div class="sertif-isi">
            @if (!empty($sk['koordinator']))<p class="s-koor">{{ mb_strtoupper($sk['koordinator']) }}</p>@endif
            <p class="s-instansi">{{ mb_strtoupper($sk['nama']) }}</p>
            @if (!empty($sk['alamat']))<p class="s-alamat">{{ $sk['alamat'] }}</p>@endif
            <h2 class="s-judul">Piagam Penghargaan</h2>
            <p class="s-kecil">Diberikan kepada</p>
            <p class="s-nama">{{ mb_strtoupper($r['nama']) }}</p>
            <p class="s-kecil">Sebagai</p>
            <p class="s-rank">Peringkat {{ labelPeringkat($r['rank']) }}</p>
            <p class="s-kalimat">Pada Kelas {{ $sk['kelas'] }} Semester {{ $sk['semester'] }} Tahun Pelajaran {{ $sk['tahun'] }} dengan rata-rata nilai {{ number_format($r['rata'], 1, ',', '.') }}</p>
            <p class="s-kalimat s-motivasi">Semoga prestasi yang diraih menjadi motivasi untuk meraih kesuksesan di masa yang akan datang</p>
            <div class="s-ttd">
                <div>Mengetahui,<br>Kepala Sekolah<br><br><u>{{ $sk['kepsek'] ?: '..........................' }}</u><br>{{ $sk['nip_kepsek'] }}</div>
                <div>{{ $tgl }}<br>Wali Kelas<br><br><u>{{ $sk['guru'] ?: '..........................' }}</u><br>{{ $sk['nip_guru'] }}</div>
            </div>
        </div>
    </section>
@empty
    <div class="empty-state">
        <strong>Belum ada peringkat</strong>
        <p>Piagam dibuat dari peringkat di leger. Isi nilai siswa terlebih dahulu.</p>
        <a class="button button-primary" href="{{ url('/nilai') }}">Input nilai</a>
    </div>
@endforelse
@endsection
