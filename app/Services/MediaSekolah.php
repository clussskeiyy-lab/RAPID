<?php
namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class MediaSekolah
{
    public const KOLOM = ['logo_kabupaten', 'logo_sekolah', 'ttd_kepsek'];

    // Simpan gambar sebagai data URI dalam profil sekolah, bukan di folder public.
    public static function unggah(UploadedFile $file, string $kolom): string
    {
        $data = $file->isValid() ? file_get_contents($file->getPathname()) : false;
        $info = $data !== false ? @getimagesizefromstring($data) : false;
        $jenis = $info['mime'] ?? '';
        $boleh = $kolom === 'ttd_kepsek' ? ['image/png'] : ['image/png', 'image/jpeg'];
        if (!$info || !in_array($jenis, $boleh, true) || strlen($data) > 1048576 || $info[0] > 2000 || $info[1] > 2000 || $info[0] < 1 || $info[1] < 1) {
            throw ValidationException::withMessages([$kolom => 'Gunakan gambar yang valid, maksimal 1 MB dan 2000 × 2000 piksel. Tanda tangan harus PNG.']);
        }
        return 'data:'.$jenis.';base64,'.base64_encode($data);
    }

    public static function sumber(array $profil, string $kolom): ?string
    {
        $v = $profil[$kolom] ?? null;
        if (!is_string($v) || strlen($v) > 1398200) return null;
        $prefix = $kolom === 'ttd_kepsek' ? 'png' : '(?:png|jpeg)';
        return preg_match('~\Adata:image/'.$prefix.';base64,[A-Za-z0-9+/=]+\z~D', $v) ? $v : null;
    }
}
