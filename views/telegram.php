<?php $linked = !empty($u['tg_chat']); $ck = fn($v) => $v ? 'checked' : ''; ?>
<div class="ph"><h1>Telegram sinyal botu</h1><p>Filtrene uyan sinyaller çıktığı an telefonuna mesaj olarak gelir.</p></div>

<?php if (!$bot): ?>
  <div class="card pad">
    <?php if (Auth::admin()): ?>
      <b>Botu kur (bir kez, yönetici)</b>
      <ol class="sm mut" style="padding-left:18px;line-height:1.7">
        <li>Telegram'da <b>@BotFather</b>'ı aç, <b>/newbot</b> yaz.</li>
        <li>Bota bir ad ve sonu "bot" ile biten kullanıcı adı ver (örn. OranLabSinyalBot).</li>
        <li>Verdiği uzun anahtarı (token) aşağıya yapıştır.</li>
      </ol>
      <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="setup">
        <label>Bot anahtarı (token)<input name="token" required placeholder="123456789:AA..." autocomplete="off"></label>
        <button class="btn primary block">Botu bağla</button></form>
    <?php else: ?>
      <p class="mut" style="margin:0">Bot henüz kurulmadı. Yönetici kurduğunda buradan bağlanabileceksin.</p>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="card pad">
    <?php if ($linked): ?>
      <p style="margin:0 0 10px"><span class="badge ok">✓ Bağlı</span> <span class="sm mut">@<?= h($bot) ?></span></p>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="test"><button class="btn sm">Deneme mesajı</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="unlink"><button class="btn sm danger">Bağlantıyı kaldır</button></form>
      </div>
    <?php else: ?>
      <p class="sm mut" style="margin-top:0">Düğmeye dokun, Telegram açılınca <b>Başlat</b>'a bas. Hesabın otomatik bağlanır.</p>
      <a class="btn primary block" style="margin-top:4px;background:#229ed9;border-color:#229ed9;color:#fff" href="https://t.me/<?= h($bot) ?>?start=<?= h($code) ?>"><?= icon('send') ?> Botu bağla</a>
    <?php endif; ?>
  </div>

  <form method="post" class="card pad form"><?= csrf_field() ?><input type="hidden" name="act" value="prefs">
    <b>Maç öncesi sinyaller</b>
    <div class="cbx"><label><input type="checkbox" name="pre_on" <?= $ck($pr['pre_on']) ?>> Gönder</label><label><input type="checkbox" name="pre_val" <?= $ck($pr['pre_val']) ?>> Sadece değerli</label></div>
    <div class="row2">
      <label>En az olasılık<select name="pre_p"><?php foreach ([.75, .8, .85, .9, .95] as $v): ?><option value="<?= $v ?>" <?= abs($pr['pre_p'] - $v) < .001 ? 'selected' : '' ?>>%<?= $v * 100 ?></option><?php endforeach; ?></select></label>
      <label>En az oran<select name="pre_o"><?php foreach ([1, 1.2, 1.3, 1.35, 1.5, 1.75, 2] as $v): ?><option value="<?= $v ?>" <?= abs($pr['pre_o'] - $v) < .001 ? 'selected' : '' ?>><?= $v == 1 ? 'Hepsi' : number_format($v, 2, ',', '') ?></option><?php endforeach; ?></select></label>
      <label>Maça kalan<select name="pre_h"><?php foreach ([1, 3, 6, 12, 24] as $v): ?><option value="<?= $v ?>" <?= (int)$pr['pre_h'] === $v ? 'selected' : '' ?>><?= $v ?> saat içinde</option><?php endforeach; ?></select></label>
    </div>
    <b style="display:block;margin-top:16px">Canlı sinyaller</b>
    <div class="cbx"><label><input type="checkbox" name="live_on" <?= $ck($pr['live_on']) ?>> Gönder</label></div>
    <div class="row2">
      <label>En az olasılık<select name="live_p"><?php foreach ([.8, .85, .9, .95] as $v): ?><option value="<?= $v ?>" <?= abs($pr['live_p'] - $v) < .001 ? 'selected' : '' ?>>%<?= $v * 100 ?></option><?php endforeach; ?></select></label>
      <label>En az oran<select name="live_o"><?php foreach ([1, 1.1, 1.2, 1.35, 1.5] as $v): ?><option value="<?= $v ?>" <?= abs($pr['live_o'] - $v) < .001 ? 'selected' : '' ?>><?= $v == 1 ? 'Hepsi' : number_format($v, 2, ',', '') ?></option><?php endforeach; ?></select></label>
    </div>
    <button class="btn primary block">Kaydet</button>
    <p class="hint">Her sinyal bir kez gönderilir; aynı anda en fazla 8 sinyal tek mesajda toplanır.</p>
  </form>
  <?php if (Auth::admin()): ?><details class="card pad"><summary class="sm"><b>Yönetici:</b> bot anahtarını değiştir (@<?= h($bot) ?>)</summary>
    <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="setup"><label>Yeni bot anahtarı<input name="token" required autocomplete="off"></label><button class="btn block">Yeniden kur</button></form></details><?php endif; ?>
<?php endif; ?>
