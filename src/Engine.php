<?php
declare(strict_types=1);

/**
 * Analiz motoru: gol modeli + piyasa (oranlar) + benzer oranlı geçmiş maçları birleştirir,
 * her pazar için olasılık, değer (beklenen getiri), ana tahmin ve güven puanı üretir.
 */
final class Engine
{
    public const LABELS = [
        '1' => 'MS 1', 'X' => 'MS X', '2' => 'MS 2', '1X' => 'ÇŞ 1-X', 'X2' => 'ÇŞ X-2', '12' => 'ÇŞ 1-2',
        'o15' => '1,5 Üst', 'u15' => '1,5 Alt', 'o25' => '2,5 Üst', 'u25' => '2,5 Alt', 'o35' => '3,5 Üst', 'u35' => '3,5 Alt',
        'btts' => 'KG Var', 'nobtts' => 'KG Yok', 'ht1' => 'İY 1', 'htx' => 'İY X', 'ht2' => 'İY 2', 'hto15' => 'İY 1,5 Üst',
        'c85' => 'Korner 8,5 Üst', 'c95' => 'Korner 9,5 Üst', 'c105' => 'Korner 10,5 Üst', 'k35' => 'Kart 3,5 Üst', 'k45' => 'Kart 4,5 Üst',
    ];
    /** Başarısı skora göre ölçülebilen pazarlar (takip edilenler) */
    public const GOAL_MARKETS = ['1', 'X', '2', '1X', 'X2', '12', 'o15', 'u15', 'o25', 'u25', 'o35', 'u35', 'btts', 'nobtts', 'ht1', 'htx', 'ht2'];

    public static function label(string $k): string { return self::LABELS[$k] ?? $k; }

    public static function implied(array $odds): ?array
    {
        $inv = [];
        foreach ($odds as $k => $o) { if (!$o || $o <= 1) return null; $inv[$k] = 1 / $o; }
        $s = array_sum($inv);
        foreach ($inv as $k => $v) $inv[$k] = $v / $s;
        $inv['_margin'] = $s - 1;
        return $inv;
    }

    /** Önbellekli analiz (oranlar değişmedikçe saatte bir yeniden hesaplanır) */
    public static function cached(array $f): array
    {
        $key = STORAGE . '/cache/an_' . $f['api_id'] . '_' . md5($f['o1'] . $f['ox'] . $f['o2'] . $f['oov'] . $f['home_id'] . $f['away_id'] . date('YmdH')) . '.json';
        if (is_file($key) && ($d = json_decode((string)file_get_contents($key), true))) return $d;
        $d = self::analyze($f);
        unset($d['sim']['rows']);
        @file_put_contents($key, json_encode($d));
        return $d;
    }

