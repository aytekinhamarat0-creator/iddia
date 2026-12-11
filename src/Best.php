<?php
/**
 * Günün en güvenilir seçenekleri.
 * Sinyaldeki üç kaynağın (benzer maçlar, piyasa, takım modeli) harmanını alır,
 * istatistiksel alt sınırı (en kötü ihtimal), kaynak uyumunu ve örnek büyüklüğünü birlikte puanlar.
 * Maç başına en fazla 3 seçenek, aynı pazar grubundan tek seçenek.
 */
final class Best
{
    public const MIN_P = 0.70;

    /** Güven puanı 0-100 */
    public static function score(array $x): float
    {
        $p = (float)$x['p']; $lb = (float)($x['lb'] ?? $p);
        $s = 0.55 * $lb + 0.45 * $p;
        $ag = $x['agree'] ?? null;
        if ($ag === 1) $s += 0.02; elseif ($ag === -1) $s -= 0.06;
        if ((int)($x['n'] ?? 0) < 30) $s -= 0.03;
        if (!empty($x['inj'])) $s -= 0.01;
        return round(max(0, min(1, $s)) * 100, 1);
    }

    /** Aynı anlamdaki seçenekleri tek gruba topla (ör. 1,5 Üst ile 2,5 Üst) */
    private static function family(string $m): string
    {
        $m = mb_strtolower($m);
        if (str_starts_with($m, 'iy') || str_contains($m, 'ilk yarı')) $f = 'iy';
        elseif (str_contains($m, 'korner')) $f = 'kor';
        elseif (str_contains($m, 'kart')) $f = 'kart';
        elseif (str_contains($m, 'şut')) $f = 'sut';
        elseif (str_contains($m, 'kg')) $f = 'kg';
        elseif (str_contains($m, 'üst') || str_contains($m, 'alt')) $f = 'gol';
        else $f = 'ms';
        return $f;
    }

    public static function build(array $list, float $minOdd): array
    {
        $now = date('Y-m-d H:i:s'); $by = [];
        foreach ($list as $x) {
            if (($x['kickoff'] ?? '') <= $now) continue;          // başlamış maçlar canlı sinyalde
            if (empty($x['odd']) || $x['odd'] < $minOdd) continue; // en az oran
            if ($x['p'] < self::MIN_P) continue;
            if (($x['agree'] ?? null) === -1) continue;            // kaynaklar çelişiyorsa güvenilir değil
            $x['sc'] = self::score($x);
            $by[$x['fid']][] = $x;
        }
        $out = [];
        foreach ($by as $fid => $xs) {
            usort($xs, fn($a, $b) => $b['sc'] <=> $a['sc']);
            $pick = []; $seen = [];
            foreach ($xs as $x) {
                $fam = self::family($x['m']);
                if (isset($seen[$fam])) continue;
                $seen[$fam] = 1; $pick[] = $x;
                if (count($pick) === 3) break;
            }
            $f = $pick[0];
            $out[] = ['fid' => $fid, 'home' => $f['home'], 'away' => $f['away'], 'kickoff' => $f['kickoff'], 'league' => $f['league'], 'sc' => $f['sc'], 'picks' => $pick];
        }
        usort($out, fn($a, $b) => $b['sc'] <=> $a['sc']);
        return $out;
    }
}
