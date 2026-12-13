@extends('layout')
@section('title', 'Profil sekolah | RAPID')
@section('content')
@if ($operator)
<div class="notice">Pergantian periode dilakukan melalui <a href="{{ url('/operator/siklus') }}">Kenaikan kelas & kelulusan</a>. Data nilai lama tetap disimpan.</div>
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
<form class="rapid-profile-form" method="post" action="{{ url('/profil') }}" data-loading-form>@csrf
    @foreach ($bagian as $judul=>$daftar)
        <section class="panel spaced"><div class="panel-header"><h2>{{ $judul }}</h2></div><div class="panel-body tugas-fields">
        @foreach ($daftar as $key=>$label)
            <div class="field">
            @if (!$operator && $dikelola && !in_array($key, ['rombel','guru','nip_guru']))
                <small>{{ $label }}</small><strong>{{ $sk[$key] ?? '—' }}</strong>
            @else
                <label for="p-{{ $key }}">{{ $label }}</label>
                @if ($operator && in_array($key,['tahun','semester']))
                    <input type="hidden" name="{{ $key }}" value="{{ $sk[$key] }}"><strong>{{ $key==='semester' ? ($sk[$key]==2?'Genap':'Ganjil') : $sk[$key] }}</strong>
                @elseif (in_array($key, ['semester','kab_jenis']))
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
@if ($operator)
<section id="media-sekolah" class="panel spaced rapid-media-panel">
    <div class="panel-header"><h2>Logo & tanda tangan sekolah</h2></div>
    <div class="panel-body">
        <p>Logo kabupaten digunakan di sisi kiri kop soal UTS/UAS. Logo sekolah digunakan di sisi kanan kop soal, pada identitas rapor, dan oleh seluruh akun sekolah. Jika belum diunggah, posisi logo pada soal tetap kosong. Tanda tangan kepala sekolah hanya dicetak pada rapor yang sudah final. Unggah dengan persetujuan kepala sekolah.</p>
        @error('media_sekolah')<div class="notice">{{ $message }}</div>@enderror
        <form method="post" action="{{ url('/profil/media') }}" enctype="multipart/form-data" data-loading-form>
            @csrf
            <div class="rapid-media-grid">
                @foreach (['logo_kabupaten'=>['Logo kabupaten / kota','PNG atau JPG · Kop soal sebelah kiri','image/png,image/jpeg'], 'logo_sekolah'=>['Logo sekolah','PNG atau JPG · Kop soal sebelah kanan','image/png,image/jpeg'], 'ttd_kepsek'=>['Tanda tangan kepala sekolah','PNG, disarankan latar transparan','image/png']] as $key=>$media)
                    @php $src = \App\Services\MediaSekolah::sumber($sk, $key); @endphp
                    <div class="rapid-media-card">
                        <label for="media-{{ $key }}"><strong>{{ $media[0] }}</strong></label>
                        <div class="rapid-media-preview" data-media-preview="{{ $key }}">
                            <img @if($src) src="{{ $src }}" @else hidden @endif alt="Pratinjau {{ $media[0] }}">
                            <span @if($src) hidden @endif>Belum ada gambar</span>
                        </div>
                        <input id="media-{{ $key }}" type="file" name="{{ $key }}" accept="{{ $media[2] }}" data-school-media="{{ $key }}">
                        <small>{{ $media[1] }} · Maks. 1 MB, 2000 × 2000 piksel.</small>
                        @error($key)<small class="rapid-media-error">{{ $message }}</small>@enderror
                        @if($src)<label class="rapid-media-remove"><input type="checkbox" name="hapus_{{ $key }}" value="1"> Hapus gambar tersimpan</label>@endif
                    </div>
                @endforeach
            </div>
            <div class="rapid-media-actions"><small>Logo sekolah dan tanda tangan dikunci selama ada rapor diajukan atau final. Logo kabupaten untuk soal tetap dapat diperbarui.</small><button class="button button-primary" type="submit">Simpan logo & tanda tangan</button></div>
        </form>
    </div>
</section>
@endif
@endsection
