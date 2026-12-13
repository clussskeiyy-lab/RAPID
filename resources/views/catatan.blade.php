@extends('layout')
@section('title', 'Catatan Kelas | RAPID')
@section('content')
<div class="page-heading">
    <div>
        <h1>{{ $tabs[$aktif] }}</h1>
        <p>Catatan tiap siswa digunakan pada rapor kelas {{ $sk['kelas'] }} semester {{ $sk['semester'] }}.</p>
    </div>
</div>

<nav class="sheet-tabs" aria-label="Lembar catatan kelas">
    @foreach ($tabs as $k => $label)<a href="{{ url('/catatan?lembar='.$k) }}" @if ($aktif === $k) aria-current="page" @endif>{{ $label }}</a>@endforeach
</nav>

@if (count($siswa))
    <form method="post" action="{{ url('/catatan') }}" data-loading-form>
        @csrf
        <input type="hidden" name="lembar" value="{{ $aktif }}">
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Form absensi dan catatan perkembangan siswa</caption>
                <thead>
                    <tr>
                        <th scope="col">Nama siswa</th>@if ($aktif === 'absensi')<th scope="col">Sakit</th><th scope="col">Izin</th><th scope="col">Alpa</th>@elseif ($aktif === 'ekskul')<th scope="col">Ekskul utama</th><th scope="col">Keterangan ekskul</th>@elseif ($aktif === 'saran')<th scope="col">Catatan guru</th>
                        @else<th scope="col">Keputusan kelas</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($siswa as $s)
                        @php $id = $s['id']; @endphp
                        <tr>
                            <td><strong>{{ $s['nama'] }}</strong></td>
                            @if ($aktif === 'absensi')
                            <td><input class="score-input" type="number" min="0" name="s[{{ $id }}][sakit]" value="{{ (int)$s['sakit'] }}" aria-label="Jumlah hari sakit untuk {{ $s['nama'] }}"></td>
                            <td><input class="score-input" type="number" min="0" name="s[{{ $id }}][izin]" value="{{ (int)$s['izin'] }}" aria-label="Jumlah hari izin untuk {{ $s['nama'] }}"></td>
                            <td><input class="score-input" type="number" min="0" name="s[{{ $id }}][alpa]" value="{{ (int)$s['alpa'] }}" aria-label="Jumlah hari tanpa keterangan untuk {{ $s['nama'] }}"></td>
                            @elseif ($aktif === 'ekskul')
                            <td><input class="table-input" name="s[{{ $id }}][ekskul]" value="{{ $s['ekskul'] }}" aria-label="Nama ekstrakurikuler {{ $s['nama'] }}"></td>
                            <td>
                                <textarea class="table-textarea" name="s[{{ $id }}][ekskul_desk]" aria-label="Keterangan ekstrakurikuler {{ $s['nama'] }}">{{ $s['ekskul_desk'] }}</textarea>
                                @php $lain = (array)json_decode($s['ekskul_json'] ?? '[]', true); @endphp
                                <details class="ekskul-lain">
                                    <summary>Ekskul ke-2 sampai ke-5</summary>
                                    @for ($e = 0; $e < 4; $e++)
                                        <input class="table-input" name="s[{{ $id }}][ekskul_lain][{{ $e }}][nama]" value="{{ $lain[$e]['nama'] ?? '' }}" placeholder="Nama ekskul {{ $e + 2 }}" aria-label="Nama ekskul {{ $e + 2 }} {{ $s['nama'] }}">
                                        <input class="table-input" name="s[{{ $id }}][ekskul_lain][{{ $e }}][desk]" value="{{ $lain[$e]['desk'] ?? '' }}" placeholder="Keterangan" aria-label="Keterangan ekskul {{ $e + 2 }} {{ $s['nama'] }}">
                                    @endfor
                                </details>
                            </td>
                            @elseif ($aktif === 'saran')
                            <td><textarea class="table-textarea" name="s[{{ $id }}][catatan]" aria-label="Catatan guru untuk {{ $s['nama'] }}">{{ $s['catatan'] }}</textarea></td>
                            @else
                                <td>
                                    <select name="s[{{ $id }}][naik]" aria-label="Keputusan kenaikan kelas {{ $s['nama'] }}">
                                        <option value="">Pilih</option>
                                        <option value="Ya" {{ $s['naik'] === 'Ya' ? 'selected' : '' }}>{{ kls() === 6 ? 'Lulus' : 'Naik' }}</option>
                                        <option value="Tidak" {{ $s['naik'] === 'Tidak' ? 'selected' : '' }}>{{ kls() === 6 ? 'Tidak lulus' : 'Tidak naik' }}</option>
                                    </select>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Simpan {{ strtolower($tabs[$aktif]) }}</button>
        </div>
    </form>
@else
    <div class="empty-state">
        <strong>Belum ada siswa untuk dicatat</strong>
        <p>Tambahkan data siswa terlebih dahulu sebelum mengisi kehadiran dan catatan kelas.</p>
        <a class="button button-primary" href="{{ url('/siswa') }}">Tambah data siswa</a>
    </div>
@endif
@endsection
