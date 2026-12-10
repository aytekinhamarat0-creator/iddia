<?php
declare(strict_types=1);

/**
 * Excel tarzı oran tablosu: seçilen maçın (veya elle girilen) oranlarına eşit/yakın oranlı
 * geçmiş maçlar ve her sonucun gerçekleşme yüzdesi. Filtreler: eşleşen oranlar, fark, lig, dönem, sıralama.
 */
final class Sheet
{
    public const ODDS = ['1' => ['MS 1', 'o1'], 'X' => ['MS X', 'ox'], '2' => ['MS 2', 'o2'], 'o' => ['2,5 Üst', 'oov'], 'u' => ['2,5 Alt', 'oun']];
    public const DIFFS = ['0' => 'Birebir', '0.02' => '±0,02', '0.05' => '±0,05', '0.10' => '±0,10', '0.20' => '±0,20'];
    public const YEARS = [1 => 'Bu sezon', 2 => 'Son 2 sezon', 3 => 'Son 3 sezon', 5 => 'Son 5 sezon', 0 => 'Tümü'];
    public const GROUP_COLOR = ['Maç sonucu' => 'c-in', 'Gol' => 'c-te', 'Toplam gol' => 'c-am', 'İlk yarı' => 'c-vi', 'İY / MS' => 'c-ro'];

    /** Filtreleri istekten oku */
    public static function options(array $g, ?array $f): array
    {
        $keys = array_values(array_intersect((array)($g['k'] ?? ['1', 'X', '2']), array_keys(self::ODDS)));
        if (!$keys) $keys = ['1', 'X', '2'];
        $d = isset(self::DIFFS[(string)($g['d'] ?? '')]) ? (string)$g['d'] : '0.10';
        $lg = (string)($g['lg'] ?? 'all');
        $lgs = array_values(array_intersect((array)($g['l'] ?? []), array_keys(leagues(false))));
        $y = (int)($g['y'] ?? 0); if (!isset(self::YEARS[$y])) $y = 0;
        $sort = in_array($g['s'] ?? '', ['near', 'date', 'goals'], true) ? $g['s'] : 'near';
        return ['k' => $keys, 'd' => $d, 'lg' => in_array($lg, ['all', 'same', 'pick'], true) ? $lg : 'all', 'l' => $lgs, 'y' => $y, 's' => $sort];
    }

    public static function rows(array $f, array $o, int $limit = 500): array
    {
        $w = ['m.fthg IS NOT NULL']; $p = [];
        $d = (float)$o['d'];
        foreach ($o['k'] as $k) {
            $col = self::ODDS[$k][1]; $v = (float)($f[$col] ?? 0);
            if ($v <= 1) continue;
            $tol = $d > 0 ? $d : 0.005;
            if ($k === 'X' && $d > 0) $tol = $d * 1.5; // beraberlik oranı doğal olarak daha oynak
            $w[] = "m.$col BETWEEN ? AND ?"; array_push($p, $v - $tol - 1e-9, $v + $tol + 1e-9);
        }
        if (count($w) === 1) return [];
        if (!empty($f['kickoff'])) { $w[] = 'm.match_date < ?'; $p[] = substr($f['kickoff'], 0, 10); }
        if ($o['lg'] === 'same' && !empty($f['league_code'])) { $w[] = 'm.league_code = ?'; $p[] = $f['league_code']; }
        if ($o['lg'] === 'pick' && $o['l']) { $w[] = 'm.league_code IN (' . DB::in($o['l']) . ')'; array_push($p, ...$o['l']); }
        if ($o['y']) { $w[] = 'm.season IN (' . DB::in(array_slice(season_list($o['y']), 0, $o['y'])) . ')'; array_push($p, ...array_slice(season_list($o['y']), 0, $o['y'])); }
        $order = match ($o['s']) {
            'date' => 'm.match_date DESC',
            'goals' => '(m.fthg + m.ftag) DESC, m.match_date DESC',
            default => 'ABS(m.o1 - ?) + ABS(m.o2 - ?), m.match_date DESC',
        };
        if ($o['s'] === 'near') array_push($p, (float)$f['o1'], (float)$f['o2']);
        return DB::all('SELECT m.*, th.name hn, ta.name an FROM matches m JOIN teams th ON th.id=m.home_id JOIN teams ta ON ta.id=m.away_id WHERE '
            . implode(' AND ', $w) . " ORDER BY $order LIMIT " . (int)$limit, $p);
    }

