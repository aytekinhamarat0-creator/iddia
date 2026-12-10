<?php
$gd = $g; // seçili gün ('live' ya da tarih) — aşağıda $g özet grubu için tekrar kullanılıyor
$n = count($rows);
$typed = !empty($f['typed']);
$needOdds = $f && !$manual && (empty($f['o1']) || $typed);
$high = [];
foreach ($sum as $g => $cols) foreach ($cols as $lb => $c) if (Sheet::tone($c['p'], $c['n'])) $high[] = ['lb' => $lb] + $c;
usort($high, fn($a, $b) => $b['p'] <=> $a['p']);
$is = fn(string $g, string $lb) => isset($sum[$g][$lb]) && Sheet::tone($sum[$g][$lb]['p'], $sum[$g][$lb]['n']) !== '';
$resG = ['1' => $is('Maç sonucu', 'MS 1') || $is('Maç sonucu', '1-X') || $is('Maç sonucu', '1-2'),
         'X' => $is('Maç sonucu', 'MS X') || $is('Maç sonucu', '1-X') || $is('Maç sonucu', 'X-2'),
         '2' => $is('Maç sonucu', 'MS 2') || $is('Maç sonucu', 'X-2') || $is('Maç sonucu', '1-2')];
// Mevcut seçimi koruyan bağlantılar
$keep = ['id' => $manual ? null : ($f['api_id'] ?? null), 'g' => $gd, 'k' => $o['k'], 'd' => $o['d'], 'lg' => $o['lg'], 'l' => $o['l'], 'y' => $o['y'], 's' => $o['s']];
if ($manual || $typed) foreach (['o1', 'ox', 'o2', 'oov', 'oun'] as $k) $keep[$k] = $f[$k];
$byDay = [];
foreach ($list as $x) $byDay[$gd === 'live' ? 'live' : league_name($x['league_code'], $x)][] = $x;
$fl = [];
$fl[] = 'Eşleşen: ' . implode(', ', array_map(fn($k) => Sheet::ODDS[$k][0], $o['k']));
$fl[] = Sheet::DIFFS[$o['d']];
$fl[] = ['all' => 'Tüm ligler', 'same' => 'Aynı lig', 'pick' => count($o['l']) . ' lig seçili'][$o['lg']];
$fl[] = Sheet::YEARS[$o['y']];
$fl[] = ['near' => 'Oranı en yakın önce', 'date' => 'En yeni önce', 'goals' => 'En gollü önce'][$o['s']];
$chk = fn(bool $b) => $b ? 'checked' : '';
// Panel: oran tahtası
$bl = $gd === 'live' ? $list : array_values(array_filter($list, fn($x) => !empty($x['o1'])));
// Sıra: arşivli (bizim) ligler önce, sonra diğerleri lig adına göre; lig içinde saate göre
$pri = array_flip(array_keys(leagues()));
usort($bl, fn($a, $b) => [$pri[$a['league_code']] ?? 999, league_name($a['league_code'], $a), $a['kickoff']] <=> [$pri[$b['league_code']] ?? 999, league_name($b['league_code'], $b), $b['kickoff']]);
$up = $dn = 0; $big = null;
foreach ($mv as $id => $ks) foreach ($ks as $k => $m) { $d = OddsMove::dir($m); if ($d === 'up') $up++; if ($d === 'dn') $dn++; if (!$big || $m['d'] < $big['d']) $big = ['id' => $id, 'k' => $k] + $m; }
$byId = array_column($list, null, 'api_id');
$chip = function (?array $m): string {
    if (!$m || abs($m['d']) < .004) return '<i class="ch">–</i>';
    return '<i class="ch">' . ($m['d'] > 0 ? '▲' : '▼') . number_format(abs($m['d']) * 100, 1, ',', '') . '</i>';
};
$selUrl = fn($id) => url('sheet', ['id' => $id] + array_diff_key($keep, ['id' => 1, 'o1' => 1, 'ox' => 1, 'o2' => 1, 'oov' => 1, 'oun' => 1]));
$dayUrl = fn($d) => url('sheet', ['g' => $d] + array_diff_key($keep, ['id' => 1, 'g' => 1, 'o1' => 1, 'ox' => 1, 'o2' => 1, 'oov' => 1, 'oun' => 1]));
?>
<?php $sd = $gd === 'live' ? $days[0] : $gd; $sigs = array_slice($sig['list'] ?? [], 0, 600);
$gOf = []; foreach (Sheet::groups() as $gn => $cols) foreach ($cols as $lb => $_) $gOf[$lb] = $gn;
$sgGroups = ['Maç sonucu' => 'Maç sonucu', 'Gol' => 'Gol', 'Toplam gol' => 'Gol', 'İlk yarı' => 'İlk yarı', 'İY / MS' => 'İlk yarı', 'Korner' => 'Korner', 'Kart' => 'Kart', 'Şut' => 'Şut', 'Topla oynama' => 'Şut']; ?>
<section class="sig" id="sig" data-day="<?= h($sd) ?>">
  <div class="sig-h">
    <div class="sig-t"><span class="sig-k"><i></i>Sinyal · <?= h(rel_day($sd)) ?></span>
      <b id="sigT"><?= $sig === null ? 'Sinyaller hesaplanıyor' : 'Sinyaller' ?></b>
      <small>Benzer oranlı geçmiş maçlarda tutma yüzdesi<?= $sig ? ' · ' . substr($sig['at'], 11, 5) . ' itibarıyla' : '' ?></small></div>
    <a class="sig-tg" href="<?= url('telegram') ?>"><?= icon('send') ?><span>Telegram'a bağla</span></a>
  </div>
  <?php if ($sigs): ?>
  <div class="sgf" id="sgf">
    <div class="sgf-r"><b>Olasılık</b><div class="sgf-c" data-k="p"><?php foreach ([70, 75, 80, 85, 90, 95] as $v): ?><button type="button" data-v="<?= $v / 100 ?>">%<?= $v ?>+</button><?php endforeach; ?></div></div>
    <div class="sgf-r"><b>En az oran</b><div class="sgf-c" data-k="o"><button type="button" data-v="0">Hepsi</button><?php foreach (['1.20', '1.35', '1.50', '1.75', '2.00'] as $v): ?><button type="button" data-v="<?= $v ?>"><?= str_replace('.', ',', $v) ?></button><?php endforeach; ?></div></div>
    <div class="sgf-r"><b>Pazar</b><div class="sgf-c" data-k="g"><button type="button" data-v="">Hepsi</button><?php foreach (array_unique(array_values($sgGroups)) as $v): ?><button type="button" data-v="<?= h($v) ?>"><?= h($v) ?></button><?php endforeach; ?></div></div>
    <div class="sgf-r"><b>Örnek</b><div class="sgf-c" data-k="n"><?php foreach ([20, 30, 50, 100] as $v): ?><button type="button" data-v="<?= $v ?>"><?= $v ?>+ maç</button><?php endforeach; ?></div></div>
  </div>
  <div class="sig-l" id="sigL">
    <?php foreach ($sigs as $x): $grp = $sgGroups[$gOf[$x['m']] ?? ''] ?? ''; ?>
    <a class="sig-r" href="<?= h(url('sheet', ['id' => $x['fid']])) ?>" data-p="<?= $x['p'] ?>" data-o="<?= $x['odd'] ?: 0 ?>" data-g="<?= h($grp) ?>" data-n="<?= $x['n'] ?>" data-fid="<?= $x['fid'] ?>">
      <span class="sig-p <?= $x['p'] >= .9 ? '' : 'lo' ?>"><b><?= pct($x['p']) ?></b><small><?= $x['hit'] ?>/<?= $x['n'] ?></small></span>
      <span class="sig-m"><em><?= h($x['m']) ?></em><b><?= h($x['home']) ?> – <?= h($x['away']) ?></b><small><?= substr($x['kickoff'], 11, 5) ?> · <?= h(mb_strimwidth($x['league'], 0, 34, '…')) ?></small></span>
      <span class="sig-o"><?= $x['odd'] ? odd($x['odd']) : '<i>–</i>' ?></span>
      <?php if (Favorites::valid($x['m'])): ?><button type="button" class="fav <?= isset($favAll[$x['fid'] . '|' . $x['m']]) ? 'on' : '' ?>" data-fav="<?= h($x['m']) ?>" data-fid="<?= $x['fid'] ?>" data-pr="<?= $x['p'] ?>" data-n="<?= $x['n'] ?>" aria-label="Favorilere ekle"><?= icon('star') ?></button><?php else: ?><span></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
  <p class="sig-none" id="sigN" hidden>Bu filtrelere uyan sinyal yok. Olasılığı düşür ya da oran sınırını kaldır.</p>
  <button type="button" class="sig-all" id="sigA" hidden></button>
  <?php elseif ($sig !== null): ?><p class="sig-none">Bu gün için %<?= (int)(Signals::STORE_P * 100) ?>+ sinyal yok.</p><?php endif; ?>
