@extends('layout')
@section('title', $judul . ' | RAPID')
@section('content')
<style>@page { size: A4 portrait; margin: 14mm 3mm 10mm 13mm; }</style>
<div class="no-print format-cetak">Cetak · A4 tegak · Skala 100% · Nonaktifkan header dan footer browser</div>
@php
    $kota = $sk['tempat_rapor'] ?: ($sk['kabupaten'] ?? '');
    $tgl = trim($kota . ($kota && $sk['tgl_rapor'] ? ', ' : '') . hariBulan($sk['tgl_rapor'] ?? ''));
    $tgl = $tgl ?: '………………, ………………………';
    $tampilKktp = opsiRapor($sk)['kktp'];
    $titik = '..........................................';
@endphp
<div class="page-heading no-print">
    <div>
        <h1>{{ $ctx['cover'] ? 'Cetak ulang cover dan identitas' : $judul }}</h1>
        <p>Sampul dan identitas lengkap hanya untuk kelas 1 semester ganjil. Semester lainnya mencetak nilai, catatan dan keputusan.</p>
    </div>
    <div class="print-actions">
        <a class="button button-secondary" href="{{ url($ctx['operator'] ? '/operator/arsip-siswa' : (request()->boolean('arsip') ? '/siswa/arsip' : '/rapor')).'?'.http_build_query(['periode'=>$ctx['periode'],'kelas'=>$ctx['kelas'],'wali'=>$ctx['wali']]) }}">Kembali ke pilihan</a>
        <button class="button button-primary" type="button" onclick="window.print()">Cetak {{ count($pakets) > 1 ? count($pakets) . ' rapor' : 'rapor' }}</button>
    </div>
</div>

@php
    $logoCetak = \App\Services\MediaSekolah::sumber($sk, 'logo_sekolah');
    $ttdKepsek = $ctx['final'] ? \App\Services\MediaSekolah::sumber($sk, 'ttd_kepsek') : null;
    $nipKepsek = $sk['nip_kepsek'] ? 'NIP. ' . $sk['nip_kepsek'] : '';
    $nipGuru = $sk['nip_guru'] ? 'NIP. ' . $sk['nip_guru'] : '';
@endphp

@foreach ($pakets as $pk)
@php $s = $pk['s']; $nisnis = ($s['nisn'] ?: '') . ' / ' . ($s['nis'] ?: ''); @endphp

@if ($ctx['cover'] || ((int)$sk['tingkat'] === 1 && (int)$sk['semester'] === 1))
{{-- 1. Sampul --}}
<section class="rapor kertas xl xl-sampul">
    <img src="{{ asset('img/tut-wuri.png') }}" alt="Tut Wuri Handayani" class="xl-logo">
    <div class="xl-judul besar"><div>RAPOR</div><div class="renggang">PESERTA DIDIK</div><div>SEKOLAH DASAR</div><div>(SD)</div></div>
    <div class="xl-kotak">
        <p>Nama Peserta Didik :</p>
        <div class="kotak-isi nama">{{ mb_strtoupper($s['nama']) }}</div>
        <p>NISN/NIS</p>
        <div class="kotak-isi">{{ $nisnis }}</div>
    </div>
    <div class="xl-kemdik"><div class="renggang">KEMENDIKBUD RISTEK</div><div>REPUBLIK INDONESIA</div></div>
</section>

