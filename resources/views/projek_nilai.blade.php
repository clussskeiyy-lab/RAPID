@extends('layout')
@section('title', 'Penilaian Projek P5 | RAPID')
@section('content')
@php $lv = p5Level(); @endphp
<div class="page-heading">
    <div>
        <h1>{{ request()->boolean('catatan') ? 'Catatan proses' : 'Penilaian' }} Projek {{ $no }}</h1>
        <p>{{ $p['nama'] ?: 'Skenario belum diisi' }}. BB = Belum Berkembang, MB = Mulai Berkembang, BSH = Berkembang Sesuai Harapan, SB = Sangat Berkembang.</p>
    </div>
    <a class="button button-secondary" href="{{ url('/projek?p=' . $no) }}">Ubah skenario</a>
</div>

@if (trim((string)$p['nama']) === '' && !$p['subs'])
    <div class="empty-state"><strong>Belum ada sub-elemen</strong><p>Pilih sub-elemen pada skenario projek terlebih dahulu.</p><a class="button button-primary" href="{{ url('/projek?p=' . $no) }}">Isi skenario</a></div>
@elseif (!count($siswa))
    <div class="empty-state"><strong>Belum ada siswa</strong><p>Tambahkan siswa pada kelas ini.</p><a class="button button-primary" href="{{ url('/siswa') }}">Data siswa</a></div>
@else
<form method="post" action="{{ url('/projek/' . $no . '/nilai') }}" data-loading-form>
    @csrf
    @if (request()->boolean('catatan'))<input type="hidden" name="hanya_catatan" value="1">@endif
    <div class="table-wrap">
        <table class="p5-tabel {{ request()->boolean('catatan') ? 'fokus-catatan' : '' }}">
            <caption class="sr-only">Penilaian projek {{ $no }}</caption>
            <thead>
                <tr>
                    <th scope="col">No.</th><th scope="col">Nama siswa</th>
                    @unless (request()->boolean('catatan'))
                    @foreach ($p['dims'] as $d)<th scope="col" class="mp">Dimensi: {{ p5Dimensi()[$d]['nama'] }}</th>@endforeach
                    @foreach ($p['subs'] as $k)@php $x = p5Sub($k); @endphp<th scope="col" class="mp">{{ $x['sub'] }}<small>{{ $x['elemen'] }}</small></th>@endforeach
                    @endunless
                    <th scope="col">Catatan proses</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($siswa as $i => $s)
                    <tr>
                        <td>{{ $i + 1 }}</td><td><strong>{{ $s['nama'] }}</strong></td>
                        @unless (request()->boolean('catatan'))
                        @foreach (array_merge(array_map(fn($d) => "dim:$d", $p['dims']), array_map(fn($k) => "sub:$k", $p['subs'])) as $kunci)
                            <td>
                                <select name="n[{{ $s['id'] }}][{{ $kunci }}]" aria-label="Penilaian {{ $s['nama'] }}">
                                    <option value="">-</option>
                                    @foreach ($lv as $kode => $t)<option value="{{ $kode }}" {{ ($nilai[$s['id']][$kunci] ?? '') === $kode ? 'selected' : '' }}>{{ $kode }}</option>@endforeach
                                </select>
                            </td>
                        @endforeach
                        @endunless
                        <td><textarea class="table-textarea" name="c[{{ $s['id'] }}]" aria-label="Catatan proses {{ $s['nama'] }}">{{ $catatan[$s['id']] ?? '' }}</textarea></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="form-actions"><button class="button button-primary" type="submit">{{ request()->boolean('catatan') ? 'Simpan catatan' : 'Simpan penilaian' }}</button></div>
</form>
@endif
@endsection
