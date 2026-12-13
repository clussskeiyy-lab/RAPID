<?php
if (PHP_SAPI !== 'cli') exit;
chdir(__DIR__);
function gagal($message) {
    fwrite(STDERR, "RAPID: ".$message.PHP_EOL);
    exit(1);
}
function artisan($perintah) {
    passthru(escapeshellarg(PHP_BINARY).' artisan '.$perintah, $hasil);
    if ($hasil !== 0) gagal('Proses berhenti pada '.$perintah.'. Periksa pesan di atas.');
}
if (PHP_VERSION_ID < 80401) gagal('Gunakan PHP 8.4.1 atau lebih baru. PHP aktif '.PHP_VERSION.' di '.PHP_BINARY);
foreach (['pdo_sqlite','mbstring','openssl','dom','fileinfo','zip','xml','simplexml','ctype','tokenizer'] as $ext) {
    if (!extension_loaded($ext)) gagal('Aktifkan ekstensi '.$ext.' di '.php_ini_loaded_file());
}
if (!is_file('vendor/autoload.php')) gagal('Ekstrak seluruh isi ZIP, termasuk folder vendor.');
$pusat = 'database/database.sqlite';
$lama = (is_file($pusat) && filesize($pusat)>0) || glob('database/akun/akun-*.sqlite');
if ($lama && !is_file('.env')) gagal('Ada data lama. Salin .env asli terlebih dahulu.');
if (!is_file('.env') && !copy('.env.example','.env')) gagal('Tidak dapat menyiapkan .env.');
$env = file_get_contents('.env');
if (!preg_match('/^APP_KEY=(.*)$/m',$env,$match)) gagal('Baris APP_KEY= tidak ditemukan di .env.');
if (preg_match('/^DB_DATABASE=(.+)$/m',$env,$m) && trim($m[1]) !== '') {
    gagal('DB_DATABASE khusus terdeteksi. Gunakan prosedur manual di PETUNJUK.md agar database tidak tertukar.');
}
if (!$lama && !is_file($pusat) && !touch($pusat)) gagal('Folder database tidak dapat ditulis.');
if ($lama && (!is_file($pusat) || !filesize($pusat))) gagal('Pulihkan database pusat lama sebelum melanjutkan.');
artisan('config:clear');
if (trim($match[1], " \t\r\n\"'") === '') {
    if ($lama) gagal('Gunakan APP_KEY asli instalasi lama.');
    artisan('key:generate --force');
}
artisan('migrate --force');
artisan('view:clear');
artisan('route:clear');
if (($argv[1] ?? '') === 'demo') artisan('db:seed --class=DemoInaSeeder --force');
if (($argv[1] ?? '') !== 'pasang') {
    echo "Buka http://127.0.0.1:8000 di browser. Tekan Ctrl+C untuk berhenti.".PHP_EOL;
    $router = __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
    if (!is_file($router) || !chdir(__DIR__.'/public')) gagal('Folder public atau router Laravel tidak ditemukan.');
    passthru(escapeshellarg(PHP_BINARY).' -d upload_max_filesize=12M -d post_max_size=16M -S 127.0.0.1:8000 '.escapeshellarg($router), $status);
    exit($status);
}
