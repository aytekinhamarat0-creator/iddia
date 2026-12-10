<?php require __DIR__ . '/_tabs.php'; ?>
<?php if (!$un): ?><div class="card empty"><b>Eşleşmeyen takım yok</b><p>API'den gelen tüm takımlar arşivle eşleşti.</p></div>
<?php else: ?>
<form method="post" class="card pad form" style="padding-top:4px">
  <?= csrf_field() ?>
  <p class="hint">Bu takımlar arşivdeki adlarla otomatik eşleşmedi. Doğru takımı bir kere seçmen yeterli.</p>
  <?php foreach ($un as $u): ?>
    <label><?= h($u['n']) ?> <span class="faint">· <?= h(league_name($u['league_code'])) ?></span>
      <select name="map[<?= h($u['n']) ?>]"><option value="">— seç —</option><?php foreach (DB::all('SELECT id, name FROM teams WHERE league_code=? ORDER BY name', [$u['league_code']]) as $t): ?><option value="<?= $t['id'] ?>"><?= h($t['name']) ?></option><?php endforeach; ?></select></label>
  <?php endforeach; ?>
  <button class="btn primary block">Kaydet</button>
</form>
<?php endif; ?>
