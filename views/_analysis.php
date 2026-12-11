<?php require __DIR__ . '/_sheet_pre.php'; ?>
<a class="bk-l" href="<?= h(url('odds', $gd && $gd !== 'live' && $gd !== date('Y-m-d') ? ['d' => $gd] : [])) ?>">‹ Maçlar</a>
<section class="sx-hero">
  <div class="sx-pick">
    <label class="sx-sel"><span>Oynanacak maç</span>
      <select onchange="if(this.value)location.href=this.value">
        <?php if ($manual): ?><option value="">Elle girilen oranlar</option><?php endif; ?>
        <?php if (!$list): ?><option value="">Oranı açıklanmış maç yok</option><?php endif; ?>
        <?php foreach ($byDay as $d => $fs): ?><optgroup label="<?= h($d === 'live' ? 'Canlı' : $d) ?>">
          <?php foreach ($fs as $x): ?><option value="<?= h(url('odds', ['id' => $x['api_id']] + array_diff_key($keep, ['id' => 1, 'o1' => 1, 'ox' => 1, 'o2' => 1, 'oov' => 1, 'oun' => 1]))) ?>" <?= !$manual && $f && (int)$f['api_id'] === (int)$x['api_id'] ? 'selected' : '' ?>><?= substr($x['kickoff'], 11, 5) ?> · <?= h($x['home_name']) ?> – <?= h($x['away_name']) ?><?= $x['o1'] ? '' : ' · oran yok' ?></option><?php endforeach; ?>
        </optgroup><?php endforeach; ?>
      </select>
    </label>
    <button type="button" class="sx-man" onclick="document.getElementById('man').hidden=!document.getElementById('man').hidden">Elle oran gir</button>
  </div>

  <form id="man" class="sx-manf" method="get" <?= $manual || $needOdds ? '' : 'hidden' ?>>
    <input type="hidden" name="p" value="odds">
    <?php if ($needOdds): ?><input type="hidden" name="id" value="<?= (int)$f['api_id'] ?>"><p class="sx-need"><?= $typed ? 'Girdiğin oranlar' : 'Bu maçın oranı henüz yok — iddaa oranlarını yaz' ?></p><?php endif; ?>
    <?php foreach (['o1' => '1', 'ox' => 'X', 'o2' => '2', 'oov' => '2,5Ü', 'oun' => '2,5A'] as $k => $lb): ?>
      <label><?= $lb ?><input name="<?= $k ?>" inputmode="decimal" value="<?= ($manual || $typed) && $f[$k] ? h($f[$k]) : '' ?>" <?= in_array($k, ['o1', 'o2'], true) ? 'required' : '' ?>></label>
    <?php endforeach; ?>
    <button class="sx-go">Getir</button>
  </form>

  <?php if ($f): ?>
  <div class="sx-meta"><?= $manual ? 'Elle girilen oranlar' : h(league_name($f['league_code'], $f)) . ' · ' . h(tr_date(substr($f['kickoff'], 0, 10))) . ' ' . substr($f['kickoff'], 11, 5) ?></div>
  <?php if (!$manual): ?><div class="sx-teams"><b><?= h($f['home_name']) ?></b><i>vs</i><b><?= h($f['away_name']) ?></b></div><?php endif; ?>
  <div class="sx-odds">
    <?php foreach (['o1' => ['MS 1', 'p1'], 'ox' => ['MS X', 'px'], 'o2' => ['MS 2', 'p2'], 'oov' => ['2,5 Üst', 'po'], 'oun' => ['2,5 Alt', 'pu'], 'oby' => ['KG Var', 'pk'], 'obn' => ['KG Yok', 'pk']] as $k => [$lb, $cl]): if (empty($f[$k])) continue; ?>
      <?php $m = $mv[(int)($f['api_id'] ?? 0)][$k] ?? null; ?>
      <div class="<?= $cl ?> <?= $m ? OddsMove::dir($m) : '' ?>"><span><?= $lb ?></span><b><?= odd($f[$k]) ?></b><?php if ($m && abs($m['d']) >= .004): ?><i><?= $m['d'] > 0 ? '▲' : '▼' ?> <?= odd($m['o']) ?>'den</i><?php endif; ?></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<?php $ao = $f && !$manual ? AllOdds::view($f) : []; ?>
