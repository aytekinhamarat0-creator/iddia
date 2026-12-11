<?php
declare(strict_types=1);

/** Sinyal karnesi: verilen her sinyal kaydedilir, maç bitince sonuçlandırılır. */
final class SignalLog
{
    public const LOG_P = 0.80; // bu olasılığın altı kaydedilmez

    /** Maç öncesi: başlama anındaki son hali kalır (maç başlayana kadar güncellenir) */
    public static function pre(string $day, array $list): void
    {
        $keep = [];
        foreach ($list as $s) {
            if ($s['p'] < self::LOG_P || $s['kickoff'] <= date('Y-m-d H:i:s')) continue;
            if (!Market::scoreOnly($s['m']) && ($s['lg'][0] ?? 'A') === 'A') continue; // istatistiği gelmeyen ligde korner/kart ölçülemez
            $keep[] = $s['fid'] . '|' . $s['m'];
            $row = ['p' => $s['p'], 'lb' => $s['lb'], 'odd' => $s['odd'], 'ev' => $s['ev'], 'n' => $s['ne'], 'comp' => json_encode($s['c']), 'kickoff' => $s['kickoff'], 'league_code' => $s['lg'], 'grp' => $s['g']];
            $id = DB::val("SELECT id FROM signal_log WHERE kind='pre' AND fixture_id=? AND market=?", [$s['fid'], $s['m']]);
            if ($id) DB::update('signal_log', $row, 'id=? AND result IS NULL', [$id]);
            else DB::insert('signal_log', $row + ['kind' => 'pre', 'fixture_id' => $s['fid'], 'market' => $s['m'], 'issued_at' => date('Y-m-d H:i:s')]);
        }
        // Başlamamış ama artık eşiği geçmeyenleri sil (karne yalnız başlama anındaki sinyalleri ölçsün)
        foreach (DB::all("SELECT id, fixture_id, market FROM signal_log WHERE kind='pre' AND result IS NULL AND kickoff BETWEEN ? AND ?", [max(date('Y-m-d H:i:s'), "$day 00:00:00"), "$day 23:59:59"]) as $r)
            if (!in_array($r['fixture_id'] . '|' . $r['market'], $keep, true)) DB::q('DELETE FROM signal_log WHERE id=?', [$r['id']]);
    }

    /** Canlı: ilk verildiği an (dakika, skor) kaydedilir, sonra değişmez */
    public static function live(array $list): void
    {
        foreach ($list as $s) {
            if ($s['p'] < self::LOG_P) continue;
            if (DB::val("SELECT id FROM signal_log WHERE kind='live' AND fixture_id=? AND market=?", [$s['fid'], $s['m']])) continue;
            DB::insert('signal_log', ['kind' => 'live', 'fixture_id' => $s['fid'], 'market' => $s['m'], 'p' => $s['p'], 'lb' => $s['lb'] ?? null, 'odd' => $s['odd'], 'ev' => $s['odd'] ? round($s['p'] * $s['odd'] - 1, 4) : null,
                'n' => $s['n'], 'minute' => $s['min'], 'score' => $s['gh'] . '-' . $s['ga'], 'issued_at' => date('Y-m-d H:i:s'), 'kickoff' => $s['kickoff'] ?? null,
                'league_code' => $s['lg'] ?? null, 'grp' => $s['g'] ?? null, 'comp' => json_encode(['src' => $s['src']])]);
        }
    }

