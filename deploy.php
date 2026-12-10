<?php
/**
 * Otomatik yayın alıcısı. GitHub Actions her güncellemede paketi buraya POST eder.
 * Anahtar storage/deploy.key dosyasında durur (Yönetim sayfası oluşturur), hiçbir zaman yayınla gelmez.
 * Bilerek bağımsız yazıldı: sitenin geri kalanı bozuk olsa bile düzeltme yüklenebilsin.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
$out = function (int $code, array $d) { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };
$root = __DIR__;
$keyFile = $root . '/storage/deploy.key';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $out(405, ['ok' => false, 'msg' => 'POST gerekli']);
if (!is_file($keyFile) || strlen($key = trim((string)file_get_contents($keyFile))) < 32) $out(403, ['ok' => false, 'msg' => 'Yayın anahtarı yok. Yönetim sayfasını bir kez aç.']);
if (!hash_equals($key, (string)($_POST['key'] ?? ''))) { usleep(500000); $out(403, ['ok' => false, 'msg' => 'Anahtar yanlış']); }
if (!class_exists('ZipArchive')) $out(500, ['ok' => false, 'msg' => 'Sunucuda PHP zip eklentisi yok']);
$f = $_FILES['pkg'] ?? null;
if (!$f || $f['error'] !== UPLOAD_ERR_OK) $out(400, ['ok' => false, 'msg' => 'Paket gelmedi (hata ' . ($f['error'] ?? '-') . ')']);
$z = new ZipArchive();
if ($z->open($f['tmp_name']) !== true) $out(400, ['ok' => false, 'msg' => 'Paket açılamadı']);
// Önce doğrula: yol kaçışı yok, korunan dosyalar yok
$skip = fn(string $n) => $n === 'config.php' || str_starts_with($n, 'storage/') && !in_array($n, ['storage/.htaccess', 'storage/cache/.keep'], true)
    || str_starts_with($n, '.git/') || str_starts_with($n, '.github/');
$files = [];
for ($i = 0; $i < $z->numFiles; $i++) {
    $n = str_replace('\\', '/', (string)$z->getNameIndex($i));
    if ($n === '' || str_ends_with($n, '/')) continue;
    if (str_contains($n, '..') || $n[0] === '/' || preg_match('/^[a-z]:/i', $n)) $out(400, ['ok' => false, 'msg' => "Geçersiz yol: $n"]);
    if ($skip($n)) continue;
    $files[$i] = $n;
}
if (!isset(array_flip($files)['index.php'])) $out(400, ['ok' => false, 'msg' => 'Paket eksik (index.php yok)']);
$n = 0;
foreach ($files as $i => $name) {
    $data = $z->getFromIndex($i);
    if ($data === false) $out(500, ['ok' => false, 'msg' => "Okunamadı: $name", 'written' => $n]);
    $dst = $root . '/' . $name; $dir = dirname($dst);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) $out(500, ['ok' => false, 'msg' => "Klasör açılamadı: $name", 'written' => $n]);
    $tmp = $dst . '.tmp' . getmypid();
    if (@file_put_contents($tmp, $data) === false || !@rename($tmp, $dst)) { @unlink($tmp); $out(500, ['ok' => false, 'msg' => "Yazılamadı: $name", 'written' => $n]); }
    $n++;
}
$z->close();
if (function_exists('opcache_reset')) @opcache_reset();
@file_put_contents($root . '/storage/deploy.log', date('Y-m-d H:i:s') . " · $n dosya · " . substr((string)($_POST['rev'] ?? ''), 0, 12) . "\n", FILE_APPEND);
$out(200, ['ok' => true, 'msg' => "$n dosya güncellendi"]);