<?php if ($ao): ?>
<section class="ao" id="ao">
  <div class="ao-h"><h2>Tüm oranlar</h2>
    <span class="ao-t"><?= !empty($ao['live']) ? '<b class="ls-min">canlı</b> · ' : '' ?><?= !empty($f['odds_at']) ? 'maç öncesi ' . substr($f['odds_at'], 11, 5) : '' ?></span></div>
  <label class="search ao-q"><svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input id="aoQ" type="search" placeholder="Pazar ara: ev sahibi, korner, skor…" autocomplete="off"></label>
  <?php foreach (['live' => 'Canlı oranlar', 'pre' => 'Maç öncesi oranlar'] as $k => $t): if (empty($ao[$k])) continue; ?>
    <?php if (count($ao) > 1): ?><div class="ao-sec <?= $k ?>"><?= $t ?></div><?php endif; ?>
    <?php foreach ($ao[$k] as $i => $mk): ?>
    <details class="ao-m" data-q="<?= h(mb_strtolower($mk['n'] . ' ' . $mk['raw'])) ?>" <?= $i < 4 ? 'open' : '' ?>>
      <summary><span><?= h($mk['n']) ?></span><em><?= count($mk['v']) ?></em></summary>
      <div class="ao-v"><?php foreach ($mk['v'] as [$lb, $od]): ?><div><span><?= h($lb) ?></span><b><?= odd($od) ?></b></div><?php endforeach; ?></div>
    </details>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <p class="ao-none" id="aoN" hidden>Bu aramaya uyan pazar yok.</p>
</section>
<?php endif; ?>

<details class="sx-filter" <?= isset($_GET['k']) || isset($_GET['d']) ? '' : '' ?>>
  <summary><span class="sx-fi"><?= icon('menu') ?> Filtreler</span><span class="sx-fl"><?php foreach ($fl as $x): ?><em><?= h($x) ?></em><?php endforeach; ?></span></summary>
  <form method="get" class="sx-ff">
    <input type="hidden" name="p" value="odds">
    <?php if (!$manual && $f): ?><input type="hidden" name="id" value="<?= (int)$f['api_id'] ?>"><?php endif; ?>
    <?php if ($manual || $typed): foreach (['o1', 'ox', 'o2', 'oov', 'oun'] as $k): if ($f[$k]): ?><input type="hidden" name="<?= $k ?>" value="<?= h($f[$k]) ?>"><?php endif; endforeach; endif; ?>
    <div class="sx-g"><b>Hangi oranlar eşleşsin</b><div class="sx-c"><?php foreach (Sheet::ODDS as $k => [$lb]): ?><label><input type="checkbox" name="k[]" value="<?= $k ?>" <?= $chk(in_array((string)$k, $o['k'], true)) ?>><?= $lb ?></label><?php endforeach; ?></div></div>
    <div class="sx-g"><b>Oran farkı</b><div class="sx-c"><?php foreach (Sheet::DIFFS as $k => $lb): ?><label><input type="radio" name="d" value="<?= $k ?>" <?= $chk($o['d'] === (string)$k) ?>><?= $lb ?></label><?php endforeach; ?></div></div>
    <div class="sx-g"><b>Lig</b><div class="sx-c">
      <label><input type="radio" name="lg" value="all" <?= $chk($o['lg'] === 'all') ?>>Tüm ligler</label>
      <label><input type="radio" name="lg" value="same" <?= $chk($o['lg'] === 'same') ?>>Aynı lig</label>
      <label><input type="radio" name="lg" value="pick" <?= $chk($o['lg'] === 'pick') ?>>Seçtiğim ligler</label>
    </div><div class="sx-c sx-sub"><?php foreach (leagues(false) as $c => $l): ?><label><input type="checkbox" name="l[]" value="<?= h($c) ?>" <?= $chk(in_array((string)$c, $o['l'], true)) ?>><?= h($l['name']) ?></label><?php endforeach; ?></div></div>
    <div class="sx-g"><b>Dönem</b><div class="sx-c"><?php foreach (Sheet::YEARS as $k => $lb): ?><label><input type="radio" name="y" value="<?= $k ?>" <?= $chk($o['y'] === $k) ?>><?= $lb ?></label><?php endforeach; ?></div></div>
    <div class="sx-g"><b>Sıralama</b><div class="sx-c"><?php foreach (['near' => 'Oranı en yakın', 'date' => 'En yeni', 'goals' => 'En gollü'] as $k => $lb): ?><label><input type="radio" name="s" value="<?= $k ?>" <?= $chk($o['s'] === $k) ?>><?= $lb ?></label><?php endforeach; ?></div></div>
    <div class="sx-btns"><a class="btn" href="<?= h(url('odds', ($manual ? [] : ['id' => $f['api_id'] ?? null]) + ($manual || $typed ? array_intersect_key($keep, array_flip(['o1', 'ox', 'o2', 'oov', 'oun'])) : []))) ?>">Sıfırla</a><button class="btn primary">Uygula</button></div>
  </form>
