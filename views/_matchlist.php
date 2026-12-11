<?php
/* Flashscore tarzı maç listesi: tarih, filtre sekmeleri, lig grupları, canlı skor */
$today = date('Y-m-d');
$tr = ['Turkey' => 'Türkiye', 'England' => 'İngiltere', 'Spain' => 'İspanya', 'Italy' => 'İtalya', 'Germany' => 'Almanya', 'France' => 'Fransa', 'Netherlands' => 'Hollanda',
       'Portugal' => 'Portekiz', 'Belgium' => 'Belçika', 'Scotland' => 'İskoçya', 'Greece' => 'Yunanistan', 'Austria' => 'Avusturya', 'Switzerland' => 'İsviçre', 'Denmark' => 'Danimarka',
       'Sweden' => 'İsveç', 'Norway' => 'Norveç', 'Poland' => 'Polonya', 'Czech-Republic' => 'Çekya', 'Russia' => 'Rusya', 'Ukraine' => 'Ukrayna', 'Brazil' => 'Brezilya',
       'Argentina' => 'Arjantin', 'USA' => 'ABD', 'Mexico' => 'Meksika', 'Japan' => 'Japonya', 'South-Korea' => 'Güney Kore', 'Saudi-Arabia' => 'Suudi Arabistan', 'Australia' => 'Avustralya',
       'World' => 'Dünya', 'Europe' => 'Avrupa', 'Romania' => 'Romanya', 'Croatia' => 'Hırvatistan', 'Serbia' => 'Sırbistan', 'Egypt' => 'Mısır', 'China' => 'Çin', 'Qatar' => 'Katar',
       'Chile' => 'Şili', 'Colombia' => 'Kolombiya', 'Ireland' => 'İrlanda', 'Wales' => 'Galler', 'Hungary' => 'Macaristan', 'Bulgaria' => 'Bulgaristan', 'Israel' => 'İsrail', 'Cyprus' => 'Kıbrıs'];
$ours = ['T1' => 'Türkiye', 'E0' => 'İngiltere', 'E1' => 'İngiltere', 'SP1' => 'İspanya', 'SP2' => 'İspanya', 'I1' => 'İtalya', 'I2' => 'İtalya', 'D1' => 'Almanya', 'D2' => 'Almanya',
         'F1' => 'Fransa', 'F2' => 'Fransa', 'N1' => 'Hollanda', 'P1' => 'Portekiz', 'B1' => 'Belçika', 'SC0' => 'İskoçya', 'G1' => 'Yunanistan'];
$iso = ['Türkiye' => 'TR', 'İspanya' => 'ES', 'İtalya' => 'IT', 'Almanya' => 'DE', 'Fransa' => 'FR', 'Hollanda' => 'NL', 'Portekiz' => 'PT', 'Belçika' => 'BE', 'Yunanistan' => 'GR',
        'Avusturya' => 'AT', 'İsviçre' => 'CH', 'Danimarka' => 'DK', 'İsveç' => 'SE', 'Norveç' => 'NO', 'Polonya' => 'PL', 'Çekya' => 'CZ', 'Rusya' => 'RU', 'Ukrayna' => 'UA',
        'Brezilya' => 'BR', 'Arjantin' => 'AR', 'ABD' => 'US', 'Meksika' => 'MX', 'Japonya' => 'JP', 'Güney Kore' => 'KR', 'Suudi Arabistan' => 'SA', 'Avustralya' => 'AU',
        'Romanya' => 'RO', 'Hırvatistan' => 'HR', 'Sırbistan' => 'RS', 'Mısır' => 'EG', 'Çin' => 'CN', 'Katar' => 'QA', 'Şili' => 'CL', 'Kolombiya' => 'CO', 'İrlanda' => 'IE',
        'Macaristan' => 'HU', 'Bulgaristan' => 'BG', 'İsrail' => 'IL', 'Kıbrıs' => 'CY'];
