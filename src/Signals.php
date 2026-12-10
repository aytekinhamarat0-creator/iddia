<?php
declare(strict_types=1);

/**
 * Sinyaller: bültendeki her maç için oran tablosunun (varsayılan filtrelerle) %90 ve üstü
 * gerçekleşme yüzdesi verdiği seçenekler. Ağır hesap olduğu için gün gün önbelleğe yazılır,
 * arka planda (senkron sonrası) yenilenir.
 */
final class Signals
{
    /** Önbelleğe yazılan alt sınır; ekranda kullanıcı filtresi daha yükseğini seçer */
    public const STORE_P = 0.70;
    public const MIN_P = 0.90;   // varsayılan görünüm
    public const MIN_N = 20;
    private const NEAR_TTL = 1800;   // bugün ve yarın: 30 dk
    private const FAR_TTL = 6 * 3600; // sonraki günler: 6 saat
    private const BUDGET = 20;       // bir turda en fazla saniye

    private static function file(string $day): string { return STORAGE . '/cache/sig2_' . $day . '.json'; }

    /** Bir günün sinyalleri (önbellekten) */
    public static function day(string $day): ?array
    {
        $f = self::file($day);
        if (!is_file($f)) return null;
        $d = json_decode((string)file_get_contents($f), true);
        if (!is_array($d)) return null;
        // Başlamış / bitmiş maçları listeden düş
        $now = date('Y-m-d H:i:s');
        $d['list'] = array_values(array_filter($d['list'] ?? [], fn($s) => $s['kickoff'] > $now));
        return $d;
    }

    /** Bir maç için %90+ seçenekler */
    public static function forFixture(array $f): array
    {
        $rows = Sheet::rows($f, Sheet::options([], $f));
        if (count($rows) < self::MIN_N) return [];
        $out = [];
        foreach (Sheet::summary($rows) as $g => $cols) foreach ($cols as $lb => $c)
            if ($c['p'] !== null && $c['n'] >= self::MIN_N && $c['p'] >= self::STORE_P) $out[] = ['g' => $g, 'm' => $lb, 'p' => round($c['p'], 4), 'hit' => $c['hit'], 'n' => $c['n']];
        return $out;
    }

    public static function build(string $day): array
    {
        $fx = DB::all("SELECT * FROM fixtures WHERE kickoff BETWEEN ? AND ? AND o1 IS NOT NULL AND status IN ('NS','TBD') ORDER BY kickoff",
            [max($day . ' 00:00:00', date('Y-m-d H:i:s')), $day . ' 23:59:59']);
        $list = [];
        foreach ($fx as $f) {
            $xo = $f['xodds'] ? (json_decode($f['xodds'], true) ?: []) : [];
            foreach (self::forFixture($f) as $s) {
                $col = Favorites::ODD[$s['m']] ?? null;
                $odd = $xo[$s['m']] ?? ($col && !empty($f[$col]) ? (float)$f[$col] : null);
                $list[] = $s + ['fid' => (int)$f['api_id'], 'kickoff' => $f['kickoff'], 'home' => $f['home_name'], 'away' => $f['away_name'],
                    'league' => league_name($f['league_code'], $f), 'odd' => $odd ? (float)$odd : null];
            }
        }
        usort($list, fn($a, $b) => [$b['p'], $b['n']] <=> [$a['p'], $a['n']]);
        $d = ['at' => date('Y-m-d H:i:s'), 'fixtures' => count($fx), 'list' => $list];
        @mkdir(STORAGE . '/cache', 0755, true);
        file_put_contents(self::file($day), json_encode($d, JSON_UNESCAPED_UNICODE));
        return $d;
    }

    /** Eskiyen günleri yenile (yakın günler önce); süre sınırlı */
    public static function tick(): ?string
    {
        $t0 = microtime(true); $done = [];
        for ($i = 0; $i < Sync::DAYS; $i++) {
            if (microtime(true) - $t0 > self::BUDGET) break;
            $day = date('Y-m-d', strtotime("+$i day"));
            $f = self::file($day);
            $ttl = $i < 2 ? self::NEAR_TTL : self::FAR_TTL;
            if (is_file($f) && filemtime($f) > time() - $ttl) continue;
            $d = self::build($day);
            $done[] = substr($day, 5) . ':' . count($d['list']);
        }
        // eski günlerin dosyalarını sil
        foreach (glob(STORAGE . '/cache/sig*_*.json') ?: [] as $f) if (substr(basename($f), -15, 10) < date('Y-m-d') || str_starts_with(basename($f), 'sig_')) @unlink($f);
        return $done ? 'Sinyal: ' . implode(' ', $done) : null;
    }
}
