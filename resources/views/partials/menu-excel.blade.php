@php
    $aktifMapel = collect(mapelKelas());
    $agamaMenu = $aktifMapel->firstWhere('is_agama',1);
    $lainMenu = $aktifMapel->first(fn($m)=>!$m['is_agama']);
    $menuDasar = [
        'Profil sekolah'=>'profil','Identitas siswa'=>'siswa','Mapel & bobot'=>'mapel',
        'TP mapel'=>$lainMenu ? 'nilai/materi?mapel='.$lainMenu['id'] : 'nilai/materi',
        'TP agama'=>$agamaMenu ? 'nilai/materi?mapel='.$agamaMenu['id'] : 'mapel',
        'Unggah nilai Excel'=>'nilai/unggah','Buat soal UTS/UAS'=>'soal'
    ];
    if (!modeLihat()) $menuDasar['Impor siswa Excel']='siswa#impor-siswa';
    $menuCat = ['Ekstrakurikuler'=>'catatan?lembar=ekskul','Absensi'=>'catatan?lembar=absensi','Catatan guru'=>'catatan?lembar=saran'];
    if ($sk['semester']==2) $menuCat[kls()===6?'Kelulusan':'Naik / tidak naik']='catatan?lembar=keputusan';
    $menuCetak = ['Rekap nilai'=>'leger','Rekap seni'=>'leger?jenis=seni','Rekap agama'=>'leger?jenis=agama','Rapor akhir'=>'rapor','Grafik capaian'=>'grafik','Piagam'=>'sertifikat','Buku induk'=>'buku-induk','Pindah sekolah'=>'buku-induk#pindah'];
@endphp
<section class="panel spaced hub" aria-label="Menu rapor kelas">
<div class="panel-header"><div><h2>Rapor intrakurikuler</h2><p>{{ array_sum(array_column($perMapel, "dinilai")) }} dari {{ $siswa * count($perMapel) }} nilai akhir terisi</p></div>
<div class="hub-progress"><progress max="100" value="{{ $progres }}"></progress><strong>{{ $progres }}%</strong></div></div>
<div class="panel-body">
@foreach (['Persiapan'=>$menuDasar,'Nilai mata pelajaran'=>[],'Kegiatan dan kehadiran'=>$menuCat,'Rekap dan cetak'=>$menuCetak] as $bag=>$isi)
<h3>{{ $bag }}</h3>
<div class="hub-grid">
@if ($isi)
@foreach ($isi as $label=>$link)
<a href="{{ url('/'.$link) }}">{{ $label }}</a>
@endforeach
@else
@foreach ($aktifMapel as $m)
<a href="{{ url('/nilai?mapel='.$m['id']) }}">{{ $m['is_agama'] ? 'Agama' : $m['nama'] }}</a>
@endforeach
<a href="{{ url('/mapel#pilihan') }}">Atur seni dan mulok</a>
@endif
</div>
@endforeach
</div></section>
@if (opsiRapor($sk)['projek'])
@php
    $dbP = \Illuminate\Support\Facades\DB::table('p5_projek')->where('sekolah_id',sid())->where('kelas',kls())->get()->keyBy('no');
    $pesertaP = \Illuminate\Support\Facades\DB::table('siswa')->where('sekolah_id',sid())->where('kelas',kls())->pluck('id');
    $angkaP = \Illuminate\Support\Facades\DB::table('p5_nilai')->whereIn('projek_id',$dbP->pluck('id'))->whereIn('siswa_id',$pesertaP)->get()->groupBy('projek_id');
@endphp
<section class="panel spaced hub">
<div class="panel-header"><div><h2>Projek P5</h2><p>Progres berdasarkan penilaian dimensi dan subelemen.</p></div><a class="text-link" href="#dimensi">Lihat dimensi</a></div>
<div class="panel-body">
@for ($noP=1;$noP<=3;$noP++)
@php
    $pro = $dbP->get($noP);
    $subsP = array_filter(json_decode($pro->sub_json ?? '[]',true) ?: [],fn($k)=>p5Sub($k));
    $kunciP = array_merge(array_map(fn($i)=>'dim:'.$i,array_keys(p5Dimensi())),array_map(fn($i)=>'sub:'.$i,$subsP));
    $jumlahP = count($kunciP)*$siswa;
    $selesaiP = $angkaP->get($pro->id ?? 0,collect())->whereIn('kunci',$kunciP)->count();
@endphp
<h3>Projek {{ $noP }} · {{ ($pro->nama ?? '') ?: 'Belum diberi judul' }} · {{ $jumlahP ? round($selesaiP*100/$jumlahP) : 0 }}%</h3>
<div class="hub-grid">
<a href="{{ url('/projek?p='.$noP) }}">Skenario</a>
<a href="{{ url('/projek/nilai?p='.$noP) }}">Penilaian</a>
<a href="{{ url('/projek/nilai?p='.$noP.'&catatan=1') }}">Catatan proses</a>
<a href="{{ url('/rapor-projek?p='.$noP) }}">Rapor projek {{ $noP }}</a>
</div>
@endfor
<h3>Rapor gabungan</h3>
<div class="hub-grid"><a href="{{ url('/rapor-projek?p=dua') }}">Rapor 2 projek</a><a href="{{ url('/rapor-projek?p=semua') }}">Rapor 3 projek</a></div>
<details id="dimensi" class="rekap-item"><summary>Dimensi Profil Pelajar Pancasila</summary>
@foreach (p5Dimensi() as $dim)
<h3>{{ $dim['nama'] }}</h3>
@foreach ($dim['elemen'] as $e)<p><strong>{{ $e['nama'] }}</strong> · {{ collect($e['sub'])->pluck('nama')->implode(' · ') }}</p>@endforeach
@endforeach
</details>
</div></section>
@endif
