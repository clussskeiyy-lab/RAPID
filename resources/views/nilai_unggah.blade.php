@extends('layout')
@section('title', 'Unggah Nilai | RAPID')
@section('content')
<div class="page-heading">
    <div>
        <h1>Unggah nilai harian</h1>
        <p>Isi nilai harian (formatif), sumatif, dan SAS di Excel, lalu unggah. Nilai yang masuk langsung dihitung menjadi nilai rapor.</p>
    </div>
    <a class="button button-secondary" href="{{ url('/nilai?mapel=' . ($cur['id'] ?? '')) }}">Kembali ke input nilai</a>
</div>

@if ($errors->any())<div class="flash flash-error" role="alert"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif

@if (!$cur)
    <div class="empty-state"><strong>Belum ada mata pelajaran</strong><p>Tambahkan mata pelajaran terlebih dahulu.</p><a class="button button-primary" href="{{ url('/mapel') }}">Mapel &amp; KKTP</a></div>
@else
    <form method="get" action="{{ url('/nilai/unggah') }}" class="toolbar">
        <div class="field grow"><label for="u-mapel">Mata pelajaran</label>
            <select id="u-mapel" name="mapel" onchange="this.form.submit()">@foreach ($mapel as $m)<option value="{{ $m['id'] }}" {{ $m['id'] == $cur['id'] ? 'selected' : '' }}>{{ $m['nama'] }}</option>@endforeach</select></div>
        @if ($cur['is_agama'])
            <div class="field compact"><label for="u-agama">Agama</label>
                <select id="u-agama" name="agama" onchange="this.form.submit()">@foreach ($agamaList as $a)<option {{ $a === $agama ? 'selected' : '' }}>{{ $a }}</option>@endforeach</select></div>
        @endif
    </form>

    <div class="langkah-unggah spaced-top">
        <div class="form-panel">
            <h2 class="form-group-title">1. Unduh templat</h2>
            <p class="form-hint">Templat berisi daftar siswa dan nilai yang sudah ada{{ $cur['is_agama'] ? ' (siswa beragama ' . $agama . ')' : '' }}. Kolom <strong>F | …</strong> adalah nilai harian/formatif per TP, <strong>S | …</strong> sumatif lingkup materi, dan <strong>SAS</strong> sumatif akhir semester.</p>
            <a class="button button-primary" href="{{ url('/nilai/templat?mapel=' . $cur['id'] . ($agama ? '&agama=' . urlencode($agama) : '')) }}">Unduh templat Excel</a>
            <ul class="catatan-unggah">
                <li>Tambah TP baru dengan menambah kolom berjudul <code>F | nama TP baru</code> atau <code>S | nama lingkup materi</code>.</li>
                <li>Siswa dicocokkan lewat NIS, lalu NISN, lalu nama. Jangan mengubah NIS atau nama.</li>
                <li>Nilai berupa angka 0 sampai 100. Sel kosong tidak mengubah nilai yang sudah ada.</li>
            </ul>
        </div>
        <form method="post" action="{{ url('/nilai/unggah') }}" enctype="multipart/form-data" class="form-panel" data-loading-form>
            @csrf
            <input type="hidden" name="mapel" value="{{ $cur['id'] }}">
            @if ($agama)<input type="hidden" name="agama" value="{{ $agama }}">@endif
            <h2 class="form-group-title">2. Unggah berkas yang sudah diisi</h2>
            <div class="field full"><label for="u-berkas">Berkas Excel (.xlsx, .xlsm) atau CSV</label><input id="u-berkas" type="file" name="berkas" accept=".xlsx,.xlsm,.csv,.txt" required></div>
            <label class="check spaced-top"><input type="checkbox" name="kosongkan" value="1"> Sel kosong menghapus nilai yang sudah ada</label>
            <div class="form-actions"><button class="button button-primary" type="submit">Unggah dan simpan nilai</button></div>
        </form>
    </div>

    @if ($lembarAsli)
    <details class="form-disclosure spaced">
        <summary>Impor langsung dari workbook rapor (.xlsm)</summary>
        <form class="disclosure-content" method="post" action="{{ url('/nilai/unggah') }}" enctype="multipart/form-data" data-loading-form>
            @csrf
            <input type="hidden" name="mapel" value="{{ $cur['id'] }}"><input type="hidden" name="agama" value="{{ $agama }}">
            <p class="form-hint">Pilih lembar sumber untuk {{ $cur['nama'] }}. Nama siswa dicocokkan dengan kelas aktif. Kolom LM/TP diselaraskan menurut posisinya dan angka yang terisi menggantikan nilai pada posisi yang sama. Sel nilai kosong mempertahankan nilai lama.</p>
            <div class="form-grid">
                <label class="field">Lembar sumber<select name="lembar" required><option value="">Pilih lembar</option>@foreach ($lembarAsli as $nama)<option>{{ $nama }}</option>@endforeach</select></label>
                <label class="field">Workbook rapor<input name="berkas" type="file" accept=".xlsm,.xlsx" required></label>
            </div>
            <div class="form-actions"><button class="button button-primary">Impor lembar ke {{ $cur['nama'] }}</button></div>
        </form>
    </details>
    @endif

    @if ($hasil)
        <div class="panel spaced-top">
            <div class="panel-header"><div><h2>Hasil unggah terakhir</h2></div></div>
            <div class="panel-body">
                <p><strong>{{ $hasil['ubah'] }}</strong> nilai disimpan untuk <strong>{{ $hasil['siswa_cocok'] }}</strong> siswa.
                    @if ($hasil['baru_tp']) <strong>{{ $hasil['baru_tp'] }}</strong> TP baru dibuat.@endif
                    @if ($hasil['kosong']) <strong>{{ $hasil['kosong'] }}</strong> nilai dihapus.@endif</p>
                @if (count($hasil['dilewati']))
                    <p class="status-low"><strong>{{ count($hasil['dilewati']) }} catatan:</strong></p>
                    <ul class="catatan-unggah">@foreach (array_slice($hasil['dilewati'], 0, 15) as $d)<li>{{ $d }}</li>@endforeach</ul>
                @endif
                <a class="text-link" href="{{ url('/nilai?mapel=' . $cur['id'] . ($agama ? '&agama=' . urlencode($agama) : '')) }}">Lihat hasilnya di Input nilai</a>
            </div>
        </div>
    @endif
@endif
@endsection