</section>

<nav class="dsel">
  <a href="<?= h($dayUrl('live')) ?>" class="lv <?= $gd === 'live' ? 'on' : '' ?>"><i></i>Canlı<b><?= $liveN ?></b></a>
  <?php foreach ($days as $d): ?><a href="<?= h($dayUrl($d)) ?>" class="<?= $gd === $d ? 'on' : '' ?>"><?= h(rel_day($d)) ?><b><?= $counts[$d] ?? 0 ?></b></a><?php endforeach; ?>
</nav>
<div class="pn-kpis">
  <div class="pn-k"><span><?= $gd === 'live' ? 'Canlı maç' : 'Bültendeki maç' ?></span><b><?= count($bl) ?></b><small><?= count($list) - count($bl) ?> maçın oranı yok</small></div>
  <?php $since = DB::val('SELECT MIN(taken_at) FROM odds_history'); $sinceTxt = $since ? (substr($since, 0, 10) === date('Y-m-d') ? 'bugün ' . substr($since, 11, 5) : date('d.m H:i', strtotime($since))) . "'den beri" : 'ilk kayıttan beri'; ?>
  <div class="pn-k up"><span>Yükselen oran</span><b>▲ <?= $up ?></b><small><?= h($sinceTxt) ?></small></div>
  <div class="pn-k dn"><span>Düşen oran</span><b>▼ <?= $dn ?></b><small><?= h($sinceTxt) ?></small></div>
  <div class="pn-k <?= $big && $big['d'] < -.004 ? 'dn' : '' ?>"><span>En sert düşüş</span>
    <?php if ($big && $big['d'] < -.004 && isset($byId[$big['id']])): $bf = $byId[$big['id']]; ?><b><?= spct($big['d']) ?></b><small><?= h($bf['home_name']) ?> · <?= OddsMove::LABEL[$big['k']] ?></small>
    <?php else: ?><b>–</b><small>hareket yok</small><?php endif; ?></div>