    /** Pazar tanımları: grup => etiket => fonksiyon(ms ev, ms dep, iy ev, iy dep) */
    public static function defs(): array
    {
        static $d = null;
        if ($d) return $d;
        $r = fn($a, $b) => $a > $b ? '1' : ($a === $b ? 'X' : '2');
        $d = [
            'Maç sonucu' => ['MS 1' => fn($h, $a) => $h > $a, 'MS X' => fn($h, $a) => $h === $a, 'MS 2' => fn($h, $a) => $h < $a,
                             '1-X' => fn($h, $a) => $h >= $a, 'X-2' => fn($h, $a) => $h <= $a, '1-2' => fn($h, $a) => $h !== $a],
            'Gol' => ['1,5 Üst' => fn($h, $a) => $h + $a > 1, '2,5 Üst' => fn($h, $a) => $h + $a > 2, '2,5 Alt' => fn($h, $a) => $h + $a < 3,
                      '3,5 Üst' => fn($h, $a) => $h + $a > 3, '3,5 Alt' => fn($h, $a) => $h + $a < 4, 'KG Var' => fn($h, $a) => $h && $a, 'KG Yok' => fn($h, $a) => !$h || !$a],
            'Toplam gol' => ['0-1 gol' => fn($h, $a) => $h + $a <= 1, '2-3 gol' => fn($h, $a) => in_array($h + $a, [2, 3], true), '4-5 gol' => fn($h, $a) => in_array($h + $a, [4, 5], true), '6+ gol' => fn($h, $a) => $h + $a >= 6],
            'İlk yarı' => ['İY 1' => fn($h, $a, $x, $y) => $x === null ? null : $x > $y, 'İY X' => fn($h, $a, $x, $y) => $x === null ? null : $x === $y,
                           'İY 2' => fn($h, $a, $x, $y) => $x === null ? null : $x < $y, 'İY 0,5 Üst' => fn($h, $a, $x, $y) => $x === null ? null : $x + $y > 0,
                           'İY 1,5 Üst' => fn($h, $a, $x, $y) => $x === null ? null : $x + $y > 1],
        ];
        foreach (['1', 'X', '2'] as $i) foreach (['1', 'X', '2'] as $j)
            $d['İY / MS']["$i/$j"] = fn($h, $a, $x, $y) => $x === null ? null : $r($x, $y) . '/' . $r($h, $a) === "$i/$j";
        return $d;
    }

    private static function args(array $m): array
    {
        return [(int)$m['fthg'], (int)$m['ftag'], $m['hthg'] === null ? null : (int)$m['hthg'], $m['htag'] === null ? null : (int)$m['htag']];
    }

    public static function summary(array $rows): array
    {
        $out = [];
        foreach (self::defs() as $g => $cols) foreach ($cols as $lb => $fn) {
            $c = $t = 0;
            foreach ($rows as $m) { $v = $fn(...self::args($m)); if ($v === null) continue; $t++; if ($v) $c++; }
            $out[$g][$lb] = ['hit' => $c, 'n' => $t, 'p' => $t ? $c / $t : null];
        }
        return $out;
    }

    /** Bir maçta gerçekleşen tüm sonuçlar (tablo filtrelemesi için) */
    public static function marks(array $m): string
    {
        $o = [];
        foreach (self::defs() as $cols) foreach ($cols as $lb => $fn) if ($fn(...self::args($m))) $o[] = $lb;
        return '|' . implode('|', $o) . '|';
    }

    public static function tone(?float $p, int $n): string
    {
        if ($p === null || $n < 8) return '';
        return $p >= 0.75 ? 'g2' : ($p >= 0.60 ? 'g1' : '');
    }
}
