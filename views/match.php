<?php
$c = $a['c']; $m = $a['model']; $s = $a['sim']; $cc = $a['cc'];
$hid = $f['home_id'] ? (int)$f['home_id'] : null; $aid = $f['away_id'] ? (int)$f['away_id'] : null;
$title = $f['home_name'] . ' – ' . $f['away_name'];
$res = function (int $gf, int $ga) { $k = $gf > $ga ? 'w' : ($gf === $ga ? 'd' : 'l'); return '<span class="rs ' . $k . '">' . ['w' => 'G', 'd' => 'B', 'l' => 'M'][$k] . '</span>'; };
$rows = function (array $list, ?int $tid) use ($res) {
    if (!$list) return '<p class="mut sm">Arşivde maç yok.</p>';
    $o = '';
    foreach ($list as $r) {
        $home = (int)$r['home_id'] === $tid; $gf = (int)($home ? $r['fthg'] : $r['ftag']); $ga = (int)($home ? $r['ftag'] : $r['fthg']);
        $o .= '<div class="fr"><span class="d">' . date('d.m.y', strtotime($r['match_date'])) . '</span><span class="v">' . ($home ? 'İç' : 'Dış') . '</span><span class="o">' . h(team_name((int)($home ? $r['away_id'] : $r['home_id']))) . '</span><b>' . $gf . '-' . $ga . '</b>' . $res($gf, $ga) . '</div>';
    }
    return $o;
};
$mk = [['MS 1', '1'], ['MS X', 'X'], ['MS 2', '2'], ['ÇŞ 1-X', '1X'], ['ÇŞ X-2', 'X2'], ['ÇŞ 1-2', '12'], ['1,5 Üst', 'o15'], ['2,5 Üst', 'o25'], ['2,5 Alt', 'u25'], ['3,5 Üst', 'o35'], ['3,5 Alt', 'u35'],
       ['KG Var', 'btts'], ['KG Yok', 'nobtts'], ['İY 1', 'ht1'], ['İY X', 'htx'], ['İY 2', 'ht2'], ['İY 1,5 Üst', 'hto15']];
$cmp = [
    ['Maç başı puan', Stats::per($sh, 'pts'), Stats::per($sa, 'pts'), 3, false, 1],
    ['Attığı gol', Stats::per($sh, 'gf'), Stats::per($sa, 'gf'), 3, false, 1],
    ['Yediği gol', Stats::per($sh, 'ga'), Stats::per($sa, 'ga'), 3, false, -1],
    ['2,5 Üst maç', Stats::per($sh, 'o25'), Stats::per($sa, 'o25'), 1, true, 0],
    ['Karşılıklı gol', Stats::per($sh, 'btts'), Stats::per($sa, 'btts'), 1, true, 0],
    ['Gol yemediği maç', Stats::per($sh, 'cs'), Stats::per($sa, 'cs'), 1, true, 1],
    ['Hücum gücü', $a['lam']['th']['att'], $a['lam']['ta']['att'], 2, false, 1],
    ['Savunma (düşük iyi)', $a['lam']['th']['def'], $a['lam']['ta']['def'], 2, false, -1],
];
?>
<section class="mh">
  <a class="bk" href="<?= url('matches', ['d' => substr($f['kickoff'], 0, 10)]) ?>"><?= icon('back') ?>Maçlar</a>
  <div class="meta"><?= h(league_name($f['league_code'], $f)) ?> · <?= h(tr_date(substr($f['kickoff'], 0, 10))) ?> <?= substr($f['kickoff'], 11, 5) ?><?php if (is_live($f)): ?> · <b><?= $f['status'] === 'HT' ? 'devre arası' : (int)$f['minute'] . "' canlı" ?></b><?php elseif (is_done($f)): ?> · maç sonu<?php endif; ?></div>
  <div class="vs"><b><?= h($f['home_name']) ?></b><span><?= $f['gh'] !== null ? (int)$f['gh'] . ' – ' . (int)$f['ga'] : 'vs' ?></span><b><?= h($f['away_name']) ?></b></div>
  <?php if ($f['o1']): ?><div class="od"><span>1 · <?= odd($f['o1']) ?></span><span>X · <?= odd($f['ox']) ?></span><span>2 · <?= odd($f['o2']) ?></span><?php if ($f['oov']): ?><span>2,5Ü · <?= odd($f['oov']) ?></span><span>2,5A · <?= odd($f['oun']) ?></span><?php endif; ?></div><?php endif; ?>
</section>

