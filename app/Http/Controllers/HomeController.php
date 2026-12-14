<?php
namespace App\Http\Controllers;

use App\Services\AkunService;
use App\Services\Penugasan;
use App\Services\MediaSekolah;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    // Dashboard berbeda untuk tiap peran akun.
    public function index()
    {
        $peran = peranEfektif();
        if ($peran === 'Operator Sekolah') return view('dasbor.operator', \App\Services\Dasbor::operator());
        if ($peran === 'Kepala Sekolah') return view('dasbor.kepsek', \App\Services\Dasbor::kepsek() + ['sk' => sekolah()]);
        if ($peran === 'Guru Mapel') {
            $bagian = request()->query('bagian','kelas');
            if (!in_array($bagian,['kelas','input','rekap','profil'],true)) $bagian='kelas';
            $riwayat = AkunService::pusat()->table('arsip_tugas')->where('sekolah_id',akun()['sekolah_pusat_id'])
                ->where('guru_id',session('akun_id'))->orderByDesc('id')->get();
            $aktif = Penugasan::periode(sekolah());
            $periode = request()->query('periode',$aktif);
            $periodeList = collect([$aktif])->merge($riwayat->pluck('periode'))->unique()->values();
            if (!$periodeList->contains($periode)) $periode = $aktif;
            return view('dasbor.pengajar', ['tugas'=>Penugasan::daftarGuru((int)session('akun_id')),
                'bagian'=>$bagian,'aktif'=>$aktif,'periode'=>$periode,'periodeList'=>$periodeList,
                'riwayat'=>$riwayat->firstWhere('periode',$periode)]);
        }
        $data = \App\Services\Dasbor::kelas() + ['sk' => sekolah(), 'lihat' => modeLihat()];
        $id = (int)(session('kelola_akun_id') ?: session('akun_id'));
        $mapel = collect(mapelKelas())->keyBy('id');
        $data['pengajar'] = \App\Services\Penugasan::aktif()->where('t.wali_id', $id)->where('t.kelas', kls())
            ->orderBy('g.nama')->get()->filter(fn ($t) => $mapel->has($t->mapel_id))
            ->map(fn ($t) => $t->pengajar.' · '.$mapel[$t->mapel_id]['nama']);
        $data['tugas'] = !session('kelola_akun_id') && peranAktor() === 'Wali Kelas'
            ? \App\Services\Penugasan::daftarGuru($id) : collect();
        return view('dasbor.wali', $data);
    }
    private function sekolahDikelola(): bool
    {
        $id = akun()['sekolah_pusat_id'] ?? null;
        return $id && AkunService::adaOperator((int)$id);
    }

    public function profil()
    {
        return view('profil', [
            'sk' => sekolah(), 'operator' => peranEfektif() === AkunService::OPERATOR,
            'dikelola' => $this->sekolahDikelola(),
        ]);
    }

    public function simpanMedia(Request $r)
    {
        $op = AkunService::operatorDari((int)session('akun_id'));
        abort_unless($op && peranEfektif() === AkunService::OPERATOR && !session('kelola_akun_id'), 403);
        $r->validate([
            'logo_kabupaten' => 'nullable|file|mimes:png,jpg,jpeg|max:1024',
            'hapus_logo_kabupaten' => 'nullable|boolean',
            'logo_sekolah' => 'nullable|file|mimes:png,jpg,jpeg|max:1024',
            'ttd_kepsek' => 'nullable|file|mimes:png|max:1024',
            'hapus_logo_sekolah' => 'nullable|boolean', 'hapus_ttd_kepsek' => 'nullable|boolean',
        ]);
        $ubah = [];
        foreach (MediaSekolah::KOLOM as $kolom) {
            if ($r->hasFile($kolom) && $r->boolean('hapus_'.$kolom)) {
                throw ValidationException::withMessages([$kolom => 'Pilih salah satu: unggah gambar baru atau hapus gambar lama.']);
            }
            if ($r->hasFile($kolom)) $ubah[$kolom] = MediaSekolah::unggah($r->file($kolom), $kolom);
            elseif ($r->boolean('hapus_'.$kolom)) $ubah[$kolom] = null;
        }
        if (!$ubah) return redirect('/profil#media-sekolah')->with('status', 'Tidak ada perubahan gambar.');
        $id = $op->sekolah_pusat_id;
        $db = AkunService::pusat();
        $periode = Penugasan::periode(sekolah());
        $db->transaction(function () use ($db, $id, $periode, $ubah) {
            if (array_intersect_key($ubah, array_flip(['logo_sekolah', 'ttd_kepsek'])) && $db->table('finalisasi_rapor')->whereIn('wali_id', $db->table('akun')->where('sekolah_pusat_id', $id)->select('id'))->where('periode', $periode)->whereIn('status', ['diajukan','final'])->exists()) {
                throw ValidationException::withMessages(['media_sekolah'=>'Logo dan tanda tangan terkunci selama ada rapor yang diajukan/final pada periode ini.']);
            }
            $q = $db->table('sekolah_pusat')->where('id', $id);
            $profil = json_decode($q->value('profil_bersama') ?? '{}', true) ?: [];
            $q->update(['profil_bersama'=>json_encode(array_replace($profil, $ubah), JSON_THROW_ON_ERROR)]);
        });
        return redirect('/profil#media-sekolah')->with('status', 'Identitas gambar sekolah berhasil diperbarui.');
    }

    public function simpanProfil(Request $r)
    {
        $operator = peranEfektif() === AkunService::OPERATOR;
        $dikelola = $this->sekolahDikelola();
        if ($operator || !$dikelola) {
            $rules = array_fill_keys(['instansi', 'nss', 'npsn', 'alamat', 'kode_pos', 'telp', 'kelurahan',
                'kecamatan', 'kabupaten', 'provinsi', 'website', 'email', 'koordinator', 'kepsek', 'nip_kepsek',
                'tahun', 'tempat_rapor', 'faks'], 'nullable|string|max:255');
            $profil = $r->validate($rules + ['nama'=>'required|string|max:120', 'semester'=>'required|in:1,2',
                'tgl_rapor'=>'nullable|date', 'kab_jenis'=>'required|in:Kabupaten,Kota']);
            if ($operator) {
                $id = akun()['sekolah_pusat_id'];
                $pusat = AkunService::pusat()->table('sekolah_pusat');
                $kunci = AkunService::kunci($profil['nama']);
                if ((clone $pusat)->where('kunci', $kunci)->where('id', '<>', $id)->exists()) {
                    throw ValidationException::withMessages(['nama'=>'Nama ini sudah digunakan sekolah lain.']);
                }
                $profil['tahun'] = trim((string)($profil['tahun'] ?? sekolah()['tahun'] ?? ''));
                $periode = Penugasan::periode(sekolah());
                AkunService::pusat()->transaction(function () use ($periode,$profil,$id,$pusat,$kunci) {
                    if ($periode !== Penugasan::periode($profil)) throw ValidationException::withMessages(['tahun'=>'Gunakan menu Kenaikan kelas & kelulusan untuk membuka periode berikutnya.']);
                    if (AkunService::pusat()->table('finalisasi_rapor')->whereIn('wali_id',AkunService::pusat()->table('akun')->where('sekolah_pusat_id',$id)->select('id'))->where('periode',$periode)->whereIn('status',['diajukan','final'])->exists()) throw ValidationException::withMessages(['nama'=>'Profil sekolah dikunci selama ada rapor yang diajukan/final pada periode ini.']);
                    $lama = json_decode((clone $pusat)->where('id', $id)->value('profil_bersama') ?? '{}', true) ?: [];
                    $profil += array_intersect_key($lama, array_flip(MediaSekolah::KOLOM));
                    $pusat->where('id', $id)->update(['nama'=>trim($profil['nama']), 'kunci'=>$kunci,
                    'profil_bersama'=>json_encode($profil, JSON_THROW_ON_ERROR)]);
                });
            } else {
                $asalProfil = sekolah();
                $asal = Penugasan::periode($asalProfil);
                $tujuan = Penugasan::periode($profil);
                if (!$dikelola && $asal !== $tujuan) {
                    $idAkun = (int)(session('kelola_akun_id') ?: session('akun_id'));
                    $tahunBaru = trim((string)($asalProfil['tahun'] ?? '')) !== trim((string)($profil['tahun'] ?? ''));
                    AkunService::pusat()->transaction(fn()=>\App\Services\PeriodeAkun::pindah($idAkun,$asal,$tujuan,$tahunBaru));
                    \App\Support\AkunDb::pakai($idAkun);
                    session(['periode_aktif'=>$tujuan]);
                }
                DB::table('sekolah')->where('id', sid())->update($profil);
            }
        }
        if (!$operator) {
            $kelas = $r->validate(['rombel'=>'nullable|string|max:40','guru'=>'nullable|string|max:120','nip_guru'=>'nullable|string|max:40']);
            DB::table('kelas')->updateOrInsert(['sekolah_id'=>sid(), 'tingkat'=>kls()], $kelas);
        }
        if ($operator) session(["periode_aktif"=>Penugasan::periode($profil)]);
        return redirect('/profil')->with('status', $operator ? 'Profil sekolah diperbarui untuk semua akun.' : 'Profil berhasil disimpan.');
    }
}
