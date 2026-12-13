<?php
namespace App\Http\Controllers;

use App\Services\AkunService;
use App\Services\Penugasan;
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
            return view('dasbor.pengajar', ['tugas'=>\App\Services\Penugasan::daftarGuru((int)session('akun_id'))]);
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
                    if ($periode !== Penugasan::periode($profil)) {
                        $db = AkunService::pusat();
                        $ids = $db->table('akun')->where('sekolah_pusat_id',$id)->pluck('id');
                        $tabel = $db->table('tugas_mengajar')->whereIn('guru_id',$ids);
                        foreach ((clone $tabel)->distinct()->pluck('guru_id') as $guru) {
                            Penugasan::arsip($id,$guru,$periode);
                        }
                        $tahunBaru = trim((string)(sekolah()['tahun'] ?? '')) !== trim((string)($profil['tahun'] ?? ''));
                        foreach ($ids as $akunId) {
                            \App\Services\PeriodeAkun::pindah($akunId,$periode,Penugasan::periode($profil),$tahunBaru,sekolah());
                        }
                        $tabel->delete();
                    }
                    $pusat->where('id', $id)->update(['nama'=>trim($profil['nama']), 'kunci'=>$kunci,
                    'profil_bersama'=>json_encode($profil, JSON_THROW_ON_ERROR)]);
                });
            } else {
                $lama = sekolah();
                if (Penugasan::periode($lama) !== Penugasan::periode($profil)) {
                    $id = (int)session('akun_id');
                    AkunService::pusat()->transaction(fn () => \App\Services\PeriodeAkun::pindah($id, Penugasan::periode($lama), Penugasan::periode($profil), $lama['tahun'] !== $profil['tahun'], $lama));
                    \App\Support\AkunDb::pakai($id);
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
