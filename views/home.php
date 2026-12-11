<?php require __DIR__ . '/_live_signals.php'; ?>
<details class="help"><summary>Sinyaller nasıl okunur?</summary>
  <div class="help-g">
    <div><b><i style="background:#22c55e"></i>Olasılık</b><p>Büyük yüzde: benzer oranlı geçmiş maçlar, bahis piyasası ve takım gücüne göre bu tahminin tutma ihtimali.</p></div>
    <div><b><i style="background:#94a3b8"></i>En az %</b><p>Örnek az olduğunda bile güvenilebilecek alt sınır. Liste bu değere göre sıralanır.</p></div>
    <div><b><i style="background:#f59e0b"></i>Değer</b><p>Olasılığımız orana göre yüksekse çıkar: uzun vadede kazandırma potansiyeli olan sinyal.</p></div>
    <div><b><i style="background:#0284c7"></i>Uyumlu</b><p>Üç yöntem aynı şeyi söylüyor. Satıra dokununca maçın oran tablosu açılır.</p></div>
  </div>
</details>
<nav class="dsel">
  <a href="<?= h(url('home')) ?>" class="<?= $gd === 'soon' ? 'on' : '' ?>"><?= Signals::SOON_H ?> saat içinde<?php if ($sigN['soon'] !== null): ?><b><?= $sigN['soon'] ?></b><?php endif; ?></a>
  <?php foreach ($days as $x): ?><a href="<?= h(url('home', ['d' => $x])) ?>" class="<?= $gd === $x ? 'on' : '' ?>"><?= h(rel_day($x)) ?><?php if ($sigN[$x] !== null): ?><b><?= $sigN[$x] ?></b><?php endif; ?></a><?php endforeach; ?>
</nav>
<?php require __DIR__ . '/_signals.php'; ?>
<?php
// Günün kuponu: farklı maçlardan, oranı en az 1,20 ve olasılığı %85+ olan en güvenilir 3 seçenek
$cand = array_filter($sig['list'] ?? [], fn($x) => ($x['odd'] ?? 0) >= 1.20 && $x['p'] >= 0.85 && Market::scoreOnly($x['m']) && $x['kickoff'] > date('Y-m-d H:i:s'));
usort($cand, fn($a, $b) => ($b['lb'] ?? $b['p']) <=> ($a['lb'] ?? $a['p']));
$cp = []; foreach ($cand as $x) { if (isset($cp[$x['fid']])) continue; $cp[$x['fid']] = $x; if (count($cp) === 3) break; }
$drops = ($gd === 'soon' || $gd <= date('Y-m-d', strtotime('+1 day'))) ? Extras::drops() : [];
?>
<?php if (count($cp) >= 2): $P = array_product(array_column($cp, 'p')); $O = array_product(array_column($cp, 'odd')); ?>
<section class="card cpn">
  <div class="ch"><h2><?= $gd === 'soon' ? 'Yaklaşan kupon' : 'Günün kuponu' ?></h2><span class="mut"><?= count($cp) ?> maç</span></div>
  <div class="cb">
    <?php foreach ($cp as $x): ?><div class="cpn-r" onclick="location.href='<?= h(url('odds', ['id' => $x['fid']])) ?>'"><span><b><?= h($x['home']) ?> – <?= h($x['away']) ?></b><small><?= substr($x['kickoff'], 11, 5) ?> · <?= h(mb_strimwidth($x['league'], 0, 30, '…')) ?></small></span><em><?= h($x['m']) ?></em><i><?= pct($x['p']) ?></i><b><?= odd($x['odd']) ?></b></div><?php endforeach; ?>
    <div class="cpn-t"><span>Birlikte tutma olasılığı <b><?= pct($P) ?></b></span><span>Toplam oran <b><?= number_format($O, 2, ',', '') ?></b></span><span class="<?= $P * $O >= 1 ? 'ok' : 'mut' ?>">Beklenen <?= ($P * $O >= 1 ? '+' : '') . number_format(($P * $O - 1) * 100, 0) ?>%</span></div>
  </div>
</section>
<?php endif; ?>
<?php if ($drops): ?>
<section class="card">
  <div class="ch"><h2>Oran düşüşleri</h2><span class="mut">açılışa göre %8+</span></div>
  <div class="cb">
    <p class="hint" style="margin-top:0">Oranın sert düşmesi o tarafa para girdiğini gösterir.</p>
    <?php foreach (array_slice($drops, 0, 15) as $x): ?><div class="cpn-r" onclick="location.href='<?= h(url('odds', ['id' => $x['fid']])) ?>'"><span><b><?= h($x['home']) ?> – <?= h($x['away']) ?></b><small><?= h(rel_day(substr($x['kickoff'], 0, 10))) ?> <?= substr($x['kickoff'], 11, 5) ?> · <?= h(mb_strimwidth($x['league'], 0, 28, '…')) ?></small></span><em><?= h($x['m']) ?></em><i class="mut"><?= odd($x['o']) ?> →</i><b class="dnv"><?= odd($x['c']) ?> ▼<?= number_format(-$x['d'] * 100, 0) ?>%</b></div><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
