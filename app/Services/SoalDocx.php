<?php
namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use ZipArchive;

/**
 * Membuat naskah soal .docx dari templat PKN.docx milik sekolah:
 * kop surat dan font Arial Narrow dipertahankan; logo diambil dari profil sekolah,
 * isi di bawah kop dibuat ulang: judul, identitas, soal PG, uraian, kunci jawaban.
 */
class SoalDocx
{
    const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private static function e($t): string { return htmlspecialchars((string)$t, ENT_XML1 | ENT_QUOTES, 'UTF-8'); }

    private static function run($text, $sz, $b = false, $i = false): string
    {
        return '<w:r><w:rPr><w:rFonts w:ascii="Arial Narrow" w:hAnsi="Arial Narrow" w:cs="Arial"/>' . ($b ? '<w:b/>' : '') . ($i ? '<w:i/>' : '')
            . "<w:sz w:val=\"$sz\"/><w:szCs w:val=\"$sz\"/></w:rPr><w:t xml:space=\"preserve\">" . self::e($text) . '</w:t></w:r>';
    }
    private static function tab(): string { return '<w:r><w:tab/></w:r>'; }

    // $isi: daftar potongan teks; potongan '\t' berarti tab.
    private static function para(array $isi, $sz, array $o = []): string
    {
        $ppr = '<w:pStyle w:val="NoSpacing"/>';
        if (!empty($o['keep'])) $ppr .= '<w:keepLines/>';
        if (!empty($o['pagebreak'])) $ppr .= '<w:pageBreakBefore/>';
        if (!empty($o['tabs'])) $ppr .= '<w:tabs>' . implode('', array_map(fn($t) => "<w:tab w:val=\"left\" w:pos=\"$t\"/>", $o['tabs'])) . '</w:tabs>';
        $ppr .= '<w:spacing w:after="' . ($o['after'] ?? 0) . '"/>';
        if (isset($o['left'])) $ppr .= '<w:ind w:left="' . $o['left'] . '" w:hanging="' . ($o['hang'] ?? 0) . '"/>';
        if (!empty($o['center'])) $ppr .= '<w:jc w:val="center"/>';
        $r = '';
        foreach ($isi as $x) $r .= $x === "\t" ? self::tab() : self::run($x, $sz, $o['b'] ?? false, $o['i'] ?? false);
        return "<w:p><w:pPr>$ppr</w:pPr>$r</w:p>";
    }

    private static function setText(DOMElement $p, string $text, DOMXPath $xp): void
    {
        $runs = $xp->query('./w:r[w:t]', $p);
        if (!$runs->length) return;
        $rpr = null;
        foreach ($runs as $r) { $x = $xp->query('./w:rPr', $r)->item(0); if ($x) { $rpr = $x->cloneNode(true); break; } }
        foreach (iterator_to_array($xp->query('./w:r[not(w:drawing) and not(mc:AlternateContent)] | ./w:proofErr', $p)) as $n) $p->removeChild($n);
        $doc = $p->ownerDocument;
        $r = $doc->createElementNS(self::W, 'w:r');
        if ($rpr) $r->appendChild($rpr);
        $t = $doc->createElementNS(self::W, 'w:t');
        $t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        $t->appendChild($doc->createTextNode($text));
        $r->appendChild($t);
        $p->appendChild($r);
    }

