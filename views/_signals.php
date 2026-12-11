<?php $sd = $gd === 'live' ? $days[0] : $gd; $sigs = array_slice($sig['list'] ?? [], 0, 600);
$gOf = []; foreach (Sheet::groups() as $gn => $cols) foreach ($cols as $lb => $_) $gOf[$lb] = $gn;
$sgGroups = ['Maç sonucu' => 'Maç sonucu', 'Gol' => 'Gol', 'Toplam gol' => 'Gol', 'İlk yarı' => 'İlk yarı', 'İY / MS' => 'İlk yarı', 'Korner' => 'Korner', 'Kart' => 'Kart', 'Şut' => 'Şut', 'Topla oynama' => 'Şut']; ?>
<section class="sig" id="sig" data-day="<?= h($sd) ?>">
  <div class="sig-h">
    <div class="sig-t"><span class="sig-k"><i></i>Sinyal · <?= $sd === 'soon' ? 'önümüzdeki ' . Signals::SOON_H . ' saat' : h(rel_day($sd)) ?></span>
      <b id="sigT"><?= $sig === null ? 'Sinyaller hesaplanıyor' : 'Sinyaller' ?></b>
      <small>Benzer maçlar + piyasa + takım modeli · <a href="<?= url('signal_stats') ?>">sinyal karnesi</a><?= $sig ? ' · ' . substr($sig['at'], 11, 5) . ' itibarıyla' : '' ?></small></div>
    <a class="sig-tg" href="<?= url('telegram') ?>"><?= icon('send') ?><span>Telegram'a bağla</span></a>
  </div>
  <?php if ($sigs): ?>
  <details class="sgf-d"><summary><span class="sgf-btn"><?= icon('menu') ?>Filtrele</span><span class="sgf-sum" id="sgfSum"></span></summary>
  <div class="sgf" id="sgf">
    <div class="sgf-r"><b>Olasılık</b><div class="sgf-c" data-k="p"><?php foreach ([70, 75, 80, 85, 90, 95] as $v): ?><button type="button" data-v="<?= $v / 100 ?>">%<?= $v ?>+</button><?php endforeach; ?></div></div>
    <div class="sgf-r"><b>En az oran</b><div class="sgf-c" data-k="o"><button type="button" data-v="0">Hepsi</button><?php foreach (['1.20', '1.35', '1.50', '1.75', '2.00'] as $v): ?><button type="button" data-v="<?= $v ?>"><?= str_replace('.', ',', $v) ?></button><?php endforeach; ?></div></div>
    <div class="sgf-r"><b>Pazar</b><div class="sgf-c" data-k="g"><button type="button" data-v="">Hepsi</button><?php foreach (array_unique(array_values($sgGroups)) as $v): ?><button type="button" data-v="<?= h($v) ?>"><?= h($v) ?></button><?php endforeach; ?></div></div>
    <div class="sgf-r"><b>Göster</b><div class="sgf-c" data-k="v"><button type="button" data-v="">Hepsi</button><button type="button" data-v="1">Sadece değerli</button><button type="button" data-v="a">Uyumlu</button></div></div>
    <div class="sgf-r"><b>Sırala</b><div class="sgf-c" data-k="s"><button type="button" data-v="lb">Güven</button><button type="button" data-v="p">Olasılık</button><button type="button" data-v="ev">Değer</button></div></div>
    <div class="sgf-r"><b>Örnek</b><div class="sgf-c" data-k="n"><?php foreach ([20, 30, 50, 100] as $v): ?><button type="button" data-v="<?= $v ?>"><?= $v ?>+ maç</button><?php endforeach; ?></div></div>
  </div>
  </details>
  <div class="sig-l" id="sigL">
    <?php foreach ($sigs as $x): $grp = $sgGroups[$gOf[$x['m']] ?? ''] ?? ''; ?>
    <?php $lbv = $x['lb'] ?? $x['p']; $ev = $x['ev'] ?? null; $ag = $x['agree'] ?? null; ?>
    <div class="sig-r" onclick="location.href='<?= h(url('odds', ['id' => $x['fid']])) ?>'" data-p="<?= $x['p'] ?>" data-lb="<?= $lbv ?>" data-ev="<?= $ev ?? -9 ?>" data-o="<?= $x['odd'] ?: 0 ?>" data-a="<?= (int)$ag ?>" data-g="<?= h($grp) ?>" data-n="<?= $x['n'] ?>" data-fid="<?= $x['fid'] ?>">
      <span class="sig-p <?= $x['p'] >= .95 ? 't95' : ($x['p'] >= .9 ? 't90' : ($x['p'] >= .85 ? 't85' : ($x['p'] >= .8 ? 't80' : 't70'))) ?>"><b><?= pct($x['p']) ?></b><small>en az <?= pct($lbv) ?></small></span>
      <span class="sig-m"><em><?= h($x['m']) ?></em><?php if ($ev !== null && $ev > 0.02): ?><span class="bd val">değer +<?= number_format($ev * 100, 0) ?>%</span><?php endif; ?><?php if ($ag === 1): ?><span class="bd ag">uyumlu</span><?php elseif ($ag === -1): ?><span class="bd bad">çelişkili</span><?php endif; ?>
        <b><?= h($x['home']) ?> – <?= h($x['away']) ?></b><small><?= substr($x['kickoff'], 11, 5) ?> · <?= h(mb_strimwidth($x['league'], 0, 30, '…')) ?> · <?= $x['hit'] ?>/<?= $x['n'] ?> maç<?= !empty($x['inj']) ? ' · <span class="inj">' . h($x['inj']) . '</span>' : '' ?></small></span>
      <span class="sig-o"><?php if ($x['odd']): ?><b><?= odd($x['odd']) ?></b><?php if (!empty($x['odd0']) && abs($x['odd0'] - $x['odd']) >= 0.01): ?><small class="<?= $x['odd'] < $x['odd0'] ? 'dn' : 'up' ?>"><?= odd($x['odd0']) ?>'den <?= $x['odd'] < $x['odd0'] ? '▼' : '▲' ?></small><?php elseif (!empty($x['oat'])): ?><small><?= substr($x['oat'], 11, 5) ?></small><?php endif; ?><?php else: ?><i>–</i><?php endif; ?></span>
      <?php if (Favorites::valid($x['m'])): ?><button type="button" class="fav <?= isset($favAll[$x['fid'] . '|' . $x['m']]) ? 'on' : '' ?>" data-fav="<?= h($x['m']) ?>" data-fid="<?= $x['fid'] ?>" data-pr="<?= $x['p'] ?>" data-n="<?= $x['n'] ?>" aria-label="Favorilere ekle"><?= icon('star') ?></button><?php else: ?><span></span><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="sig-none" id="sigN" hidden>Bu filtrelere uyan sinyal yok. Olasılığı düşür ya da oran sınırını kaldır.</p>
  <button type="button" class="sig-all" id="sigA" hidden></button>
  <?php elseif ($sig !== null): ?><p class="sig-none"><?= $sd === 'soon' ? 'Önümüzdeki ' . Signals::SOON_H . ' saatte başlayacak maçlarda %' . (int)(Signals::STORE_P * 100) . '+ sinyal yok. Sonraki günlere üstteki sekmelerden bakabilirsin.' : 'Bu gün için %' . (int)(Signals::STORE_P * 100) . '+ sinyal yok.' ?></p><?php endif; ?>
</section>

