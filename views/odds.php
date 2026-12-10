<div class="ph"><h1>Oran arama</h1><p>Bir maçın oranlarını gir; geçmişte aynı oranlarla oynanan maçlar nasıl bitmiş gör.</p></div>
<form class="card pad form" method="get" style="padding-top:4px">
  <input type="hidden" name="p" value="odds">
  <div class="row2">
    <label>MS 1<input name="o1" inputmode="decimal" placeholder="2.05" value="<?= $q['o1'] ? h($q['o1']) : '' ?>" required></label>
    <label>MS X<input name="ox" inputmode="decimal" placeholder="3.40" value="<?= $q['ox'] ? h($q['ox']) : '' ?>"></label>
    <label>MS 2<input name="o2" inputmode="decimal" placeholder="3.50" value="<?= $q['o2'] ? h($q['o2']) : '' ?>" required></label>
  </div>
  <button class="btn primary block">Ara</button>
</form>
<?php if ($res !== null): ?>
  <?php if (!$res['n']): ?><div class="card empty"><b>Benzer maç bulunamadı</b><p>Arşivi yüklediğinden emin ol veya farklı oran dene.</p></div><?php else: ?>
  <div class="kpis">
    <div class="kpi"><span>Benzer maç</span><b><?= $res['n'] ?></b><small>±%<?= round($res['tol'] * 100) ?> oran farkı</small></div>
    <div class="kpi"><span>Ev / X / Dep</span><b><?= pct($res['1']) ?> · <?= pct($res['X']) ?> · <?= pct($res['2']) ?></b></div>
    <div class="kpi"><span>2,5 Üst</span><b><?= pct($res['o25']) ?></b><small>KG Var <?= pct($res['btts']) ?></small></div>
    <div class="kpi"><span>Maç başı gol</span><b><?= num($res['goals']) ?></b></div>
  </div>
  <div class="card">
    <div class="ch"><h2>Hepsine oynasaydın</h2><span class="mut">birim başına getiri</span></div>
    <div class="cb">
      <?php foreach (['1' => 'MS 1', 'X' => 'MS X', '2' => 'MS 2', 'o25' => '2,5 Üst', 'u25' => '2,5 Alt'] as $k => $t): if (($res['roi'][$k] ?? null) === null) continue; ?>
        <div class="fr"><span class="o"><?= $t ?></span><b class="<?= $res['roi'][$k] >= 0 ? 'ok' : 'bad' ?>"><?= spct($res['roi'][$k], 1) ?></b></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <div class="ch"><h2>Maçlar</h2></div>
    <div class="cb"><?php foreach ($res['rows'] as $r): ?><div class="fr"><span class="d"><?= date('d.m.y', strtotime($r['match_date'])) ?></span><span class="o"><?= h(team_name((int)$r['home_id'])) ?> – <?= h(team_name((int)$r['away_id'])) ?></span><b><?= $r['fthg'] ?>-<?= $r['ftag'] ?></b><span class="x"><?= odd($r['o1']) ?>/<?= odd($r['ox']) ?>/<?= odd($r['o2']) ?></span></div><?php endforeach; ?></div>
  </div>
  <?php endif; ?>
<?php endif; ?>
