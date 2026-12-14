@extends('layout')
@section('title', 'Sunting Soal | RAPID')
@section('content')
@php $huruf = ['a', 'b', 'c', 'd']; @endphp
<div class="page-heading">
    <div>
        <h1>Sunting soal {{ $meta['jenis'] }}</h1>
        <p>{{ $pesan ?: 'Isi soal, pilihan, dan kunci jawaban.' }} Soal yang kosong tidak akan ikut dicetak.</p>
    </div>
    <a class="button button-secondary" href="{{ url('/soal') . (($tugasSoal ?? null) ? '?tugas='.$tugasSoal->id : '') }}">Kembali</a>
</div>

<form method="post" action="{{ url('/soal/unduh') }}">
    @csrf
    @if ($tugasSoal ?? null)
        <input type="hidden" name="tugas" value="{{ $tugasSoal->id }}">
        <input type="hidden" name="mapel" value="{{ $tugasSoal->mapel_id }}">
    @endif
    <input type="hidden" name="jenis" value="{{ $meta['jenis'] }}">
    <input type="hidden" name="mapel_nama" value="{{ $meta['mapel'] }}">
    <input type="hidden" name="waktu" value="{{ $meta['waktu'] }}">
    <input type="hidden" name="opsi" value="{{ $meta['opsi'] }}">
    <input type="hidden" name="hari" value="{{ $meta['hari'] }}">

    <div class="panel"><div class="panel-header"><div><h2>{{ $meta['mapel'] }} — Kelas {{ $meta['kelas_label'] }}</h2><p>{{ $meta['jenis'] === 'UTS' ? 'Penilaian Tengah Semester' : 'Penilaian Akhir Semester' }} · {{ $meta['waktu'] }} menit</p></div></div></div>

    <h2 class="form-group-title">A. Pilihan ganda</h2>
    @foreach ($pg as $i => $q)
        <div class="soal-kartu">
            <div class="soal-no">{{ $i + 1 }}</div>
            <div class="soal-isi">
                <div class="field"><label for="pg{{ $i }}">Pertanyaan</label><textarea id="pg{{ $i }}" name="pg[{{ $i }}][soal]">{{ $q['soal'] }}</textarea></div>
                <div class="opsi-grid">
                    @for ($k = 0; $k < $meta['opsi']; $k++)
                        <div class="field"><label for="pg{{ $i }}o{{ $k }}">Pilihan {{ $huruf[$k] }}</label><input id="pg{{ $i }}o{{ $k }}" name="pg[{{ $i }}][opsi][{{ $k }}]" value="{{ $q['opsi'][$k] ?? '' }}"></div>
                    @endfor
                    <div class="field kunci"><label for="pg{{ $i }}k">Kunci</label>
                        <select id="pg{{ $i }}k" name="pg[{{ $i }}][kunci]">@for ($k = 0; $k < $meta['opsi']; $k++)<option value="{{ $huruf[$k] }}" {{ ($q['kunci'] ?? 'a') === $huruf[$k] ? 'selected' : '' }}>{{ strtoupper($huruf[$k]) }}</option>@endfor</select></div>
                    <div class="field kunci"><label for="pg{{ $i }}t">No. TP</label><input id="pg{{ $i }}t" name="pg[{{ $i }}][tp]" value="{{ $q['tp'] ?? '' }}" inputmode="numeric"></div>
                </div>
            </div>
        </div>
    @endforeach

    @if (count($ur))
        <h2 class="form-group-title">B. Uraian / isian</h2>
        @foreach ($ur as $i => $q)
            <div class="soal-kartu">
                <div class="soal-no">{{ $i + 1 }}</div>
                <div class="soal-isi">
                    <div class="field"><label for="ur{{ $i }}">Pertanyaan</label><textarea id="ur{{ $i }}" name="ur[{{ $i }}][soal]">{{ $q['soal'] }}</textarea></div>
                    <div class="opsi-grid">
                        <div class="field wide"><label for="ur{{ $i }}j">Kunci jawaban</label><input id="ur{{ $i }}j" name="ur[{{ $i }}][jawaban]" value="{{ $q['jawaban'] ?? '' }}"></div>
                        <div class="field kunci"><label for="ur{{ $i }}t">No. TP</label><input id="ur{{ $i }}t" name="ur[{{ $i }}][tp]" value="{{ $q['tp'] ?? '' }}" inputmode="numeric"></div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    <div class="form-actions sticky-aksi">
        <label class="check"><input type="checkbox" name="kunci" value="1" @checked($sertakanKunci ?? true)> Sertakan halaman kunci jawaban</label>
        <button class="button button-primary" type="submit">Unduh Word (.docx)</button>
    </div>
</form>
@endsection
