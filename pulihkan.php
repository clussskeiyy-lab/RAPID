<?php
// Pemulihan offline, hanya pemilik akses filesystem. Tidak dijalankan melalui web.
if(PHP_SAPI!=='cli')exit(1);chdir(__DIR__);
function gagal($s){fwrite(STDERR,$s.PHP_EOL);exit(1);}
if(!extension_loaded('pdo_sqlite')||!extension_loaded('zip'))gagal('Aktifkan pdo_sqlite dan zip.');
if(!isset($argv[1])||!is_file($argv[1]))gagal('Penggunaan: php pulihkan.php "lokasi-cadangan.zip"');
$zip=new ZipArchive;if($zip->open($argv[1])!==true)gagal('ZIP tidak dapat dibuka.');
$tmp=__DIR__.'/storage/app/private/pulihkan-'.bin2hex(random_bytes(6));mkdir($tmp,0700,true);mkdir($tmp.'/akun',0700);
$files=[];
try{
 for($i=0;$i<$zip->numFiles;$i++){$n=$zip->getNameIndex($i);if(!preg_match('#^database/(database\.sqlite|akun/akun-[0-9]+(?:-[a-f0-9]+)?\.sqlite)$#D',$n))throw new RuntimeException('Isi ZIP bukan format cadangan RAPID.');$rel=substr($n,9);if(isset($files[$rel]))throw new RuntimeException('Nama file ganda.');$stream=$zip->getStream($n);if(!$stream)throw new RuntimeException('Berkas tidak dapat dibaca.');$out=fopen($tmp.'/'.$rel,'wb');stream_copy_to_stream($stream,$out);fclose($stream);fclose($out);$p=new PDO('sqlite:'.$tmp.'/'.$rel);if($p->query('PRAGMA integrity_check')->fetchColumn()!=='ok')throw new RuntimeException('Database rusak: '.$rel);$table=$rel==='database.sqlite'?'akun':'siswa';if(!$p->query("SELECT count(*) FROM sqlite_master WHERE type='table' AND name='$table'")->fetchColumn())throw new RuntimeException('Skema tidak cocok.');$p=null;$files[$rel]=true;}
 if(!isset($files['database.sqlite']))throw new RuntimeException('Database pusat tidak ada.');
 $p=new PDO('sqlite:'.$tmp.'/database.sqlite');foreach($p->query('SELECT id FROM akun') as $a){$id=(int)$a['id'];$has=$p->query("SELECT count(*) FROM sqlite_master WHERE name='periode_akun'")->fetchColumn();$kode=$has?$p->query("SELECT kode FROM periode_akun WHERE akun_id=$id AND aktif=1")->fetchColumn():null;$f='akun/akun-'.$id.($kode?'-'.$kode:'').'.sqlite';if(!isset($files[$f]))throw new RuntimeException('Database akun tidak lengkap.');}if($has??false)foreach($p->query('SELECT akun_id,kode FROM periode_akun') as $a){$f='akun/akun-'.$a['akun_id'].($a['kode']?'-'.$a['kode']:'').'.sqlite';if(!isset($files[$f]))throw new RuntimeException('Arsip periode tidak lengkap.');}$p=null;
}catch(Throwable $e){gagal($e->getMessage().' Data aktif tidak diubah.');}finally{$zip->close();}
echo "Pastikan server RAPID berhenti. Ketik PULIHKAN untuk mengganti database pada folder ini: ";if(trim(fgets(STDIN))!=='PULIHKAN')gagal('Dibatalkan.');
$old=$tmp.'/sebelum';mkdir($old,0700);mkdir($old.'/akun',0700);$moved=[];$new=[];
try{foreach(array_merge(['database/database.sqlite'],glob('database/akun/akun-*.sqlite')?:[]) as $f){if(!is_file($f))continue;$rel=substr($f,9);if(!rename($f,$old.'/'.$rel))throw new RuntimeException('Tidak dapat mencadangkan data aktif.');$moved[]=$rel;}foreach(array_keys($files) as $rel){if(!rename($tmp.'/'.$rel,'database/'.$rel))throw new RuntimeException('Tidak dapat memulihkan data.');$new[]=$rel;}}catch(Throwable $e){foreach($new as $rel)@rename('database/'.$rel,$tmp.'/'.$rel);foreach($moved as $rel)@rename($old.'/'.$rel,'database/'.$rel);gagal('Pemulihan gagal. Periksa salinan: '.$old);}
echo "Pemulihan selesai. Database sebelumnya: $old\nJalankan MULAI.bat untuk migrasi skema.\n";
