<?php
$open = array_values(array_filter($all, fn($r) => $r['result'] === null));
$done = array_values(array_filter($all, fn($r) => $r['result'] !== null && (int)$r['result'] !== 2));
$void = count($all) - count($open) - count($done);
$hit = count(array_filter($done, fn($r) => (int)$r['result'] === 1));
$withOdd = array_filter($done, fn($r) => $r['odd'] !== null);
$pl = array_sum(array_map(fn($r) => (int)$r['result'] === 1 ? (float)$r['odd'] - 1 : -1, $withOdd));
$liveNow = count(array_filter($open, fn($r) => $r['status'] && is_live($r)));
$list = $tab === 'done' ? array_values(array_filter($all, fn($r) => $r['result'] !== null)) : $open;
?>
<div class="pn-kpis">
  <div class="pn-k"><span>Bekleyen</span><b><?= count($open) ?></b><small><?= $liveNow ? "$liveNow tanesi şu an canlı" : 'maç bitince sonuçlanır' ?></small></div>
  <div class="pn-k up"><span>Tuttu</span><b>✓ <?= $hit ?></b><small>sonuçlanan <?= count($done) ?> seçenekten</small></div>
  <div class="pn-k dn"><span>Tutmadı</span><b>✗ <?= count($done) - $hit ?></b><small><?= $void ? "$void iptal/ertelenen" : '&nbsp;' ?></small></div>
  <div class="pn-k <?= $done ? ($hit / count($done) >= .5 ? 'up' : 'dn') : '' ?>"><span>Başarı</span><b><?= $done ? pct($hit / count($done)) : '–' ?></b>
    <small><?= $withOdd ? 'Oranlılarda 1 birim: ' . ($pl >= 0 ? '+' : '') . number_format($pl, 2, ',', '') : 'henüz sonuç yok' ?></small></div>
</div>

<nav class="dsel">
  <a href="<?= url('favorites') ?>" class="<?= $tab === 'open' ? 'on' : '' ?>">Bekleyen<b><?= count($open) ?></b></a>
  <a href="<?= url('favorites', ['t' => 'done']) ?>" class="<?= $tab === 'done' ? 'on' : '' ?>">Sonuçlanan<b><?= count($all) - count($open) ?></b></a>
</nav>

<?php if (!$list): ?>
  <div class="card empty"><b><?= $tab === 'done' ? 'Henüz sonuçlanan favorin yok' : 'Favori seçeneğin yok' ?></b>
    <p>Oran tablosunda bir maç seç; yüzde kutularının köşesindeki <b>☆</b> işaretine dokun. Seçtiğin seçenek burada görünür, maç bitince tuttu mu tutmadı mı yazılır.</p>
    <p><a class="btn primary" href="<?= url('sheet') ?>">Oran tablosuna git</a></p></div>
<?php else: ?>
<section class="pn-card">
  <div class="ob-w" style="max-height:none"><table class="ob fvt">
    <thead><tr><th class="l">Maç</th><th>Seçenek</th><th>Tablo</th><th>Oran</th><th>Durum</th></tr></thead>
    <tbody>
    <?php $lastD = ''; foreach ($list as $r): $d = $r['kickoff'] ? substr($r['kickoff'], 0, 10) : '';
      $st = (int)($r['result'] ?? -1); $lv = $r['status'] && is_live($r); $nw = $lv ? Favorites::now($r) : null;
      if ($d !== $lastD): $lastD = $d; ?><tr class="ob-d"><td colspan="5"><?= $d ? h(rel_day($d)) : 'Maç kaydı silinmiş' ?></td></tr><?php endif; ?>
      <tr class="<?= $r['result'] === null ? '' : ($st === 1 ? 'fv-ok' : ($st === 0 ? 'fv-no' : 'fv-void')) ?>" onclick="location.href='<?= h(url('sheet', ['id' => $r['fixture_id']])) ?>'">
        <td class="l"><span class="ob-tm"><?php if ($lv): ?><span class="ob-lv"><?= live_label($r) ?></span><?php else: ?><?= $r['kickoff'] ? substr($r['kickoff'], 11, 5) : '' ?><?php endif; ?> <em><?= h(mb_strimwidth(league_name((string)$r['league_code'], $r), 0, 24, '…')) ?></em></span>
          <b><?= h((string)$r['home_name']) ?><?php if ($r['gh'] !== null): ?><span class="ob-sc"><?= (int)$r['gh'] ?></span><?php endif; ?></b>
          <b><?= h((string)$r['away_name']) ?><?php if ($r['ga'] !== null): ?><span class="ob-sc"><?= (int)$r['ga'] ?></span><?php endif; ?></b></td>
        <td><b class="fv-m"><?= h($r['market']) ?></b></td>
        <td><?= $r['prob'] === null ? '–' : pct((float)$r['prob']) ?><?php if ($r['n']): ?><small class="fv-n"><?= (int)$r['n'] ?> maç</small><?php endif; ?></td>
        <td><?= $r['odd'] ? odd($r['odd']) : '–' ?></td>
        <td class="fv-s">
          <?php if ($r['result'] === null): ?>
            <?php if ($lv && $nw !== null): ?><span class="fvb <?= $nw ? 'ok' : 'no' ?>"><?= $nw ? 'Şu an tutuyor' : 'Şu an tutmuyor' ?></span>
            <?php else: ?><span class="fvb wt">Bekliyor</span><?php endif; ?>
            <form method="post" action="<?= url('fav') ?>" onclick="event.stopPropagation()"><?= csrf_field() ?><input type="hidden" name="f" value="<?= (int)$r['fixture_id'] ?>"><input type="hidden" name="m" value="<?= h($r['market']) ?>"><input type="hidden" name="back" value="1"><button class="fv-x" aria-label="Favoriden çıkar">✕</button></form>
          <?php elseif ($st === 1): ?><span class="fvb ok">✓ Tuttu</span>
          <?php elseif ($st === 0): ?><span class="fvb no">✗ Tutmadı</span>
          <?php else: ?><span class="fvb wt">İptal</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<p class="xs faint">"Tablo" sütunu, favoriye eklediğin anda oran tablosunun o seçenek için verdiği yüzdedir. Birim hesabı yalnız oranı bilinen seçeneklerde (MS, 2,5 Alt/Üst, KG) yapılır.</p>
<?php endif; ?>