<div class="card verdict">
  <div class="vt">
    <div>
      <div class="k">Uzman görüşü</div>
      <div class="p"><?= h(Engine::label($a['best']['k'])) ?><?php if ($a['best']['odd']): ?> <small>@ <?= odd($a['best']['odd']) ?></small><?php endif; ?></div>
      <div class="d">Tutma ihtimali <b class="ok"><?= pct($a['best']['p']) ?></b> · adil oran <?= odd(1 / max(.01, $a['best']['p'])) ?></div>
    </div>
    <div class="conf"><b><?= $a['conf'] ?></b><span>güven</span><i style="width:<?= $a['conf'] ?>%"></i></div>
  </div>
  <?php if ($x['alt']): ?><div class="alts"><span>Alternatifler</span><?php foreach ($x['alt'] as $al): ?><span class="badge acc"><?= h(Engine::label($al['k'])) ?> <?= pct($al['p']) ?></span><?php endforeach; ?></div><?php endif; ?>
  <?php if ($a['value']): ?><div class="note ok">Değerli oran: <b><?= h(Engine::label($a['value']['k'])) ?> @ <?= odd($a['value']['o']) ?></b> — ihtimal <?= pct($a['value']['p']) ?>, beklenen getiri +<?= pct($a['value']['ev'], 1) ?></div><?php endif; ?>
  <?php if ($x['avoid']): ?><div class="note bad">Uzak dur: <b><?= h(Engine::label($x['avoid']['k'])) ?> @ <?= odd($x['avoid']['o']) ?></b> — ihtimal yalnızca <?= pct($x['avoid']['p']) ?>, oran bunu karşılamıyor</div><?php endif; ?>
</div>

<a class="btn block" style="margin:0 0 12px" href="<?= url('sheet', ['id' => $f['api_id']]) ?>"><?= icon('grid') ?>Bu maçı oran tablosunda aç</a>
<nav class="jump"><a href="#yorum">Yorum</a><a href="#olasilik">Olasılıklar</a><?php if ($cc): ?><a href="#korner">Korner/Kart</a><?php endif; ?><a href="#kars">Karşılaştırma</a><a href="#form">Form</a><a href="#h2h">Aralarında</a><a href="#benzer">Benzer oranlar</a><a href="#risk">Riskler</a></nav>

<?php if ($live): ?>
<div class="card pad">
  <h2 style="font-size:16px;margin-bottom:10px"><span class="live">Canlı</span> olasılıklar</h2>
  <div class="t3"><div><span>Ev kazanır</span><b><?= pct($live['1']) ?></b></div><div><span>Beraberlik</span><b><?= pct($live['X']) ?></b></div><div><span>Dep. kazanır</span><b><?= pct($live['2']) ?></b></div></div>
  <div class="grid3" style="margin-top:8px"><div><span>Sonraki gol ev</span><b><?= pct($live['next_h']) ?></b></div><div><span>Sonraki gol dep.</span><b><?= pct($live['next_a']) ?></b></div><div><span>Başka gol yok</span><b><?= pct($live['none']) ?></b></div></div>
</div>
<?php endif; ?>

<div class="card pad" id="yorum">
  <h2 style="font-size:16px;margin-bottom:10px">Uzman yorumu</h2>
  <?php foreach ($x['text'] as $k => $t): ?><div class="cm"><b><?= h($k) ?></b><p><?= h($t) ?></p></div><?php endforeach; ?>
</div>

