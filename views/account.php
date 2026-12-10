<div class="ph"><h1>Hesabım</h1></div>
<div class="card pad"><div class="urow" style="padding:0"><span class="ib av" style="width:48px;height:48px"><?= h(initials($me['username'])) ?></span><div class="w"><b><?= h($me['username']) ?></b><span class="sm mut"><?= $me['role'] === 'admin' ? 'Yönetici · süresiz' : 'Üye · ' . ($me['expires_at'] ? h(date('d.m.Y', strtotime($me['expires_at']))) . ' tarihine kadar' : 'süresiz') ?></span></div></div></div>
<form method="post" class="card pad form" style="padding-top:6px">
  <?= csrf_field() ?>
  <label>Mevcut şifre<input type="password" name="old" autocomplete="current-password" required></label>
  <label>Yeni şifre<input type="password" name="new" minlength="8" autocomplete="new-password" required></label>
  <button class="btn primary block">Şifreyi değiştir</button>
</form>
<a class="btn danger" style="width:100%" href="<?= url('logout') ?>"><?= icon('logout') ?>Çıkış yap</a>
