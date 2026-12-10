<?php require __DIR__ . '/_tabs.php'; ?>
<div class="card pad form imp" data-src="fd" data-t="<?= h(csrf()) ?>">
  <h2 style="font-size:16px">Geçmiş maçları yükle</h2>
  <p class="hint">Sonuçlar, oranlar, şut, korner ve kart verileri football-data.co.uk ücretsiz arşivinden çekilir. Her lig-sezon ayrı yüklenir; sayfayı kapatma.</p>
  <label>Ligler</label>
  <div class="cbx"><?php foreach (leagues(false) as $c => $l): ?><label><input type="checkbox" name="lg" value="<?= h($c) ?>" <?= $l['active'] ? 'checked' : '' ?>><?= h($l['name']) ?></label><?php endforeach; ?></div>
  <label>Sezonlar</label>
  <div class="cbx"><?php foreach (season_list(5) as $se): ?><label><input type="checkbox" name="se" value="<?= $se ?>" checked><?= season_label($se) ?></label><?php endforeach; ?></div>
  <button type="button" class="btn primary block run">İndir ve yükle</button>
  <div class="bar ok" style="margin-top:12px"><i class="pb" style="width:0"></i></div>
  <div class="log" hidden></div>
</div>

<details class="card pad">
  <summary><b>Sunucu dışarı bağlanamıyorsa: CSV'yi elle yükle</b></summary>
  <form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <div class="row2">
      <label>Lig<select name="league"><?php foreach (leagues(false) as $c => $l): ?><option value="<?= h($c) ?>"><?= h($l['name']) ?> (<?= h($c) ?>)</option><?php endforeach; ?></select></label>
      <label>Sezon<select name="season"><?php foreach (season_list(10) as $se): ?><option value="<?= $se ?>"><?= season_label($se) ?></option><?php endforeach; ?></select></label>
    </div>
    <label>CSV dosyası<input type="file" name="csv" accept=".csv" required></label>
    <button class="btn primary block">Yükle</button>
  </form>
</details>
<?php if ($li = setting('last_import')): ?><p class="xs faint">Son yükleme: <?= h($li) ?></p><?php endif; ?>
