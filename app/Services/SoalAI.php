<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;

// Membuat butir soal dari daftar tujuan pembelajaran lewat API Anthropic (kunci di .env: ANTHROPIC_API_KEY).
class SoalAI
{
    public static function tersedia(): bool { return (bool)config('services.anthropic.key'); }

    /** @return array{pg: array, uraian: array} */
    public static function buat(array $in): array
    {
        $nOpsi = (int)$in['opsi'];
        $daftarTp = '';
        foreach ($in['tp'] as $i => $t) $daftarTp .= ($i + 1) . '. ' . $t . "\n";
        $materi = trim((string)($in['materi'] ?? ''));
        $prompt = "Kamu guru SD berpengalaman di Indonesia (Kurikulum Merdeka). Buatkan naskah soal {$in['jenis_nama']} untuk mata pelajaran {$in['mapel']}, kelas {$in['tingkat']} SD, semester {$in['semester']}.\n\n"
            . ($daftarTp !== '' ? "Tujuan pembelajaran (TP) yang diujikan:\n$daftarTp\n" : '')
            . ($materi !== '' ? "Materi / catatan tambahan dari guru:\n$materi\n\n" : '')
            . "Buat tepat {$in['jml_pg']} soal pilihan ganda dengan $nOpsi pilihan jawaban, dan tepat {$in['jml_uraian']} soal uraian singkat/isian.\n"
            . "Aturan: bahasa Indonesia baku yang sesuai usia kelas {$in['tingkat']}; sebarkan soal merata ke semua TP; satu jawaban benar yang jelas; pengecoh masuk akal; kunci jawaban tersebar acak di a-" . chr(96 + $nOpsi) . "; "
            . "jangan membuat soal yang bergantung pada gambar; jangan menulis nomor atau huruf di dalam teks soal/pilihan; untuk isian pakai titik-titik (......) pada bagian yang dicari.\n"
            . "Balas HANYA dengan JSON valid (tanpa markdown, tanpa penjelasan) berbentuk:\n"
            . '{"pg":[{"soal":"...","opsi":["...","..."],"kunci":"b","tp":1}],"uraian":[{"soal":"...","jawaban":"...","tp":1}]}' . "\n"
            . "Field tp berisi nomor TP di atas (angka), atau kosong bila tidak ada daftar TP.";

        $res = Http::withHeaders(['x-api-key' => config('services.anthropic.key'), 'anthropic-version' => '2023-06-01'])
            ->timeout(180)->post('https://api.anthropic.com/v1/messages', [
                'model' => config('services.anthropic.model'),
                'max_tokens' => 12000,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);
        if (!$res->successful()) throw new \RuntimeException('Layanan pembuat soal menolak permintaan: ' . ($res->json('error.message') ?: 'HTTP ' . $res->status()));

        $teks = '';
        foreach ((array)$res->json('content') as $b) if (($b['type'] ?? '') === 'text') $teks .= $b['text'];
        $teks = trim(preg_replace('/^```(?:json)?|```$/m', '', $teks));
        $a = strpos($teks, '{'); $z = strrpos($teks, '}');
        $j = ($a !== false && $z !== false) ? json_decode(substr($teks, $a, $z - $a + 1), true) : null;
        if (!is_array($j) || empty($j['pg'])) throw new \RuntimeException('Jawaban pembuat soal tidak bisa dibaca. Silakan coba lagi.');

        $pg = [];
        foreach ($j['pg'] as $q) {
            $opsi = array_slice(array_map('strval', array_values((array)($q['opsi'] ?? []))), 0, $nOpsi);
            if (!trim((string)($q['soal'] ?? '')) || count($opsi) < $nOpsi) continue;
            $k = strtolower(substr((string)($q['kunci'] ?? 'a'), 0, 1));
            $pg[] = ['soal' => trim($q['soal']), 'opsi' => $opsi, 'kunci' => ($k >= 'a' && $k <= chr(96 + $nOpsi)) ? $k : 'a', 'tp' => $q['tp'] ?? ''];
        }
        $ur = [];
        foreach ((array)($j['uraian'] ?? []) as $q)
            if (trim((string)($q['soal'] ?? ''))) $ur[] = ['soal' => trim($q['soal']), 'jawaban' => trim((string)($q['jawaban'] ?? '')), 'tp' => $q['tp'] ?? ''];
        return ['pg' => $pg, 'uraian' => $ur];
    }
}
