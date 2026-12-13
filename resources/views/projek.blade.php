@extends('layout')
@section('title', 'Projek P5 | RAPID')
@section('content')
<div class="page-heading">
    <div>
        <h1>Projek Penguatan Profil Pelajar Pancasila</h1>
        <p>Skenario projek kelas {{ $sk['kelas'] }} (Fase {{ fase($sk['tingkat']) }}): nama projek, deskripsi, dan sub-elemen yang menjadi fokus capaian.</p>
    </div>
    <div class="page-heading-actions">
        <a class="button button-secondary" href="{{ url('/projek/nilai?p=' . $no) }}">Isi penilaian</a>
        <a class="button button-primary" href="{{ url('/rapor-projek?p=semua') }}">Rapor projek</a>
    </div>
</div>

<nav class="tabs" aria-label="Pilih projek">
    @foreach ($semua as $n => $nm)
        <a class="tab {{ $n == $no ? 'is-active' : '' }}" href="{{ url('/projek?p=' . $n) }}" @if ($n == $no) aria-current="page" @endif><strong>Projek {{ $n }}</strong><small>{{ $nm }}</small></a>
    @endforeach
</nav>

<form method="post" action="{{ url('/projek/' . $no) }}" class="form-panel spaced-top" data-loading-form>
    @csrf
    @if ($errors->any())<div class="flash flash-error" role="alert"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
    <div class="form-grid">
        <div class="field full"><label for="pn">Nama projek {{ $no }}</label><input id="pn" name="nama" required value="{{ old('nama', $p['nama']) }}" placeholder="Contoh: Aku Cinta Lingkungan Sekolah"></div>
        <div class="field full"><label for="pd">Deskripsi singkat projek</label>
            <textarea id="pd" name="deskripsi" rows="4" placeholder="Projek ini adalah projek pertama di kelas ... Projek ini diharapkan membangun dua dimensi Profil Pelajar Pancasila ...">{{ old('deskripsi', $p['deskripsi']) }}</textarea></div>
    </div>
    <h2 class="form-group-title">Sub-elemen yang menjadi fokus (maksimal 9, dikelompokkan otomatis per dimensi)</h2>
    <div class="form-grid">
        @for ($i = 0; $i < 9; $i++)
            @php $pilihan = old('sub.' . $i, $p['subs'][$i] ?? ''); @endphp
            <div class="field full">
                <label for="sub{{ $i }}">Sub-elemen {{ $i + 1 }}</label>
                <select id="sub{{ $i }}" name="sub[]">
                    <option value="">— tidak dipilih —</option>
                    @foreach ($dimensi as $d => $dim)
                        <optgroup label="{{ $dim['nama'] }}">
                            @foreach ($dim['elemen'] as $e => $el)
                                @foreach ($el['sub'] as $s => $sub)
                                    @php $k = "$d.$e.$s"; @endphp
                                    <option value="{{ $k }}" {{ $pilihan === $k ? 'selected' : '' }}>{{ $el['nama'] }} — {{ $sub['nama'] }}</option>
                                @endforeach
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
        @endfor
    </div>
    <div class="form-actions"><button class="button button-primary" type="submit">Simpan skenario projek {{ $no }}</button></div>
</form>
@endsection
