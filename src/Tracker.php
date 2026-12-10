<?php
declare(strict_types=1);

/** Tahmin başarı takibi: maç başlamadan kaydedilir, bitince sonuçlanır. Sonradan değiştirilemez. */
final class Tracker
{
    public static function record(array $f, string $kind, string $market, float $p, ?float $odd): void
    {
        if (strtotime($f['kickoff']) <= time() || !in_array($market, Engine::GOAL_MARKETS, true)) return;
        $ex = DB::one('SELECT id FROM predictions WHERE fixture_id=? AND kind=?', [$f['api_id'], $kind]);
        $row = ['market' => $market, 'prob' => round($p, 4), 'odd' => $odd, 'kickoff' => $f['kickoff'], 'created_at' => date('Y-m-d H:i:s')];
        if ($ex) DB::update('predictions', $row, 'id=?', [$ex['id']]); // başlamadan önce son hali geçerli
        else DB::insert('predictions', $row + ['fixture_id' => $f['api_id'], 'kind' => $kind]);
    }

    public static function settle(): int
    {
        $n = 0;
        foreach (DB::all('SELECT p.id, p.market, f.status, f.gh, f.ga, f.hth, f.hta FROM predictions p JOIN fixtures f ON f.api_id=p.fixture_id WHERE p.result IS NULL AND p.kickoff < ?', [date('Y-m-d H:i:s')]) as $r) {
            if (in_array($r['status'], ['PST', 'CANC', 'ABD', 'AWD', 'WO'], true)) { DB::update('predictions', ['result' => -1, 'settled_at' => date('Y-m-d H:i:s')], 'id=?', [$r['id']]); continue; }
            if (!in_array($r['status'], ['FT', 'AET', 'PEN'], true) || $r['gh'] === null) continue;
            $hit = Engine::hit($r['market'], (int)$r['gh'], (int)$r['ga'], $r['hth'] === null ? null : (int)$r['hth'], $r['hta'] === null ? null : (int)$r['hta']);
            DB::update('predictions', ['result' => $hit === null ? -1 : (int)$hit, 'settled_at' => date('Y-m-d H:i:s')], 'id=?', [$r['id']]);
            $n++;
        }
        return $n;
    }

    public static function stats(int $days, string $kind = ''): array
    {
        $w = 'p.result IN (0,1) AND p.kickoff >= ?'; $par = [date('Y-m-d', strtotime("-$days days"))];
        if ($kind) { $w .= ' AND p.kind=?'; $par[] = $kind; }
        $rows = DB::all("SELECT p.*, f.home_name, f.away_name, f.gh, f.ga, f.league_code FROM predictions p JOIN fixtures f ON f.api_id=p.fixture_id WHERE $w ORDER BY p.kickoff DESC", $par);
        $s = ['n' => 0, 'hit' => 0, 'prob' => 0, 'staked' => 0, 'pl' => 0, 'market' => [], 'band' => [], 'daily' => [], 'rows' => array_slice($rows, 0, 40)];
        foreach ([[0.5, 0.6], [0.6, 0.7], [0.7, 0.8], [0.8, 1.01]] as [$lo, $hi]) $s['band'][(string)$lo] = ['lo' => $lo, 'hi' => $hi, 'n' => 0, 'hit' => 0, 'prob' => 0];
        foreach ($rows as $r) {
            $hit = (int)$r['result']; $p = (float)$r['prob'];
            $s['n']++; $s['hit'] += $hit; $s['prob'] += $p;
            if ($r['odd'] > 1) { $s['staked']++; $s['pl'] += $hit ? $r['odd'] - 1 : -1; }
            $m = &$s['market'][$r['market']]; $m ??= ['n' => 0, 'hit' => 0, 'prob' => 0]; $m['n']++; $m['hit'] += $hit; $m['prob'] += $p; unset($m);
            foreach ($s['band'] as &$b) if ($p >= $b['lo'] && $p < $b['hi']) { $b['n']++; $b['hit'] += $hit; $b['prob'] += $p; }
            unset($b);
            $d = substr($r['kickoff'], 0, 10); $s['daily'][$d] ??= [0, 0]; $s['daily'][$d][0]++; $s['daily'][$d][1] += $hit;
        }
        uasort($s['market'], fn($a, $b) => $b['n'] <=> $a['n']);
        ksort($s['daily']);
        return $s;
    }
}