</details>

<?php if (!$f): ?>
  <div class="card empty"><b>Seçilecek maç yok</b><p><?= Api::ready() ? 'Önümüzdeki günlerde oranı açıklanmış maç bulunamadı. "Elle oran gir" ile kendi oranlarını deneyebilirsin.' : 'Maç verisi için API bağlantısı gerekli. "Elle oran gir" ile oranları kendin yazabilirsin.' ?></p></div>
<?php elseif (empty($f['o1'])): ?>
  <div class="card empty"><b>Oranları bekliyorum</b><p>Bu maçın oranı henüz sistemde yok. Yukarıdaki kutulara iddaa oranlarını (en az 1 ve 2) yazıp "Getir"e bas; aynı oranlarla oynanmış maçları hemen listelerim.</p></div>
<?php elseif (!$n): ?>
  <div class="card empty"><b>Bu oranlarla oynanmış maç bulunamadı</b><p>Filtrelerden oran farkını büyüt, daha az oran eşleştir veya dönemi genişlet.</p></div>
<?php else: ?>

<?php if ($favs !== null): ?><div id="favbox" data-f="<?= (int)$f['api_id'] ?>" data-t="<?= h(csrf()) ?>" hidden></div><?php endif; ?>
<div class="sx-head"><h2><span><?= $n ?></span> benzer maç</h2><span class="sx-leg"><i class="g1"></i>%60+ <i class="g2"></i>%75+ · hücreye dokun, maçları süz<?= $favs !== null ? ' · ☆ favoriye ekle' : '' ?></span></div>
<?php if ($high): ?><div class="sx-high"><?php foreach (array_slice($high, 0, 6) as $x): ?><button type="button" class="<?= Sheet::tone($x['p'], $x['n']) ?>" data-f="<?= h($x['lb']) ?>"><?= h($x['lb']) ?><b><?= pct($x['p']) ?></b></button><?php endforeach; ?></div><?php endif; ?>

<?php $avg = Sheet::averages($rows);
$avgOf = ['Korner' => ['Korner'], 'Kart' => ['Kart'], 'Şut' => ['Şut', 'İsabetli şut'], 'Topla oynama' => ['Topla oynama']];
$fmt1 = fn($v) => number_format($v, 1, ',', '');
$noStat = [];
foreach ($sum as $g => $cols): if (!array_sum(array_column($cols, 'n'))) { $noStat[] = $g; continue; } ?>
<section class="sx-grp <?= Sheet::GROUP_COLOR[$g] ?? '' ?>">
  <h3><?= h($g) ?>
    <?php foreach ($avgOf[$g] ?? [] as $ak): if (!isset($avg[$ak])): continue; endif; $A = $avg[$ak]; ?>
      <span class="sx-avg"><?= $ak === 'Topla oynama' ? 'Ort. %' . round($A['h']) . ' – %' . round($A['a']) : 'Ort. ' . ($ak === 'İsabetli şut' ? 'isabet ' : '') . $fmt1($A['t']) . ' (' . $fmt1($A['h']) . ' – ' . $fmt1($A['a']) . ')' ?> · <?= $A['n'] ?> maç</span>
    <?php endforeach; ?></h3>
  <div class="sx-cells">
    <?php foreach ($cols as $lb => $c): ?>
      <div class="sx-cw">
      <button type="button" class="sx-cell <?= Sheet::tone($c['p'], $c['n']) ?>" data-f="<?= h($lb) ?>">
        <span><?= h($lb) ?></span><b><?= $c['p'] === null ? '–' : pct($c['p']) ?></b><small><?= $c['hit'] ?>/<?= $c['n'] ?></small>
      </button>
      <?php if ($favs !== null && Favorites::valid($lb)): ?><button type="button" class="fav <?= isset($favs[$lb]) ? 'on' : '' ?>" data-fav="<?= h($lb) ?>" data-pr="<?= $c['p'] === null ? '' : round($c['p'], 4) ?>" data-n="<?= $c['n'] ?>" aria-label="<?= h($lb) ?> favorilere ekle"><?= icon('star') ?></button><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<?php if ($noStat): ?><p class="xs faint"><?= h(implode(', ', $noStat)) ?>: bu benzer maçlarda veri yok. Topla oynama arşive yeni biten maçlardan itibaren ekleniyor.</p><?php endif; ?>