{{-- 2. Identitas sekolah --}}
<section class="rapor kertas xl">
    <div class="xl-judul rapid-print-title">@if($logoCetak)<img src="{{ $logoCetak }}" alt="Logo sekolah" class="rapid-print-logo">@endif<div>RAPOR</div><div class="renggang">PESERTA DIDIK</div><div>SEKOLAH DASAR</div><div>(SD)</div></div>
    <table class="xl-sekolah">
        <tbody>
            <tr><th>Nama Sekolah</th><td>: {{ mb_strtoupper($sk['nama']) }}</td></tr>
            <tr><th>NSS</th><td>: {{ $sk['nss'] ?? '' }}</td></tr>
            <tr><th>NPSN</th><td>: {{ $sk['npsn'] ?? '' }}</td></tr>
            <tr><th>Alamat Sekolah</th><td>: {{ mb_strtoupper($sk['alamat'] ?? '') }}</td></tr>
            <tr><th></th><td class="garis"><u>Kode Pos. {{ $sk['kode_pos'] ?? '' }}</u> &nbsp;&nbsp; Telp. {{ $sk['telp'] ?? '' }}</td></tr>
            <tr><th>Kelurahan/Desa</th><td>: {{ mb_strtoupper($sk['kelurahan'] ?? '') }}</td></tr>
            <tr><th>Kecamatan</th><td>: {{ mb_strtoupper($sk['kecamatan'] ?? '') }}</td></tr>
            <tr><th>Kabupaten/Kota</th><td>: {{ mb_strtoupper($sk['kabupaten'] ?? '') }}</td></tr>
            <tr><th>Provinsi</th><td>: {{ mb_strtoupper($sk['provinsi'] ?? '') }}</td></tr>
            <tr><th>Website</th><td>: {{ $sk['website'] ?? '' }}</td></tr>
            <tr><th>E-mail</th><td>: {{ $sk['email'] ?? '' }}</td></tr>
        </tbody>
    </table>
</section>

{{-- 3. Identitas peserta didik --}}
@php
    $ttl = trim(($s['tempat_lahir'] ?? '') . (($s['tempat_lahir'] ?? '') && ($s['tgl_lahir'] ?? '') ? ', ' : '') . hariBulan($s['tgl_lahir'] ?? ''));
    $idn = [
        ['Nama Peserta Didik', $s['nama']], ['NISN/NIS', $nisnis], ['Tempat, Tanggal Lahir', $ttl],
        ['Jenis Kelamin', ($s['jk'] ?? '') === 'P' ? 'Perempuan' : 'Laki-laki'], ['Agama', $s['agama'] ?? ''],
        ['Pendidikan Sebelumnya', $s['pendidikan_sebelumnya'] ?? ''], ['Alamat Peserta Didik', $s['alamat'] ?? ''],
        ['Nama Orang Tua', null], ['Ayah', $s['ayah'] ?? ''], ['Ibu', $s['ibu'] ?? ''],
        ['Pekerjaan Orang Tua', null], ['Ayah', $s['kerja_ayah'] ?? ''], ['Ibu', $s['kerja_ibu'] ?? ''],
        ['Alamat Orang Tua', null], ['Jalan', $s['ortu_jalan'] ?? ''], ['Kelurahan/ Desa', $s['ortu_kel'] ?? ''], ['Kecamatan', $s['ortu_kec'] ?? ''],
        ['Kabupaten/ Kota', $s['ortu_kab'] ?? ''], ['Provinsi', $s['ortu_prov'] ?? ''],
        ['Wali Peserta Didik', null], ['Nama', $s['wali_nama'] ?? ''], ['Pekerjaan', $s['wali_kerja'] ?? ''], ['Alamat', $s['wali_alamat'] ?? ''],
    ];
@endphp
<section class="rapor kertas xl">
    <h2 class="xl-judul-id">IDENTITAS PESERTA DIDIK</h2>
    <table class="xl-identitas">
        <tbody>
            @foreach ($idn as $b)
                @if ($b[1] === null)
                    <tr><td colspan="3">{{ $b[0] }}</td></tr>
                @else
                    <tr class="{{ in_array($b[0], ['Ayah', 'Ibu', 'Jalan', 'Kelurahan/ Desa', 'Kecamatan', 'Kabupaten/ Kota', 'Provinsi', 'Nama', 'Pekerjaan', 'Alamat']) && !in_array($b[0], ['Alamat Peserta Didik']) ? 'sub' : '' }}"><td>{{ $b[0] }}</td><td class="t">:</td><td>{{ $b[1] }}</td></tr>
                @endif
            @endforeach
        </tbody>
    </table>
    <div class="xl-pengesahan">
        <div class="foto">Pas foto<br>3 × 4</div>
        <div class="ttd-kepsek">
            {{ $tgl }}<br>Kepala Sekolah,
            <div class="ttd-ruang">@if ($ttdKepsek)<img src="{{ $ttdKepsek }}" alt="Tanda tangan kepala sekolah">@endif</div>
            <strong><u>{{ $sk['kepsek'] ?: $titik }}</u></strong><br>{{ $nipKepsek }}
        </div>
    </div>