$sub = ['İngiltere' => 'eng', 'İskoçya' => 'sct', 'Galler' => 'wls'];
$flag = function (string $c) use ($iso, $sub): string {
    if (isset($sub[$c])) { $t = "\u{1F3F4}"; foreach (str_split('gb' . $sub[$c]) as $ch) $t .= mb_chr(0xE0000 + ord($ch)); return $t . "\u{E007F}"; }
    if (isset($iso[$c])) return implode('', array_map(fn($ch) => mb_chr(0x1F1E6 + ord($ch) - 65), str_split($iso[$c])));
    if (in_array($c, ['Dünya', 'Avrupa'], true)) return $c === 'Dünya' ? "\u{1F30D}" : "\u{1F1EA}\u{1F1FA}";
    return '';
};
$pri = array_flip(array_keys(leagues()));
$groups = [];
foreach ($fx as $x) $groups[$x['league_code']][] = $x;
uksort($groups, function ($a, $b) use ($groups, $pri) {
    $fa = $groups[$a][0]; $fb = $groups[$b][0];
    return [$pri[$a] ?? 999, (string)($fa['country'] ?? ''), (string)($fa['league_name'] ?? $a)] <=> [$pri[$b] ?? 999, (string)($fb['country'] ?? ''), (string)($fb['league_name'] ?? $b)];
});
$st = fn(array $x) => is_live($x) ? 'live' : (in_array($x['status'], ['FT', 'AET', 'PEN'], true) ? 'ft' : (in_array($x['status'], ['PST', 'CANC', 'ABD', 'AWD', 'WO'], true) ? 'off' : 'ns'));
$cnt = ['all' => 0, 'live' => 0, 'odds' => 0, 'ft' => 0, 'ns' => 0];
foreach ($fx as $x) { $s = $st($x); $cnt['all']++; if (isset($cnt[$s])) $cnt[$s]++; if (!empty($x['o1'])) $cnt['odds']++; }
$dl = [];
for ($i = -1; $i < Sync::DAYS; $i++) $dl[] = date('Y-m-d', strtotime("$i day"));
$pos = array_search($d, $dl, true);
$tabs = ['all' => 'Tümü', 'live' => 'Canlı', 'odds' => 'Oranlar', 'ft' => 'Biten', 'ns' => 'Yaklaşan'];
$stLabel = ['FT' => 'MS', 'AET' => 'UZ', 'PEN' => 'Pen', 'PST' => 'Ert.', 'CANC' => 'İpt.', 'ABD' => 'Yarıda', 'AWD' => 'Hük.', 'WO' => 'Hük.', 'TBD' => '?'];
?>
 <label class="search fs-q"><svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input id="fsQ" type="search" placeholder="Takım ya da lig ara" autocomplete="off"></label>