</div>

<section class="pn-card">
  <header class="pn-h"><h2>Oran tahtası</h2><span class="pn-live"><i></i>CANLI</span><span class="pn-t" id="obt">güncellendi <?= date('H:i') ?></span></header>
  <?php if (!$bl): ?>
    <p class="pn-empty">Şu an oranı açıklanmış maç yok. Oranlar API'den gelince burada canlı akar; oranı olmayan maçları aşağıdan seçip elle girebilirsin.</p>
  <?php else: ?>
  <div class="ob-w"><table class="ob" id="ob" data-days="<?= $gd === 'live' ? 1 : max(1, (int)round((strtotime($gd) - strtotime(date('Y-m-d'))) / 86400)) ?>">
    <thead><tr><th class="l">Maç</th><th>MS 1</th><th>MS X</th><th>MS 2</th><th>2,5 Ü</th><th>2,5 A</th></tr></thead>
    <tbody>
    <?php $lastDay = ''; $rn = 1; foreach ($bl as $x): $id = (int)$x['api_id']; $d = league_name($x['league_code'], $x);
      if ($d !== $lastDay): $lastDay = $d; ?><tr class="ob-d"><td colspan="6"><?= h($d) ?><?= isset($pri[$x['league_code']]) ? ' <span class="ob-ar">arşivli</span>' : '' ?></td></tr><?php endif; ?>
      <tr data-id="<?= $id ?>" class="<?= !$manual && $f && (int)$f['api_id'] === $id ? 'on' : '' ?>" onclick="location.href='<?= h($selUrl($id)) ?>'">
        <td class="l"><span class="ob-tm"><?php if (is_live($x)): ?><span class="ob-lv"><?= live_label($x) ?></span><?php else: ?><?= substr($x['kickoff'], 11, 5) ?><?php endif; ?> <em title="<?= h(league_name($x['league_code'], $x)) ?>"><?= h($x['league_code'][0] === 'A' ? '' : $x['league_code']) ?></em></span><b><?= h($x['home_name']) ?><?php if (is_live($x)): ?><span class="ob-sc"><?= (int)$x['gh'] ?></span><?php endif; ?></b><b><?= h($x['away_name']) ?><?php if (is_live($x)): ?><span class="ob-sc"><?= (int)$x['ga'] ?></span><?php endif; ?></b></td>
        <?php foreach (OddsMove::KEYS as $k): $m = $mv[$id][$k] ?? null; ?>
          <td class="oc <?= $m ? OddsMove::dir($m) : '' ?>" data-k="<?= $k ?>" data-v="<?= $m ? $m['c'] : '' ?>" data-o="<?= $m ? $m['o'] : '' ?>"><b><?= $m ? odd($m['c']) : '–' ?></b><?= $m ? $chip($m) : '' ?></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="pn-leg"><span class="up">▲ yükselen</span><span class="dn">▼ düşen</span> · yüzde açılış oranına göre · maça dokun, analizi aşağıda aç</p>
  <?php endif; ?>
