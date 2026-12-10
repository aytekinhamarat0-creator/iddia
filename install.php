<?php
declare(strict_types=1);
define('ROOT', __DIR__);
define('SRC', ROOT . '/src');
define('STORAGE', ROOT . '/storage');
date_default_timezone_set('Europe/Istanbul');
spl_autoload_register(fn($c) => is_file(SRC . "/$c.php") ? require SRC . "/$c.php" : null);
require SRC . '/helpers.php';

if (is_file(ROOT . '/config.php')) exit('<meta name="viewport" content="width=device-width"><p style="font:16px system-ui;padding:24px">Kurulum zaten yapılmış. <a href="index.php">Siteye git</a></p>');
foreach ([STORAGE, STORAGE . '/cache'] as $d) if (!is_dir($d)) @mkdir($d, 0775, true);

$checks = ['PHP 8.1+' => version_compare(PHP_VERSION, '8.1', '>='), 'PDO' => extension_loaded('pdo'), 'cURL' => extension_loaded('curl'),
           'mbstring' => extension_loaded('mbstring'), 'Yazma izni' => is_writable(ROOT) && is_writable(STORAGE)];
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = ($_POST['driver'] ?? '') === 'sqlite'
        ? ['driver' => 'sqlite', 'sqlite_path' => STORAGE . '/oranlab.sqlite']
        : ['driver' => 'mysql', 'host' => trim($_POST['host'] ?: 'localhost'), 'port' => 3306, 'name' => trim((string)$_POST['name']), 'user' => trim((string)$_POST['user']), 'pass' => (string)$_POST['pass']];
    try {
        $u = trim((string)($_POST['admin_user'] ?? '')); $pw = (string)($_POST['admin_pass'] ?? '');
        if (strlen($u) < 3 || strlen($pw) < 8) throw new RuntimeException('Yönetici adı en az 3, şifre en az 8 karakter olmalı.');
        DB::use(DB::connect($db));
        DB::migrate();
        Importer::seed();
        $set = ['site_name' => trim((string)($_POST['site_name'] ?: 'OranLab')), 'api_key' => trim((string)($_POST['api_key'] ?? '')), 'api_plan' => 'free', 'api_mode' => 'direct',
                'bookmaker' => '8', 'w_model' => '0.45', 'w_market' => '0.35', 'w_similar' => '0.20', 'min_ev' => '0.04', 'schema_version' => '1', 'cron_key' => bin2hex(random_bytes(12))];
        foreach ($set as $k => $v) setting_set($k, $v);
        if (!DB::one('SELECT id FROM users WHERE username=?', [$u])) DB::insert('users', ['username' => $u, 'pass_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'admin', 'active' => 1, 'created_at' => date('Y-m-d H:i:s')]);
        if (file_put_contents(ROOT . '/config.php', "<?php\nreturn " . var_export(['db' => $db, 'debug' => false], true) . ";\n") === false) throw new RuntimeException('config.php yazılamadı (klasör izni).');
        header('Location: index.php?p=login&installed=1');
        exit;
    } catch (Throwable $e) { $err = $e->getMessage(); }
}
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>OranLab kurulum</title>
<link rel="stylesheet" href="assets/app.css"></head><body class="auth-body">
<main class="auth"><div class="auth-brand"><?= logo(52) ?><b>OranLab kurulum</b><small>Bir kerelik ayar</small></div>
<div class="auth-card">
  <div class="chk"><?php foreach ($checks as $k => $ok): ?><span class="<?= $ok ? 'ok' : 'no' ?>"><?= $ok ? '✓' : '✗' ?> <?= h($k) ?></span><?php endforeach; ?></div>
  <?php if ($err): ?><div class="msg err"><?= h($err) ?></div><?php endif; ?>
  <form method="post" class="form">
    <label>Veritabanı<select name="driver" onchange="document.getElementById('my').hidden=this.value!=='mysql'"><option value="mysql">MySQL (önerilen)</option><option value="sqlite">SQLite (kurulumsuz)</option></select></label>
    <div id="my">
      <p class="hint">cPanel → MySQL Veritabanları: bir veritabanı ve kullanıcı oluştur, kullanıcıya tüm yetkileri ver.</p>
      <label>Sunucu<input name="host" value="localhost"></label>
      <label>Veritabanı adı<input name="name"></label>
      <label>Kullanıcı<input name="user"></label>
      <label>Şifre<input name="pass" type="password"></label>
    </div>
    <label>Site adı<input name="site_name" value="OranLab"></label>
    <label>Yönetici kullanıcı adı<input name="admin_user" value="admin" required minlength="3"></label>
    <label>Yönetici şifresi<input name="admin_pass" type="password" required minlength="8"></label>
    <label>API-Football anahtarı (sonra da girilebilir)<input name="api_key" autocomplete="off"></label>
    <button class="btn primary block">Kurulumu tamamla</button>
  </form>
</div></main></body></html>
