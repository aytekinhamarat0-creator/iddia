<?php require __DIR__ . '/_tabs.php'; ?>
<form method="post" class="card pad form" style="padding-top:4px">
  <?= csrf_field() ?>
  <label>Site adı<input name="site_name" value="<?= h(setting('site_name', 'OranLab')) ?>"></label>
  <label>Takip edilen ligler</label>
  <div class="cbx"><?php foreach (leagues(false) as $c => $l): ?><label><input type="checkbox" name="active[<?= h($c) ?>]" value="1" <?= $l['active'] ? 'checked' : '' ?>><?= h($l['name']) ?></label><?php endforeach; ?></div>
  <label>Tahmin ağırlıkları</label>
  <div class="row2">
    <label>Gol modeli<input name="w_model" inputmode="decimal" value="<?= h(setting('w_model', .45)) ?>"></label>
    <label>Bahis oranları<input name="w_market" inputmode="decimal" value="<?= h(setting('w_market', .35)) ?>"></label>
    <label>Benzer oranlar<input name="w_similar" inputmode="decimal" value="<?= h(setting('w_similar', .2)) ?>"></label>
    <label>Değerli oran eşiği<input name="min_ev" inputmode="decimal" value="<?= h(setting('min_ev', .04)) ?>"></label>
  </div>
  <p class="hint">Ağırlıklar otomatik ölçeklenir. Değerli oran eşiği 0,04 = beklenen getiri en az %4.</p>
  <button class="btn primary block">Kaydet</button>
</form>
