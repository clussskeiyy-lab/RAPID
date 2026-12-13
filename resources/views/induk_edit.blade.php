@extends('layout')
@section('title', 'Data Buku Induk | RAPID')
@section('content')
<div class="page-heading">
    <div><h1>Data buku induk</h1><p>{{ $s['nama'] }}. Identitas dasar, orang tua, dan wali diisi di menu Data siswa.</p></div>
    <a class="button button-secondary" href="{{ url('/buku-induk') }}">Kembali</a>
</div>
<form method="post" action="{{ url('/buku-induk/' . $s['id']) }}" class="form-panel" data-loading-form>
    @csrf
    @foreach ($seksi as $judul => $kolom)
        <h2 class="form-group-title">{{ $judul }}</h2>
        <div class="form-grid">
            @foreach ($kolom as $k => $label)
                <div class="field"><label for="i-{{ $k }}">{{ $label }}</label><input id="i-{{ $k }}" name="i[{{ $k }}]" value="{{ $s['induk'][$k] ?? '' }}"></div>
            @endforeach
        </div>
    @endforeach
    <div class="form-actions"><button class="button button-primary" type="submit">Simpan</button><a class="button button-secondary" href="{{ url('/buku-induk') }}">Batal</a></div>
</form>
@endsection
