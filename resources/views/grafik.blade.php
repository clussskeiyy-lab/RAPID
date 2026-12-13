@extends('layout')
@section('title', 'Grafik Capaian | RAPID')
@section('content')
<style>@page { size: A4 landscape; margin: 12mm; }</style>
<div class="no-print format-cetak">Cetak · A4 mendatar · Skala 100% · Nonaktifkan header dan footer browser</div>
<div class="page-heading">
    <div>
        <h1>Grafik capaian siswa</h1>
        <p>Nilai akhir setiap mata pelajaran dibandingkan dengan KKTP dan rata-rata kelas.</p>
    </div>
    <div class="page-heading-actions no-print"><button class="button button-primary" type="button" onclick="window.print()">Cetak grafik</button></div>
</div>
@if ($pilih)
    <form method="get" action="{{ url('/grafik') }}" class="toolbar no-print">
        <div class="field grow"><label for="gs">Siswa</label>
            <select id="gs" name="siswa" onchange="this.form.submit()">
                @foreach ($rows as $r)<option value="{{ $r['id'] }}" {{ $r['id'] == $pilih['id'] ? 'selected' : '' }}>{{ $r['nama'] }}</option>@endforeach
            </select></div>
        <span class="context-chip">Peringkat {{ $pilih['rank'] ?? '-' }}</span>
        <span class="context-chip">Rata-rata {{ $pilih['rata'] === null ? '-' : number_format($pilih['rata'], 1, ',', '.') }}</span>
    </form>
    <div class="panel grafik">
        <div class="panel-header"><div><h2>{{ $pilih['nama'] }}</h2><p>Panjang batang menunjukkan nilai siswa. Garis putus-putus menandai KKTP dan titik menunjukkan rata-rata kelas.</p></div></div>
        <div class="panel-body">
            @foreach ($data as $d)
                <div class="g-baris">
                    <div class="g-nama">{{ $d['mapel'] }}</div>
                    <div class="g-jalur" role="img" aria-label="{{ $d['mapel'] }}: nilai {{ fmt($d['na']) }}, KKTP {{ $d['kktp'] }}">
                        @if ($d['na'] !== null)<div class="g-batang {{ $d['na'] < $d['kktp'] ? 'rendah' : '' }}" style="width: {{ min(100, $d['na']) }}%"></div>@endif
                        <span class="g-kktp" style="left: {{ $d['kktp'] }}%"></span>
                        @if ($d['rata'] !== null)<span class="g-rata" style="left: {{ min(100, $d['rata']) }}%"></span>@endif
                    </div>
                    <div class="g-angka {{ ($d['na'] !== null && $d['na'] < $d['kktp']) ? 'status-low' : '' }}">{{ fmt($d['na']) }}</div>
                </div>
            @endforeach
        </div>
    </div>
@else
    <div class="empty-state"><strong>Belum ada siswa</strong><p>Tambahkan siswa dan nilai untuk melihat grafik.</p><a class="button button-primary" href="{{ url('/siswa') }}">Buka data siswa</a></div>
@endif
@endsection