<section class="fs" id="fs" data-day="<?= h($d) ?>" data-live="<?= $d === $today ? 1 : 0 ?>">
  <div class="fs-top">
    <div class="fs-tabs" id="fsTabs">
      <?php foreach ($tabs as $k => $t): ?><button type="button" data-f="<?= $k ?>" class="<?= $k === 'live' ? 'lv' : '' ?>"><?= $t ?><?php if ($k !== 'all'): ?> <b id="fsc-<?= $k ?>"><?= $cnt[$k] ?></b><?php endif; ?></button><?php endforeach; ?>
    </div>
    <div class="fs-date">
      <a class="fs-nav" href="<?= $pos > 0 ? h(url('odds', ['d' => $dl[$pos - 1]])) : '#' ?>" aria-label="Önceki gün" <?= $pos > 0 ? '' : 'aria-disabled="true"' ?>>‹</a>
      <select onchange="location.href=this.value" aria-label="Tarih">
        <?php foreach ($dl as $x): ?><option value="<?= h(url('odds', ['d' => $x])) ?>" <?= $x === $d ? 'selected' : '' ?>><?= h(rel_day($x)) ?> <?= date('d.m', strtotime($x)) ?></option><?php endforeach; ?>
      </select>
      <a class="fs-nav" href="<?= $pos < count($dl) - 1 ? h(url('odds', ['d' => $dl[$pos + 1]])) : '#' ?>" aria-label="Sonraki gün">›</a>
    </div>
  </div>

  <div class="fs-pins" id="fsPins" hidden><div class="fs-lh"><span class="fs-fl">★</span><b>Takip ettiklerim</b></div><div id="fsPinL"></div></div>

  <?php if (!$fx): ?>
    <p class="fs-empty">Bu gün için maç yok.</p>
  <?php endif; ?>
  <?php foreach ($groups as $lg => $rows): $h0 = $rows[0];
    $country = $ours[$lg] ?? ($tr[$h0['country'] ?? ''] ?? (string)($h0['country'] ?? ''));
    $lname = isset($pri[$lg]) ? league_name($lg) : (string)($h0['league_name'] ?? league_name($lg, $h0)); ?>
  <div class="fs-lg">
    <div class="fs-lh"><?php $fg = $flag($country); ?><span class="fs-fl <?= $fg ? 'em' : '' ?>"><?= $fg ?: h(mb_strtoupper(mb_substr($country ?: '?', 0, 2))) ?></span><b><?= h(mb_strtoupper($country)) ?><?= $country ? ':' : '' ?></b> <span><?= h($lname) ?></span><?php if (isset($pri[$lg])): ?><em>arşivli</em><?php endif; ?></div>
    <?php foreach ($rows as $x): $s = $st($x); $id = (int)$x['api_id']; $hasSc = $x['gh'] !== null; $hw = $hasSc && $x['gh'] > $x['ga']; $aw = $hasSc && $x['ga'] > $x['gh']; ?>
    <a class="fs-r st-<?= $s ?>" href="<?= h(url('odds', ['id' => $id])) ?>" data-q="<?= h(mb_strtolower($x['home_name'] . ' ' . $x['away_name'] . ' ' . $lname . ' ' . $country)) ?>" data-id="<?= $id ?>" data-st="<?= $s ?>" data-o="<?= empty($x['o1']) ? 0 : 1 ?>">
      <button type="button" class="fs-pin" data-pin="<?= $id ?>" aria-label="Maçı takip et">☆</button>
      <span class="fs-tm"><?php if ($s === 'live'): ?><b><?= h(live_label($x)) ?></b><?php elseif ($s === 'ns'): ?><?= substr($x['kickoff'], 11, 5) ?><?php else: ?><?= h($stLabel[$x['status']] ?? $x['status']) ?><?php endif; ?></span>
      <span class="fs-tms">
        <span class="<?= $hw ? 'w' : '' ?>"><?php if ($x['home_logo']): ?><img src="<?= h($x['home_logo']) ?>" alt="" loading="lazy" width="16" height="16"><?php endif; ?><?= h($x['home_name']) ?></span>
        <span class="<?= $aw ? 'w' : '' ?>"><?php if ($x['away_logo']): ?><img src="<?= h($x['away_logo']) ?>" alt="" loading="lazy" width="16" height="16"><?php endif; ?><?= h($x['away_name']) ?></span>
      </span>
      <span class="fs-sc"><b class="<?= $hw ? 'w' : '' ?>"><?= $hasSc ? (int)$x['gh'] : '' ?></b><b class="<?= $aw ? 'w' : '' ?>"><?= $hasSc ? (int)$x['ga'] : '' ?></b></span>
      <span class="fs-ht"><?= $x['hth'] !== null && $s !== 'ns' ? '(' . (int)$x['hth'] . ')<br>(' . (int)$x['hta'] . ')' : '' ?></span>
      <span class="fs-od"><?php foreach (['o1', 'ox', 'o2'] as $k): ?><i><?= $x[$k] ? odd($x[$k]) : '–' ?></i><?php endforeach; ?></span>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <p class="fs-empty" id="fsNone" hidden>Bu sekmede maç yok.</p>
</section>
