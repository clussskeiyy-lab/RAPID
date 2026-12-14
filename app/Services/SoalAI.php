<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;

// Membuat butir soal dari daftar tujuan pembelajaran lewat Gemini API (kunci di .env: GEMINI_API_KEY).
class SoalAI
{
    public static function tersedia(): bool { return trim((string)config('services.gemini.key')) !== ''; }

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

        if (!self::tersedia()) throw new \RuntimeException('API Key Gemini belum diatur.');
        $model = (string)config('services.gemini.model');
        if (!preg_match('/^gemini-[a-z0-9.-]+$/D', $model)) throw new \RuntimeException('Nama model Gemini tidak valid.');
        if ((int)$in['jml_pg'] + (int)$in['jml_uraian'] === 0) throw new \RuntimeException('Masukkan minimal satu soal.');
        try {
            $res = Http::withHeaders(['x-goog-api-key' => trim((string)config('services.gemini.key'))])
                ->acceptJson()->connectTimeout(15)->timeout(180)->withoutRedirecting()
                ->post('https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent', [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['maxOutputTokens' => 16384, 'temperature' => 0.5],
                ]);
        } catch (\Throwable $e) {
            // Jangan meneruskan exception HTTP yang mungkin memuat kredensial atau prompt.
            throw new \RuntimeException('Tidak dapat terhubung ke Gemini. Periksa internet atau coba lagi.');
        }
        if (!$res->successful()) {
            throw new \RuntimeException(match ($res->status()) {
                400, 401 => 'Permintaan atau API Key Gemini tidak valid. Hubungi operator.',
                403 => 'Akses Gemini ditolak. Periksa API Key, kelayakan Free Tier dan pengaturan project di AI Studio.',
                404 => 'Model Gemini tidak tersedia untuk project ini. Periksa GEMINI_MODEL di .env.',
                429 => 'Batas kuota Gemini tercapai. Coba lagi setelah kuota tersedia, atau pilih Isi sendiri.',
                500, 502, 503, 504 => 'Layanan Gemini sedang mengalami gangguan. Coba lagi nanti atau pilih Isi sendiri.',
                default => 'Permintaan Gemini gagal (HTTP ' . $res->status() . ').',
            });
        }
        $candidate = $res->json('candidates.0');
        if (!is_array($candidate) || ($candidate['finishReason'] ?? '') !== 'STOP') {
            throw new \RuntimeException('Gemini tidak menghasilkan jawaban lengkap. Kurangi jumlah soal atau periksa materi, lalu coba lagi.');
        }
        $teks = '';
        foreach ((array)($candidate['content']['parts'] ?? []) as $b) {
            if (is_array($b) && empty($b['thought']) && is_string($b['text'] ?? null)) $teks .= $b['text'];
        }
        $teks = trim($teks);
        if (preg_match('/^```(?:json)?\s*([\s\S]*?)\s*```$/i', $teks, $m)) $teks = $m[1];
        $j = json_decode($teks, true);
        $galat = 'Format, jumlah, atau kunci jawaban dari Gemini belum sesuai. Coba lagi atau pilih Isi sendiri.';
        if (!is_array($j) || !is_array($j['pg'] ?? null) || !is_array($j['uraian'] ?? null)
            || count($j['pg']) !== (int)$in['jml_pg'] || count($j['uraian']) !== (int)$in['jml_uraian']) {
            throw new \RuntimeException($galat);
        }
        $teksValid = static fn ($v): bool => is_string($v) && trim($v) !== '';
        $nomorTp = static function ($v) use ($in) {
            if (count($in['tp']) === 0) return '';
            $n = filter_var($v, FILTER_VALIDATE_INT);
            return $n !== false && $n >= 1 && $n <= count($in['tp']) ? $n : '';
        };
        $pg = []; $ur = [];
        foreach ($j['pg'] as $q) {
            if (!is_array($q) || !$teksValid($q['soal'] ?? null) || !is_array($q['opsi'] ?? null)
                || count($q['opsi']) !== $nOpsi || count(array_filter($q['opsi'], $teksValid)) !== $nOpsi
                || !$teksValid($q['kunci'] ?? null)) throw new \RuntimeException($galat);
            $opsi = array_map('trim', array_values($q['opsi']));
            $k = strtolower(trim($q['kunci']));
            if (!in_array($k, range('a', chr(96 + $nOpsi)), true) || count(array_unique($opsi)) !== $nOpsi) throw new \RuntimeException($galat);
            $tp = $nomorTp($q['tp'] ?? null);
            if ($in['tp'] && $tp === '') throw new \RuntimeException($galat);
            $pg[] = ['soal' => trim($q['soal']), 'opsi' => $opsi, 'kunci' => $k, 'tp' => $tp];
        }
        foreach ($j['uraian'] as $q) {
            if (!is_array($q) || !$teksValid($q['soal'] ?? null) || !$teksValid($q['jawaban'] ?? null)) throw new \RuntimeException($galat);
            $tp = $nomorTp($q['tp'] ?? null);
            if ($in['tp'] && $tp === '') throw new \RuntimeException($galat);
            $ur[] = ['soal' => trim($q['soal']), 'jawaban' => trim($q['jawaban']), 'tp' => $tp];
        }
        return ['pg' => $pg, 'uraian' => $ur];
    }
}
