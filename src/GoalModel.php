<?php
declare(strict_types=1);

/**
 * Gol modeli: zaman ağırlıklı hücum/savunma güçleri + Poisson + Dixon-Coles düzeltmesi.
 * Son maçlar daha ağır basar (yarı ömür ~9 ay), az verili takımlar lig ortalamasına çekilir.
 */
final class GoalModel
{
    private const XI = 0.0025, PRIOR = 3.0, RHO = -0.08, MAXG = 10, HT = 0.45;

    private static function file(string $lg): string { return STORAGE . '/cache/goal_' . preg_replace('/\W/', '', $lg) . '.json'; }
    public static function clear(?string $lg = null): void { foreach (glob(STORAGE . '/cache/goal_' . ($lg ? preg_replace('/\W/', '', $lg) : '*') . '.json') ?: [] as $f) @unlink($f); }

    public static function strengths(string $lg): array
    {
        $f = self::file($lg);
        if (is_file($f) && filemtime($f) > time() - 6 * 3600 && ($d = json_decode((string)file_get_contents($f), true))) return $d;
        $d = self::fit($lg);
        @file_put_contents($f, json_encode($d));
        return $d;
    }

    public static function fit(string $lg): array
    {
        $ref = min(date('Y-m-d'), (string)(DB::val('SELECT MAX(match_date) FROM matches WHERE league_code=? AND fthg IS NOT NULL', [$lg]) ?: date('Y-m-d')));
        $rows = DB::all('SELECT home_id h, away_id a, fthg g1, ftag g2, match_date d FROM matches WHERE league_code=? AND fthg IS NOT NULL AND match_date BETWEEN ? AND ?',
            [$lg, date('Y-m-d', strtotime("$ref -3 years")), $ref]);
        if (!$rows) return ['mu_h' => 1.45, 'mu_a' => 1.15, 'teams' => [], 'n' => 0];
        $rt = strtotime($ref); $sw = $sh = $sa = 0.0; $T = [];
        foreach ($rows as &$r) {
            $r['w'] = exp(-self::XI * max(0, ($rt - strtotime($r['d'])) / 86400));
            $r['g1'] = (int)$r['g1']; $r['g2'] = (int)$r['g2'];
            $sw += $r['w']; $sh += $r['w'] * $r['g1']; $sa += $r['w'] * $r['g2'];
            foreach ([$r['h'], $r['a']] as $t) { $T[$t] ??= ['att' => 1.0, 'def' => 1.0, 'n' => 0]; $T[$t]['n']++; }
        }
        unset($r);
        $mh = $sh / $sw; $ma = $sa / $sw; $mu = ($mh + $ma) / 2;
        for ($it = 0; $it < 40; $it++) {
            $an = $ad = $dn = $dd = array_fill_keys(array_keys($T), self::PRIOR * $mu);
            foreach ($rows as $r) {
                [$h, $a, $w] = [$r['h'], $r['a'], $r['w']];
                $an[$h] += $w * $r['g1']; $ad[$h] += $w * $mh * $T[$a]['def'];
                $an[$a] += $w * $r['g2']; $ad[$a] += $w * $ma * $T[$h]['def'];
                $dn[$h] += $w * $r['g2']; $dd[$h] += $w * $ma * $T[$a]['att'];
                $dn[$a] += $w * $r['g1']; $dd[$a] += $w * $mh * $T[$h]['att'];
            }
            $s1 = $s2 = 0;
            foreach ($T as $t => &$v) { $v['att'] = $an[$t] / $ad[$t]; $v['def'] = $dn[$t] / $dd[$t]; $s1 += $v['att']; $s2 += $v['def']; }
            unset($v);
            foreach ($T as &$v) { $v['att'] /= $s1 / count($T); $v['def'] /= $s2 / count($T); }
            unset($v);
        }
        foreach ($T as &$v) { $v['att'] = round($v['att'], 4); $v['def'] = round($v['def'], 4); }
        unset($v);
        return ['mu_h' => round($mh, 4), 'mu_a' => round($ma, 4), 'teams' => $T, 'n' => count($rows)];
    }

    public static function lambdas(string $lg, ?int $h, ?int $a): array
    {
        $s = self::strengths($lg);
        $def = ['att' => 0.85, 'def' => 1.15, 'n' => 0]; // ligde verisi olmayan takım (yeni çıkan)
        $th = $h && isset($s['teams'][$h]) ? $s['teams'][$h] : $def;
        $ta = $a && isset($s['teams'][$a]) ? $s['teams'][$a] : $def;
        return ['h' => $s['mu_h'] * $th['att'] * $ta['def'], 'a' => $s['mu_a'] * $ta['att'] * $th['def'], 'th' => $th, 'ta' => $ta, 'n' => $s['n']];
    }

