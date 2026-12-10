<?php
declare(strict_types=1);

/** Seçenek etiketleri için ortak yardımcılar: sonuç kontrolü, piyasa olasılığı, güven alt sınırı */
final class Market
{
    /** Tamamlayıcı/grup: aynı pazarın diğer seçenekleri (piyasa marjını ayıklamak için) */
    public static function siblings(string $m): array
    {
        static $g = [['MS 1', 'MS X', 'MS 2'], ['İY 1', 'İY X', 'İY 2'], ['1-X', 'MS 2'], ['X-2', 'MS 1'], ['1-2', 'MS X'], ['KG Var', 'KG Yok']];
        foreach ($g as $set) if (in_array($m, $set, true)) return $set;
        if (preg_match('/^(.*\d+,5) (Üst|Alt)$/u', $m, $x)) return [$x[1] . ' Üst', $x[1] . ' Alt'];
        if (preg_match('/^((?:Korner|Kart) \d+,5) (Ü|A)$/u', $m, $x)) return [$x[1] . ' Ü', $x[1] . ' A'];
        return [$m];
    }

    /** Oranlardan marjı ayıklanmış piyasa olasılığı */
    public static function implied(string $m, array $odds): ?float
    {
        if (empty($odds[$m]) || $odds[$m] <= 1) return null;
        $sib = self::siblings($m); $s = 0.0;
        foreach ($sib as $k) { if (empty($odds[$k]) || $odds[$k] <= 1) { $s = 0; break; } $s += 1 / $odds[$k]; }
        return $s > 0 ? (1 / $odds[$m]) / $s : min(0.99, 0.95 / $odds[$m]); // eşi yoksa ~%5 marj varsay
    }

    /** Wilson alt sınırı (tek yönlü %90): az örnekte şişkin yüzdeyi aşağı çeker */
    public static function lower(float $p, float $n, float $z = 1.2816): float
    {
        if ($n <= 0) return 0.0;
        $z2 = $z * $z;
        return max(0.0, ($p + $z2 / (2 * $n) - $z * sqrt(($p * (1 - $p) + $z2 / (4 * $n)) / $n)) / (1 + $z2 / $n));
    }

    /**
     * Seçenek tuttu mu? $m: skor ve (varsa) istatistik satırı (fthg, ftag, hthg, htag, hc, ac, ...).
     * null = karar verilemiyor (veri yok).
     */
    public static function hit(string $label, array $m): ?bool
    {
        static $fns = null; $fns ??= array_merge(...array_values(Sheet::groups()));
        if (isset($fns[$label])) { $v = $fns[$label]($m); return $v === null ? null : (bool)$v; }
        if (preg_match('/^(\d+),5 (Üst|Alt)$/u', $label, $x) && $m['fthg'] !== null) {
            $t = (int)$m['fthg'] + (int)$m['ftag']; $l = (int)$x[1] + 0.5;
            return $x[2] === 'Üst' ? $t > $l : $t < $l;
        }
        return null;
    }

    /** Skordan karar verilebilen (istatistik gerektirmeyen) pazar mı? */
    public static function scoreOnly(string $label): bool
    {
        foreach (Sheet::statDefs() as $cols) if (isset($cols[$label])) return false;
        return true;
    }
}
