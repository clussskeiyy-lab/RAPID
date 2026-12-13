@extends('layout')
@section('title', 'Dasbor Operator | RAPID')
@section('content')
<div class="page-heading">
    <div>
        <span class="badge-peran">Operator Sekolah</span>
        <h1>Administrasi sekolah</h1><p>{{ $sekolah->nama }}</p>
    </div>
</div>
<nav class="kelas-actions" aria-label="Administrasi sekolah">
    <a class="utama" href="{{ url('/operator/tugas') }}"><strong>Bagi tugas mengajar</strong><small>Tentukan akses kelas dan mapel guru</small></a>
    <a href="{{ url('/operator/tugas').'#mapel' }}"><strong>Mata pelajaran</strong><small>Atur daftar mapel tiap kelas</small></a>
    <a href="{{ url('/profil') }}"><strong>Data sekolah</strong><small>Identitas bersama untuk semua rapor</small></a>
    <a href="{{ url('/operator') }}"><strong>Kelola akun</strong><small>Guru, wali kelas, dan kepala sekolah</small></a>
</nav>
<section class="metric-strip" aria-label="Ringkasan administrasi">
    <div class="metric"><small>Akun</small><strong>{{ count($akun) }}</strong><span>{{ $aktif }} aktif · {{ $nonaktif }} nonaktif</span></div>
    <div class="metric"><small>Total siswa</small><strong>{{ $siswa }}</strong><span>Di seluruh akun sekolah</span></div>
    <div class="metric"><small>Kelas berisi data</small><strong>{{ count(array_filter($cakupan)) }} / 6</strong><span>Tingkat kelas 1 sampai 6</span></div>
    <div class="metric"><small>Wali tanpa siswa</small><strong>{{ count($kosong) }}</strong><span>Belum mengisi daftar siswa</span></div>
</section>

<div class="dashboard-grid">
    <section class="panel">
        <div class="panel-header"><div><h2>Akun menurut peran</h2><p>Jumlah akun untuk setiap peran.</p></div></div>
        <div class="panel-body">
            @foreach (['Operator Sekolah', 'Kepala Sekolah', 'Wali Kelas', 'Guru Mapel'] as $p)
                <div class="rank-baris"><strong>{{ $p }}</strong><span class="context-chip">{{ $peran[$p] ?? 0 }} akun</span></div>
            @endforeach
            @if (count($kosong))<p class="muted spaced-top">Belum ada siswa: {{ implode(', ', $kosong) }}. Buka datanya dari menu Operator sekolah untuk membantu mengisi.</p>@endif
        </div>
    </section>
    <section class="panel">
        <div class="panel-header"><div><h2>Cakupan kelas</h2><p>Siapa yang memegang tiap kelas.</p></div></div>
        <div class="panel-body">
            @foreach ($cakupan as $k => $isi)
                <div class="rank-baris"><span class="rank-no">{{ $k }}</span>
                    <span>@forelse ($isi as $x)<strong>{{ $x['akun'] }}</strong> <small class="muted">({{ $x['n'] }} siswa)</small>@if (!$loop->last), @endif @empty <span class="muted">Belum ada data</span>@endforelse</span></div>
            @endforeach
        </div>
    </section>
</div>
@endsection
