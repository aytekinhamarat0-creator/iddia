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
<div class="card pad form imp" data-src="of" data-t="<?= h(csrf()) ?>">
  <h2 style="font-size:16px">openfootball <span class="src-of">ücretsiz · anahtarsız</span></h2>
  <p class="hint">github.com/openfootball/football.json — fikstür ve sonuçlar (oran yok). Oynanmış maçlar arşive eklenir, arşivde eksik kalan skorlar tamamlanır; önümüzdeki <?= OpenFootball::AHEAD_DAYS ?> günün maçları listeye düşer, oranlarını tabloda elle girersin. API'den gerçek fikstür gelince kopya otomatik silinir.</p>
  <form method="post" action="<?= url('admin_data') ?>" class="row2" style="align-items:center;margin-bottom:10px"><?= csrf_field() ?><input type="hidden" name="act" value="of_toggle">
    <span class="xs">Otomatik güncelleme (lig başına 12 saatte bir): <b><?= setting('of_on', '1') === '1' ? 'Açık' : 'Kapalı' ?></b></span><button class="btn sm"><?= setting('of_on', '1') === '1' ? 'Kapat' : 'Aç' ?></button></form>
  <label>Ligler</label>
  <div class="cbx"><?php foreach (leagues(false) as $c => $l): if (!OpenFootball::supported($c)) continue; ?><label><input type="checkbox" name="lg" value="<?= h($c) ?>" <?= $l['active'] ? 'checked' : '' ?>><?= h($l['name']) ?><?php if ($e = setting("of_err_$c")): ?> <span class="xs faint" title="<?= h($e) ?>">⚠</span><?php endif; ?></label><?php endforeach; ?></div>
  <label>Sezonlar</label>
  <div class="cbx"><?php foreach (season_list(5) as $i => $se): ?><label><input type="checkbox" name="se" value="<?= $se ?>" <?= $i === 0 ? 'checked' : '' ?>><?= season_label($se) ?></label><?php endforeach; ?></div>
  <button type="button" class="btn primary block run">openfootball'dan çek</button>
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