    public static function settle(): int
    {
        $n = 0;
        $rows = DB::all("SELECT s.id, s.market, s.kickoff, f.gh, f.ga, f.hth, f.hta, f.status, f.home_id, f.away_id FROM signal_log s LEFT JOIN fixtures f ON f.api_id = s.fixture_id
                         WHERE s.result IS NULL AND (f.api_id IS NULL OR f.status IN ('FT','AET','PEN','PST','CANC','ABD','AWD','WO'))");
        foreach ($rows as $r) {
            $res = null;
            if ($r['status'] === null || in_array($r['status'], ['PST', 'CANC', 'ABD', 'AWD', 'WO'], true)) $res = 2;
            else {
                $m = ['fthg' => $r['gh'], 'ftag' => $r['ga'], 'hthg' => $r['hth'], 'htag' => $r['hta']];
                if (!Market::scoreOnly($r['market'])) {
                    $st = $r['home_id'] ? DB::one('SELECT * FROM matches WHERE home_id=? AND away_id=? AND match_date=?', [$r['home_id'], $r['away_id'], substr((string)$r['kickoff'], 0, 10)]) : null;
                    $m = $st ?: $m + ['hc' => null, 'ac' => null, 'hy' => null, 'ay' => null, 'hr' => null, 'ar' => null, 'hs' => null, 'aws' => null, 'hst' => null, 'ast' => null, 'hpos' => null, 'apos' => null];
                }
                $v = $m['fthg'] === null ? null : Market::hit($r['market'], $m);
                if ($v !== null) $res = $v ? 1 : 0;
                elseif (strtotime((string)$r['kickoff']) < time() - 2 * 86400) $res = 2; // veri gelmedi: geçersiz
            }
            if ($res === null) continue;
            DB::update('signal_log', ['result' => $res, 'settled_at' => date('Y-m-d H:i:s')], 'id=?', [$r['id']]);
            $n++;
        }
        return $n;
    }

    /** Karne istatistikleri */
    public static function stats(string $kind, int $days): array
    {
        $kw = $kind === 'all' ? "kind IN ('pre','live')" : 'kind=' . DB::pdo()->quote($kind);
        $rows = DB::all("SELECT * FROM signal_log WHERE $kw AND result IN (0,1) AND kickoff >= ? ORDER BY kickoff DESC", [date('Y-m-d', strtotime("-$days days"))]);
        $agg = function (array $rs) {
            $n = count($rs); $hit = count(array_filter($rs, fn($r) => (int)$r['result'] === 1));
            $wo = array_filter($rs, fn($r) => $r['odd'] !== null && $r['odd'] > 1);
            $pl = array_sum(array_map(fn($r) => (int)$r['result'] === 1 ? $r['odd'] - 1 : -1, $wo));
            return ['n' => $n, 'hit' => $hit, 'rate' => $n ? $hit / $n : null, 'exp' => $n ? array_sum(array_column($rs, 'p')) / $n : null, 'no' => count($wo), 'pl' => $pl, 'roi' => $wo ? $pl / count($wo) : null];
        };
        $bands = [];
        foreach ([[0.80, 0.85], [0.85, 0.90], [0.90, 0.95], [0.95, 1.01]] as [$a, $b]) $bands[sprintf('%%%d–%d', $a * 100, min(100, $b * 100))] = $agg(array_filter($rows, fn($r) => $r['p'] >= $a && $r['p'] < $b));
        $by = fn(string $k) => array_map($agg, array_reduce($rows, function ($c, $r) use ($k) { $c[(string)($r[$k] ?? '—')][] = $r; return $c; }, []));
        $val = $agg(array_filter($rows, fn($r) => $r['ev'] !== null && $r['ev'] > 0.02));
        $daily = [];
        foreach ($rows as $r) { $d = substr((string)$r['kickoff'], 0, 10); $daily[$d][] = $r; }
        ksort($daily);
        return ['all' => $agg($rows), 'bands' => $bands, 'grp' => $by('grp'), 'market' => $by('market'), 'league' => $by('league_code'), 'value' => $val,
                'daily' => array_map($agg, array_slice($daily, -30, null, true)), 'recent' => array_slice($rows, 0, 60), 'open' => (int)DB::val("SELECT COUNT(*) FROM signal_log WHERE $kw AND result IS NULL"),
                'next' => DB::val("SELECT MIN(kickoff) FROM signal_log WHERE $kw AND result IS NULL")];
    }
}
