<?php
namespace App\Support;

use ZipArchive;

/** Pembaca dan penulis .xlsx / .xlsm / .csv sederhana (tanpa pustaka tambahan, hanya butuh ekstensi zip). */
class Xlsx
{
    /** Batas ukuran satu bagian XML setelah dibuka (perlindungan terhadap berkas zip yang menggelembung). */
    private const BATAS_XML = 41943040;

    private static function kolomKe(string $ref): int
    {
        preg_match('/^([A-Z]+)/', strtoupper($ref), $m); $n = 0;
        foreach (str_split($m[1] ?? 'A') as $c) $n = $n * 26 + (ord($c) - 64);
        return $n - 1;
    }

    private static function huruf(int $i): string
    {
        $s = ''; $i++;
        while ($i > 0) { $s = chr(65 + ($i - 1) % 26) . $s; $i = intdiv($i - 1, 26); }
        return $s;
    }

    /** @return array<int, array<int, mixed>> daftar baris (indeks kolom mulai 0) dari sheet pertama atau sheet bernama $nama. */
    public static function baca(string $path, ?string $nama = null, bool $alamatAsli = false): array
    {
        if (!self::zip($path)) {
            if ($nama !== null) throw new \RuntimeException('Pilih berkas Excel untuk membaca lembar workbook.');
            return self::bacaCsv($path);
        }
        $z = new ZipArchive();
        if ($z->open($path) !== true) throw new \RuntimeException('Berkas Excel tidak dapat dibuka.');
        $teks = [];
        if (($ss = self::bagian($z, 'xl/sharedStrings.xml')) !== false) {
            $x = self::xml($ss);
            if ($x) foreach ($x->si as $si) { $t = ''; foreach ($si->xpath('.//*[local-name()="t"]') as $n) $t .= (string)$n; $teks[] = $t; }
        }
        $target = 'xl/worksheets/sheet1.xml';
        $wb = self::xml((string)self::bagian($z, 'xl/workbook.xml'));
        $rels = self::xml((string)self::bagian($z, 'xl/_rels/workbook.xml.rels'));
        if ($wb && $rels) {
            $sheets = $wb->sheets->sheet; $pilih = null;
            foreach ($sheets as $sh) if ($nama !== null && strcasecmp((string)$sh['name'], $nama) === 0) $pilih = $sh;
            if ($nama !== null && $pilih === null) {
                $z->close();
                throw new \RuntimeException("Lembar $nama tidak ditemukan pada workbook.");
            }
            $pilih = $pilih ?? $sheets[0];
            $rid = (string)$pilih->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            foreach ($rels->Relationship as $r) if ((string)$r['Id'] === $rid) $target = 'xl/' . ltrim(preg_replace('#^/?xl/#', '', (string)$r['Target']), '/');
        }
        $xml = self::bagian($z, $target);
        $z->close();
        if ($xml === false) throw new \RuntimeException('Sheet pada berkas Excel tidak ditemukan.');
        $sheet = self::xml($xml);
        if (!$sheet || !isset($sheet->sheetData)) throw new \RuntimeException('Isi sheet pada berkas Excel tidak dapat dibaca.');
        $baris = [];
        foreach ($sheet->sheetData->row as $row) {
            $r = []; $maks = -1;
            foreach ($row->c as $c) {
                $i = self::kolomKe((string)$c['r']); $t = (string)$c['t'];
                if ($t === 's') $v = $teks[(int)$c->v] ?? '';
                elseif ($t === 'inlineStr') { $v = ''; foreach ($c->is->xpath('.//*[local-name()="t"]') as $n) $v .= (string)$n; }
                elseif ($t === 'str' || $t === 'e') $v = (string)$c->v;
                elseif ($t === 'b') $v = (string)$c->v === '1' ? 1 : 0;
                else $v = isset($c->v) && (string)$c->v !== '' ? (is_numeric((string)$c->v) ? 0 + (string)$c->v : (string)$c->v) : null;
                $r[$i] = $v; $maks = max($maks, $i);
            }
            $isi = []; for ($k = 0; $k <= $maks; $k++) $isi[$k] = $r[$k] ?? null;
            $baris[(int)$row['r'] - 1] = $isi;
        }
        ksort($baris);
        return $alamatAsli ? $baris : array_values($baris);
    }

    /** Membaca satu bagian zip dengan batas ukuran. */
    private static function bagian(ZipArchive $z, string $nama): string|false
    {
        $st = $z->statName($nama);
        if ($st === false) return false;
        if ($st['size'] > self::BATAS_XML) {
            $z->close();
            throw new \RuntimeException('Berkas Excel terlalu besar setelah dibuka (maksimal 40 MB per bagian).');
        }
        return $z->getFromName($nama);
    }

    /** XML dari berkas unggahan: tanpa DOCTYPE/ENTITY dan tanpa akses jaringan. */
    private static function xml(string $isi): \SimpleXMLElement|false
    {
        if ($isi === '') return false;
        if (stripos($isi, '<!DOCTYPE') !== false || stripos($isi, '<!ENTITY') !== false)
            throw new \RuntimeException('Berkas Excel ditolak karena memuat definisi XML yang tidak diizinkan.');
        return simplexml_load_string($isi, 'SimpleXMLElement', LIBXML_NONET);
    }

    private static function zip(string $path): bool { $h = @fopen($path, 'rb'); if (!$h) return false; $m = fread($h, 2); fclose($h); return $m === 'PK'; }

    private static function bacaCsv(string $path): array
    {
        $isi = file_get_contents($path);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
        $baris1 = strtok($isi, "\n") ?: '';
        $pemisah = ';'; $maks = substr_count($baris1, ';');
        foreach ([',' , "\t"] as $p) if (substr_count($baris1, $p) > $maks) { $pemisah = $p; $maks = substr_count($baris1, $p); }
        $h = fopen('php://temp', 'r+'); fwrite($h, $isi); rewind($h);
        $out = [];
        while (($r = fgetcsv($h, 0, $pemisah, '"', '')) !== false) {
            if ($r === [null]) continue;
            $out[] = array_map(fn($v) => $v === '' ? null : $v, $r);
        }
        fclose($h);
        return $out;
    }

    /** Menulis satu sheet ke berkas .xlsx sementara. $lebar: lebar kolom (karakter). Baris pertama dicetak tebal. */
    public static function tulis(array $baris, string $namaSheet = 'Nilai', array $lebar = []): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xl') . '.xlsx';
        $z = new ZipArchive();
        $z->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $e = fn($t) => htmlspecialchars((string)$t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $e(mb_substr($namaSheet, 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $z->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFD9E8F7"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs></styleSheet>');
        $cols = '';
        foreach ($lebar as $i => $w) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . ($cols ? "<cols>$cols</cols>" : '') . '<sheetData>';
        foreach (array_values($baris) as $r => $row) {
            $x .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $v) {
                if ($v === null || $v === '') continue;
                $ref = self::huruf($c) . ($r + 1); $s = $r === 0 ? ' s="1"' : '';
                $x .= is_int($v) || is_float($v) ? "<c r=\"$ref\"$s><v>$v</v></c>" : "<c r=\"$ref\"$s t=\"inlineStr\"><is><t xml:space=\"preserve\">" . $e($v) . '</t></is></c>';
            }
            $x .= '</row>';
        }
        $x .= '</sheetData></worksheet>';
        $z->addFromString('xl/worksheets/sheet1.xml', $x);
        $z->close();
        return $tmp;
    }
}
