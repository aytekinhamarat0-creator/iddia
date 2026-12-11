<?php
/* Canlı sinyaller bloğu — Sinyaller sayfasında ve 30 sn'lik yenilemede kullanılır */
$ls = $live['list'] ?? [];
$fresh = $live['at'] && strtotime($live['at']) > time() - 600;
?>
<section class="sig lsig" id="lsig">
  <div class="sig-h">
    <div class="sig-t"><span class="sig-k lv"><i></i>Canlı sinyal</span>
      <b><span id="lsT"><?= $fresh && $ls ? count($ls) . ' anlık sinyal' : ($fresh ? 'Şu an güçlü canlı sinyal yok' : 'Canlı maç bekleniyor') ?></span></b>
      <small>Model (dakika, skor, kart, baskı) + arşiv + canlı piyasa · en az <?= odd(LiveSignals::MIN_ODD) ?> oran<?= $fresh ? ' · ' . (int)$live['n'] . ' canlı maç · ' . substr($live['at'], 11, 5) : '' ?></small></div>
  </div>
  <?php if ($fresh && $ls): ?>
  <details class="sgf-d"><summary><span class="sgf-btn"><?= icon('menu') ?>Filtrele</span><span class="sgf-sum" id="lsgfSum"></span></summary>
  <div class="sgf" id="lsgf">
    <div class="sgf-r"><b>Olasılık</b><div class="sgf-c" data-k="p"><?php foreach ([70, 75, 80, 85, 90] as $v): ?><button type="button" data-v="<?= $v / 100 ?>">%<?= $v ?>+</button><?php endforeach; ?></div></div>
    <div class="sgf-r"><b>En az oran</b><div class="sgf-c" data-k="o"><button type="button" data-v="0">Hepsi</button><?php foreach (['1.50', '1.70', '2.00'] as $v): ?><button type="button" data-v="<?= $v ?>"><?= str_replace('.', ',', $v) ?></button><?php endforeach; ?></div></div>
  </div>
  </details>
  <div class="sig-l">
    <?php foreach (array_slice($ls, 0, 120) as $x): ?>
    <div class="sig-r ls-r" onclick="location.href='<?= h(url('odds', ['id' => $x['fid']])) ?>'" data-p="<?= $x['p'] ?>" data-o="<?= $x['odd'] ?: 0 ?>" data-fid="<?= $x['fid'] ?>">
      <span class="sig-p <?= $x['p'] >= .95 ? 't95' : ($x['p'] >= .9 ? 't90' : ($x['p'] >= .85 ? 't85' : ($x['p'] >= .8 ? 't80' : 't70'))) ?>"><b><?= pct($x['p']) ?></b><small><?= !empty($x['n']) ? 'arşiv ' . $x['n'] : (str_contains($x['src'], 'piyasa') ? 'model+piyasa' : 'model') ?></small></span>
      <span class="sig-m"><em><?= h($x['m']) ?></em><b><?= h($x['home']) ?> <span class="ls-sc"><?= $x['gh'] ?>-<?= $x['ga'] ?></span> <?= h($x['away']) ?></b>
        <small><span class="ls-min"><?= h($x['min']) ?></span><?= $x['red'] ? ' · <span class="rc">' . (int)$x['red'] . '</span>' : '' ?> · <?= h(mb_strimwidth($x['league'], 0, 30, '…')) ?></small></span>
      <span class="sig-o"><?php if ($x['odd']): ?><b><?= odd($x['odd']) ?></b><?php if (!empty($x['odd0']) && abs($x['odd0'] - $x['odd']) >= 0.01): ?><small class="<?= $x['odd'] < $x['odd0'] ? 'dn' : 'up' ?>"><?= odd($x['odd0']) ?>'den <?= $x['odd'] < $x['odd0'] ? '▼' : '▲' ?></small><?php elseif (!empty($x['oat'])): ?><small>canlı</small><?php endif; ?><?php else: ?><i>–</i><?php endif; ?></span><span></span>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="sig-none" id="lsN" hidden>Bu filtrelere uyan canlı sinyal yok.</p>
  <?php endif; ?>
</section>
