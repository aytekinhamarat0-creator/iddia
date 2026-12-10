<?php
$groups = [];
foreach ($rows as $r) $groups[$r['f']['league_code']][] = $r;
$pri = array_flip(array_keys(leagues()));
uksort($groups, fn($a, $b) => [$pri[$a] ?? 999, league_name($a, $groups[$a][0]['f'])] <=> [$pri[$b] ?? 999, league_name($b, $groups[$b][0]['f'])]);
$liveN = (int)DB::val("SELECT COUNT(*) FROM fixtures WHERE status IN ('1H','HT','2H','ET','BT','P','LIVE','INT')");
?>
<div class="ph"><h1>Maçlar</h1><p>Bir maça dokun, uzman analizini aç.</p></div>
<nav class="chips">
  <a class="chip lvc <?= $day === 'live' ? 'on' : '' ?>" href="<?= url('matches', ['d' => 'live']) ?>">● Canlı <?= $liveN ?></a>
  <?php for ($i = -1; $i < Sync::DAYS; $i++): $d = date('Y-m-d', strtotime("$i day")); ?>
    <a class="chip <?= $d === $day ? 'on' : '' ?>" href="<?= url('matches', ['d' => $d]) ?>"><?= h(rel_day($d)) ?></a>
  <?php endfor; ?>
</nav>
<label class="search"><?= icon('search') ?><input id="q" type="search" placeholder="Takım veya lig ara" aria-label="Takım veya lig ara" oninput="filterRows(this.value)"></label>

<?php if (!$rows): ?>
  <div class="card empty"><b><?= $day === 'live' ? 'Şu an oynanan maç yok' : 'Bu gün için maç yok' ?></b><p><?= Api::ready() ? 'Seçili liglerde maç bulunamadı.' : 'Maç verisi için API bağlantısı gerekli.' ?></p></div>
<?php endif; ?>

<?php foreach ($groups as $lg => $list): ?>
<div class="card lg" data-group>
  <div class="lg-h"><?= h(league_name($lg, $list[0]['f'])) ?><span><?= count($list) ?> maç</span></div>
  <?php foreach ($list as $r): $f = $r['f']; $a = $r['a']; $b = $a['best'] ?? null; ?>
  <a class="mr" href="<?= $a ? url('match', ['id' => $f['api_id']]) : url('sheet', ['id' => $f['api_id']]) ?>" data-q="<?= h(mb_strtolower($f['home_name'] . ' ' . $f['away_name'] . ' ' . league_name($lg, $f))) ?>">
    <div class="mr-t"><?php if (is_live($f)): ?><span class="live"><?= $f['status'] === 'HT' ? 'İY' : (int)$f['minute'] . "'" ?></span><?php elseif (is_done($f)): ?><span class="faint">MS</span><?php else: ?><?= substr($f['kickoff'], 11, 5) ?><?php endif; ?></div>
    <div class="mr-n">
      <div><span><?= h($f['home_name']) ?></span><?php if ($f['gh'] !== null): ?><b><?= (int)$f['gh'] ?></b><?php endif; ?></div>
      <div><span><?= h($f['away_name']) ?></span><?php if ($f['ga'] !== null): ?><b><?= (int)$f['ga'] ?></b><?php endif; ?></div>
    </div>
    <div class="mr-s">
      <?php if ($b): ?><span class="badge <?= tone($b['p']) === 'hi' ? 'ok' : 'acc' ?>"><?= h(Engine::label($b['k'])) ?> <?= pct($b['p']) ?></span><?php endif; ?>
      <span class="mr-o"><?= $f['o1'] ? odd($f['o1']) . ' · ' . odd($f['ox']) . ' · ' . odd($f['o2']) : 'oran yok' ?></span>
      <?php if ($a && $a['value']): ?><span class="badge warn">Değer +<?= pct($a['value']['ev']) ?></span><?php endif; ?>
    </div>
  </a>
  <?php endforeach; ?>
</div>
<?php endforeach; ?>
<p id="none" class="empty" hidden>Aramana uyan maç yok.</p>
