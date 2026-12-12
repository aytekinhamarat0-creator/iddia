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
      <label>En az olasılık<select name="live_p"><?php foreach ([.75, .8, .85, .9, .95] as $v): ?><option value="<?= $v ?>" <?= abs($pr['live_p'] - $v) < .001 ? 'selected' : '' ?>>%<?= $v * 100 ?></option><?php endforeach; ?></select></label>
      <label>En az oran<select name="live_o"><?php foreach ([1.4, 1.5, 1.7, 2] as $v): ?><option value="<?= $v ?>" <?= abs($pr['live_o'] - $v) < .001 ? 'selected' : '' ?>><?= $v == 1 ? 'Hepsi' : number_format($v, 2, ',', '') ?></option><?php endforeach; ?></select></label>
    </div>
    <button class="btn primary block">Kaydet</button>
    <p class="hint">Her sinyal bir kez gönderilir. Botta <b>/sinyal</b>, <b>/canli</b>, <b>/kupon</b>, <b>/durum</b> komutlarını da kullanabilirsin.</p>
  </form>
  <?php if (Auth::admin()): $ch = Telegram::channel(); $cp = $ch['prefs'];
    $sel = function (string $n, array $opts, $cur, bool $pctv = false) { $o = '<select name="' . $n . '">'; foreach ($opts as $v) $o .= '<option value="' . $v . '"' . (abs((float)$cur - $v) < .001 ? ' selected' : '') . '>' . ($pctv ? '%' . ($v * 100) : ($v == 1 ? 'Hepsi' : number_format($v, 2, ',', ''))) . '</option>'; return $o . '</select>'; };
    $tl = ['welcome' => 'Hoş geldin mesajı', 'pre_head' => 'Maç öncesi başlık', 'pre_line' => 'Maç öncesi sinyal satırı', 'live_head' => 'Canlı başlık', 'live_line' => 'Canlı sinyal satırı', 'win' => 'Sonuç: kazandı (✅)', 'lose' => 'Sonuç: kaybetti (❌)', 'footer' => 'Alt bilgi', 'help' => 'Yardım (/yardim)']; ?>
  <div class="tg-adm">
    <h2 class="tg-h">Bot yönetimi</h2>

    <details class="card pad tg-s" open><summary><b>✏️ Mesaj şablonları</b><span>Bildirimlerin yazısını sen belirle</span></summary>
      <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="tpl">
        <p class="hint">Kalın için &lt;b&gt;…&lt;/b&gt;, eğik için &lt;i&gt;…&lt;/i&gt;. Kullanabileceğin alanlar:</p>
        <div class="tg-vars"><?php foreach (Telegram::VARS as $k => $d): ?><code title="<?= h($d) ?>"><?= h($k) ?></code><?php endforeach; ?></div>
        <?php foreach ($tl as $k => $t): ?><label><?= h($t) ?><textarea name="t_<?= $k ?>" rows="<?= in_array($k, ['welcome', 'help', 'pre_line', 'live_line'], true) ? 3 : 1 ?>"><?= h(Telegram::tpl($k)) ?></textarea></label><?php endforeach; ?>
        <label>Bir mesajda en fazla sinyal<input name="tg_max" type="number" min="1" max="20" value="<?= (int)setting('tg_max', '8') ?>"></label>
        <button class="btn primary block">Şablonları kaydet</button>
      </form>
      <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="preview"><button class="btn sm" <?= $linked ? '' : 'disabled title="Önce kendi Telegram\'ını bağla"' ?>>👁 Önizlemeyi bana gönder</button></form>
        <form method="post" data-confirm="Şablonlar varsayılana dönsün mü?"><?= csrf_field() ?><input type="hidden" name="act" value="tpl_reset"><button class="btn sm">Varsayılana dön</button></form>
      </div>
    </details>

    <details class="card pad tg-s"><summary><b>📣 Kanal / grup</b><span>Sinyalleri bir Telegram kanalına da gönder</span></summary>
      <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="channel">
        <p class="hint">Botu kanalına <b>yönetici</b> olarak ekle, sonra kanal adresini yaz (örn. <code>@oranlabsinyal</code> ya da gizli grup için <code>-100…</code>).</p>
        <label>Kanal / grup<input name="ch_id" value="<?= h($ch['id']) ?>" placeholder="@kanaladi"></label>
        <div class="cbx"><label><input type="checkbox" name="ch_on" <?= $ck($ch['on']) ?>> Kanala gönder</label></div>
        <b style="display:block;margin-top:12px" class="sm">Kanal filtresi · maç öncesi</b>
        <div class="cbx"><label><input type="checkbox" name="pre_on" <?= $ck($cp['pre_on']) ?>> Gönder</label><label><input type="checkbox" name="pre_val" <?= $ck($cp['pre_val']) ?>> Sadece değerli</label></div>
        <div class="row2"><label>Olasılık<?= $sel('pre_p', [.75, .8, .85, .9, .95], $cp['pre_p'], true) ?></label><label>En az oran<?= $sel('pre_o', [1, 1.2, 1.3, 1.35, 1.5, 1.75, 2], $cp['pre_o']) ?></label>
          <label>Maça kalan<select name="pre_h"><?php foreach ([1, 3, 6, 12] as $v): ?><option value="<?= $v ?>" <?= (int)$cp['pre_h'] === $v ? 'selected' : '' ?>><?= $v ?> saat</option><?php endforeach; ?></select></label></div>
        <b style="display:block;margin-top:12px" class="sm">Kanal filtresi · canlı</b>
        <div class="cbx"><label><input type="checkbox" name="live_on" <?= $ck($cp['live_on']) ?>> Gönder</label></div>
        <div class="row2"><label>Olasılık<?= $sel('live_p', [.75, .8, .85, .9, .95], $cp['live_p'], true) ?></label><label>En az oran<?= $sel('live_o', [1.4, 1.5, 1.7, 2], $cp['live_o']) ?></label></div>
        <?php if ($e = setting('tg_ch_err', '')): ?><div class="msg err" style="margin-top:10px">Son hata: <?= h($e) ?></div><?php endif; ?>
        <div style="display:flex;gap:8px;margin-top:14px"><button class="btn primary" style="flex:1">Kaydet</button><button class="btn" name="test" value="1">Kaydet ve dene</button></div>
      </form>
    </details>

    <details class="card pad tg-s"><summary><b>📢 Duyuru gönder</b><span>Tüm üyelere ya da kanala serbest mesaj</span></summary>
      <form method="post" class="form" data-confirm="Duyuru gönderilsin mi?"><?= csrf_field() ?><input type="hidden" name="act" value="broadcast">
        <label>Mesaj<textarea name="text" rows="4" placeholder="Bugün akşam büyük maçlarda sinyal yoğun…"></textarea></label>
        <div class="cbx"><label><input type="checkbox" name="to_members" checked> Bağlı üyeler (<?= (int)DB::val('SELECT COUNT(*) FROM users WHERE tg_chat IS NOT NULL') ?>)</label><label><input type="checkbox" name="to_channel" <?= $ch['id'] ? '' : 'disabled' ?>> Kanal</label></div>
        <button class="btn primary block">Gönder</button>
      </form>
    </details>

    <details class="card pad tg-s"><summary><b>🤖 Bot profili</b><span>Adı ve Telegram'da görünen açıklama</span></summary>
      <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="profile">
        <label>Bot adı<input name="name" maxlength="64" value="<?= h((string)setting('tg_p_name', '')) ?>" placeholder="OranLab Sinyal"></label>
        <label>Kısa açıklama (profilde)<input name="short" maxlength="120" value="<?= h((string)setting('tg_p_short', '')) ?>" placeholder="Maç öncesi ve canlı oran sinyalleri"></label>
        <label>Açıklama (Başlat ekranında)<textarea name="desc" rows="3" maxlength="512"><?= h((string)setting('tg_p_desc', '')) ?></textarea></label>
        <button class="btn primary block">Profili güncelle</button>
        <p class="hint">Komut menüsü de (/sinyal, /canli, /kupon, /durum, /yardim, /dur) güncellenir.</p>
      </form>
    </details>

    <details class="card pad tg-s"><summary><b>🔑 Bot anahtarı</b><span>@<?= h($bot) ?></span></summary>
      <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="setup"><label>Yeni bot anahtarı<input name="token" required autocomplete="off"></label><button class="btn block">Yeniden kur</button></form>
    </details>
  </div>
  <?php endif; ?>
<?php endif; ?>
