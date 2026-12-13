@extends('layout')
@section('title', 'Guru Mapel | RAPID')
@section('content')
@php
    $bagianGuru = request('bagian','kelas');
    $menuGuru = ['kelas'=>'Kelas mengajar saya','input'=>'Input nilai','rekap'=>'Rekap nilai','profil'=>'Profil saya'];
    if (!is_string($bagianGuru) || !isset($menuGuru[$bagianGuru])) $bagianGuru = 'kelas';
@endphp
<header class="page-heading"><div><span class="badge-peran">{{ peranAktor() }}</span>
    <h1>{{ $menuGuru[$bagianGuru] }}</h1><p>Selamat datang, {{ akun()['nama'] }}. {{ \App\Services\Penugasan::periode(sekolah()) }}</p></div></header>
<nav class="toolbar no-print" aria-label="Menu guru mapel">
@foreach ($menuGuru as $key=>$judul)<a class="button {{ $bagianGuru===$key ? 'button-primary' : 'button-secondary' }}" href="{{ url('/').'?'.http_build_query(['bagian'=>$key]) }}">{{ $judul }}</a>@endforeach
</nav>
@if ($bagianGuru !== 'profil')
    @include('partials.tugas-saya')
@else
<section id="profil-guru" class="panel spaced"><div class="panel-body"><h2>Profil saya</h2>
<p>{{ akun()['nama'] }} · {{ akun()['username'] }} · NIP {{ akun()['nip'] ?? '—' }}</p>
<a class="text-link" href="{{ url('/sandi') }}">Ganti kata sandi</a></div></section>
@endif
@endsection