</section>

<section class="sx-hero">
  <div class="sx-pick">
    <label class="sx-sel"><span>Oynanacak maç</span>
      <select onchange="if(this.value)location.href=this.value">
        <?php if ($manual): ?><option value="">Elle girilen oranlar</option><?php endif; ?>
        <?php if (!$list): ?><option value="">Oranı açıklanmış maç yok</option><?php endif; ?>
        <?php foreach ($byDay as $d => $fs): ?><optgroup label="<?= h($d === 'live' ? 'Canlı' : $d) ?>">
          <?php foreach ($fs as $x): ?><option value="<?= h(url('sheet', ['id' => $x['api_id']] + array_diff_key($keep, ['id' => 1, 'o1' => 1, 'ox' => 1, 'o2' => 1, 'oov' => 1, 'oun' => 1]))) ?>" <?= !$manual && $f && (int)$f['api_id'] === (int)$x['api_id'] ? 'selected' : '' ?>><?= substr($x['kickoff'], 11, 5) ?> · <?= h($x['home_name']) ?> – <?= h($x['away_name']) ?><?= $x['o1'] ? '' : ' · oran yok' ?></option><?php endforeach; ?>
        </optgroup><?php endforeach; ?>
      </select>
    </label>
    <button type="button" class="sx-man" onclick="document.getElementById('man').hidden=!document.getElementById('man').hidden">Elle oran gir</button>
  </div>

  <form id="man" class="sx-manf" method="get" <?= $manual || $needOdds ? '' : 'hidden' ?>>
    <input type="hidden" name="p" value="sheet">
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

<details class="sx-filter" <?= isset($_GET['k']) || isset($_GET['d']) ? '' : '' ?>>
  <summary><span class="sx-fi"><?= icon('menu') ?> Filtreler</span><span class="sx-fl"><?php foreach ($fl as $x): ?><em><?= h($x) ?></em><?php endforeach; ?></span></summary>
  <form method="get" class="sx-ff">
    <input type="hidden" name="p" value="sheet">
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
    <div class="sx-btns"><a class="btn" href="<?= h(url('sheet', ($manual ? [] : ['id' => $f['api_id'] ?? null]) + ($manual || $typed ? array_intersect_key($keep, array_flip(['o1', 'ox', 'o2', 'oov', 'oun'])) : []))) ?>">Sıfırla</a><button class="btn primary">Uygula</button></div>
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
<?php if (!$manual && $f['api_id'] > 0): ?><p style="text-align:center;margin:14px 0 0"><a class="btn" href="<?= url('match', ['id' => $f['api_id']]) ?>">Bu maçın uzman analizi <?= icon('chev') ?></a></p><?php endif; ?>
<?php endif; ?>
