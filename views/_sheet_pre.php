<?php
$gd = $g; // seçili gün ('live' ya da tarih) — aşağıda $g özet grubu için tekrar kullanılıyor
$n = count($rows);
$typed = !empty($f['typed']);
$needOdds = $f && !$manual && (empty($f['o1']) || $typed);
$high = [];
foreach ($sum as $g => $cols) foreach ($cols as $lb => $c) if (Sheet::tone($c['p'], $c['n'])) $high[] = ['lb' => $lb] + $c;
usort($high, fn($a, $b) => $b['p'] <=> $a['p']);
$is = fn(string $g, string $lb) => isset($sum[$g][$lb]) && Sheet::tone($sum[$g][$lb]['p'], $sum[$g][$lb]['n']) !== '';
$resG = ['1' => $is('Maç sonucu', 'MS 1') || $is('Maç sonucu', '1-X') || $is('Maç sonucu', '1-2'),
         'X' => $is('Maç sonucu', 'MS X') || $is('Maç sonucu', '1-X') || $is('Maç sonucu', 'X-2'),
         '2' => $is('Maç sonucu', 'MS 2') || $is('Maç sonucu', 'X-2') || $is('Maç sonucu', '1-2')];
// Mevcut seçimi koruyan bağlantılar
$keep = ['id' => $manual ? null : ($f['api_id'] ?? null), 'g' => $gd, 'k' => $o['k'], 'd' => $o['d'], 'lg' => $o['lg'], 'l' => $o['l'], 'y' => $o['y'], 's' => $o['s']];
if ($manual || $typed) foreach (['o1', 'ox', 'o2', 'oov', 'oun'] as $k) $keep[$k] = $f[$k];
$byDay = [];
foreach ($list as $x) $byDay[$gd === 'live' ? 'live' : league_name($x['league_code'], $x)][] = $x;
$fl = [];
$fl[] = 'Eşleşen: ' . implode(', ', array_map(fn($k) => Sheet::ODDS[$k][0], $o['k']));
$fl[] = Sheet::DIFFS[$o['d']];
$fl[] = ['all' => 'Tüm ligler', 'same' => 'Aynı lig', 'pick' => count($o['l']) . ' lig seçili'][$o['lg']];
$fl[] = Sheet::YEARS[$o['y']];
$fl[] = ['near' => 'Oranı en yakın önce', 'date' => 'En yeni önce', 'goals' => 'En gollü önce'][$o['s']];
$chk = fn(bool $b) => $b ? 'checked' : '';
// Panel: oran tahtası
$bl = $gd === 'live' ? $list : array_values(array_filter($list, fn($x) => !empty($x['o1'])));
// Sıra: arşivli (bizim) ligler önce, sonra diğerleri lig adına göre; lig içinde saate göre
$pri = array_flip(array_keys(leagues()));
usort($bl, fn($a, $b) => [$pri[$a['league_code']] ?? 999, league_name($a['league_code'], $a), $a['kickoff']] <=> [$pri[$b['league_code']] ?? 999, league_name($b['league_code'], $b), $b['kickoff']]);
$up = $dn = 0; $big = null;
foreach ($mv as $id => $ks) foreach ($ks as $k => $m) { $d = OddsMove::dir($m); if ($d === 'up') $up++; if ($d === 'dn') $dn++; if (!$big || $m['d'] < $big['d']) $big = ['id' => $id, 'k' => $k] + $m; }
$byId = array_column($list, null, 'api_id');
$chip = function (?array $m): string {
    if (!$m || abs($m['d']) < .004) return '<i class="ch">–</i>';
    return '<i class="ch">' . ($m['d'] > 0 ? '▲' : '▼') . number_format(abs($m['d']) * 100, 1, ',', '') . '</i>';
};
$selUrl = fn($id) => url('sheet', ['id' => $id] + array_diff_key($keep, ['id' => 1, 'o1' => 1, 'ox' => 1, 'o2' => 1, 'oov' => 1, 'oun' => 1]));
$dayUrl = fn($d) => url($dayPage ?? 'sheet', ['g' => $d] + array_diff_key($keep, ['id' => 1, 'g' => 1, 'o1' => 1, 'ox' => 1, 'o2' => 1, 'oov' => 1, 'oun' => 1]));
?>
