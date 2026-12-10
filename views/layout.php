<?php
$site = setting('site_name', 'OranLab');
$me = Auth::user();
$cur = ['match' => 'matches', 'admin/index' => 'admin', 'admin/data' => 'admin', 'admin/teams' => 'admin', 'admin/settings' => 'admin', 'admin/members' => 'admin_members'][$view] ?? $view;
$liveN = (int)DB::val("SELECT COUNT(*) FROM fixtures WHERE status IN ('1H','HT','2H','ET','BT','P','LIVE')");
$main = ['sheet' => ['Tablo', 'grid'], 'favorites' => ['Favorilerim', 'star'], 'matches' => ['Maçlar', 'list'], 'today' => ['Tahminler', 'today']];
$more = ['performance' => ['Başarı', 'chart'], 'odds' => ['Oran arama', 'search'], 'telegram' => ['Telegram botu', 'send'], 'account' => ['Hesabım', 'user']];
$adm = Auth::admin() ? ['admin_members' => ['Üyeler', 'users'], 'admin' => ['Yönetim', 'cog']] : [];
$tk = [];
try { $tfx = OddsMove::bulletin(); $tk = OddsMove::movers($tfx, OddsMove::of($tfx)); } catch (Throwable $e) { $tk = []; }
$favN = (int)DB::val('SELECT COUNT(*) FROM favorites WHERE user_id=? AND result IS NULL', [(int)Auth::user()['id']]);
$titles = ['favorites' => 'Favorilerim', 'today' => 'Günün tahminleri', 'matches' => 'Maçlar', 'performance' => 'Başarı', 'sheet' => 'Oran tablosu', 'odds' => 'Oran arama', 'account' => 'Hesabım', 'admin' => 'Yönetim', 'admin_members' => 'Üyeler', 'message' => ''];
?><!doctype html>
<html lang="tr" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<script>try{var t=localStorage.getItem('theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}</script>
<meta name="theme-color" content="#217346">
<title><?= h(($title ?? $titles[$cur] ?? '') ? ($title ?? $titles[$cur]) . ' · ' . $site : $site) ?></title>
<link rel="stylesheet" href="assets/app.css?v=<?= VERSION ?>">
<link rel="icon" href="data:image/svg+xml,<?= rawurlencode(logo(32)) ?>">
</head><body>
<div class="app">
  <aside class="side">
    <a class="brand" href="<?= url() ?>"><?= logo(30) ?><?= h($site) ?></a>
    <nav>
      <?php foreach ($main + $more as $k => [$t, $ic]): ?><a href="<?= url($k) ?>" class="<?= $cur === $k ? 'on' : '' ?>"><?= icon($ic) ?><?= h($t) ?></a><?php endforeach; ?>
      <?php if ($adm): ?><div class="lbl">Yönetim</div><?php foreach ($adm as $k => [$t, $ic]): ?><a href="<?= url($k) ?>" class="<?= $cur === $k ? 'on' : '' ?>"><?= icon($ic) ?><?= h($t) ?></a><?php endforeach; ?><?php endif; ?>
    </nav>
    <div class="foot">Tahminler istatistikseldir, kesinlik içermez. 18+</div>
  </aside>
  <div class="main">
    <header class="top">
      <a class="brand" href="<?= url() ?>"><?= logo(26) ?><?= h($site) ?></a>
      <div class="top-ttl"><?= h(($title ?? $titles[$cur] ?? $site) ?: $site) ?><span>.xlsx</span></div>
      <div class="top-clk"><span class="pn-live"><i></i>CANLI</span><b id="clk"><?= date('H:i') ?></b></div>
      <div class="top-r">
        <button class="ib" type="button" onclick="toggleTheme()" aria-label="Açık / koyu tema"><svg class="i th-moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><svg class="i th-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button>
        <a class="ib av" href="<?= url('account') ?>" aria-label="Hesabım"><?= h(initials($me['username'] ?? '?')) ?></a>
      </div>
    </header>
    <nav class="ribbon"><?php foreach ($main + $more + $adm as $k => [$t, $ic]): ?><a href="<?= url($k) ?>" class="<?= $cur === $k ? 'on' : '' ?>"><?= h($t) ?></a><?php endforeach; ?></nav>
    <div class="fxbar"><span class="fx-nm" id="fxn">A1</span><i>fx</i><span class="fx-v" id="fxv"><?= h(($title ?? $titles[$cur] ?? $site) ?: $site) ?></span></div>
    <?php if ($tk): ?><div class="tick" aria-label="En çok hareket eden oranlar"><div class="tick-in">
      <?php for ($r = 0; $r < 2; $r++): foreach ($tk as $t): ?><a href="<?= url('sheet', ['id' => $t['f']['api_id']]) ?>" class="<?= $t['d'] > 0 ? 'up' : 'dn' ?>"><?= h($t['f']['home_name']) ?>–<?= h($t['f']['away_name']) ?> <em><?= OddsMove::LABEL[$t['k']] ?></em> <b><?= odd($t['c']) ?></b> <i><?= $t['d'] > 0 ? '▲' : '▼' ?><?= number_format(abs($t['d']) * 100, 1, ',', '') ?>%</i></a><?php endforeach; endfor; ?>
    </div></div><?php endif; ?>
    <main class="wrap">
      <?php foreach (flash() as [$t, $m]): ?><div class="msg <?= $t === 'err' ? 'err' : 'ok' ?>"><?= h($m) ?></div><?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<nav class="tabbar">
  <?php foreach ($main as $k => [$t, $ic]): ?><a href="<?= url($k) ?>" class="<?= $cur === $k ? 'on' : '' ?>"><?= icon($ic) ?><?= h($t) ?><?php if ($k === 'matches' && $liveN): ?><span class="dot"></span><?php endif; ?><?php if ($k === 'favorites' && $favN): ?><span class="cnt" id="favN"><?= $favN ?></span><?php endif; ?></a><?php endforeach; ?>
  <a href="#" onclick="document.body.classList.toggle('menu-open');return false" class="<?= isset($more[$cur]) || isset($adm[$cur]) ? 'on' : '' ?>"><?= icon('menu') ?>Menü</a>
</nav>
<div class="sheet" onclick="if(event.target===this)document.body.classList.remove('menu-open')">
  <div class="sheet-in">
    <?php foreach ($more + $adm as $k => [$t, $ic]): ?><a href="<?= url($k) ?>"><?= icon($ic) ?><?= h($t) ?></a><?php endforeach; ?>
    <div class="sep"></div>
    <a href="<?= url('logout') ?>" class="bad"><?= icon('logout') ?>Çıkış yap</a>
  </div>
</div>
<script src="assets/app.js?v=<?= VERSION ?>"></script>
</body></html>
