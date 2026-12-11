<?php
$a = $st['all'];
$p100 = fn($v) => $v === null ? '–' : pct($v);
$sg = fn($v) => $v === null ? '–' : ($v >= 0 ? '+' : '') . number_format($v, 2, ',', '');
$rowsOf = function (array $g, int $min = 5) { uasort($g, fn($x, $y) => $y['n'] <=> $x['n']); return array_filter($g, fn($x) => $x['n'] >= $min); };
?>
<nav class="dsel">
  <a href="<?= url('signal_stats', ['k' => 'all', 'days' => $days]) ?>" class="<?= $kind === 'all' ? 'on' : '' ?>">Tümü</a>
  <a href="<?= url('signal_stats', ['k' => 'pre', 'days' => $days]) ?>" class="<?= $kind === 'pre' ? 'on' : '' ?>">Maç öncesi</a>
  <a href="<?= url('signal_stats', ['k' => 'live', 'days' => $days]) ?>" class="lv <?= $kind === 'live' ? 'on' : '' ?>">Canlı</a>
  <?php foreach ([7 => '7 gün', 30 => '30 gün', 90 => '90 gün', 365 => '1 yıl'] as $k => $t): ?><a href="<?= url('signal_stats', ['k' => $kind, 'days' => $k]) ?>" class="<?= $days === $k ? 'on' : '' ?>"><?= $t ?></a><?php endforeach; ?>
</nav>

<div class="pn-kpis">
  <div class="pn-k"><span>Sonuçlanan sinyal</span><b><?= $a['n'] ?></b><small><?= $st['open'] ?> sinyal bekliyor<?= $st['next'] ? ' · ilk sonuç ~' . date('H:i', strtotime($st['next']) + 7200) : '' ?></small></div>
  <div class="pn-k <?= $a['rate'] !== null && $a['exp'] !== null ? ($a['rate'] >= $a['exp'] - 0.02 ? 'up' : 'dn') : '' ?>"><span>Gerçek tutma</span><b><?= $p100($a['rate']) ?></b><small>beklenen <?= $p100($a['exp']) ?></small></div>
  <div class="pn-k <?= $a['pl'] >= 0 ? 'up' : 'dn' ?>"><span>1 birim oynansa</span><b><?= $a['no'] ? $sg($a['pl']) : '–' ?></b><small><?= $a['no'] ?> oranlı sinyalde<?= $a['roi'] !== null ? ' · getiri ' . ($a['roi'] >= 0 ? '+' : '') . pct($a['roi']) : '' ?></small></div>
  <div class="pn-k <?= $st['value']['n'] ? ($st['value']['pl'] >= 0 ? 'up' : 'dn') : '' ?>"><span>Değerli sinyaller</span><b><?= $st['value']['n'] ? $p100($st['value']['rate']) : '–' ?></b><small><?= $st['value']['n'] ?> sinyal · <?= $st['value']['no'] ? $sg($st['value']['pl']) . ' birim' : 'henüz yok' ?></small></div>
</div>

<?php if (!$a['n']): ?>
  <div class="card empty"><b>Bu sekmede henüz sonuçlanan sinyal yok</b><p><?= $st['open'] ?> sinyal kayıtlı ve maçlarının bitmesini bekliyor<?= $st['next'] ? '; ilki ' . h(rel_day(substr($st['next'], 0, 10))) . ' ' . date('H:i', strtotime($st['next'])) . "'de başlıyor" : '' ?>. Maç bitince tuttu/tutmadı burada görünür.</p></div>
<?php else: ?>
<section class="card">
  <div class="ch"><h2>Söylenen ile gerçekleşen</h2><span class="mut">kalibrasyon</span></div>
  <div class="cb">
    <p class="hint" style="margin-top:0">Sistemin "%90" dediği sinyallerin gerçekte yüzde kaçı tuttu? Gerçek değer beklenenin altındaysa sistem fazla iyimser demektir.</p>
    <?php foreach ($st['bands'] as $lb => $b): if (!$b['n']) continue; ?>
      <div class="calib"><b><?= h($lb) ?></b>
        <div class="bars"><div class="bar"><i style="width:<?= round(($b['exp'] ?? 0) * 100) ?>%;background:var(--line2)"></i></div><div class="bar ok"><i style="width:<?= round(($b['rate'] ?? 0) * 100) ?>%"></i></div></div>
        <span class="mut"><?= $p100($b['exp']) ?></span><b class="<?= $b['rate'] >= $b['exp'] - 0.02 ? 'ok' : 'bad' ?>"><?= $p100($b['rate']) ?></b></div>
      <div class="xs faint" style="margin:-4px 0 6px 80px"><?= $b['hit'] ?>/<?= $b['n'] ?> tuttu<?= $b['no'] ? ' · ' . $sg($b['pl']) . ' birim' : '' ?></div>
    <?php endforeach; ?>
    <p class="xs faint">Gri çubuk: sistemin verdiği ortalama olasılık · yeşil çubuk: gerçekleşen.</p>
  </div>
</section>

<?php foreach (['grp' => 'Pazar grubuna göre', 'market' => 'Seçeneğe göre', 'league' => 'Lige göre'] as $key => $ttl): $g = $rowsOf($st[$key], $key === 'grp' ? 1 : 5); if (!$g) continue; ?>
<section class="card">
  <div class="ch"><h2><?= $ttl ?></h2></div>
  <div class="cb scroll"><table class="tbl">
    <thead><tr><th><?= $key === 'league' ? 'Lig' : 'Seçenek' ?></th><th class="r">Sinyal</th><th class="r">Beklenen</th><th class="r">Gerçek</th><th class="r">Birim</th></tr></thead>
    <tbody><?php foreach (array_slice($g, 0, 25, true) as $k => $b): ?>
      <tr><td><?= h($key === 'league' ? league_name((string)$k) : (string)$k) ?></td><td class="r"><?= $b['n'] ?></td><td class="r mut"><?= $p100($b['exp']) ?></td>
        <td class="r"><b class="<?= $b['rate'] >= $b['exp'] - 0.02 ? 'ok' : 'bad' ?>"><?= $p100($b['rate']) ?></b></td><td class="r <?= $b['pl'] >= 0 ? 'ok' : 'bad' ?>"><?= $b['no'] ? $sg($b['pl']) : '–' ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</section>
<?php endforeach; ?>

<section class="card">
  <div class="ch"><h2>Son sinyaller</h2></div>
  <div class="cb scroll"><table class="tbl">
    <thead><tr><th>Tarih</th><th>Seçenek</th><th class="r">Olasılık</th><th class="r">Oran</th><th class="r">Sonuç</th></tr></thead>
    <tbody><?php foreach ($st['recent'] as $r): ?>
      <tr><td class="mut"><?= date('d.m H:i', strtotime((string)$r['kickoff'])) ?><?= $r['minute'] ? ' · ' . h($r['minute']) . ' ' . h((string)$r['score']) : '' ?></td><td><b><?= h($r['market']) ?></b></td>
        <td class="r"><?= pct((float)$r['p']) ?></td><td class="r mut"><?= $r['odd'] ? odd($r['odd']) : '–' ?></td>
        <td class="r"><?= (int)$r['result'] === 1 ? '<span class="fvb ok">✓</span>' : '<span class="fvb no">✗</span>' ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</section>
<?php endif; ?>
