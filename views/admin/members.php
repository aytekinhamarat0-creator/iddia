<?php require __DIR__ . '/_tabs.php';
$link = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'siteniz.com') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/index.php?p=register&code=';
$now = date('Y-m-d H:i:s'); $me = (int)Auth::user()['id'];
?>
<form method="post" class="card pad form" style="padding-top:4px">
  <?= csrf_field() ?><input type="hidden" name="act" value="invite">
  <div class="row2">
    <label>Üyelik süresi<select name="days"><option value="7">7 gün</option><option value="30" selected>30 gün</option><option value="90">90 gün</option><option value="365">1 yıl</option><option value="0">Süresiz</option></select></label>
    <label>Kaç kişi kullanabilir<input name="uses" type="number" min="1" max="50" value="1" inputmode="numeric"></label>
  </div>
  <label>Not (kime verdiğin)<input name="note" maxlength="100" placeholder="isteğe bağlı"></label>
  <button class="btn primary block">Davet kodu oluştur</button>
  <p class="hint">Kod 7 gün içinde kullanılmazsa geçersiz olur.</p>
</form>

<?php if ($invites): ?>
<div class="card"><div class="ch"><h2>Bekleyen davetler</h2></div><div class="cb">
  <?php foreach ($invites as $i): ?>
  <div class="urow"><div class="w"><b class="num" style="letter-spacing:.04em"><?= h($i['code']) ?></b><span class="xs mut"><?= (int)$i['days'] ? (int)$i['days'] . ' gün' : 'Süresiz' ?> · <?= (int)$i['used'] ?>/<?= (int)$i['max_uses'] ?> kullanıldı<?= $i['note'] ? ' · ' . h($i['note']) : '' ?></span></div>
    <div class="a"><button type="button" class="btn sm" data-copy="<?= h($link . $i['code']) ?>">Linki kopyala</button>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="delinvite"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><button class="btn sm danger">Sil</button></form></div></div>
  <?php endforeach; ?>
</div></div>
<?php endif; ?>

<div class="card"><div class="ch"><h2>Üyeler</h2><span class="mut"><?= count($members) ?></span></div><div class="cb">
  <?php foreach ($members as $u): $exp = $u['role'] !== 'admin' && $u['expires_at'] && $u['expires_at'] < $now; ?>
  <div class="urow">
    <span class="ib av" style="<?= !(int)$u['active'] || $exp ? 'background:var(--sf2);border-color:var(--line);color:var(--faint)' : '' ?>"><?= h(initials($u['username'])) ?></span>
    <div class="w"><b><?= h($u['username']) ?><?= $u['role'] === 'admin' ? ' <span class="badge acc">Yönetici</span>' : '' ?></b>
      <span class="xs mut"><?php if (!(int)$u['active']): ?><span class="bad">Durduruldu</span><?php elseif ($u['role'] === 'admin' || !$u['expires_at']): ?>Süresiz<?php elseif ($exp): ?><span class="bad">Süresi doldu</span><?php else: ?><?= date('d.m.Y', strtotime($u['expires_at'])) ?> tarihine kadar<?php endif; ?> · son giriş <?= $u['last_seen'] ? date('d.m H:i', strtotime($u['last_seen'])) : '—' ?></span></div>
    <?php if ((int)$u['id'] !== $me && $u['role'] !== 'admin'): ?>
    <div class="a">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="extend"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn sm">+30 gün</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn sm"><?= (int)$u['active'] ? 'Durdur' : 'Aç' ?></button></form>
      <form method="post" data-confirm="Bu üye silinsin mi?"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn sm danger">Sil</button></form>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div></div>