    public static function pois(float $l, int $k): float
    {
        static $f = [1, 1, 2, 6, 24, 120, 720, 5040, 40320, 362880, 3628800];
        return exp(-$l) * $l ** $k / $f[$k];
    }

    public static function matrix(float $lh, float $la, bool $dc = true): array
    {
        $m = []; $t = 0;
        for ($i = 0; $i <= self::MAXG; $i++) for ($j = 0; $j <= self::MAXG; $j++) {
            $p = self::pois($lh, $i) * self::pois($la, $j);
            if ($dc) {
                if ($i === 0 && $j === 0) $p *= max(0, 1 - $lh * $la * self::RHO);
                elseif ($i === 0 && $j === 1) $p *= 1 + $lh * self::RHO;
                elseif ($i === 1 && $j === 0) $p *= 1 + $la * self::RHO;
                elseif ($i === 1 && $j === 1) $p *= 1 - self::RHO;
            }
            $m[$i][$j] = $p; $t += $p;
        }
        foreach ($m as $i => $row) foreach ($row as $j => $p) $m[$i][$j] = $p / $t;
        return $m;
    }

    /** Skor matrisinden pazarlar. $oh/$oa: mevcut skor (canlı) */
    public static function markets(array $m, int $oh = 0, int $oa = 0): array
    {
        $r = ['1' => 0, 'X' => 0, '2' => 0, 'btts' => 0, 'o15' => 0, 'o25' => 0, 'o35' => 0, 'scores' => [], 'tg' => array_fill(0, 7, 0)];
        foreach ($m as $i => $row) foreach ($row as $j => $p) {
            $h = $i + $oh; $a = $j + $oa; $t = $h + $a;
            $r[$h > $a ? '1' : ($h === $a ? 'X' : '2')] += $p;
            if ($h && $a) $r['btts'] += $p;
            if ($t > 1) $r['o15'] += $p;
            if ($t > 2) $r['o25'] += $p;
            if ($t > 3) $r['o35'] += $p;
            $r['tg'][min(6, $t)] += $p;
            $r['scores']["$h-$a"] = ($r['scores']["$h-$a"] ?? 0) + $p;
        }
        arsort($r['scores']);
        $r['scores'] = array_slice($r['scores'], 0, 10, true);
        return $r;
    }

    /** İlk yarı ve İY/MS */
    public static function halves(float $lh, float $la): array
    {
        $o = []; $s = self::HT;
        foreach (['1', 'X', '2'] as $x) foreach (['1', 'X', '2'] as $y) $o["$x/$y"] = 0.0;
        $res = fn($a, $b) => $a > $b ? '1' : ($a === $b ? 'X' : '2');
        $p1 = []; $p2 = [];
        for ($a = 0; $a <= 7; $a++) for ($b = 0; $b <= 7; $b++) { $p1[$a][$b] = self::pois($lh * $s, $a) * self::pois($la * $s, $b); $p2[$a][$b] = self::pois($lh * (1 - $s), $a) * self::pois($la * (1 - $s), $b); }
        for ($a = 0; $a <= 7; $a++) for ($b = 0; $b <= 7; $b++) for ($c = 0; $c <= 7; $c++) for ($d = 0; $d <= 7; $d++)
            $o[$res($a, $b) . '/' . $res($a + $c, $b + $d)] += $p1[$a][$b] * $p2[$c][$d];
        $t = array_sum($o);
        $ht = ['1' => 0, 'X' => 0, '2' => 0];
        foreach ($o as $k => $v) { $o[$k] = $v / $t; $ht[$k[0]] += $v / $t; }
        $hto = 1 - self::pois($lh * $s + $la * $s, 0) - self::pois($lh * $s + $la * $s, 1);
        return ['htft' => $o, 'ht' => $ht, 'ht_o15' => $hto];
    }

    /** Canlı: kalan süre ve kırmızı kartlarla güncel olasılık */
    public static function live(float $lh, float $la, array $f): array
    {
        $min = (int)$f['minute'];
        $rem = $f['status'] === 'HT' ? 0.52 : max(0.01, (94 - min($min, 93)) / 94);
        $fh = 0.72 ** (int)$f['red_h'] * 1.2 ** (int)$f['red_a'];
        $fa = 0.72 ** (int)$f['red_a'] * 1.2 ** (int)$f['red_h'];
        $r = self::markets(self::matrix(max(.001, $lh * $rem * $fh), max(.001, $la * $rem * $fa), false), (int)$f['gh'], (int)$f['ga']);
        $L = $lh * $fh + $la * $fa;
        $r['none'] = exp(-$L * $rem);
        $r['next_h'] = $lh * $fh / $L * (1 - $r['none']);
        $r['next_a'] = $la * $fa / $L * (1 - $r['none']);
        return $r;
    }
}
