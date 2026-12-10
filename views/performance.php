<?php
$hit = $s['n'] ? $s['hit'] / $s['n'] : null; $exp = $s['n'] ? $s['prob'] / $s['n'] : null; $roi = $s['staked'] ? $s['pl'] / $s['staked'] : null;
$daily = array_slice($s['daily'], -14, null, true);
?>
<div class="ph"><h1>Başarı</h1><p>Her tahmin maç başlamadan kaydedilir, maç bitince otomatik sonuçlanır. Sonradan değiştirilemez.</p></div>
<div class="seg"><a class="<?= $kind === 'top' ? 'on' : '' ?>" href="<?= url('performance', ['k' => 'top', 'days' => $days]) ?>">Günün 5 tahmini</a><a class="<?= $kind === 'main' ? 'on' : '' ?>" href="<?= url('performance', ['k' => 'main', 'days' => $days]) ?>">Tüm maçlar</a></div>
<nav class="chips"><?php foreach ([7 => '7 gün', 30 => '30 gün', 90 => '3 ay', 365 => '1 yıl'] as $d => $t): ?><a class="chip <?= $days === $d ? 'on' : '' ?>" href="<?= url('performance', ['k' => $kind, 'days' => $d]) ?>"><?= $t ?></a><?php endforeach; ?></nav>

<?php if (!$s['n']): ?>
  <div class="card empty"><b>Henüz sonuçlanmış tahmin yok</b><p>Tahminler maç günü kaydediliyor. İlk maçlar bittiğinde başarı tablosu burada oluşacak.</p></div>
<?php else: ?>
<div class="kpis">
  <div class="kpi"><span>Tahmin</span><b><?= $s['n'] ?></b><small><?= $s['hit'] ?> tuttu</small></div>
  <div class="kpi"><span>İsabet</span><b class="ok"><?= pct($hit, 1) ?></b><small>gerçekleşen</small></div>
  <div class="kpi"><span>Beklenen</span><b><?= pct($exp, 1) ?></b><small>ortalama ihtimal</small></div>
  <div class="kpi"><span>Getiri</span><b class="<?= $roi === null ? '' : ($roi >= 0 ? 'ok' : 'bad') ?>"><?= $roi === null ? '–' : spct($roi, 1) ?></b><small><?= $s['staked'] ?> oranlı tahmin, eşit yatırım</small></div>
</div>

<div class="card pad">
  <h2 style="font-size:16px;margin-bottom:2px">İhtimal ne kadar doğru?</h2>
  <p class="xs faint" style="margin:0 0 8px">Sistemin verdiği ihtimal ile gerçekte tutma oranı. Çubuklar birbirine ne kadar yakınsa model o kadar güvenilir.</p>
  <?php foreach ($s['band'] as $b): if (!$b['n']) continue; $e = $b['prob'] / $b['n']; $r = $b['hit'] / $b['n']; ?>
    <div class="calib"><span class="sm"><b>%<?= (int)($b['lo'] * 100) ?>–<?= $b['hi'] > 1 ? 100 : (int)($b['hi'] * 100) ?></b><br><span class="xs faint"><?= $b['n'] ?> tahmin</span></span>
      <div class="bars"><div class="bar"><i style="width:<?= round($e * 100) ?>%"></i></div><div class="bar ok"><i style="width:<?= round($r * 100) ?>%"></i></div></div>
      <span class="sm acc" style="text-align:right"><?= pct($e) ?></span><span class="sm ok" style="text-align:right;font-weight:700"><?= pct($r) ?></span></div>
  <?php endforeach; ?>
  <p class="xs" style="margin:8px 0 0"><span class="acc">■</span> verilen ihtimal &nbsp; <span class="ok">■</span> gerçekleşen</p>
</div>

<?php if (count($daily) > 1): ?>
<div class="card pad">
  <h2 style="font-size:16px;margin-bottom:2px">Günlük isabet</h2>
  <p class="xs faint" style="margin:0">Son <?= count($daily) ?> gün · yeşil = tutan tahmin oranı</p>
  <div class="trend"><?php foreach ($daily as $d => [$n, $h]): ?><div title="<?= h($d) ?>: <?= $h ?>/<?= $n ?>" style="height:100%"><i style="height:<?= round($h / $n * 100) ?>%"></i></div><?php endforeach; ?></div>
</div>
<?php endif; ?>

<div class="card">
  <div class="ch"><h2>Tahmin türüne göre</h2></div>
  <div class="cb scroll"><table class="tbl"><thead><tr><th>Tahmin</th><th class="r">Sayı</th><th class="r">İsabet</th><th class="r">Beklenen</th></tr></thead><tbody>
    <?php foreach ($s['market'] as $k => $v): ?><tr><td><b><?= h(Engine::label((string)$k)) ?></b></td><td class="r"><?= $v['n'] ?></td><td class="r ok"><b><?= pct($v['hit'] / $v['n']) ?></b></td><td class="r mut"><?= pct($v['prob'] / $v['n']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>

<div class="card">
  <div class="ch"><h2>Son tahminler</h2></div>
  <div class="cb">
    <?php foreach ($s['rows'] as $r): ?>
      <div class="fr"><span class="d"><?= date('d.m', strtotime($r['kickoff'])) ?></span><span class="o"><?= h($r['home_name']) ?> – <?= h($r['away_name']) ?> <span class="faint">· <?= h(Engine::label($r['market'])) ?> <?= pct((float)$r['prob']) ?></span></span><b><?= $r['gh'] ?>-<?= $r['ga'] ?></b><span class="rs <?= (int)$r['result'] ? 'w' : 'l' ?>"><?= (int)$r['result'] ? '✓' : '✗' ?></span></div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
