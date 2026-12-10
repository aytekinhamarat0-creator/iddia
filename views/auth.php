<div class="auth-card">
  <div class="tabs2" role="tablist">
    <button type="button" role="tab" id="tl" aria-selected="<?= $tab === 'login' ? 'true' : 'false' ?>" onclick="authTab(1)">Giriş yap</button>
    <button type="button" role="tab" id="tr" aria-selected="<?= $tab === 'register' ? 'true' : 'false' ?>" onclick="authTab(0)">Üye ol</button>
  </div>
  <form method="post" action="<?= url('login') ?>" class="form" id="fl" <?= $tab === 'login' ? '' : 'hidden' ?>>
    <?= csrf_field() ?>
    <?php if (isset($_GET['installed'])): ?><div class="msg ok" style="margin:12px 0 0">Kurulum tamam. Yönetici hesabınla giriş yap.</div><?php endif; ?>
    <?php if ($tab === 'login' && $err): ?><div class="msg err" style="margin:12px 0 0"><?= h($err) ?></div><?php endif; ?>
    <label>Kullanıcı adı<input name="u" autocomplete="username" autocapitalize="off" required></label>
    <label>Şifre<input name="pw" type="password" autocomplete="current-password" required></label>
    <button class="btn primary block">Giriş yap</button>
  </form>
  <form method="post" action="<?= url('register') ?>" class="form" id="fr" <?= $tab === 'register' ? '' : 'hidden' ?>>
    <?= csrf_field() ?>
    <div class="msg" style="margin:12px 0 0">Üyelik yalnızca davet koduyla açılır. Kodu yöneticiden alabilirsin.</div>
    <?php if ($tab === 'register' && $err): ?><div class="msg err" style="margin:12px 0 0"><?= h($err) ?></div><?php endif; ?>
    <label>Davet kodu<input name="code" value="<?= h($code) ?>" placeholder="OL-XXXX-XXXX" autocapitalize="characters" autocomplete="off" required></label>
    <label>Kullanıcı adı<input name="u" value="<?= h($_POST['u'] ?? '') ?>" autocomplete="username" autocapitalize="off" minlength="3" maxlength="30" required></label>
    <label>Şifre <span class="faint">(en az 8 karakter)</span><input name="pw" type="password" autocomplete="new-password" minlength="8" required></label>
    <button class="btn primary block">Üye ol</button>
  </form>
</div>
<script>
function authTab(l){document.getElementById('fl').hidden=!l;document.getElementById('fr').hidden=!!l;document.getElementById('tl').setAttribute('aria-selected',!!l);document.getElementById('tr').setAttribute('aria-selected',!l);}
</script>
