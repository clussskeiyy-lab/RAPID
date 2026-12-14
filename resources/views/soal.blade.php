@extends('layout')
@section('title', 'Buat Soal UTS/UAS | RAPID')
@section('content')
<div class="page-heading">
    <div>
        <h1>Buat soal UTS / UAS</h1>
        <p>@if ($guruMapel ?? false) Pilih kelas dan mata pelajaran sesuai penugasan operator, lalu susun soal dan unduh sebagai Word (.docx). @else Soal dibuat dari tujuan pembelajaran kelas {{ $sk['kelas'] }}, lalu diunduh sebagai Word (.docx) dengan format kop dan susunan seperti contoh PKN Anda. @endif</p>
    </div>
</div>

@if ($errors->any())
    <div class="flash flash-error" role="alert"><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
@endif

@if ($guruMapel ?? false)
    @if ($daftarTugas->isNotEmpty())
        <form method="get" action="{{ url('/soal') }}" class="toolbar">
            <div class="field grow"><label for="s-tugas">Kelas / rombel dan mata pelajaran</label>
                <select id="s-tugas" name="tugas" onchange="this.form.submit()">
                    @foreach ($daftarTugas as $t)
                        <option value="{{ $t->id }}" @selected($tugasSoal && (int)$t->id === (int)$tugasSoal->id)>Kelas {{ $t->kelas }}{{ $t->rombel }} — {{ $t->mapel }} ({{ $t->wali }})</option>
                    @endforeach
                </select>
            </div>
            <button class="button button-secondary" type="submit">Tampilkan</button>
        </form>
    @else
        <div class="empty-state"><strong>Belum ada tugas mengajar</strong><p>Hubungi operator untuk mendapatkan penugasan kelas dan mata pelajaran.</p><a class="button button-secondary" href="{{ url('/') }}?bagian=kelas">Kelas mengajar saya</a></div>
    @endif
@endif

@if (!$cur)
    @unless ($guruMapel ?? false)
    <div class="empty-state"><strong>Belum ada mata pelajaran</strong><p>Tambahkan mata pelajaran terlebih dahulu.</p><a class="button button-primary" href="{{ url('/mapel') }}">Buka Mapel &amp; KKTP</a></div>
    @endunless
@else
    @unless ($guruMapel ?? false)
    <form method="get" action="{{ url('/soal') }}" class="toolbar">
        <div class="field grow"><label for="s-mapel">Mata pelajaran</label>
            <select id="s-mapel" name="mapel" onchange="this.form.submit()">
                @foreach ($mapel as $m)<option value="{{ $m['id'] }}" {{ $m['id'] == $cur['id'] ? 'selected' : '' }}>{{ $m['nama'] }}</option>@endforeach
            </select></div>
    </form>
    @endunless

    <form method="post" action="{{ url('/soal/buat') }}" class="form-panel spaced-top" data-loading-form>
        @csrf
        @if ($tugasSoal ?? null)<input type="hidden" name="tugas" value="{{ $tugasSoal->id }}">@endif
        <input type="hidden" name="mapel" value="{{ $cur['id'] }}">
        <h2 class="form-group-title">Jenis dan jumlah soal</h2>
        <div class="form-grid">
            <div class="field"><label for="s-jenis">Jenis penilaian</label>
                <select id="s-jenis" name="jenis"><option value="UTS" {{ old('jenis') === 'UTS' ? 'selected' : '' }}>UTS — Penilaian Tengah Semester</option><option value="UAS" {{ old('jenis') === 'UAS' ? 'selected' : '' }}>UAS — Penilaian Akhir Semester</option></select></div>
            <div class="field"><label for="s-waktu">Waktu (menit)</label><input id="s-waktu" type="number" name="waktu" min="10" max="240" value="{{ old('waktu', 60) }}"></div>
            <div class="field"><label for="s-pg">Jumlah soal pilihan ganda</label><input id="s-pg" type="number" name="jml_pg" min="0" max="50" value="{{ old('jml_pg', 20) }}"></div>
            <div class="field"><label for="s-opsi">Jumlah pilihan jawaban</label>
                <select id="s-opsi" name="opsi"><option value="3" {{ old('opsi', kls() <= 2 ? 3 : 4) == 3 ? 'selected' : '' }}>3 pilihan (a – c)</option><option value="4" {{ old('opsi', kls() <= 2 ? 3 : 4) == 4 ? 'selected' : '' }}>4 pilihan (a – d)</option></select></div>
            <div class="field"><label for="s-ur">Jumlah soal uraian / isian</label><input id="s-ur" type="number" name="jml_uraian" min="0" max="20" value="{{ old('jml_uraian', 5) }}"></div>
            <div class="field"><label for="s-hari">Hari / tanggal (boleh dikosongkan)</label><input id="s-hari" name="hari" value="{{ old('hari') }}" placeholder="Senin, 12 Oktober 2026"></div>
        </div>

        <h2 class="form-group-title">Tujuan pembelajaran yang diujikan</h2>
        @if (count($tp))
            <div class="tp-list">
                @foreach ($tp as $t)
                    <label class="check"><input type="checkbox" name="tp[]" value="{{ $t['id'] }}" {{ old('tp') ? (in_array($t['id'], (array)old('tp')) ? 'checked' : '') : 'checked' }}> <span>{{ $t['nama'] }}@if ($t['agama']) <em>({{ $t['agama'] }})</em>@endif <small>{{ $t['jenis'] === 'F' ? 'formatif' : 'sumatif' }}</small></span></label>
                @endforeach
            </div>
        @else
            <div class="notice">Mapel ini belum punya TP. @if ($tugasSoal ?? null) Tambahkan di <a href="{{ url('/kurikulum/tugas/'.$tugasSoal->id) }}">Kurikulum &amp; TP</a>, atau tulis materi yang diujikan di bawah. @else Anda bisa menambahkannya di Input nilai, atau tulis materi yang diujikan di bawah. @endif</div>
        @endif
        <div class="field full spaced-top"><label for="s-materi">Materi / catatan tambahan (opsional)</label>
            <textarea id="s-materi" name="materi" placeholder="Contoh: fokus pada soal cerita, hindari soal yang butuh gambar">{{ old('materi') }}</textarea></div>

        <h2 class="form-group-title">Cara membuat soal</h2>
        <div class="pilih-mode">
            <label class="tile-mode"><input type="radio" name="mode" value="ai" {{ ($ai && old('mode', 'manual') === 'ai') ? 'checked' : '' }} {{ $ai ? '' : 'disabled' }}>
                <span><strong>Buat otomatis dari TP (Gemini AI)</strong><small>{{ $ai ? 'Soal dan kunci jawaban disusun oleh Gemini. Jangan sertakan data pribadi siswa; periksa soal sebelum digunakan.' : 'Belum aktif: isi GEMINI_API_KEY di file .env lalu muat ulang.' }}</small></span></label>
            <label class="tile-mode"><input type="radio" name="mode" value="manual" {{ (!$ai || old('mode', 'manual') === 'manual') ? 'checked' : '' }}>
                <span><strong>Isi sendiri</strong><small>Mulai dari lembar kosong dengan format yang sama.</small></span></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Lanjut ke penyuntingan soal</button></div>
    </form>
@endif
@endsection
