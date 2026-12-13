@extends('layout')
@section('title', 'Profil sekolah | RAPID')
@section('content')
@if ($operator)
<div class="notice">Perubahan tahun atau semester mengarsipkan penugasan aktif. Salin kembali melalui Pembagian tugas. Semester baru menyalin daftar siswa tanpa nilai. Tahun baru dimulai tanpa siswa. Cadangkan rapor dan pastikan semua pengguna lain sudah keluar sebelum mengganti periode.</div>
@endif
<header class="page-heading"><div>
    <h1>Profil sekolah</h1>
    <p>{{ $operator ? 'Identitas yang Anda simpan digunakan oleh semua kelas dan dicetak pada rapor.' : ($dikelola ? 'Identitas sekolah dikelola oleh operator. Lengkapi data wali dan rombel di bawah.' : 'Lengkapi identitas sekolah dan wali yang akan dicetak pada rapor.') }}</p>
</div></header>
@php
    $bagian = [
        'Identitas sekolah' => ['nama'=>'Nama sekolah','npsn'=>'NPSN','nss'=>'NSS','instansi'=>'Nama instansi','tahun'=>'Tahun pelajaran','semester'=>'Semester'],
        'Alamat dan kontak' => ['alamat'=>'Alamat sekolah','kelurahan'=>'Desa / kelurahan','kecamatan'=>'Kecamatan','kab_jenis'=>'Jenis wilayah','kabupaten'=>'Nama kabupaten / kota','provinsi'=>'Provinsi','kode_pos'=>'Kode pos','telp'=>'Telepon','email'=>'Email','website'=>'Website','faks'=>'Faks'],
        'Pengesahan rapor' => ['kepsek'=>'Kepala sekolah','nip_kepsek'=>'NIP kepala sekolah','koordinator'=>'Koordinator wilayah','tempat_rapor'=>'Tempat rapor','tgl_rapor'=>'Tanggal rapor'],
    ];
    if (!$operator) $bagian['Kelas '.romawi(kls())] = ['rombel'=>'Rombel','guru'=>'Nama wali kelas','nip_guru'=>'NIP wali kelas'];
@endphp
<form method="post" action="{{ url('/profil') }}" data-loading-form>@csrf
    @foreach ($bagian as $judul=>$daftar)
        <section class="panel spaced"><div class="panel-header"><h2>{{ $judul }}</h2></div><div class="panel-body tugas-fields">
        @foreach ($daftar as $key=>$label)
            <div class="field">
            @if (!$operator && $dikelola && !in_array($key, ['rombel','guru','nip_guru']))
                <small>{{ $label }}</small><strong>{{ $sk[$key] ?? '—' }}</strong>
            @else
                <label for="p-{{ $key }}">{{ $label }}</label>
                @if (in_array($key, ['semester','kab_jenis']))
                    <select id="p-{{ $key }}" name="{{ $key }}">@foreach ($key === 'semester' ? ['1','2'] : ['Kabupaten','Kota'] as $v)
                        <option value="{{ $v }}" @selected(old($key, $sk[$key] ?? '') == $v)>{{ $v }}</option>@endforeach</select>
                @else
                    <input id="p-{{ $key }}" name="{{ $key }}" value="{{ old($key, $sk[$key] ?? '') }}" type="{{ $key === 'tgl_rapor' ? 'date' : 'text' }}" @required($key === 'nama')>
                @endif
            @endif
            </div>
        @endforeach
        </div></section>
    @endforeach
    <button class="button button-primary" type="submit">{{ $operator ? 'Simpan untuk seluruh sekolah' : 'Simpan profil' }}</button>
</form>
@endsection