<div class="card pad" id="olasilik">
  <h2 style="font-size:16px;margin-bottom:10px">Olasılıklar</h2>
  <div class="t3"><?php $mx = max($c['1'], $c['X'], $c['2']); foreach (['1' => 'Ev sahibi', 'X' => 'Beraberlik', '2' => 'Deplasman'] as $k => $t): ?><div class="<?= $c[$k] === $mx ? 'on' : '' ?>"><span><?= $t ?></span><b><?= pct($c[$k]) ?></b><small>adil <?= odd(1 / max(.01, $c[$k])) ?></small></div><?php endforeach; ?></div>
  <div style="margin-top:14px">
    <div class="mkt-h"><span>Tahmin</span><span></span><span>İhtimal</span><span>Oran</span><span>Değer</span></div>
    <?php foreach ($mk as [$lb, $k]): if (!isset($c[$k])) continue; $od = $a['odds'][$k] ?? null; $ev = $od ? $c[$k] * $od - 1 : null; ?>
      <div class="mkt"><span class="l"><?= $lb ?></span><span class="bar"><i style="width:<?= round($c[$k] * 100) ?>%"></i></span><span class="v"><?= pct($c[$k]) ?></span><span class="o"><?= $od ? odd($od) : '–' ?></span><span class="e <?= $ev === null ? '' : ($ev >= 0.04 ? 'ok' : ($ev < -0.05 ? 'bad' : 'mut')) ?>"><?= $ev === null ? '' : spct($ev) ?></span></div>
    <?php endforeach; ?>
  </div>
  <p class="xs faint" style="margin:10px 0 0">İhtimal: gol modeli, bahis oranları ve benzer oranlı maçların birleşimi. Değer: verilen oranın bu ihtimale göre beklenen getirisi.</p>
  <h3 style="font-size:14px;margin:18px 0 8px">En olası skorlar</h3>
  <div class="grid4"><?php $i = 0; foreach (array_slice($m['scores'], 0, 8, true) as $sc => $pp): ?><div class="<?= $i++ === 0 ? 'on' : '' ?>"><b><?= h($sc) ?></b><span><?= pct($pp, 1) ?></span></div><?php endforeach; ?></div>
  <h3 style="font-size:14px;margin:18px 0 8px">İlk yarı / maç sonu</h3>
  <div class="grid3"><?php $hm = max($a['halves']['htft']); foreach ($a['halves']['htft'] as $k => $pp): ?><div class="<?= $pp === $hm ? 'on' : '' ?>"><b><?= h($k) ?></b><span><?= pct($pp) ?></span></div><?php endforeach; ?></div>
</div>

<?php if ($cc): ?>
<div class="card pad" id="korner">
  <h2 style="font-size:16px;margin-bottom:10px">Korner ve kart</h2>
  <div class="t3"><div><span>Beklenen korner</span><b><?= num($cc['corners'], 1) ?></b><small><?= num($cc['ch'], 1) ?> – <?= num($cc['ca'], 1) ?></small></div><div><span>Beklenen kart</span><b><?= num($cc['cards'], 1) ?></b><small>sarı kart</small></div><div><span>Korner 9,5 Üst</span><b><?= pct($cc['c95']) ?></b><small>ihtimal</small></div></div>
  <div style="margin-top:12px">
    <?php foreach (['c85' => 'Korner 8,5 Üst', 'c95' => 'Korner 9,5 Üst', 'c105' => 'Korner 10,5 Üst', 'k35' => 'Kart 3,5 Üst', 'k45' => 'Kart 4,5 Üst'] as $k => $lb): ?>
      <div class="mkt"><span class="l"><?= $lb ?></span><span class="bar"><i style="width:<?= round($cc[$k] * 100) ?>%"></i></span><span class="v"><?= pct($cc[$k]) ?></span><span class="o"></span><span class="e mut">alt <?= pct(1 - $cc[$k]) ?></span></div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="card pad" id="kars">
  <h2 style="font-size:16px;margin-bottom:10px">Karşılaştırma <span class="xs faint">(son 10 maç)</span></h2>
  <div class="cmp-h"><span><?= h($f['home_name']) ?></span><span><?= h($f['away_name']) ?></span></div>
  <?php foreach ($cmp as [$lb, $hv, $av, $max, $isPct, $dir]): if ($hv === null && $av === null) continue;
    $fmt = fn($v) => $v === null ? '–' : ($isPct ? pct((float)$v) : num($v));
    $hw = $hv === null ? 0 : min(100, $hv / $max * 100); $aw = $av === null ? 0 : min(100, $av / $max * 100);
    $hb = $dir && $hv !== null && $av !== null && ($dir > 0 ? $hv > $av : $hv < $av); $ab = $dir && $hv !== null && $av !== null && ($dir > 0 ? $av > $hv : $av < $hv); ?>
    <div class="cmp"><span class="v <?= $hb ? 'w' : '' ?>"><?= $fmt($hv) ?></span><div><small><?= $lb ?></small><div class="bb"><span class="l <?= $hb ? 'w' : '' ?>"><i style="width:<?= round($hw) ?>%"></i></span><span class="<?= $ab ? 'w' : '' ?>"><i style="width:<?= round($aw) ?>%"></i></span></div></div><span class="v <?= $ab ? 'w' : '' ?>"><?= $fmt($av) ?></span></div>
  <?php endforeach; ?>
</div>