    public static function analyze(array $f): array
    {
        $lg = $f['league_code'];
        $lam = GoalModel::lambdas($lg, $f['home_id'] ? (int)$f['home_id'] : null, $f['away_id'] ? (int)$f['away_id'] : null);
        $m = GoalModel::markets(GoalModel::matrix($lam['h'], $lam['a']));
        $hv = GoalModel::halves($lam['h'], $lam['a']);
        $cc = CornerCardModel::expect($lg, $f['home_id'] ? (int)$f['home_id'] : null, $f['away_id'] ? (int)$f['away_id'] : null);

        $o1 = (float)($f['o1'] ?? 0); $ox = (float)($f['ox'] ?? 0); $o2 = (float)($f['o2'] ?? 0);
        $mk = self::implied(['1' => $o1, 'X' => $ox, '2' => $o2]);
        $mou = self::implied(['o' => (float)($f['oov'] ?? 0), 'u' => (float)($f['oun'] ?? 0)]);
        $mbt = self::implied(['y' => (float)($f['oby'] ?? 0), 'n' => (float)($f['obn'] ?? 0)]);
        $sim = $mk ? Similarity::find($o1, $ox, $o2, substr((string)$f['kickoff'], 0, 10)) : ['n' => 0];
        $sOk = ($sim['n'] ?? 0) >= 30;

        $W = [(float)setting('w_model', 0.45), (float)setting('w_market', 0.35), (float)setting('w_similar', 0.20)];
        $bl = function (?float $a, ?float $b, ?float $c) use ($W) {
            $n = $d = 0;
            foreach ([[$a, $W[0]], [$b, $W[1]], [$c, $W[2]]] as [$v, $w]) if ($v !== null) { $n += $v * $w; $d += $w; }
            return $d ? $n / $d : null;
        };
        $c = [];
        foreach (['1', 'X', '2'] as $k) $c[$k] = $bl($m[$k], $mk[$k] ?? null, $sOk ? $sim[$k] : null);
        $t = $c['1'] + $c['X'] + $c['2'];
        foreach (['1', 'X', '2'] as $k) $c[$k] /= $t;
        $c['1X'] = $c['1'] + $c['X']; $c['X2'] = $c['X'] + $c['2']; $c['12'] = $c['1'] + $c['2'];
        $c['o15'] = $bl($m['o15'], null, $sOk ? $sim['o15'] : null);
        $c['o25'] = $bl($m['o25'], $mou['o'] ?? null, $sOk ? $sim['o25'] : null);
        $c['o35'] = $bl($m['o35'], null, $sOk ? $sim['o35'] : null);
        $c['btts'] = $bl($m['btts'], $mbt['y'] ?? null, $sOk ? $sim['btts'] : null);
        foreach (['o15' => 'u15', 'o25' => 'u25', 'o35' => 'u35', 'btts' => 'nobtts'] as $a => $b) $c[$b] = 1 - $c[$a];
        $c['ht1'] = $hv['ht']['1']; $c['htx'] = $hv['ht']['X']; $c['ht2'] = $hv['ht']['2']; $c['hto15'] = $hv['ht_o15'];
        if ($cc) foreach (['c85', 'c95', 'c105', 'k35', 'k45'] as $k) $c[$k] = $cc[$k];

        $odds = array_filter(['1' => $o1, 'X' => $ox, '2' => $o2, 'o25' => (float)$f['oov'], 'u25' => (float)$f['oun'], 'btts' => (float)($f['oby'] ?? 0), 'nobtts' => (float)($f['obn'] ?? 0)], fn($v) => $v > 1);
        $ev = [];
        foreach ($odds as $k => $o) $ev[$k] = ['p' => $c[$k], 'o' => $o, 'ev' => $c[$k] * $o - 1];

        // Ana tahmin
        $best = null;
        foreach (['1', '2', 'o25', 'u25', 'btts', 'nobtts'] as $k) if (!$best || $c[$k] > $c[$best]) $best = $k;
        if ($c[$best] < 0.55) $best = $c['1X'] >= $c['X2'] ? '1X' : 'X2';

        $value = null;
        foreach ($ev as $k => $e) if ($e['ev'] >= (float)setting('min_ev', 0.04) && $e['p'] >= 0.3 && (!$value || $e['ev'] > $value['ev'])) $value = $e + ['k' => (string)$k];

        // Güven puanı: olasılık + kaynakların uyumu + veri miktarı
        $src = [$m['1'] ?? null, $mk['1'] ?? null, $sOk ? $sim['1'] : null];
        $src = array_filter($src, fn($x) => $x !== null);
        $spread = count($src) > 1 ? max($src) - min($src) : 0.1;
        $data = min(1, ($lam['th']['n'] + $lam['ta']['n']) / 60);
        $conf = (int)round(max(5, min(99, $c[$best] * 100 - $spread * 55 + $data * 12 - 6)));

        return ['lam' => $lam, 'model' => $m, 'halves' => $hv, 'cc' => $cc, 'mk' => $mk, 'sim' => $sim, 'simOk' => $sOk, 'c' => $c,
                'odds' => $odds, 'ev' => $ev, 'best' => ['k' => $best, 'p' => $c[$best], 'odd' => $odds[$best] ?? null], 'value' => $value, 'conf' => $conf];
    }

    /** Benzer oranlı maçlarda en çok tutan tahmin (ana sayfadaki 5 kart) */
    public static function topPick(array $a): ?array
    {
        $s = $a['sim'];
        if (($s['n'] ?? 0) < 30) return null;
        $p = ['1' => $s['1'], 'X' => $s['X'], '2' => $s['2'], '1X' => $s['1'] + $s['X'], 'X2' => $s['X'] + $s['2'],
              'o25' => $s['o25'], 'u25' => 1 - $s['o25'], 'btts' => $s['btts'], 'nobtts' => 1 - $s['btts']];
        arsort($p);
        $k = (string)array_key_first($p);
        return ['k' => $k, 'p' => $p[$k], 'n' => (int)$s['n'], 'hits' => (int)round($p[$k] * $s['n']), 'odd' => $a['odds'][$k] ?? null, 'model' => $a['c'][$k] ?? null];
    }

    /** Bitmiş maçta tahmin tuttu mu? (null = ölçülemez) */
    public static function hit(string $k, int $h, int $a, ?int $hh, ?int $ha): ?bool
    {
        $t = $h + $a;
        return match ($k) {
            '1' => $h > $a, 'X' => $h === $a, '2' => $a > $h, '1X' => $h >= $a, 'X2' => $a >= $h, '12' => $h !== $a,
            'o15' => $t > 1, 'u15' => $t < 2, 'o25' => $t > 2, 'u25' => $t < 3, 'o35' => $t > 3, 'u35' => $t < 4,
            'btts' => $h > 0 && $a > 0, 'nobtts' => $h === 0 || $a === 0,
            'ht1' => $hh === null ? null : $hh > $ha, 'htx' => $hh === null ? null : $hh === $ha, 'ht2' => $hh === null ? null : $ha > $hh,
            default => null,
        };
    }
}
