<?php $dayPage = 'board'; require __DIR__ . '/_sheet_pre.php'; ?>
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
  <p class="pn-leg"><span class="up">▲ yükselen</span><span class="dn">▼ düşen</span> · yüzde açılış oranına göre · maça dokun, oran tablosunu aç</p>
  <?php endif; ?>
</section>

