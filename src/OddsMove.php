<?php
declare(strict_types=1);

/** Oran hareketi: açılış → şimdi (ve bir önceki değer). Yükselen yeşil, düşen kırmızı. */
final class OddsMove
{
    public const KEYS = ['o1', 'ox', 'o2', 'oov', 'oun'];
    public const LABEL = ['o1' => 'MS 1', 'ox' => 'MS X', 'o2' => 'MS 2', 'oov' => '2,5 Ü', 'oun' => '2,5 A'];

    /** Bültendeki (oranı açıklanmış, başlamamış) maçlar */
    public static function bulletin(int $days = 3): array
    {
        $codes = array_keys(leagues());
        if (!$codes) return [];
        return DB::all("SELECT * FROM fixtures WHERE kickoff BETWEEN ? AND ? AND o1 IS NOT NULL AND status NOT IN ('FT','AET','PEN','PST','CANC','ABD','AWD','WO')
            AND league_code IN (" . DB::in($codes) . ') ORDER BY kickoff', array_merge([date('Y-m-d H:i:s', strtotime('-2 hours')), date('Y-m-d 23:59:59', strtotime("+$days days"))], $codes));
    }

    /** @return array<int, array<string, array{c:float,o:float,p:float,d:float}>> fixture => key => [şimdi, açılış, önceki, % değişim] */
    public static function of(array $fixtures): array
    {
        $ids = array_values(array_filter(array_map(fn($f) => (int)$f['api_id'], $fixtures), fn($i) => $i > 0));
        $hist = [];
        foreach (array_chunk($ids, 400) as $ch) foreach (DB::all('SELECT * FROM odds_history WHERE fixture_id IN (' . DB::in($ch) . ') ORDER BY fixture_id, taken_at, id', $ch) as $h) $hist[(int)$h['fixture_id']][] = $h;
        $out = [];
        foreach ($fixtures as $f) {
            $id = (int)$f['api_id']; $hs = $hist[$id] ?? [];
            foreach (self::KEYS as $k) {
                if (empty($f[$k])) continue;
                $c = (float)$f[$k]; $o = $c; $p = $c;
                $vals = array_values(array_filter(array_map(fn($h) => $h[$k] !== null ? (float)$h[$k] : null, $hs), fn($v) => $v !== null));
                if ($vals) { $o = $vals[0]; $p = count($vals) > 1 ? $vals[count($vals) - 2] : $vals[0]; if (abs(end($vals) - $c) > .001) $p = end($vals); }
                $out[$id][$k] = ['c' => $c, 'o' => $o, 'p' => $p, 'd' => $o > 0 ? ($c - $o) / $o : 0.0];
            }
        }
        return $out;
    }

    /** En çok hareket edenler (bant için) */
    public static function movers(array $fixtures, array $mv, int $n = 14): array
    {
        $by = [];
        foreach ($fixtures as $f) foreach ($mv[(int)$f['api_id']] ?? [] as $k => $m) if (abs($m['d']) >= .005) $by[] = ['f' => $f, 'k' => $k] + $m;
        usort($by, fn($a, $b) => abs($b['d']) <=> abs($a['d']));
        return array_slice($by, 0, $n);
    }

    public static function dir(array $m): string { return $m['d'] > .004 ? 'up' : ($m['d'] < -.004 ? 'dn' : ''); }
}
