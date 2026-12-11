<?php
$title = 'Günün en güvenilirleri';
$top = []; foreach ($best ?? [] as $mt) foreach ($mt['picks'] as $x) $top[] = $x + ['mt' => $mt];
usort($top, fn($a, $b) => $b['sc'] <=> $a['sc']); $top = array_slice($top, 0, 3);
$tot = 1; foreach ($top as $x) $tot *= $x['odd'];
$tone = fn($s) => $s >= 88 ? 'a' : ($s >= 82 ? 'b' : ($s >= 76 ? 'c' : 'd'));
?>
<div class="bs-hero">
  <div><span class="bs-k">Harmanlanmış analiz</span><h2>Günün en güvenilirleri</h2>
  <p>Benzer geçmiş maçlar, piyasa oranı ve takım modeli birlikte değerlendirilir. En az <?= odd($mo) ?> oranlı, kaynakların çelişmediği seçenekler.</p></div>
</div>
<nav class="dsel">
  <?php foreach ($days as $x): ?><a href="<?= h(url('best', ['d' => $x, 'o' => number_format($mo, 2, '.', '')])) ?>" class="<?= $bd === $x ? 'on' : '' ?>"><?= h(rel_day($x)) ?></a><?php endforeach; ?>
</nav>
<nav class="dsel bs-od"><span>En az oran</span>
  <?php foreach (['1.30', '1.40', '1.50', '1.70'] as $o): ?><a href="<?= h(url('best', ['d' => $bd, 'o' => $o])) ?>" class="<?= abs($mo - (float)$o) < .001 ? 'on' : '' ?>"><?= str_replace('.', ',', $o) ?>+</a><?php endforeach; ?>
</nav>

<?php if ($best === null): ?>
  <p class="sig-none">Bu günün analizi hazırlanıyor, birkaç dakika sonra yenile.</p>
<?php elseif (!$best): ?>
  <p class="sig-none">Bu oran sınırında güvenilir seçenek yok. Oran sınırını düşürmeyi dene.</p>
<?php else: ?>
  <?php if (count($top) >= 2): ?>
  <section class="bs-top">
    <div class="bs-th"><b>Günün en sağlam <?= count($top) ?>'ü</b><span>Toplam oran <em><?= odd($tot) ?></em></span></div>
    <?php foreach ($top as $i => $x): ?>
    <a class="bs-tr" href="<?= h(url('odds', ['id' => $x['fid']])) ?>"><i><?= $i + 1 ?></i><span><b><?= h($x['home']) ?> – <?= h($x['away']) ?></b><small><?= substr($x['kickoff'], 11, 5) ?> · <?= h($x['m']) ?> · %<?= round($x['p'] * 100) ?></small></span><em><?= odd($x['odd']) ?></em></a>
    <?php endforeach; ?>
    <small class="bs-note">Birleşik ihtimal kabaca %<?= round(array_product(array_column($top, 'p')) * 100) ?>. Kombine her zaman tekli seçenekten risklidir.</small>
  </section>
  <?php endif; ?>

  <div class="bs-cnt"><?= count($best) ?> maç · <?= $bestAt ? substr($bestAt, 11, 5) . ' itibarıyla' : '' ?> · <a href="<?= url('signal_stats') ?>">karne</a></div>
  <div class="bs-l">
  <?php foreach ($best as $mt): ?>
    <article class="bs-c">
      <a class="bs-h" href="<?= h(url('odds', ['id' => $mt['fid']])) ?>">
        <span class="bs-sc t<?= $tone($mt['sc']) ?>"><b><?= (int)round($mt['sc']) ?></b><small>güven</small></span>
        <span class="bs-mt"><b><?= h($mt['home']) ?> – <?= h($mt['away']) ?></b><small><?= substr($mt['kickoff'], 11, 5) ?> · <?= h(mb_strimwidth($mt['league'], 0, 34, '…')) ?></small></span>
        <?= icon('chev') ?>
      </a>
      <div class="bs-ps">
      <?php foreach ($mt['picks'] as $x): ?>
        <div class="bs-p">
          <span class="bs-m"><b><?= h($x['m']) ?></b><small><?= $x['hit'] ?>/<?= $x['n'] ?> benzer maçta tuttu<?= ($x['agree'] ?? null) === 1 ? ' · kaynaklar uyumlu' : '' ?><?= !empty($x['inj']) ? ' · <span class="inj">' . h($x['inj']) . '</span>' : '' ?></small></span>
          <span class="bs-pr"><b>%<?= round($x['p'] * 100) ?></b><i style="--w:<?= round($x['p'] * 100) ?>%"></i></span>
          <span class="bs-o"><b><?= odd($x['odd']) ?></b><?php if (($x['ev'] ?? 0) > 0.03): ?><small>değer</small><?php endif; ?></span>
        </div>
      <?php endforeach; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
