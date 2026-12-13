@extends('layout')
@section('title', 'Cetak Buku Induk | RAPID')
@section('content')
<style>@page { size: A4 portrait; margin: 19mm 18mm; }</style>
<div class="no-print format-cetak">Cetak · Sampul Legal tegak · Identitas A4 tegak · Skala 100% · Nonaktifkan header dan footer browser</div>
@php $titik = '..........................................'; @endphp
<div class="page-heading no-print">
    <div><h1>Buku induk peserta didik</h1><p>Sampul dan data identitas, siap dicetak. Kurikulum Merdeka.</p></div>
    <div class="print-actions"><a class="button button-secondary" href="{{ url('/buku-induk') }}">Kembali</a><button class="button button-primary" type="button" onclick="window.print()">Cetak</button></div>
</div>
@foreach ($daftar as $s)
@php $i = $s['induk']; $v = fn($k) => ($i[$k] ?? '') !== '' ? $i[$k] : '-'; @endphp
<section class="rapor kertas sampul induk-sampul">
    <div class="sampul-isi">
        <img src="{{ asset('img/tut-wuri.png') }}" alt="" class="sampul-logo">
        <h2 class="sampul-judul">BUKU INDUK<br>PESERTA DIDIK<br>SEKOLAH DASAR</h2>
        <p class="sampul-kecil">KURIKULUM MERDEKA</p>
        <div class="sampul-nama">
            <small>Nama Peserta Didik</small><strong>{{ $s['nama'] }}</strong>
            <small>NIS / NISN</small><strong>{{ ($s['nis'] ?: '-') . ' / ' . ($s['nisn'] ?: '-') }}</strong>
        </div>
        <table class="plain identitas sampul-tabel"><tbody>
            <tr><td>Nama Sekolah</td><td>: {{ $sk['nama'] }}</td></tr>
            <tr><td>NPSN</td><td>: {{ $sk['npsn'] ?: '-' }}</td></tr>
            <tr><td>Alamat Sekolah</td><td>: {{ $sk['alamat'] ?: '-' }}</td></tr>
            <tr><td>Desa/Kelurahan</td><td>: {{ $sk['kelurahan'] ?: '-' }}</td></tr>
            <tr><td>Kecamatan</td><td>: {{ $sk['kecamatan'] ?: '-' }}</td></tr>
            <tr><td>Kabupaten/Kota</td><td>: {{ $sk['kabupaten'] ?: '-' }}</td></tr>
            <tr><td>Provinsi</td><td>: {{ $sk['provinsi'] ?: '-' }}</td></tr>
        </tbody></table>
    </div>
</section>
<section class="rapor kertas">
    <h2 class="report-title">DATA BUKU INDUK</h2>
    @php
        $ttl = trim(($s['tempat_lahir'] ?? '') . (($s['tempat_lahir'] ?? '') && ($s['tgl_lahir'] ?? '') ? ', ' : '') . hariBulan($s['tgl_lahir'] ?? ''));
        $a = [['Nama lengkap', $s['nama']], ['Nama panggilan', $s['panggilan'] ?? ''], ['Jenis kelamin', ($s['jk'] ?? '') === 'P' ? 'Perempuan' : 'Laki-laki'],
              ['Tempat, tanggal lahir', $ttl], ['Agama', $s['agama'] ?? ''], ['Alamat', $s['alamat'] ?? ''],
              ['Nama ayah', $s['ayah'] ?? ''], ['Pekerjaan ayah', $s['kerja_ayah'] ?? ''], ['Nama ibu', $s['ibu'] ?? ''], ['Pekerjaan ibu', $s['kerja_ibu'] ?? ''],
              ['Nama wali', $s['wali_nama'] ?? ''], ['Pekerjaan wali', $s['wali_kerja'] ?? '']];
    @endphp
    <h3>A. Keterangan tentang diri peserta didik</h3>
    <table class="plain identitas"><tbody>@foreach ($a as $r)<tr><td>{{ $r[0] }}</td><td>: {{ $r[1] ?: '-' }}</td></tr>@endforeach</tbody></table>
    @foreach ($seksi as $judul => $kolom)
        <h3>{{ $judul }}</h3>
        <table class="plain identitas"><tbody>@foreach ($kolom as $k => $label)<tr><td>{{ $label }}</td><td>: {{ $v($k) }}</td></tr>@endforeach</tbody></table>
    @endforeach
    <table class="plain ttd"><tbody><tr>
        <td>&nbsp;</td>
        <td>{{ $sk['tempat_rapor'] ?: $sk['kabupaten'] }}, {{ hariBulan($sk['tgl_rapor'] ?? '') ?: '……………………' }}<br>Kepala Sekolah,<br><br><br><br><u>{{ $sk['kepsek'] ?: $titik }}</u><br>{{ $sk['nip_kepsek'] ? 'NIP. ' . $sk['nip_kepsek'] : '' }}</td>
    </tr></tbody></table>
</section>
@endforeach
@endsection
