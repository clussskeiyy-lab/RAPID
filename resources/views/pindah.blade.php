@extends('layout')
@section('title', 'Keterangan Pindah Sekolah | RAPID')
@section('content')
<style>@page { size: A4 portrait; margin: 19mm 18mm; }</style>
<div class="no-print format-cetak">Cetak · A4 tegak · Skala 100% · Nonaktifkan header dan footer browser</div>
@php
    $i = $s['induk']; $v = fn($k) => ($i[$k] ?? '') !== '' ? $i[$k] : '……………………………';
    $titik = '..........................................';
    $kota = $sk['tempat_rapor'] ?: ($sk['kabupaten'] ?? '');
@endphp
<div class="page-heading no-print">
    <div><h1>Keterangan pindah sekolah</h1><p>Data diambil dari buku induk {{ $s['nama'] }}. Lengkapi bagian "Meninggalkan sekolah" dan "Pindahan dari sekolah lain" pada <a class="text-link" href="{{ url('/buku-induk/' . $s['id']) }}">Data buku induk</a>.</p></div>
    <div class="print-actions"><a class="button button-secondary" href="{{ url('/buku-induk') }}">Kembali</a><button class="button button-primary" type="button" onclick="window.print()">Cetak</button></div>
</div>
<section class="rapor kertas">
    <h2 class="report-title">KETERANGAN PINDAH SEKOLAH</h2>
    <p><strong>Nama Peserta Didik :</strong> {{ $s['nama'] }}</p>
    <h3>KELUAR</h3>
    <table class="nilai-rapor">
        <thead><tr><th scope="col">Tanggal</th><th scope="col">Kelas yang Ditinggalkan</th><th scope="col">Alasan</th><th scope="col">Tanda Tangan Kepala Sekolah, Stempel Sekolah, dan Tanda Tangan Orang Tua/Wali</th></tr></thead>
        <tbody><tr>
            <td>{{ hariBulan($i['keluar_tgl'] ?? '') ?: '' }}</td><td>{{ $i['kelas_ditinggal'] ?? '' }}</td><td>{{ $i['alasan_keluar'] ?? '' }}</td>
            <td class="ttd-sel">{{ $kota }}, ……………………<br>Kepala Sekolah,<br><br><br><u>{{ $sk['kepsek'] ?: $titik }}</u><br>{{ $sk['nip_kepsek'] ? 'NIP. ' . $sk['nip_kepsek'] : 'NIP.' }}<br><br>Orang Tua/Wali<br><br><br>{{ $titik }}</td>
        </tr></tbody>
    </table>
    <h3>MASUK</h3>
    <table class="plain identitas"><tbody>
        <tr><td>Nama Peserta Didik</td><td>: {{ $s['nama'] }}</td></tr>
        <tr><td>Nomor Induk</td><td>: {{ $s['nis'] ?: '……………………………' }}</td></tr>
        <tr><td>Nama Sekolah</td><td>: {{ $sk['nama'] }}</td></tr>
        <tr><td>Masuk di Sekolah ini</td><td></td></tr>
        <tr><td>a. Tanggal</td><td>: {{ $v('diterima_tgl') }}</td></tr>
        <tr><td>b. Di Kelas</td><td>: {{ $v('diterima_kelas') }}</td></tr>
        <tr><td>c. Tahun Pelajaran</td><td>: {{ $sk['tahun'] ?: '……………………………' }}</td></tr>
    </tbody></table>
    <table class="plain ttd"><tbody>
        <tr>
            <td>Mengetahui,<br>Orang Tua / Wali,<br><br><br><br>{{ $titik }}</td>
            <td>{{ $kota }}, ……………………<br>Kepala Sekolah,<br><br><br><br><u>{{ $sk['kepsek'] ?: $titik }}</u><br>{{ $sk['nip_kepsek'] ? 'NIP. ' . $sk['nip_kepsek'] : 'NIP.' }}</td>
        </tr>
    </tbody></table>
</section>
@endsection
