@extends('layout')
@section('title', 'Leger Nilai | RAPID')
@section('content')
<style>@page { size: A4 landscape; margin: 7mm 7mm 12mm; }</style>
<div class="no-print format-cetak">Cetak · A4 mendatar · Skala 100% · Nonaktifkan header dan footer browser</div>
@php $bagian = ['seni'=>'Seni','agama'=>'Agama'][request('jenis') ?? ''] ?? ''; @endphp
<div class="page-heading">
    <div>
        <h1>{{ $bagian ? 'Rekap nilai '.$bagian : 'Rekap nilai siswa' }}</h1>
        <p>{{ sekolah()['nama'] }} · Kelas {{ sekolah()['kelas'] }} · Semester {{ sekolah()['semester'] }} · {{ sekolah()['tahun'] }}</p>
    </div>
    <div class="page-heading-actions no-print">
        @if (boleh('rapor'))
        <a class="button button-secondary" href="{{ url('/rapor').'?'.http_build_query(['periode'=>$ctx['periode']]) }}">Pilih rapor untuk dicetak</a>
        @endif
        @if ((!$ctx['historis'] && boleh('sertifikat')) && collect($rows)->contains(fn($r) => $r['rank']))
            <a class="button button-secondary" href="{{ url('/sertifikat') }}">Piagam semua peringkat</a>
        @endif
        <button class="button button-primary" type="button" onclick="window.print()">Cetak leger</button>
    </div>
</div>

<form method="get" action="{{ url('/leger') }}" class="toolbar no-print">
<label class="field grow">Tahun ajaran / semester<select name="periode">@foreach ($ctx['periodeList'] as $p=>$info)<option value="{{ $p }}" @selected($p===$ctx['periode'])>{{ $p }}{{ $info['aktif'] ? ' (aktif)' : ' (arsip)' }}</option>@endforeach</select></label>
<label class="field">Mata pelajaran<select name="jenis"><option value="">Semua</option><option value="seni" @selected(request('jenis')==='seni')>Seni</option><option value="agama" @selected(request('jenis')==='agama')>Agama</option></select></label><button class="button button-secondary">Tampilkan</button></form>
@if (count($ctx['periodeList'])<=1)<p class="form-hint no-print">Belum ada semester lain yang tersimpan. Rekap periode berikutnya tersedia setelah pergantian semester.</p>@endif
@if (!count($mapel))
<p>Belum ada mapel aktif untuk rekap ini. Periksa Mapel dan bobot.</p>
@elseif (count($rows))
    <div class="table-wrap">
        <table class="leger">
            <caption class="sr-only">Leger nilai siswa berdasarkan mata pelajaran</caption>
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Nama siswa</th>
                    @foreach ($mapel as $m)
                        <th scope="col" class="mp">{{ $m['nama'] }}</th>
                    @endforeach
                    <th scope="col">Jumlah</th><th scope="col">Rata-rata</th>@unless ($bagian)<th scope="col">Peringkat</th>@endunless @if (!$bagian && (!$ctx['historis'] && boleh('sertifikat')))<th scope="col" class="no-print">Piagam</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $i => $r)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><strong>{{ $r['nama'] }}</strong></td>
                        @foreach ($r['na'] as $v)
                            <td>{{ fmt($v) }}</td>
                        @endforeach
                        <td>{{ fmt($r['total']) }}</td>
                        <td>{{ $r['rata'] === null ? '-' : number_format($r['rata'], 1, ',', '.') }}</td>
                        @unless ($bagian)<td><strong>{{ $r['rank'] ?? '-' }}</strong></td>@endunless
                        @if (!$bagian && (!$ctx['historis'] && boleh('sertifikat')))<td class="no-print">@if ($r['rank'])<a class="text-link" href="{{ url('/sertifikat/' . $r['id']) }}">Piagam</a>@else<span class="muted">Belum ada nilai</span>@endif</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="empty-state">
        <strong>Belum ada data untuk direkap</strong>
        <p>Tambahkan siswa dan isi nilai mata pelajaran untuk menampilkan leger kelas.</p>
        <a class="button button-primary" href="{{ url('/siswa') }}">Buka data siswa</a>
    </div>
@endif
@endsection
