<?php
/**
 * Zamanlanmış görev (cPanel → Cron Jobs), her 5 dakikada bir:
 *   wget -q -O /dev/null "https://SITEN/cron.php?key=ANAHTAR"
 * Haftalık arşiv yenileme:
 *   wget -q -O /dev/null "https://SITEN/cron.php?key=ANAHTAR&do=archive"
 * API istekleri seçili plana göre otomatik sınırlanır; sık çalışması kota harcamaz.
 */
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
set_time_limit(600);
header('Content-Type: text/plain; charset=utf-8');
$args = PHP_SAPI === 'cli' ? ['key' => setting('cron_key'), 'do' => $argv[1] ?? 'tick'] : $_GET;
if (!hash_equals((string)setting('cron_key', ''), (string)($args['key'] ?? ''))) { http_response_code(403); exit('yetkisiz'); }
setting_set('cron_at', date('Y-m-d H:i:s'));
if (($args['do'] ?? 'tick') === 'archive') {
    foreach (leagues() as $c => $_) {
        try { [$n, $u] = Importer::import(Importer::fetch(Importer::url($c, season_code())), $c, season_code()); echo "$c: $n yeni, $u güncel\n"; }
        catch (Throwable $e) { echo "$c: hata ", $e->getMessage(), "\n"; }
    }
} else {
    echo implode("\n", Sync::tick()), "\n";
}
