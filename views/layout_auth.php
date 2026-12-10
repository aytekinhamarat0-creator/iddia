<?php $site = setting('site_name', 'OranLab'); ?><!doctype html>
<html lang="tr" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<script>try{var t=localStorage.getItem('theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}</script>
<meta name="theme-color" content="#3457d5">
<title>Giriş · <?= h($site) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="assets/app.css?v=<?= VERSION ?>">
<link rel="icon" href="data:image/svg+xml,<?= rawurlencode(logo(32)) ?>">
</head><body class="auth-body">
<main class="auth">
  <div class="auth-brand"><?= logo(54) ?><b><?= h($site) ?></b><small>Profesyonel oran ve maç analizi</small></div>
  <?php foreach (flash() as [$t, $m]): ?><div class="msg <?= $t === 'err' ? 'err' : 'ok' ?>"><?= h($m) ?></div><?php endforeach; ?>
  <?= $content ?>
  <p class="auth-foot">Yalnızca davetli üyeler · 18 yaş altına yasaktır</p>
</main>
</body></html>
