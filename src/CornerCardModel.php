<?php
declare(strict_types=1);

/** Korner ve kart beklentisi: takımların son 20 maçındaki üretim/izin verme oranları + Poisson */
final class CornerCardModel
{
    public static function expect(string $lg, ?int $h, ?int $a): ?array
    {
        if (!$h || !$a) return null;
        $avg = DB::one('SELECT AVG(hc) hc, AVG(ac) ac, AVG(hy) hy, AVG(ay) ay, COUNT(hc) n FROM matches WHERE league_code=? AND hc IS NOT NULL AND match_date >= ?',
            [$lg, date('Y-m-d', strtotime('-2 years'))]);
        if (!$avg || (int)$avg['n'] < 50) return null;
        $team = function (int $t) {
            $rows = DB::all('SELECT home_id, hc, ac, hy, ay FROM matches WHERE (home_id=? OR away_id=?) AND hc IS NOT NULL ORDER BY match_date DESC LIMIT 20', [$t, $t]);
            $s = ['n' => count($rows), 'cf' => 0, 'ca' => 0, 'yf' => 0, 'ya' => 0];
            foreach ($rows as $r) {
                $home = (int)$r['home_id'] === $t;
                $s['cf'] += (int)($home ? $r['hc'] : $r['ac']); $s['ca'] += (int)($home ? $r['ac'] : $r['hc']);
                $s['yf'] += (int)($home ? $r['hy'] : $r['ay']); $s['ya'] += (int)($home ? $r['ay'] : $r['hy']);
            }
            return $s;
        };
        $H = $team($h); $A = $team($a);
        if ($H['n'] < 6 || $A['n'] < 6) return null;
        $lc = ($avg['hc'] + $avg['ac']) / 2; $ly = ($avg['hy'] + $avg['ay']) / 2;
        // Ev sahibinin korneri = kendi üretimi × rakibin izin verme eğilimi / lig ortalaması
        $ch = ($H['cf'] / $H['n']) * (($A['ca'] / $A['n']) / max(.1, $lc)) * ($avg['hc'] / max(.1, $lc));
        $ca = ($A['cf'] / $A['n']) * (($H['ca'] / $H['n']) / max(.1, $lc)) * ($avg['ac'] / max(.1, $lc));
        $ky = ($H['yf'] / $H['n'] + $A['yf'] / $A['n'] + $H['ya'] / $H['n'] + $A['ya'] / $A['n']) / 2;
        $ky = 0.6 * $ky + 0.4 * ($avg['hy'] + $avg['ay']);
        $over = function (float $lam, float $line) {
            $p = 0; for ($k = 0; $k <= (int)floor($line); $k++) $p += exp(-$lam) * $lam ** $k / self::fact($k);
            return 1 - $p;
        };
        return [
            'corners' => $ch + $ca, 'ch' => $ch, 'ca' => $ca, 'cards' => $ky,
            'c85' => $over($ch + $ca, 8.5), 'c95' => $over($ch + $ca, 9.5), 'c105' => $over($ch + $ca, 10.5),
            'k35' => $over($ky, 3.5), 'k45' => $over($ky, 4.5),
        ];
    }

    private static function fact(int $n): float { $r = 1; for ($i = 2; $i <= $n; $i++) $r *= $i; return (float)$r; }
}
