@extends('layout')
@section('title', 'Leger Nilai | RAPID')
@section('content')
<style>@page { size: A4 landscape; margin: 7mm 7mm 12mm; }</style>
<div class="no-print format-cetak">Cetak · A4 mendatar · Skala 100% · Nonaktifkan header dan footer browser</div>
@php $bagian = ['seni'=>'Seni','agama'=>'Agama'][request('jenis') ?? ''] ?? ''; @endphp
<div class="page-heading">
    <div>
        <h1>{{ $bagian ? 'Rekap nilai '.$bagian : 'Rekap nilai siswa' }}</h1>
        <p>{{ sekolah()['nama'] }} · Kelas {{ sekolah()['kelas'] }} · Semester {{ sekolah()['semester'] == 2 ? 'Genap' : 'Ganjil' }} · {{ sekolah()['tahun'] }}</p>
    </div>
    <div class="page-heading-actions no-print">
        @if (boleh('rapor'))
        <a class="button button-secondary" href="{{ url('/rapor').'?'.http_build_query(['periode'=>request()->attributes->get('pilih_periode')]) }}">Pilih rapor siswa</a>
        @endif
        @if (!request()->attributes->has('arsip_periode') && boleh('sertifikat') && collect($rows)->contains(fn($r) => $r['rank']))
            <a class="button button-secondary" href="{{ url('/sertifikat') }}">Piagam semua peringkat</a>
        @endif
        <button class="button button-primary" type="button" onclick="window.print()">Cetak leger</button>
    </div>
</div>

@php $periodePilih = request()->attributes->get('pilih_periode'); @endphp
@include('partials.pilih-periode')
<nav class="toolbar no-print"><a class="text-link" href="{{ url('/leger').'?'.http_build_query(['periode'=>$periodePilih]) }}">Semua mapel</a><a class="text-link" href="{{ url('/leger').'?'.http_build_query(['jenis'=>'seni','periode'=>$periodePilih]) }}">Seni</a><a class="text-link" href="{{ url('/leger').'?'.http_build_query(['jenis'=>'agama','periode'=>$periodePilih]) }}">Agama</a></nav>
@if (!count($mapel))
<p>Belum ada mapel aktif untuk rekap ini. Periksa Mapel dan bobot.</p>
@elseif (count($rows))
    <div class="table-wrap">
        <table class="leger">
            <caption class="sr-only">Leger nilai siswa berdasarkan mata pelajaran</caption>
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Nama siswa</th><th scope="col">NIS</th><th scope="col">NISN</th><th scope="col">Status</th>
                    @foreach ($mapel as $m)
                        <th scope="col" class="mp">{{ $m['nama'] }}</th>
                    @endforeach
                    <th scope="col">Jumlah</th><th scope="col">Rata-rata</th>@unless ($bagian)<th scope="col">Peringkat</th>@endunless @if (!$bagian && !request()->attributes->has('arsip_periode') && boleh('sertifikat'))<th scope="col" class="no-print">Piagam</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $i => $r)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><strong>{{ $r['nama'] }}</strong></td><td>{{ $r['nis'] ?: '—' }}</td><td>{{ $r['nisn'] ?: '—' }}</td><td>{{ ['aktif'=>'Aktif','nonaktif'=>'Tidak aktif','lulus'=>'Lulus'][$r['status_siswa']] }}</td>
                        @foreach ($r['na'] as $v)
                            <td>{{ fmt($v) }}</td>
                        @endforeach
                        <td>{{ fmt($r['total']) }}</td>
                        <td>{{ $r['rata'] === null ? '-' : number_format($r['rata'], 1, ',', '.') }}</td>
                        @unless ($bagian)<td><strong>{{ $r['rank'] ?? '-' }}</strong></td>@endunless
                        @if (!$bagian && !request()->attributes->has('arsip_periode') && boleh('sertifikat'))<td class="no-print">@if ($r['rank'])<a class="text-link" href="{{ url('/sertifikat/' . $r['id']) }}">Piagam</a>@else<span class="muted">Belum ada nilai</span>@endif</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="empty-state">
        <strong>Belum ada data untuk direkap</strong>
        <p>Tambahkan siswa dan isi nilai mata pelajaran untuk menampilkan leger kelas.</p>
        <a class="button button-primary" href="{{ url('/siswa').'?'.http_build_query(['periode'=>$periodePilih]) }}">Buka data siswa</a>
    </div>
@endif
@endsection