</section>

@endif
@unless($ctx['cover'])
{{-- 4. Rapor dan profil peserta didik --}}
<section class="rapor kertas xl xl-rapor">
    <h2 class="xl-judul-rapor rapid-print-title">@if($logoCetak)<img src="{{ $logoCetak }}" alt="Logo sekolah" class="rapid-print-logo">@endif RAPOR DAN PROFIL PESERTA DIDIK</h2>
    @unless($ctx['final'])<p style="text-align:center;font-weight:700;letter-spacing:.08em">DRAF / SALINAN BELUM TERVERIFIKASI</p>@endunless
    <table class="xl-kepala">
        <tbody>
            <tr><td>Nama Peserta Didik</td><td class="t">:</td><td>{{ mb_strtoupper($s['nama']) }}</td><td>Kelas</td><td class="t">:</td><td>{{ $sk['kelas'] }}</td></tr>
            <tr><td>NIS / NISN</td><td class="t">:</td><td>{{ $s['nis'] ?: '—' }} / {{ $s['nisn'] ?: '—' }}</td><td>Fase</td><td class="t">:</td><td>{{ fase($sk['tingkat']) }}</td></tr>
            <tr><td>Nama Sekolah</td><td class="t">:</td><td>{{ $sk['nama'] }}</td><td>Semester</td><td class="t">:</td><td>{{ $sk['semester'] == 2 ? 'II' : 'I' }}</td></tr>
            <tr><td>Alamat Sekolah</td><td class="t">:</td><td>{{ $sk['alamat'] ?? '' }}</td><td>Tahun Pelajaran</td><td class="t">:</td><td>{{ $sk['tahun'] }}</td></tr>
            <tr><td>NPSN</td><td class="t">:</td><td>{{ $sk['npsn'] ?? '' }}</td><td>Rombel</td><td class="t">:</td><td>{{ $sk['rombel'] ?? '' }}</td></tr>
        </tbody>
    </table>

    <table class="xl-nilai">
        <thead><tr><th class="no">No.</th><th class="nm">Mata Pelajaran</th>@if ($tampilKktp)<th class="na">KKTP</th>@endif<th class="na">Nilai Akhir</th><th>Capaian Kompetensi</th></tr></thead>
        @php
            $baris = $pk['baris']; $n = count($baris);
            $dua = fn($d) => (count($d) === 1 && $d[0] === '-') ? ['', ''] : array_pad(array_values($d), 2, '');
        @endphp
        @for ($i = 0; $i < $n; $i++)
            @php $b = $baris[$i]; @endphp
            @if ($b['tipe'] === 'mapel')
                @php $c = $dua($b['desk']); @endphp
                <tbody>
                    <tr><td class="no" rowspan="2">{{ $b['no'] }}</td><td class="nm" rowspan="2">{{ $b['mapel'] }}</td>@if ($tampilKktp)<td class="na" rowspan="2">{{ $b['kktp'] ?: '' }}</td>@endif<td class="na" rowspan="2">{{ $b['na'] === null ? '' : fmt($b['na']) }}</td><td class="cap">{{ $c[0] }}</td></tr>
                    <tr><td class="cap">{{ $c[1] }}</td></tr>
                </tbody>
            @elseif ($b['tipe'] === 'grup')
                @php $j = 0; while (isset($baris[$i + 1 + $j]) && $baris[$i + 1 + $j]['tipe'] === 'anak') $j++; @endphp
                <tbody>
                    <tr><td class="no" rowspan="{{ 1 + 2 * $j }}">{{ $b['no'] }}</td><td class="grup" colspan="{{ $tampilKktp ? 4 : 3 }}">{{ $b['mapel'] }}</td></tr>
                    @for ($k = 1; $k <= $j; $k++)
                        @php $a = $baris[$i + $k]; $c = $dua($a['desk']); @endphp
                        <tr><td class="nm" rowspan="2">{{ $a['huruf'] }}. {{ $a['mapel'] }}</td>@if ($tampilKktp)<td class="na" rowspan="2">{{ $a['kktp'] ?: '' }}</td>@endif<td class="na" rowspan="2">{{ fmt($a['na']) }}</td><td class="cap">{{ $c[0] }}</td></tr>
                        <tr><td class="cap">{{ $c[1] }}</td></tr>
                    @endfor
                </tbody>
                @php $i += $j; @endphp
            @endif
        @endfor
    </table>

    <table class="xl-ekskul">
        <thead><tr><th class="no">No.</th><th class="nm2">Ekstrakurikuler</th><th>Keterangan</th></tr></thead>
        <tbody>
            @forelse ($pk['ekskul'] as $i => $e)
                <tr><td class="no">{{ $i + 1 }}</td><td>{{ $e['nama'] }}</td><td>{{ $e['desk'] }}</td></tr>
            @empty
                <tr><td class="no">1</td><td>-</td><td>-</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="xl-catatan">
        <thead><tr><th>Catatan Guru</th></tr></thead>
        <tbody><tr><td>{{ $pk['catatan'] ?: '-' }}</td></tr></tbody>
    </table>

    <div class="xl-bawah">
        <table class="xl-absen">
            <thead><tr><th colspan="3">Ketidakhadiran</th></tr></thead>
            <tbody>
                <tr><td>Sakit</td><td class="t">:</td><td>{{ (int)$s['sakit'] }} hari</td></tr>
                <tr><td>Izin</td><td class="t">:</td><td>{{ (int)$s['izin'] }} hari</td></tr>
                <tr><td>Tanpa Keterangan</td><td class="t">:</td><td>{{ (int)$s['alpa'] }} hari</td></tr>
            </tbody>
        </table>
        @if ($sk['semester'] == 2)
            <table class="xl-absen xl-keputusan">
                <thead><tr><th colspan="3">Keputusan</th></tr></thead>
                <tbody>
                    <tr><td colspan="3" class="kecil">Berdasarkan pencapaian seluruh kompetensi, peserta didik ditetapkan:</td></tr>
                    @if ($sk['tingkat'] == 6)
                    <tr><td>Kelulusan</td><td class="t">:</td><td>{{ ['Ya' => 'Lulus', 'Tidak' => 'Tidak lulus'][$s['naik'] ?? ''] ?? '—' }}</td></tr>
                    @else
                    <tr><td>Naik ke kelas</td><td class="t">:</td><td>{{ ($s['naik'] ?? '') === 'Ya' ? romawi($sk['tingkat'] + 1) : '' }}</td></tr>
                    <tr><td>Tinggal di kelas</td><td class="t">:</td><td>{{ ($s['naik'] ?? '') === 'Tidak' ? romawi($sk['tingkat']) : '' }}</td></tr>
                    @endif
                </tbody>
            </table>
        @endif
    </div>

    <div class="xl-ttd">
        <div class="kiri">Mengetahui :<br>Orang Tua / Wali,<div class="ttd-ruang"></div><span class="garis-ortu"></span></div>
        <div class="kanan">{{ $tgl }}<br>Wali Kelas,<div class="ttd-ruang"></div><strong><u>{{ $sk['guru'] ?: $titik }}</u></strong><br>{{ $nipGuru }}</div>
        <div class="tengah">Mengetahui,<br>Kepala Sekolah
            <div class="ttd-ruang">@if ($ttdKepsek)<img src="{{ $ttdKepsek }}" alt="Tanda tangan kepala sekolah">@endif</div>
            <strong><u>{{ $sk['kepsek'] ?: $titik }}</u></strong><br>{{ $nipKepsek }}</div>
    </div>
</section>
@endunless
@endforeach
@endsection