<div class="sx-head" id="liste"><h2>Daha önce oynanan maçlar</h2><span class="sx-cnt" id="cnt"><?= $n ?> maç</span></div>
<div class="sx-af" id="af" hidden><span>Filtre: <b id="afl"></b></span><button type="button" onclick="sxFilter(null)">Temizle ✕</button></div>
<div class="xlw tall"><table class="xl xl-list">
  <thead><tr><th>#</th><th class="t">Ev sahibi</th><th class="t">Deplasman</th><th>MS</th><th>İY</th><th>1</th><th>X</th><th>2</th><th>Sonuç</th><th>2,5</th><th>KG</th><th>Gol</th><th>Ü</th><th>A</th><th>Korner</th><th>Şut</th><th>İsabet</th><th>Kart</th><th>Top %</th><th>Tarih</th><th>Lig</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $i => $m):
    $h = (int)$m['fthg']; $a = (int)$m['ftag']; $t = $h + $a;
    $res = $h > $a ? '1' : ($h === $a ? 'X' : '2'); $ou = $t > 2 ? 'Ü' : 'A'; $kg = $h && $a ? 'V' : 'Y';
    $ouG = $ou === 'Ü' ? $is('Gol', '2,5 Üst') : $is('Gol', '2,5 Alt'); $kgG = $kg === 'V' ? $is('Gol', 'KG Var') : $is('Gol', 'KG Yok'); ?>
    <tr data-m="<?= h(Sheet::marks($m)) ?>">
      <td class="rn"><?= $i + 1 ?></td><td class="t tm"><?= h($m['hn']) ?></td><td class="t tm"><?= h($m['an']) ?></td>
      <td><b class="sc"><?= $h ?>-<?= $a ?></b></td><td class="mut"><?= $m['hthg'] === null ? '–' : $m['hthg'] . '-' . $m['htag'] ?></td>
      <td class="<?= $res === '1' ? 'w' : '' ?>"><?= odd($m['o1']) ?></td><td class="<?= $res === 'X' ? 'w' : '' ?>"><?= odd($m['ox']) ?></td><td class="<?= $res === '2' ? 'w' : '' ?>"><?= odd($m['o2']) ?></td>
      <td><span class="rb r<?= $res ?> <?= $resG[$res] ? 'hi' : '' ?>"><?= $res ?></span></td>
      <td><span class="rb <?= $ouG ? 'hi' : '' ?>"><?= $ou ?></span></td><td><span class="rb <?= $kgG ? 'hi' : '' ?>"><?= $kg ?></span></td><td><?= $t ?></td>
      <td class="<?= $ou === 'Ü' ? 'w' : '' ?>"><?= odd($m['oov']) ?></td><td class="<?= $ou === 'A' ? 'w' : '' ?>"><?= odd($m['oun']) ?></td>
      <?php $pair = fn($a, $b) => $m[$a] === null || $m[$b] === null ? '–' : (int)$m[$a] . '-' . (int)$m[$b]; ?>
      <td><?= $pair('hc', 'ac') ?></td><td><?= $pair('hs', 'aws') ?></td><td><?= $pair('hst', 'ast') ?></td><td><?= $pair('hy', 'ay') ?><?= ((int)$m['hr'] + (int)$m['ar']) ? ' <span class="rc">' . ((int)$m['hr'] + (int)$m['ar']) . '</span>' : '' ?></td><td><?= ($m['hpos'] ?? null) === null ? '–' : (int)$m['hpos'] . '-' . (int)$m['apos'] ?></td>
      <td class="mut"><?= date('d.m.y', strtotime($m['match_date'])) ?></td><td class="mut"><?= h($m['league_code']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<p class="xs faint">Kalın oran = o maçta gerçekleşen sonuç. Yeşil kutu = tablonun yüksek ihtimal dediği sonuç o maçta da çıkmış.</p>
<?php endif; ?>