<div class="card pad" id="form">
  <h2 style="font-size:16px;margin-bottom:10px">Son 10 maç</h2>
  <div class="two">
    <div><h3 style="font-size:14px;margin-bottom:6px"><?= h($f['home_name']) ?> <span class="xs faint"><?= $sh['w'] ?>G <?= $sh['d'] ?>B <?= $sh['l'] ?>M</span></h3><?= $rows($fh, $hid) ?></div>
    <div><h3 style="font-size:14px;margin-bottom:6px"><?= h($f['away_name']) ?> <span class="xs faint"><?= $sa['w'] ?>G <?= $sa['d'] ?>B <?= $sa['l'] ?>M</span></h3><?= $rows($fa, $aid) ?></div>
  </div>
</div>

<div class="card pad" id="h2h">
  <h2 style="font-size:16px;margin-bottom:10px">Aralarındaki maçlar</h2>
  <?php if (!$h2h): ?><p class="mut sm">Arşivde bu iki takımın karşılaşması yok.</p><?php endif; ?>
  <?php foreach ($h2h as $r): ?><div class="fr"><span class="d"><?= date('d.m.y', strtotime($r['match_date'])) ?></span><span class="o"><?= h(team_name((int)$r['home_id'])) ?> – <?= h(team_name((int)$r['away_id'])) ?></span><b><?= $r['fthg'] ?>-<?= $r['ftag'] ?></b><span class="x">İY <?= $r['hthg'] ?>-<?= $r['htag'] ?></span></div><?php endforeach; ?>
</div>

<div class="card pad" id="benzer">
  <h2 style="font-size:16px;margin-bottom:4px">Benzer oranlı geçmiş maçlar</h2>
  <?php if (($s['n'] ?? 0) < 1): ?><p class="mut sm">Bu oranlara yakın geçmiş maç bulunamadı.</p><?php else: ?>
    <p class="xs faint" style="margin:0 0 10px"><?= (int)$s['n'] ?> maç · oran farkı en çok ±%<?= round($s['tol'] * 100) ?></p>
    <div class="grid3"><div><span>Ev kazandı</span><b><?= pct($s['1']) ?></b></div><div><span>Berabere</span><b><?= pct($s['X']) ?></b></div><div><span>Dep. kazandı</span><b><?= pct($s['2']) ?></b></div><div><span>2,5 Üst</span><b><?= pct($s['o25']) ?></b></div><div><span>KG Var</span><b><?= pct($s['btts']) ?></b></div><div><span>Maç başı gol</span><b><?= num($s['goals']) ?></b></div></div>
    <div style="margin-top:10px"><?php foreach (array_slice($s['rows'] ?? [], 0, 10) as $r): ?><div class="fr"><span class="d"><?= date('d.m.y', strtotime($r['match_date'])) ?></span><span class="o"><?= h(team_name((int)$r['home_id'])) ?> – <?= h(team_name((int)$r['away_id'])) ?></span><b><?= $r['fthg'] ?>-<?= $r['ftag'] ?></b><span class="x"><?= odd($r['o1']) ?>/<?= odd($r['ox']) ?>/<?= odd($r['o2']) ?></span></div><?php endforeach; ?></div>
  <?php endif; ?>
</div>

<?php if (count($hist) > 1): $h0 = $hist[0]; $hl = end($hist); ?>
<div class="card pad">
  <h2 style="font-size:16px;margin-bottom:10px">Oran hareketi</h2>
  <?php foreach (['o1' => 'MS 1', 'ox' => 'MS X', 'o2' => 'MS 2'] as $k => $lb): $d = (float)$hl[$k] - (float)$h0[$k]; ?>
    <div class="fr"><span class="o"><?= $lb ?></span><span><?= odd($h0[$k]) ?> → <b><?= odd($hl[$k]) ?></b></span><span class="<?= $d < 0 ? 'ok' : ($d > 0 ? 'bad' : 'faint') ?>" style="width:70px;text-align:right"><?= $d < 0 ? '▼ düştü' : ($d > 0 ? '▲ çıktı' : 'sabit') ?></span></div>
  <?php endforeach; ?>
  <p class="xs faint" style="margin:8px 0 0">Düşen oran, piyasanın o tarafa para yüklediğini gösterir.</p>
</div>
<?php endif; ?>

<div class="card pad" id="risk">
  <h2 style="font-size:16px;margin-bottom:6px">Riskler</h2>
  <ul class="risks"><?php foreach ($x['risks'] as $r): ?><li><?= h($r) ?></li><?php endforeach; ?></ul>
  <p class="xs faint" style="margin:10px 0 0">Model: zaman ağırlıklı Poisson + Dixon-Coles · beklenen gol <?= num($a['lam']['h']) ?> – <?= num($a['lam']['a']) ?> · ligde <?= (int)$a['lam']['n'] ?> maç verisi</p>
</div>
