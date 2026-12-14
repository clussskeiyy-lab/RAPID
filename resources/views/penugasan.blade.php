@extends('layout')
@section('title', 'Pembagian tugas mengajar | RAPID')
@section('content')
<header class="page-heading"><div><span class="badge-peran">Operator sekolah</span><h1>Pembagian tugas mengajar</h1><p>Pilih guru, lalu centang mata pelajaran pada kelas yang diampu.</p></div>
<a class="button button-secondary" href="{{ url('/operator') }}">Kelola akun</a></header>
<section class="panel spaced" id="mapel"><div class="panel-header"><div><h2>Mata pelajaran kelas</h2><p>Pilih wali pemilik rapor untuk menyiapkan kelas, menambah BTA, atau mengubah mata pelajaran.</p></div></div>
<div class="panel-body">
@if ($wali->isEmpty())<p>Buat akun Wali Kelas terlebih dahulu.</p>@else
<form method="post" action="{{ url('/operator/mapel') }}" class="toolbar" id="form-rombel">@csrf
@php
    $waliForm = (int)old('wali', $waliDipilih);
    $rombelForm = $rombelWali[$waliForm] ?? [];
    $kelasForm = (int)old('kelas', request()->integer('tingkat') ?: (array_key_first(array_filter($rombelForm, fn ($kode) => $kode !== '')) ?? array_key_first($rombelForm) ?? 1));
    if ($kelasForm < 1 || $kelasForm > 6) $kelasForm = 1;
@endphp
<label class="field grow">Wali kelas<select name="wali" id="wali-rombel" required>@foreach ($wali as $w)<option value="{{ $w->id }}" data-rombel="{{ json_encode($rombelWali[$w->id]) }}" @selected($w->id == $waliForm)>{{ $w->nama }} · {{ \App\Services\Penugasan::labelWali($rombelWali[$w->id]) }}</option>@endforeach</select></label>
<label class="field compact">Tingkat<select name="kelas" id="tingkat-rombel">@for ($i=1;$i<=6;$i++)<option value="{{ $i }}" @selected($i === $kelasForm)>Kelas {{ $i }}</option>@endfor</select></label>
<label class="field compact">Rombel<input name="paralel" id="kode-rombel" maxlength="8" placeholder="Contoh A" value="{{ old('paralel', $rombelForm[$kelasForm] ?? '') }}"></label><button class="button button-primary" type="submit" name="aksi" value="simpan_rombel" id="simpan-rombel">Simpan rombel</button><button class="button button-secondary" type="submit" name="aksi" value="kelola_mapel">Kelola mata pelajaran</button></form>
<p class="form-hint" id="status-rombel" aria-live="polite">Isi kode rombel (misalnya A untuk Kelas 1A), lalu klik <strong>Simpan rombel</strong>. Simpan tugas mengajar hanya menyimpan penugasan mapel.</p>
<p class="form-hint">Koreksi kode pada tingkat yang sama tidak memindahkan siswa atau mengubah nilai. Kode rombel yang sudah tersimpan akan tampil otomatis.</p>
@endif</div></section>
@if ($guru->isEmpty())
<div class="empty-state"><strong>Belum ada guru pengajar</strong><p>Buat akun Wali Kelas atau Guru Mapel melalui Kelola akun.</p></div>
@else
<section class="panel spaced"><div class="panel-header"><h2>Akses guru</h2></div><div class="panel-body">
<form method="get" action="{{ url('/operator/tugas') }}" class="toolbar">
<label class="field grow">Cari nama atau NIP<input type="search" id="cari-guru" placeholder="Nama atau NIP"></label><label class="field grow">Guru pengajar<select id="daftar-guru" name="guru">@foreach ($guru as $g)<option value="{{ $g->id }}" @selected($g->id == $pilih)>{{ $g->nama }} · {{ $g->peran === 'Wali Kelas' ? \App\Services\Penugasan::labelWali($rombelWali[$g->id] ?? []) : $g->peran }} {{ $g->nip }}</option>@endforeach</select></label>
<button class="button button-secondary">Tampilkan tugas</button></form>
</div></section>
<form method="post" action="{{ url('/operator/tugas') }}" id="form-tugas">@csrf
<input type="hidden" name="guru" value="{{ $pilih }}"><input type="hidden" name="versi" value="{{ $versi }}">
@php $guruDipilih = $guru->firstWhere('id', $pilih); @endphp
<h2>Tugas {{ $guruDipilih->nama }}</h2>
<p class="muted">{{ $guruDipilih->peran === 'Wali Kelas' ? \App\Services\Penugasan::labelWali($rombelWali[$pilih] ?? []) : $guruDipilih->peran }}</p>
<div class="toolbar" id="pilih-serentak" hidden><label class="field grow">Mata pelajaran<select id="mapel-serentak"></select></label>@foreach (['mulai'=>'Dari kelas','akhir'=>'Sampai kelas'] as $k=>$nama)
<label class="field compact">{{ $nama }}<select id="{{ $k }}">@for ($i=1;$i<=6;$i++)<option @selected($k==='akhir' && $i===6)>{{ $i }}</option>@endfor</select></label>
@endforeach
<button id="centang-mapel"  class="button button-secondary" type="button">Pilih semua rombel</button>
<button class="button button-secondary" type="button" id="hapus-rentang">Batal pilih</button></div>
<p aria-live="polite" id="jumlah-tugas"></p>
<details class="rekap-item"><summary>Riwayat dan salin penugasan</summary>
@forelse ($arsip as $h)
@php $isi = collect(json_decode($h->daftar,true)); @endphp
<p><strong>{{ $h->periode }} · {{ $h->disimpan }}</strong><br>{{ $isi->pluck('label')->implode(', ') ?: 'Tidak ada tugas' }}</p>
<button type="button" class="button button-secondary" data-salin="{{ $isi->pluck('key')->toJson() }}">Tambahkan ke pilihan</button>
@empty
<p>Belum ada riwayat.</p>
@endforelse
</details>
@php $ada = false; @endphp
@foreach ($daftarRombel as $rombel)
        @php
            $w = $rombel['wali'];
            $tingkat = $rombel['tingkat'];
            $daftar = $rombel['daftar'];
            $ada = true;
        @endphp
        <fieldset class="tugas-set"><legend>Kelas {{ \App\Services\Penugasan::labelKelas((int)$tingkat, $daftar->first()->rombel) }} · Wali Kelas: {{ $w->nama }}</legend>
        <div class="tugas-fields">@foreach ($daftar as $m)
            @php $key = $w->id.'/'.$tingkat.'/'.$m->id; @endphp
            <label class="check"><input type="checkbox" data-mapel="{{ $m->nama }}" data-level="{{ $tingkat }}" @disabled($bentrok->has($key) && !$tersimpan->has($key)) name="pilih[]" value="{{ $key }}" @checked($tersimpan->has($key))> {{ $m->nama }} @if ($bentrok->has($key)) ({{ $bentrok->get($key)->pengajar }}) @endif</label>
        @endforeach</div></fieldset>
@endforeach
@if ($ada)
    <p class="form-hint">Hilangkan centang untuk mencabut akses. Nilai yang sudah tersimpan tetap ada di rapor kelas.</p>
    <button class="button button-primary">Simpan tugas mengajar</button>
@else
    <div class="empty-state"><strong>Belum ada kelas dengan mata pelajaran aktif</strong><p>Siapkan kelas melalui bagian Mata pelajaran kelas di atas.</p></div>
@endif
</form>
@endif
<script src="{{ asset('js/penugasan.js').'?v=rombel3' }}"></script>
@endsection
