@extends('layout')
@section('title', 'Lingkup materi dan tujuan pembelajaran | RAPID')
@section('content')
<div class="page-heading"><div><h1>Lingkup materi dan tujuan pembelajaran</h1><p>Setiap baris menentukan satu kolom pada lembar nilai mata pelajaran.</p></div></div>
@if (!$cur)
<div class="empty-state"><a href="{{ url('/mapel') }}">Tambahkan mata pelajaran</a></div>
@else
<form class="toolbar" method="get">
    <label class="field grow">Mata pelajaran<select name="mapel" onchange="this.form.agama && (this.form.agama.disabled = true); this.form.submit()">
        @foreach ($mapel as $m)<option value="{{ $m['id'] }}" @selected($m['id'] == $cur['id'])>{{ $m['nama'] }}</option>@endforeach
    </select></label>
    @if ($agamaList)<label class="field">Agama<select name="agama" onchange="this.form.submit()">
        @foreach ($agamaList as $a)<option @selected($agama === $a)>{{ $a }}</option>@endforeach
    </select></label>@endif
    <a class="button button-secondary" href="{{ url('/nilai?' . http_build_query(['mapel' => $cur['id'], 'agama' => $agama])) }}">Buka lembar nilai</a>
</form>
<details class="form-disclosure spaced"><summary>Contoh penulisan tujuan pembelajaran</summary>
    <div class="disclosure-content"><p><strong>Di modul ajar</strong><br>Setelah mengamati lingkungan sekitar, siswa dapat menyebutkan jenis tanaman berdasarkan tempat tinggalnya.</p>
    <p><strong>Di lembar rapor</strong><br>menyebutkan jenis tanaman berdasarkan tempat tinggalnya</p></div>
</details>
@foreach (['F' => 'Tujuan pembelajaran formatif', 'S' => 'Lingkup materi sumatif'] as $jenis => $judul)
<details class="form-disclosure spaced" @if ($jenis === old('jenis','F')) open @endif>
    <summary>{{ $judul }}</summary>
    <form class="disclosure-content" method="post" action="{{ url('/nilai/materi') }}">
        @csrf
        <input type="hidden" name="mapel" value="{{ $cur['id'] }}"><input type="hidden" name="agama" value="{{ $agama }}"><input type="hidden" name="jenis" value="{{ $jenis }}">
        <div class="table-wrap"><table>
        <thead><tr><th>Kolom</th>@if ($jenis === 'F')<th>Kode</th><th>Lingkup materi</th>@endif<th>{{ $jenis === 'F' ? 'Tujuan pembelajaran' : 'Lingkup materi' }}</th></tr></thead>
        <tbody>
        @foreach (array_unique(array_merge(range(1, \App\Support\KolomTp::batas($jenis)), array_keys($kolom[$jenis]))) as $slot)
            @php $t = $kolom[$jenis][$slot] ?? null; $ulang = old('jenis') === $jenis; @endphp
            <tr><th scope="row">{{ $slot }}</th>
            @if ($jenis === 'F')
                <td><input aria-label="Kode kolom {{ $slot }}" name="baris[{{ $slot }}][kode]" value="{{ $ulang ? old('baris.'.$slot.'.kode') : $t?->kode }}" placeholder="TP{{ $slot }}"></td>
                <td><input aria-label="Lingkup materi kolom {{ $slot }}" name="baris[{{ $slot }}][lingkup]" value="{{ $ulang ? old('baris.'.$slot.'.lingkup') : $t?->lingkup }}"></td>
            @endif
            <td><input class="tp-nama" aria-label="{{ $judul }} kolom {{ $slot }}" name="baris[{{ $slot }}][nama]" @required($t) value="{{ $ulang ? old('baris.'.$slot.'.nama') : $t?->nama }}"></td></tr>
        @endforeach
        </tbody></table></div>
        <div class="form-actions"><button class="button button-primary">Simpan {{ strtolower($judul) }}</button></div>
    </form>
</details>
@endforeach
@endif
@endsection
