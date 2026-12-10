<?php
declare(strict_types=1);

/** Benzer oranlı geçmiş maçlar: aynı 1-X-2 oranlarında maçlar gerçekte nasıl bitti? */
final class Similarity
{
    public static function find(float $o1, ?float $ox, float $o2, ?string $before = null, array $leagues = [], int $minN = 40, ?float $tol = null, int $keep = 30): array
    {
        if ($o1 <= 1 || $o2 <= 1) return ['n' => 0];
        $rows = []; $used = 0;
        foreach ($tol ? [$tol] : [0.03, 0.05, 0.08, 0.12, 0.18] as $t) {
            $w = 'o1 BETWEEN ? AND ? AND o2 BETWEEN ? AND ? AND fthg IS NOT NULL';
            $p = [$o1 * (1 - $t), $o1 * (1 + $t), $o2 * (1 - $t), $o2 * (1 + $t)];
            if ($before) { $w .= ' AND match_date < ?'; $p[] = $before; }
            if ($leagues) { $w .= ' AND league_code IN (' . DB::in($leagues) . ')'; array_push($p, ...$leagues); }
            $rows = DB::all("SELECT * FROM matches WHERE $w ORDER BY match_date DESC", $p);
            $used = $t;
            if (count($rows) >= $minN) break;
        }
        return self::summary($rows, $used, $keep);
    }

    public static function summary(array $rows, float $tol = 0, int $keep = 30): array
    {
        $n = count($rows);
        $s = ['n' => $n, 'tol' => $tol, '1' => 0, 'X' => 0, '2' => 0, 'btts' => 0, 'o15' => 0, 'o25' => 0, 'o35' => 0, 'goals' => 0,
              'ht' => ['1' => 0, 'X' => 0, '2' => 0], 'htn' => 0, 'roi' => [], 'rows' => array_slice($rows, 0, $keep)];
        if (!$n) return $s;
        $roi = ['1' => [0, 0], 'X' => [0, 0], '2' => [0, 0], 'o25' => [0, 0], 'u25' => [0, 0]];
        foreach ($rows as $r) {
            $h = (int)$r['fthg']; $a = (int)$r['ftag']; $t = $h + $a; $res = $h > $a ? '1' : ($h === $a ? 'X' : '2');
            $s[$res]++; $s['goals'] += $t;
            if ($h && $a) $s['btts']++;
            if ($t > 1) $s['o15']++;
            if ($t > 2) $s['o25']++;
            if ($t > 3) $s['o35']++;
            if ($r['hthg'] !== null) { $s['htn']++; $s['ht'][(int)$r['hthg'] > (int)$r['htag'] ? '1' : ((int)$r['hthg'] === (int)$r['htag'] ? 'X' : '2')]++; }
            foreach (['1' => 'o1', 'X' => 'ox', '2' => 'o2'] as $k => $c) if ($r[$c] > 1) { $roi[$k][0]++; $roi[$k][1] += $res === $k ? $r[$c] - 1 : -1; }
            if ($r['oov'] > 1) { $roi['o25'][0]++; $roi['o25'][1] += $t > 2 ? $r['oov'] - 1 : -1; }
            if ($r['oun'] > 1) { $roi['u25'][0]++; $roi['u25'][1] += $t < 3 ? $r['oun'] - 1 : -1; }
        }
        foreach (['1', 'X', '2', 'btts', 'o15', 'o25', 'o35', 'goals'] as $k) $s[$k] /= $n;
        if ($s['htn']) foreach ($s['ht'] as $k => $v) $s['ht'][$k] = $v / $s['htn'];
        foreach ($roi as $k => [$c, $pl]) $s['roi'][$k] = $c ? $pl / $c : null;
        return $s;
    }
}
