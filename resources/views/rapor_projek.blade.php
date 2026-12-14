@extends('layout')
@section('title', 'Rapor Projek P5 | RAPID')
@section('content')
<style>@page { size: A4 portrait; margin: 12mm; }</style>
<div class="no-print format-cetak">Cetak · A4 tegak · Skala 100% · Nonaktifkan header dan footer browser</div>
@php
    $logoCetak = \App\Services\MediaSekolah::sumber($sk, 'logo_sekolah');
    $ttdKepsek = ($final ?? false) ? \App\Services\MediaSekolah::sumber($sk, 'ttd_kepsek') : null;
    $lv = p5Level(); $f = fase($sk['tingkat']);
    $kota = $sk['tempat_rapor'] ?: ($sk['kabupaten'] ?? '');
    $tgl = trim($kota . ($kota && $sk['tgl_rapor'] ? ', ' : '') . hariBulan($sk['tgl_rapor'] ?? '')) ?: '………………, ………………………';
    $titik = '..........................................';
@endphp
<div class="page-heading no-print">
    <div>
        <h1>Rapor projek penguatan profil pelajar Pancasila</h1>
        <p>Susunan sama dengan Rapor Projek di Excel: sampul, identitas, deskripsi projek, tingkat capaian per dimensi dan sub-elemen, catatan proses, serta tanda tangan.</p>
    </div>
    <div class="print-actions">
        <form method="get" class="inline-form">
            <label class="sr-only" for="pp">Projek</label>
            <select id="pp" name="p" onchange="this.form.submit()">
                <option value="semua" {{ $pilih === 'semua' ? 'selected' : '' }}>Semua projek yang terisi</option>
                <option value="dua" @selected($pilih === 'dua')>Gabungan projek 1 dan 2</option>
                @foreach ([1, 2, 3] as $n)<option value="{{ $n }}" {{ (string)$pilih === (string)$n ? 'selected' : '' }}>Projek {{ $n }}</option>@endforeach
            </select>
        </form>
        @if (count($siswa))<button class="button button-primary" type="button" onclick="window.print()">Cetak {{ count($siswa) > 1 ? count($siswa) . ' rapor' : 'rapor' }}</button>@endif
    </div>
</div>

@if (!count($projek))
    <div class="empty-state"><strong>Belum ada projek</strong><p>Isi skenario dan penilaian projek terlebih dahulu.</p><a class="button button-primary" href="{{ url('/projek') }}">Buka projek</a></div>
@endif

@if (count($projek))
@foreach ($siswa as $s)
@php $nisnis = trim(($s['nisn'] ?: '-') . ' / ' . ($s['nis'] ?: '-')); @endphp
<section class="rapor kertas sampul">
    <div class="sampul-isi">
        <img src="{{ asset('img/logo-rapid.png') }}" alt="" class="sampul-logo">
        <p class="sampul-kecil">KEMENDIKBUDRISTEK<br>REPUBLIK INDONESIA</p>
        <h2 class="sampul-judul sampul-p5">RAPOR PROJEK<br>PENGUATAN PROFIL<br>PELAJAR PANCASILA<br>SEKOLAH DASAR (SD)</h2>
        <div class="sampul-nama"><small>Nama Peserta Didik</small><strong>{{ $s['nama'] }}</strong><small>NISN / NIS</small><strong>{{ $nisnis }}</strong></div>
        <p class="sampul-kecil">{{ mb_strtoupper($sk['nama']) }}</p>
    </div>
</section>

@foreach ($projek as $p)
@php
    $nv = $nilai[$p['id']][$s['id']] ?? [];
    $fokus = array_map(fn($k) => ['k' => $k] + p5Sub($k), $p['subs']);
@endphp
<section class="rapor kertas">
    <h2 class="report-title rapid-print-title">@if($logoCetak)<img src="{{ $logoCetak }}" alt="Logo sekolah" class="rapid-print-logo">@endif RAPOR PROJEK PENGUATAN PROFIL PELAJAR PANCASILA</h2>
    <table class="plain identitas kepala">
        <tbody>
            <tr><td>Nama Sekolah</td><td>: {{ $sk['nama'] }}</td><td>Kelas</td><td>: {{ $sk['kelas'] }}</td></tr>
            <tr><td>Alamat</td><td>: {{ $sk['alamat'] }}</td><td>Fase</td><td>: {{ $f }}</td></tr>
            <tr><td>Nama Siswa</td><td>: {{ $s['nama'] }}</td><td>Tahun Pelajaran</td><td>: {{ $sk['tahun'] }}</td></tr>
            <tr><td>NISN</td><td>: {{ $s['nisn'] ?: '-' }}</td><td></td><td></td></tr>
        </tbody>
    </table>

    <h3>Projek {{ $p['no'] }} | {{ $p['nama'] ?: '…………………………' }}</h3>
    <p class="p5-deskripsi">{{ $p['deskripsi'] }}</p>

    <table class="nilai-rapor p5-legenda">
        <tbody>
            <tr>@foreach ($lv as $kode => $t)<th scope="col">{{ $kode }}. {{ $t[0] }}</th>@endforeach</tr>
            <tr>@foreach ($lv as $kode => $t)<td>{{ $t[1] }}</td>@endforeach</tr>
        </tbody>
    </table>

    <table class="nilai-rapor p5-dim">
        <thead><tr><th scope="col">Projek Kelas {{ $sk['kelas'] }}</th>@foreach ($p['dims'] as $d)<th scope="col">{{ p5Dimensi()[$d]['nama'] }}</th>@endforeach</tr></thead>
        <tbody><tr><td>{{ $p['nama'] }}</td>@foreach ($p['dims'] as $d)<td class="c-na">{{ $nv["dim:$d"] ?? '-' }}</td>@endforeach</tr></tbody>
    </table>

    <table class="nilai-rapor p5-sub">
        <thead>
            <tr><th scope="col">Dimensi, elemen, dan sub-elemen (target akhir fase {{ $f }})</th>@foreach (array_keys($lv) as $kode)<th scope="col" class="c-lv">{{ $kode }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @foreach ($fokus as $x)
                <tr>
                    <td><strong>{{ $x['dimensi'] }}</strong><br>{{ $x['elemen'] }} — <em>{{ $x['sub'] }}</em><div class="p5-target">{{ $x['target'][$f] }}</div></td>
                    @foreach (array_keys($lv) as $kode)<td class="c-lv">{{ ($nv['sub:' . $x['k']] ?? '') === $kode ? '●' : '' }}</td>@endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>Catatan proses:</h3>
    <div class="box">{{ $catatan[$p['id']][$s['id']] ?? '-' }}</div>

    <table class="plain ttd">
        <tbody>
            <tr>
                <td>Mengetahui,<br>Orang Tua / Wali,<br><br><br><br>{{ $titik }}</td>
                <td>{{ $tgl }}<br>Wali Kelas,<br><br><br><br><u>{{ $sk['guru'] ?: $titik }}</u><br>{{ $sk['nip_guru'] ? 'NIP. ' . $sk['nip_guru'] : '' }}</td>
            </tr>
            <tr><td colspan="2" class="ttd-tengah">Mengetahui,<br>Kepala Sekolah<br>@if($ttdKepsek)<img class="rapid-print-signature" src="{{ $ttdKepsek }}" alt="Tanda tangan kepala sekolah">@else<br><br><br>@endif<u>{{ $sk['kepsek'] ?: $titik }}</u><br>{{ $sk['nip_kepsek'] ? 'NIP. ' . $sk['nip_kepsek'] : '' }}</td></tr>
        </tbody>
    </table>
</section>
@endforeach
@endforeach
@endif
@endsection