    // Dua slot khusus pada templat: kiri kabupaten, kanan sekolah.
    // Gambar dari profil dipasang dengan rasio aspek asli, tanpa logo contoh.
    private static function logoKop(ZipArchive $zip, DOMXPath $xp, array $sk): void
    {
        $xp->registerNamespace('wp', 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing');
        $xp->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xp->registerNamespace('pic', 'http://schemas.openxmlformats.org/drawingml/2006/picture');
        $xp->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $rels = new DOMDocument();
        $rels->loadXML($zip->getFromName('word/_rels/document.xml.rels'));
        $rx = new DOMXPath($rels);
        $rx->registerNamespace('p', 'http://schemas.openxmlformats.org/package/2006/relationships');
        foreach (['logo_kabupaten' => 'rId6', 'logo_sekolah' => 'rId5'] as $kolom => $id) {
            $anchor = $xp->query('//wp:anchor[.//a:blip[@r:embed="'.$id.'"]]')->item(0);
            $rel = $rx->query('/p:Relationships/p:Relationship[@Id="'.$id.'"]')->item(0);
            if (!$anchor || !$rel) throw new \RuntimeException('Slot logo pada templat soal tidak tersedia.');
            $lama = 'word/'.$rel->getAttribute('Target');
            $src = MediaSekolah::sumber($sk, $kolom);
            $bytes = $src ? base64_decode(explode(',', $src, 2)[1], true) : false;
            $info = $bytes !== false ? @getimagesizefromstring($bytes) : false;
            if (!$info || !in_array($info['mime'] ?? '', ['image/png', 'image/jpeg'], true) || !$info[0] || !$info[1]) {
                // Jangan tampilkan placeholder, logo lama, maupun bingkai jika belum diunggah.
                $run = $anchor->parentNode->parentNode;
                $run->parentNode->removeChild($run);
                $rel->parentNode->removeChild($rel);
                $zip->deleteName($lama);
                continue;
            }
            $ext = $info['mime'] === 'image/png' ? 'png' : 'jpeg';
            $target = 'media/'.$kolom.'.'.$ext;
            if ($lama !== 'word/'.$target) $zip->deleteName($lama);
            $zip->addFromString('word/'.$target, $bytes);
            $rel->setAttribute('Target', $target);
            $extent = $xp->query('./wp:extent', $anchor)->item(0);
            $maxW = (int)$extent->getAttribute('cx'); $maxH = (int)$extent->getAttribute('cy');
            $scale = min($maxW / $info[0], $maxH / $info[1]);
            $w = max(1, (int)round($info[0] * $scale)); $h = max(1, (int)round($info[1] * $scale));
            foreach ([$extent, $xp->query('.//pic:spPr/a:xfrm/a:ext', $anchor)->item(0)] as $e) {
                $e->setAttribute('cx', (string)$w); $e->setAttribute('cy', (string)$h);
            }
            foreach (['H' => ($maxW - $w)/2, 'V' => ($maxH - $h)/2] as $axis => $delta) {
                $pos = $xp->query('./wp:position'.$axis.'/wp:posOffset', $anchor)->item(0);
                $pos->nodeValue = (string)((int)$pos->nodeValue + (int)round($delta));
            }
        }
        $zip->addFromString('word/_rels/document.xml.rels', $rels->saveXML());
    }

    /** @param array $d sk, meta (jenis, mapel, kelas, semester, tahun, hari, waktu, opsi), pg[], uraian[], kunci(bool) */
    public static function buat(string $templat, array $d): string
    {
        $sk = $d['sk']; $m = $d['meta'];
        $tmp = tempnam(sys_get_temp_dir(), 'soal') . '.docx';
        copy($templat, $tmp);
        $zip = new ZipArchive();
        if ($zip->open($tmp) !== true) throw new \RuntimeException('Templat soal tidak dapat dibuka.');
        $dom = new DOMDocument();
        $dom->loadXML($zip->getFromName('word/document.xml'));
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', self::W);
        $xp->registerNamespace('mc', 'http://schemas.openxmlformats.org/markup-compatibility/2006');
        $body = $xp->query('/w:document/w:body')->item(0);

        // Simpan 7 paragraf kop surat, buang sisanya (kecuali sectPr).
        $kop = []; $hapus = [];
        foreach ($body->childNodes as $n) {
            if (!($n instanceof DOMElement)) continue;
            if ($n->localName === 'p' && count($kop) < 7) { $kop[] = $n; continue; }
            if ($n->localName !== 'sectPr') $hapus[] = $n;
        }
        foreach ($hapus as $n) $body->removeChild($n);

        self::logoKop($zip, $xp, $sk);

        $up = fn($t) => mb_strtoupper(trim((string)$t));
        self::setText($kop[1], trim((string)($sk['kabupaten'] ?? '')) !== '' ? 'PEMERINTAH ' . $up($sk['kab_jenis'] ?? 'Kabupaten') . ' ' . $up($sk['kabupaten']) : '', $xp);
        self::setText($kop[2], $up($sk['instansi'] ?? ''), $xp);
        self::setText($kop[3], $up($sk['nama'] ?? ''), $xp);
        $nss = array_filter([trim((string)($sk['nss'] ?? '')) ? 'NSS: ' . $sk['nss'] : '', trim((string)($sk['npsn'] ?? '')) ? 'NPSN: ' . $sk['npsn'] : '']);
        self::setText($kop[4], implode('. ', $nss), $xp);
        $alamat = array_filter([trim((string)($sk['alamat'] ?? '')) ? 'Alamat: ' . trim($sk['alamat']) : '', trim((string)($sk['kode_pos'] ?? '')) ? 'Kode Pos ' . $sk['kode_pos'] : '', trim((string)($sk['email'] ?? '')) ? 'Email: ' . $sk['email'] : '']);
        self::setText($kop[5], implode('. ', $alamat), $xp);

        // ---- isi naskah ----
        $sz = (int)($m['ukuran'] ?? 26); $sj = $sz + 4;
        $roman = (int)$m['semester'] === 2 ? 'II' : 'I';
        $judul = $m['jenis'] === 'UTS' ? "PENILAIAN TENGAH SEMESTER $roman" : "PENILAIAN AKHIR SEMESTER $roman";
        $tabsId = [1985, 2268, 5670, 5954, 7797, 7938];
        $x = self::para([''], $sz) . self::para([$judul], $sj, ['center' => 1, 'b' => 1, 'after' => 120]);
        $x .= self::para(["Mata Pelajaran", "\t", ': ' . $m['mapel']] + (mb_strlen($m['mapel']) <= 24 ? [3 => "\t", 4 => "\t", 5 => 'Hari / Tanggal ', 6 => "\t", 7 => ': ' . ($m['hari'] ?? '')] : []), $sz, ['tabs' => $tabsId]);
        $x .= mb_strlen($m['mapel']) <= 24
            ? self::para(['Nama', "\t", ': ………………………........', "\t", "\t", 'Waktu ', "\t", ': ' . $m['waktu'] . ' Menit'], $sz, ['tabs' => $tabsId])
            : self::para(['Nama', "\t", ': ………………………........', "\t", "\t", 'Hari / Tanggal ', "\t", ': ' . ($m['hari'] ?? '')], $sz, ['tabs' => $tabsId]);
        $x .= self::para(['Kelas/Semester', "\t", ': ' . $m['kelas_label'] . ' / ' . $roman, "\t", "\t", mb_strlen($m['mapel']) <= 24 ? 'Tahun Ajaran ' : 'Waktu ', "\t", ': ' . (mb_strlen($m['mapel']) <= 24 ? $m['tahun'] : $m['waktu'] . ' Menit')], $sz, ['tabs' => $tabsId]);
        if (mb_strlen($m['mapel']) > 24) $x .= self::para(['Tahun Ajaran', "\t", ': ' . $m['tahun']], $sz, ['tabs' => $tabsId]);
        $x .= self::para([''], $sz);

        $huruf = ['a', 'b', 'c', 'd', 'e'];
        $nOpsi = (int)($m['opsi'] ?? 4);
        $lastLetter = $huruf[$nOpsi - 1];
        $x .= self::para(["A. Berilah tanda silang (x) huruf a, b, " . ($nOpsi === 3 ? 'atau c' : 'c, atau d') . " pada jawaban yang paling benar !!"], $sz, ['b' => 1, 'i' => 1, 'after' => 80]);

        foreach (array_values($d['pg']) as $i => $q) {
            $no = ($i + 1) . '.';
            $x .= self::para([$no . ' ', "\t", trim($q['soal']) . (isset($q['tp']) && $q['tp'] !== '' ? ' (TP ' . $q['tp'] . ')' : '')], $sz, ['tabs' => [567], 'left' => 567, 'hang' => 567, 'keep' => 1]);
            $opsi = array_values($q['opsi']);
            $pendek = max(array_map('mb_strlen', $opsi)) <= ($nOpsi === 4 ? 16 : 22);
            if ($pendek) {
                $isi = [];
                foreach ($opsi as $k => $o) { $isi[] = "\t"; $isi[] = $huruf[$k] . '. ' . trim($o) . ' '; }
                $x .= self::para($isi, $sz, ['tabs' => $nOpsi === 4 ? [567, 2900, 5200, 7500] : [567, 3300, 6000], 'after' => 80]);
            } else {
                foreach ($opsi as $k => $o)
                    $x .= self::para(["\t", $huruf[$k] . '. ' . trim($o)], $sz, ['tabs' => [567, 960], 'left' => 960, 'hang' => 393, 'after' => $k === count($opsi) - 1 ? 80 : 0, 'keep' => 1]);
            }
        }

        if (!empty($d['uraian'])) {
            $x .= self::para([''], $sz);
            $x .= self::para(['B. Jawablah pertanyaan berikut dengan benar !!'], $sz, ['b' => 1, 'i' => 1, 'after' => 80]);
            foreach (array_values($d['uraian']) as $i => $q) {
                $x .= self::para([($i + 1) . '. ', "\t", trim($q['soal']) . (isset($q['tp']) && $q['tp'] !== '' ? ' (TP ' . $q['tp'] . ')' : '')], $sz, ['tabs' => [567], 'left' => 567, 'hang' => 567, 'keep' => 1]);
                $x .= self::para(["\t", '…………………………………………………………………………………………'], $sz, ['tabs' => [567], 'after' => 60]);
                $x .= self::para(["\t", '…………………………………………………………………………………………'], $sz, ['tabs' => [567], 'after' => 120]);
            }
        }

        if (!empty($d['kunci'])) {
            $x .= self::para(['KUNCI JAWABAN ' . $judul], $sj, ['center' => 1, 'b' => 1, 'after' => 120, 'pagebreak' => 1]);
            $x .= self::para(['Mata Pelajaran: ' . $m['mapel'] . ' — Kelas ' . $m['kelas_label']], $sz, ['center' => 1, 'after' => 160]);
            $x .= self::para(['A. Pilihan ganda'], $sz, ['b' => 1, 'after' => 60]);
            $baris = [];
            foreach (array_values($d['pg']) as $i => $q) $baris[] = ($i + 1) . '. ' . strtoupper($q['kunci'] ?? '-');
            foreach (array_chunk($baris, 5) as $c) {
                $isi = []; foreach ($c as $b) { $isi[] = "\t"; $isi[] = $b; }
                $x .= self::para($isi, $sz, ['tabs' => [0, 1700, 3400, 5100, 6800], 'after' => 60]);
            }
            if (!empty($d['uraian'])) {
                $x .= self::para(['B. Uraian / isian'], $sz, ['b' => 1, 'after' => 60, 'left' => 0]);
                foreach (array_values($d['uraian']) as $i => $q)
                    $x .= self::para([($i + 1) . '. ', "\t", trim($q['jawaban'] ?? '')], $sz, ['tabs' => [567], 'left' => 567, 'hang' => 567, 'after' => 60]);
            }
        }

        $frag = new DOMDocument();
        $frag->loadXML('<w:body xmlns:w="' . self::W . '">' . $x . '</w:body>');
        $sect = $xp->query('/w:document/w:body/w:sectPr')->item(0);
        foreach ($frag->documentElement->childNodes as $n) $body->insertBefore($dom->importNode($n, true), $sect);

        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();
        return $tmp;
    }
}
