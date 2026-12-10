<?php require __DIR__ . '/_tabs.php';
$base = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'siteniz.com') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
$cover = [];
foreach ($st['cover'] as $r) $cover[$r['league_code']][$r['season']] = $r['n'];
?>
<?php if (!$st['matches']): ?><div class="msg warn">İlk adım: <a class="acc" href="<?= url('admin_data') ?>"><b>Arşiv verisi</b></a> sekmesinden geçmiş maçları yükle. Tahminler bu veriyle hesaplanır.</div><?php endif; ?>
<?php if ($e = setting('last_error')): ?><div class="msg err sm">Son hata: <?= h($e) ?></div><?php endif; ?>
<div class="kpis">
  <div class="kpi"><span>Arşivdeki maç</span><b><?= number_format($st['matches'], 0, ',', '.') ?></b><small><?= $st['teams'] ?> takım</small></div>
  <div class="kpi"><span>Yaklaşan maç</span><b><?= $st['fixtures'] ?></b><small><?= $st['unmatched'] ? '<span class="bad">' . $st['unmatched'] . ' eşleşmeyen</span>' : 'hepsi eşleşti' ?></small></div>
  <div class="kpi"><span>API bugün</span><b><?= Api::used() ?> / <?= Api::limit() ?></b><small><?= h(Api::PLANS[Api::plan()][0]) ?> plan</small></div>
  <div class="kpi"><span>Son cron</span><b class="sm"><?= h(setting('cron_at', '—')) ?></b></div>
</div>

<form method="post" class="card pad form" style="padding-top:6px">
  <?= csrf_field() ?><input type="hidden" name="act" value="api">
  <label>API-Football anahtarı<input name="api_key" value="<?= h(setting('api_key', '')) ?>" autocomplete="off"></label>
  <div class="row2">
    <label>Plan<select name="api_plan"><?php foreach (Api::PLANS as $k => [$n, $l]): ?><option value="<?= $k ?>" <?= Api::plan() === $k ? 'selected' : '' ?>><?= $n ?> (günde <?= number_format($l, 0, ',', '.') ?>)</option><?php endforeach; ?></select></label>
    <label>Bağlantı<select name="api_mode"><option value="direct">api-sports.io</option><option value="rapidapi" <?= setting('api_mode') === 'rapidapi' ? 'selected' : '' ?>>RapidAPI</option></select></label>
    <label>Bahis şirketi no<input name="bookmaker" inputmode="numeric" value="<?= h(setting('bookmaker', 8)) ?>"></label>
  </div>
  <p class="hint">Plan seçimine göre site kendini ayarlar. Ücretsiz plan: maç ve oranlar günde 3 kez, canlı skor 15 dakikada bir (yalnızca maç saatlerinde). Günlük sınırın %95'i asla aşılmaz. Bahis şirketi 8 = Bet365.</p>
  <button class="btn primary block">Kaydet</button>
</form>

<div class="card pad">
  <div class="row2">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="sync"><button class="btn" style="width:100%" <?= Api::ready() ? '' : 'disabled' ?>>Şimdi güncelle</button></form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="model"><button class="btn" style="width:100%">Modeli yenile</button></form>
  </div>
</div>

<div class="card">
  <div class="ch"><h2>Zamanlanmış görev (cPanel → Cron Jobs)</h2></div>
  <div class="cb">
    <p class="sm mut" style="margin-top:0">Her 5 dakikada bir çalışsın (<code>*/5 * * * *</code>). Kota plana göre korunur, sık çalışması sorun değil.</p>
    <code>wget -q -O /dev/null "<?= h($base) ?>/cron.php?key=<?= h(setting('cron_key')) ?>"</code>
    <p class="sm mut">Haftada bir arşiv yenileme (<code>0 6 * * 1</code>):</p>
    <code>wget -q -O /dev/null "<?= h($base) ?>/cron.php?key=<?= h(setting('cron_key')) ?>&amp;do=archive"</code>
  </div>
</div>

<?php
$dk = STORAGE . '/deploy.key';
if (!is_file($dk) || strlen(trim((string)@file_get_contents($dk))) < 32) @file_put_contents($dk, bin2hex(random_bytes(24)));
$dkey = trim((string)@file_get_contents($dk));
$dlog = is_file(STORAGE . '/deploy.log') ? array_slice(file(STORAGE . '/deploy.log', FILE_IGNORE_NEW_LINES), -3) : [];
?>
<div class="card">
  <div class="ch"><h2>Otomatik yayın (GitHub)</h2></div>
  <div class="cb">
    <p class="sm mut" style="margin-top:0">GitHub → Settings → Secrets and variables → Actions bölümüne bu iki bilgiyi ekle. Sonra her güncelleme siteye kendiliğinden yüklenir.</p>
    <p class="sm" style="margin:8px 0 4px"><b>DEPLOY_URL</b></p>
    <code data-copy="<?= h($base) ?>/deploy.php"><?= h($base) ?>/deploy.php</code>
    <p class="sm" style="margin:8px 0 4px"><b>DEPLOY_KEY</b> <span class="xs faint">(kimseyle paylaşma)</span></p>
    <code data-copy="<?= h($dkey) ?>"><?= h($dkey) ?></code>
    <p class="xs faint">Kopyalamak için üstüne dokun.<?= $dlog ? ' Son yayınlar: ' . h(implode(' | ', $dlog)) : ' Henüz otomatik yayın gelmedi.' ?></p>
  </div>
</div>

<div class="card">
  <div class="ch"><h2>Arşiv kapsamı</h2></div>
  <div class="cb scroll"><table class="tbl"><thead><tr><th>Lig</th><?php foreach (season_list(5) as $se): ?><th class="r"><?= substr(season_label($se), 2) ?></th><?php endforeach; ?></tr></thead><tbody>
    <?php foreach (leagues(false) as $c => $l): if (!$l['active'] && empty($cover[$c])) continue; ?><tr><td><?= h($l['name']) ?></td><?php foreach (season_list(5) as $se): ?><td class="r <?= empty($cover[$c][$se]) ? 'faint' : '' ?>"><?= $cover[$c][$se] ?? '–' ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
