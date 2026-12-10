<?php
$me = Auth::user();
$values = array_values(array_filter($rows, fn($r) => $r['a']['value'] && !is_done($r['f']) && !is_live($r['f'])));
usort($values, fn($x, $y) => $y['a']['value']['ev'] <=> $x['a']['value']['ev']);
$lives = array_values(array_filter($rows, fn($r) => is_live($r['f'])));
$hit30 = $perf['n'] ? $perf['hit'] / $perf['n'] : null;
?>
<section class="hero">
  <small><?= h(tr_date($day, true)) ?></small>
  <h1>Merhaba <?= h($me['username']) ?>, günün analizi hazır</h1>
  <div class="hero-stats">
    <div><span>Bugün maç</span><b><?= count($rows) ?></b></div>
    <div><span>Değerli oran</span><b><?= count($values) ?></b></div>
    <div><span>Son 30 gün isabet</span><b><?= $hit30 === null ? '–' : pct($hit30) ?></b></div>
  </div>
</section>

<a class="tg" href="<?= url('telegram') ?>">
  <span class="tg-ic"><svg class="i" viewBox="0 0 24 24"><path d="M21.5 3.5 2.8 10.7c-.9.4-.9 1.6.1 1.9l4.6 1.5 1.8 5.6c.3.8 1.3 1 1.9.4l2.6-2.5 4.8 3.5c.7.5 1.7.1 1.9-.7l3.2-15.4c.2-1-.8-1.8-1.7-1.5z"/></svg></span>
  <span class="tg-t"><b>Telegram sinyal botunu bağla</b><small>Günün tahminleri ve değerli oranlar anında telefonuna gelsin</small></span>
  <span class="tg-b">Bağla</span>
</a>

<div class="sec"><h2>Günün en güçlü 5 tahmini</h2><a href="<?= url('performance') ?>">Geçmiş başarı</a></div>
<?php if (!$tops): ?>
  <div class="card empty">
    <?php if (!Api::ready()): ?><b>Maç verisi henüz bağlanmadı</b><p><?= Auth::admin() ? 'Yönetim sayfasından API anahtarını gir ve arşivi yükle.' : 'Yönetici veri kaynağını bağladığında tahminler burada görünecek.' ?></p>
    <?php else: ?><b>Bugün için uygun maç yok</b><p>Oranı açıklanmış ve geçmişte yeterli benzer maçı olan maç bulunamadı.</p><?php endif; ?>
  </div>
<?php endif; ?>
<div class="picks">
<?php foreach ($tops as $i => $r): $f = $r['f']; $t = $r['t']; $pp = (int)round($t['p'] * 100); ?>
  <a class="pk" href="<?= url('match', ['id' => $f['api_id']]) ?>">
    <div class="rate"><b><?= $pp ?><small>%</small></b><span>başarı</span><i style="width:<?= $pp ?>%"></i></div>
    <div class="pk-m">
      <div class="pk-top"><span class="pk-n"><?= $i + 1 ?></span><?= h(league_name($f['league_code'], $f)) ?> · <?= substr($f['kickoff'], 11, 5) ?></div>
      <div class="pk-t"><?= h($f['home_name']) ?> – <?= h($f['away_name']) ?></div>
      <div class="pk-p"><b><?= h(Engine::label($t['k'])) ?></b><?php if ($t['odd']): ?><em><?= odd($t['odd']) ?></em><?php endif; ?><span><?= $t['hits'] ?>/<?= $t['n'] ?> benzer maçta tuttu</span></div>
    </div>
    <span class="chev"><?= icon('chev') ?></span>
  </a>
<?php endforeach; ?>
</div>

<?php if ($values): ?>
<div class="sec"><h2>Değerli oranlar</h2><span>oranı ihtimalinden yüksek</span></div>
<div class="card">
  <?php foreach (array_slice($values, 0, 5) as $r): $f = $r['f']; $v = $r['a']['value']; ?>
  <a class="vrow" href="<?= url('match', ['id' => $f['api_id']]) ?>">
    <div class="m"><b><?= h($f['home_name']) ?> – <?= h($f['away_name']) ?></b><small><?= h(Engine::label($v['k'])) ?> @ <?= odd($v['o']) ?> · ihtimal <?= pct($v['p']) ?> · <?= substr($f['kickoff'], 11, 5) ?></small></div>
    <span class="e">+<?= pct($v['ev']) ?></span>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($lives): ?>
<div class="sec"><h2>Şu an oynanıyor</h2><a href="<?= url('matches') ?>">Tümü</a></div>
<div class="card">
  <?php foreach ($lives as $r): $f = $r['f']; ?>
  <a class="vrow" href="<?= url('match', ['id' => $f['api_id']]) ?>">
    <div class="m"><b><?= h($f['home_name']) ?> <?= (int)$f['gh'] ?> – <?= (int)$f['ga'] ?> <?= h($f['away_name']) ?></b><small><?= h(league_name($f['league_code'], $f)) ?></small></div>
    <span class="live"><?= $f['status'] === 'HT' ? 'İY' : (int)$f['minute'] . "'" ?></span>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<p style="text-align:center;margin:18px 0 4px"><a class="btn" href="<?= url('matches') ?>">Bugünün tüm maçları <?= icon('chev') ?></a></p>
