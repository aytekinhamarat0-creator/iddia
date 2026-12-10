<?php
declare(strict_types=1);

/** Maç öncesi ek bilgiler: sakat/cezalı oyuncular, sert oran düşüşleri */
final class Extras
{
    private static function injFile(string $day): string { return STORAGE . '/cache/inj_' . $day . '.json'; }

    /** Bugün ve yarının sakat/cezalı listesi (6 saatte bir, günde ~8 istek) */
    public static function tick(): ?string
    {
        if (!Sync::allLeagues()) return null;
        $done = [];
        foreach ([0, 1] as $i) {
            $day = date('Y-m-d', strtotime("+$i day")); $f = self::injFile($day);
            if (is_file($f) && filemtime($f) > time() - 6 * 3600) continue;
            $by = []; $page = 1;
            do {
                $j = Api::get('/injuries', ['date' => $day, 'timezone' => 'Europe/Istanbul'] + ($page > 1 ? ['page' => $page] : []));
                foreach ($j['response'] ?? [] as $r) {
                    $fid = (int)($r['fixture']['id'] ?? 0); if (!$fid) continue;
                    $by[$fid][(string)($r['team']['name'] ?? '')][] = ['n' => (string)($r['player']['name'] ?? ''), 't' => (string)($r['player']['type'] ?? ''), 'r' => (string)($r['player']['reason'] ?? '')];
                }
                $total = (int)($j['paging']['total'] ?? 1);
            } while (++$page <= min($total, 10));
            file_put_contents($f, json_encode($by, JSON_UNESCAPED_UNICODE));
            $done[] = substr($day, 5) . ':' . count($by);
        }
        foreach (glob(STORAGE . '/cache/inj_*.json') ?: [] as $f) if (substr(basename($f), 4, 10) < date('Y-m-d')) @unlink($f);
        return $done ? 'Eksikler: ' . implode(' ', $done) : null;
    }

    /** Bir maçın eksik oyuncuları: ['h' => [...], 'a' => [...]] */
    public static function injuries(array $f): array
    {
        static $c = [];
        $day = substr((string)$f['kickoff'], 0, 10);
        if (!array_key_exists($day, $c)) { $p = self::injFile($day); $c[$day] = is_file($p) ? (json_decode((string)file_get_contents($p), true) ?: []) : []; }
        $t = $c[$day][(int)$f['api_id']] ?? [];
        $out = ['h' => [], 'a' => []];
        foreach ($t as $team => $list) $out[team_norm($team) === team_norm($f['home_name']) ? 'h' : 'a'] = $list;
        return $out;
    }

    /** Kısa not: "Ev 3 eksik · Dep 1 eksik" (kesin eksikler; şüpheliler ayrı) */
    public static function injuryNote(array $f): ?string
    {
        $i = self::injuries($f);
        $cnt = fn($l) => count(array_filter($l, fn($p) => stripos($p['t'], 'missing') !== false));
        $h = $cnt($i['h']); $a = $cnt($i['a']);
        if (!$h && !$a) return null;
        return trim(($h ? "Ev $h eksik" : '') . ($h && $a ? ' · ' : '') . ($a ? "Dep $a eksik" : ''));
    }

    /** Açılışa göre sert düşen oranlar (paranın girdiği taraf) */
    public static function drops(float $min = 0.08, int $limit = 40): array
    {
        $fx = OddsMove::bulletin(1); $mv = OddsMove::of($fx); $out = [];
        foreach ($fx as $f) foreach (['o1', 'o2', 'oov', 'oun'] as $k) {
            $m = $mv[(int)$f['api_id']][$k] ?? null;
            if ($m && $m['d'] <= -$min && $f['kickoff'] > date('Y-m-d H:i:s'))
                $out[] = ['fid' => (int)$f['api_id'], 'home' => $f['home_name'], 'away' => $f['away_name'], 'kickoff' => $f['kickoff'],
                    'league' => league_name($f['league_code'], $f), 'm' => OddsMove::LABEL[$k], 'o' => $m['o'], 'c' => $m['c'], 'd' => $m['d']];
        }
        usort($out, fn($a, $b) => $a['d'] <=> $b['d']);
        return array_slice($out, 0, $limit);
    }
}
